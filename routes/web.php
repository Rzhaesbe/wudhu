<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VolumeAirApiController;

// Satu pintu kompatibel dengan firmware: GET/POST "/".
// - Jika ada ?action=... -> balas JSON API.
// - Jika tanpa action (GET biasa) -> tampilkan dashboard.
Route::match(['GET','POST'], '/', [VolumeAirApiController::class, 'compat'])->name('volumeair.compat');
