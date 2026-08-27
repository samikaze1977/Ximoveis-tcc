<?php

use App\Http\Controllers\AdminsController;
use App\Http\Controllers\AdvertisementsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FavoritesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\PropertiesController;

Route::apiResource('users', UserController::class);
Route::apiResource('admins', AdminsController::class);
Route::apiResource('properties', PropertiesController::class);
Route::apiResource('services', \App\Http\Controllers\ServicesController::class);
Route::apiResource('favorites', FavoritesController::class);
Route::post('users/login', [AuthController::class, 'login'])->name('login');
Route::post('users/logout', [AuthController::class, 'logout']);
Route::get('/email/verify/{id}/{hash}', EmailVerificationController::class)
    ->middleware(['auth:sanctum', 'throttle:6,1'])
    ->name('verification.verify');
Route::get('/advertisements/all/{id}', [AdvertisementsController::class, 'getAllFromUser']);
Route::get('/advertisements/properties/{id}', [AdvertisementsController::class, 'getAllPropertiesFromUser']);
Route::get('/advertisements/services/{id}', [AdvertisementsController::class, 'getAllServicesFromUser']);




