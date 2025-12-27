<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\TransactionController;


Route::post('/login', [TransactionController::class, 'login']); 


Route::apiResource('users', UserController::class);


Route::get('/logs', [TransactionController::class, 'index']);
Route::post('/process-scan', [TransactionController::class, 'processScan']);