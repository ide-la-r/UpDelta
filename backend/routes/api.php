<?php

use App\Http\Controllers\Api\MonitorController;
use Illuminate\Support\Facades\Route;

Route::apiResource('monitors', MonitorController::class);

Route::get('monitors/{monitor}/checks', [MonitorController::class, 'checks']);
Route::post('monitors/{monitor}/check', [MonitorController::class, 'check']);
