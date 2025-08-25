<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\IotController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| File ini otomatis punya prefix "/api".
| Jadi rute "/iot" di sini bisa diakses lewat URL: http://IP:8000/api/iot
*/

Route::match(['GET','POST'], '/iot', [IotController::class, 'compat'])
    ->name('api.iot.compat');

// (opsional) kalau server kadang menambahkan trailing slash
Route::match(['GET','POST'], '/iot/', [IotController::class, 'compat']);

// (opsional) shortcut untuk testing manual
Route::get('/iot/health', fn(Request $r) => app(IotController::class)->compat($r->merge(['action'=>'health'])));
Route::post('/iot/add-data', fn(Request $r) => app(IotController::class)->compat($r->merge(['action'=>$r->input('action','add_data')])));
Route::post('/iot/add-prayer-volume', fn(Request $r) => app(IotController::class)->compat($r->merge(['action'=>$r->input('action','add_prayer_volume')])));
Route::get('/iot/latest', fn(Request $r) => app(IotController::class)->compat($r->merge(['action'=>'get_latest'])));
Route::get('/iot/stats', fn(Request $r) => app(IotController::class)->compat($r->merge(['action'=>'get_stats'])));
