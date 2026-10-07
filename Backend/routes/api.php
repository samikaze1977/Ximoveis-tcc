<?php

use App\Http\Controllers\AdminsController;
use App\Http\Controllers\AdvertisementTagsController;
use App\Http\Controllers\AdvertisementsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CitiesController;
use App\Http\Controllers\ContactsController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\FavoritesController;
use App\Http\Controllers\MediasController;
use App\Http\Controllers\PlacesController;
use App\Http\Controllers\PropertiesController;
use App\Http\Controllers\RecommendationsController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ReviewsController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\TagsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserPreferencesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('properties/ai-search', [PropertiesController::class, 'naturalLanguageSearch']);
Route::post('services/ai-search', [ServicesController::class, 'naturalLanguageSearch']);
Route::get('places/nearby', [PlacesController::class, 'nearby']);
Route::apiResource('users', UserController::class);
Route::apiResource('admins', AdminsController::class);
Route::apiResource('properties', PropertiesController::class);
Route::apiResource('services', ServicesController::class);
Route::apiResource('favorites', FavoritesController::class);
Route::apiResource('cities', CitiesController::class);
Route::apiResource('contacts', ContactsController::class);
Route::apiResource('medias', MediasController::class);
Route::apiResource('reports', ReportsController::class);
Route::apiResource('reviews', ReviewsController::class);
Route::apiResource('tags', TagsController::class);
Route::apiResource('user-preferences', UserPreferencesController::class);
Route::apiResource('advertisement-tags', AdvertisementTagsController::class);
Route::middleware('auth:sanctum')->post('advertisements/generate-description', [AdvertisementsController::class, 'generateDescription']);

Route::post('users/login', [AuthController::class, 'login'])->name('login');
Route::post('users/logout', [AuthController::class, 'logout']);
Route::get('/email/verify/{id}/{hash}', EmailVerificationController::class)
    ->middleware(['auth:sanctum', 'throttle:6,1'])
    ->name('verification.verify');
Route::get('/advertisements/all/{id}', [AdvertisementsController::class, 'getAllFromUser']);
Route::get('/advertisements/properties/{id}', [AdvertisementsController::class, 'getAllPropertiesFromUser']);
Route::get('/advertisements/services/{id}', [AdvertisementsController::class, 'getAllServicesFromUser']);
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/advertisements/{advertisementId}/click', [RecommendationsController::class, 'trackAdvertisementClick']);
    Route::get('/recommendations/properties', [RecommendationsController::class, 'properties']);
    Route::get('/recommendations/services', [RecommendationsController::class, 'services']);
});




