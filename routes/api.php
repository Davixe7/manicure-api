<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\DesignController;
use App\Http\Controllers\QuoteRequestController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\CategoryController;
use Illuminate\Support\Facades\Route;

Route::get('/services', [ServiceController::class, 'index']);
Route::get('/designs', [DesignController::class, 'index']);
Route::post('/designs', [DesignController::class, 'store']);
Route::put('/designs/{design}', [DesignController::class, 'update']);
Route::delete('/designs/{design}', [DesignController::class, 'destroy']);

Route::get('/categories', [CategoryController::class, 'index']);
Route::post('/categories', [CategoryController::class, 'store']);
Route::put('/categories/{category}', [CategoryController::class, 'update']);

Route::get('/appointments/availability', [AppointmentController::class, 'availability']);
Route::post('/appointments', [AppointmentController::class, 'store']);

Route::post('/quotes', [QuoteRequestController::class, 'store']);
