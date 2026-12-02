<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DesignController;
use App\Http\Controllers\QuoteRequestController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/services', [ServiceController::class, 'index']);
Route::get('/designs', [DesignController::class, 'index']);

Route::get('/appointments/availability', [AppointmentController::class, 'availability']);
Route::post('/appointments', [AppointmentController::class, 'store']);

Route::post('/quotes', [QuoteRequestController::class, 'store']);
