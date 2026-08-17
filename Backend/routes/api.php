<?php

use App\Http\Controllers\AdminsController;
use App\Http\Controllers\AdvertisementsController;
use App\Http\Controllers\CitiesController;
use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\PropertiesController;

Route::post('users/login', [AuthController::class, 'login'])->name('login');
Route::post('users/logout', [AuthController::class, 'logout']);
Route::get('/email/verify/{id}/{hash}', EmailVerificationController::class)
    ->middleware(['auth:sanctum', 'throttle:6,1'])
    ->name('verification.verify');
Route::apiResource('users', UserController::class);
Route::apiResource('admins', AdminsController::class);
Route::apiResource('properties', PropertiesController::class);
//antes do apiResource: senão 'mine' seria capturado como {advertisement}
Route::get('advertisements/mine', [AdvertisementsController::class, 'mine']);
//o apiResource não registra 'edit' — ele existe para formulários web
Route::get('advertisements/{advertisement}/edit', [AdvertisementsController::class, 'edit']);
Route::apiResource('advertisements', AdvertisementsController::class);
//o formulário de anúncio precisa preencher o select de cidades
Route::get('cities', [CitiesController::class, 'index']);



