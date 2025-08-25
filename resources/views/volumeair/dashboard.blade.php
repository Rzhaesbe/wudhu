<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Dashboard Volume Air</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <style>
    /* ===== THEME (light default) ===== */
    :root{
      --bg:#f8fafc; --card:#ffffff; --border:#e5e7eb; --text:#111827; --muted:#475569; --ok:#16a34a; --warn:#d97706; --err:#dc2626; --thead:#0f172a;
    }
    .dark{
      --bg:#0f172a; --card:#111827; --border:#1f2937; --text:#e2e8f0; --muted:#94a3b8; --ok:#22c55e; --warn:#eab308; --err:#ef4444; --thead:#93c5fd;
    }

    /* ===== LAYOUT ===== */
    html,body{height:100%}
    body{margin:0;background:var(--bg);color:var(--text);font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif}
    .wrap{max-width:1100px;margin:24px auto;padding:0 16px}
    .grid{display:grid;gap:16px}
    .g-3{grid-template-columns:repeat(3,minmax(0,1fr))}
    .card{background:var(--card);border:1px solid var(--border);border-radius:12px;padding:16px;box-shadow:0 1px 2px rgba(0,0,0,.04)}
    .muted{color:var(--muted)}
    .ok{color:var(--ok)} .warn{color:var(--warn)} .err{color:var(--err)}
    .title{font-weight:700;font-size:20px;margin:0 0 8px}
    .subtitle{margin:0 0 6px;color:var(--thead);font-weight:600}
    .sm{font-size:12px}
    .flex{display:flex;gap:12px;align-items:center;justify-content:space-between}
    table{width:100%;border-collapse:collapse;margin-top:8px;font-size:14px}
    th,td{border-bottom:1px solid var(--border);padding:8px 10px;text-align:left;white-space:nowrap}
    th{color:var(--thead);background:#f1f5f9}
    .dark th{background:#0b1220}
    .btn{border:1px solid var(--border);background:var(--card);color:var(--text);padding:6px 10px;border-radius:8px;cursor:pointer}

    /* ===== KARTU BERWARNA ===== */
    .card.health{  /* Kesehatan API */
      background:#ecfdf5;     /* green-50 */
      border-color:#86efac;   /* green-300 */
    }
    .card.summary{ /* Ringkas Hari Ini */
      background:#eff6ff;     /* blue-50 */
      border-color:#93c5fd;   /* blue-300 */
    }
    .card.latest{  /* Rekaman Terakhir */
      background:#fff7ed;     /* orange-50 */
      border-color:#fdba74;   /* orange-300 */
    }
    /* aksen bar di sisi kanan (opsional) */
    .card.health, .card.summary, .card.latest{ position:relative; overflow:hidden; }
    .card.health::before, .card.summary::before, .card.latest::before{
      content:""; position:absolute; inset:0 0 0 auto; width:6px; opacity:.7;
    }
    .card.health::before  { background:#16a34a; } /* green-600 */
    .card.summary::before { background:#2563eb; } /* blue-600 */
    .card.latest::before  { background:#d97706; } /* amber-600 */

    /* versi dark mode */
    .dark .card.health{  background:rgba(34,197,94,.12);  border-color:rgba(34,197,94,.35); }
    .dark .card.summary{ background:rgba(37,99,235,.12);  border-color:rgba(37,99,235,.35); }
    .dark .card.latest{  background:rgba(217,119,6,.12);  border-color:rgba(217,119,6,.35); }
    .dark .card.health::before  { background:#22c55e; }
    .dark .card.summary::before { background:#3b82f6; }
    .dark .card.latest::before  { background:#f59e0b; }
  </style>

  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body>
  <div class="wrap">
    <div class="flex">
      <h1 class="title">Dashboard Volume Air (ESP32)</h1>
      <div class="flex" style="gap:8px">
        <div class="sm muted">Terakhir diperbarui: <span id="lastUpdate">-</span></div>
        <button class="btn" id="toggleTheme" title="Toggle gelap/terang">🌓 Tema</button>
      </div>
    </div>

    <!-- 3 kartu berwarna -->
    <div class="grid g-3" style="margin-top:12px">
      <div class="card health">
        <div class="subtitle">Kesehatan API</div>
        <div id="healthBox" class="muted sm">Memuat...</div>
      </div>

      <div class="card summary">
        <div class="subtitle">Ringkas Hari Ini</div>
        <div id="todayBox" class="muted sm">Memuat...</div>
      </div>

      <div class="card latest">
        <div class="subtitle">Rekaman Terakhir</div>
        <div id="lastBox" class="muted sm">Memuat...</div>
      </div>
    </div>

    <div class="card" style="margin-top:16px">
      <div class="subtitle">Grafik Session Volume (rekaman terbaru)</div>
      <canvas id="volChart" height="280"></canvas>
    </div>

    <div class="card" style="margin-top:16px">
      <div class="subtitle">Data Terbaru</div>
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Waktu</th><th>Status</th><th>Flow (L/min)</th><th>Jarak (cm)</th><th>Sess (L)</th><th>Total (L)</th><th>Shalat</th>
          </tr>
        </thead>
        <tbody id="latestBody"></tbody>
      </table>
    </div>
  </div>

<script>
const base = location.origin;           // contoh: http://192.168.18.106:8000
const api  = base + '/api/iot';         // endpoint satu pintu
const fmt  = (n, d=3) => n===null||n===undefined ? '-' : Number(n).toFixed(d);
const $    = id => document.getElementById(id);
let chart;

// fetch helper
async function fetchJson(url){
  const r = await fetch(url, {cache:'no-store'});
  if(!r.ok) throw new Error('HTTP '+r.status);
  return r.json();
}

// kartu 1: health
async function loadHealth(){
  const j = await fetchJson(api + '?action=health');
  $('healthBox').innerHTML =
    `<div>Status API: <b class="${j.status==='success'?'ok':'err'}">${j.status}</b></div>
     <div>Database: <b class="${j.database==='connected'?'ok':'err'}">${j.database}</b></div>
     <div>Server Time: <span class="sm">${j.time}</span></div>`;
}

// kartu 2 & 3: stats & last
async function loadStats(){
  const j = await fetchJson(api + '/stats');
  const t = j.today_session_volume_l ?? 0;

  $('todayBox').innerHTML =
    `<div>Total sesi (hari ini): <b>${fmt(t,3)} L</b></div>
     <div>Jumlah rekaman: <b>${j.all_records}</b></div>
     <div>Per Shalat (7 hari):</div>
     <div class="sm muted">${(j.per_prayer_7d||[]).map(x=>`${x.prayer_name}: ${fmt(x.total_liter,3)} L`).join(' • ')||'-'}</div>`;

  if (j.last_record) {
    const r = j.last_record;
    $('lastBox').innerHTML =
      `<div><b>ID #${r.id}</b> • ${r.event_time||'-'}</div>
       <div>Status: <b>${r.status_kran}</b> • Flow: ${fmt(r.flow_rate,2)} L/min</div>
       <div>Jarak: ${fmt(r.jarak_cm,1)} cm • Shalat: <b>${r.current_shalat}</b></div>`;
  } else {
    $('lastBox').textContent = 'Belum ada data.';
  }
}

// tabel + grafik
async function loadLatest(limit=25){
  const j = await fetchJson(api + '/latest?limit='+limit);
  const rows = (j.data||[]);
  const tbody = $('latestBody');

  tbody.innerHTML = rows.map(r => `
    <tr>
      <td>${r.id}</td>
      <td>${r.timestamp||'-'}</td>
      <td>${r.status_kran}</td>
      <td>${fmt(r.flow_rate,2)}</td>
      <td>${fmt(r.jarak_cm,1)}</td>
      <td>${fmt(r.session_volume,3)}</td>
      <td>${fmt(r.total_volume,3)}</td>
      <td>${r.current_shalat}</td>
    </tr>
  `).join('');

  // chart data: session_volume vs waktu
  const labels = rows.map(r => r.timestamp || '').reverse();
  const data   = rows.map(r => Number(r.session_volume||0)).reverse();

  if (!chart) {
    const ctx = document.getElementById('volChart');
    chart = new Chart(ctx, {
      type: 'line',
      data: { labels, datasets: [{ label:'Session Volume (L)', data, tension:0.3 }] },
      options: {
        responsive:true,
        scales:{ y:{ beginAtZero:true } },
        plugins:{ legend:{ labels:{ color:getComputedStyle(document.body).getPropertyValue('--text').trim() } } }
      }
    });
  } else {
    chart.data.labels = labels;
    chart.data.datasets[0].data = data;
    chart.update();
  }
}

function applyChartTheme(){
  if(!chart) return;
  const c = getComputedStyle(document.body).getPropertyValue('--text').trim();
  chart.options.plugins.legend.labels.color = c;
  chart.options.scales.x = chart.options.scales.x || {};
  chart.options.scales.y = chart.options.scales.y || {};
  (chart.options.scales.x.ticks ||= {}).color = c;
  (chart.options.scales.y.ticks ||= {}).color = c;
  chart.update();
}

async function refreshAll(){
  try{
    await Promise.all([loadHealth(), loadStats(), loadLatest()]);
    $('lastUpdate').textContent = new Date().toLocaleString();
  }catch(e){
    $('lastUpdate').textContent = 'Gagal memuat ('+e.message+')';
  }
}

// theme toggle
function setTheme(mode){
  document.body.classList.toggle('dark', mode==='dark');
  localStorage.setItem('theme', mode);
  applyChartTheme();
}
document.getElementById('toggleTheme').addEventListener('click', ()=>{
  const dark = document.body.classList.contains('dark');
  setTheme(dark ? 'light' : 'dark');
});
setTheme(localStorage.getItem('theme') || 'light');

// start
refreshAll();
setInterval(refreshAll, 5000);
</script>
</body>
</html>
