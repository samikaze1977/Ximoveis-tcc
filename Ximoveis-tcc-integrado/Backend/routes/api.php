<?php

use App\Http\Controllers\AdminPanelController;
use App\Http\Controllers\AdminsController;
use App\Http\Controllers\AdvertisementTagsController;
use App\Http\Controllers\AdvertisementsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CitiesController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\ContactsController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\FavoritesController;
use App\Http\Controllers\MediasController;
use App\Http\Controllers\PlacesController;
use App\Http\Controllers\PropertiesController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ReviewsController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\TagsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserPreferencesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'ability:auth_token,admin_token', 'throttle:10,1'])->group(function () {
    Route::post('properties/ai-search', [PropertiesController::class, 'naturalLanguageSearch']);
    Route::post('services/ai-search', [ServicesController::class, 'naturalLanguageSearch']);
    Route::get('places/nearby', [PlacesController::class, 'nearby']);
    Route::post('advertisements/generate-description', [AdvertisementsController::class, 'generateDescription']);
});
//painel administrativo; o controlador exige admin_token
Route::prefix('admin')->controller(AdminPanelController::class)->group(function () {
    Route::get('overview', 'overview');
    Route::get('reports', 'reports');
    Route::patch('reports/{report}', 'updateReport');
    Route::get('advertisements', 'advertisements');
    Route::patch('advertisements/{advertisement}/status', 'updateAdvertisementStatus');
    Route::get('users', 'users');
    Route::post('users/{user}/admin', 'grantAdmin');
    Route::delete('users/{user}/admin', 'revokeAdmin');
});
Route::get('users/{user}/summary', [UserController::class, 'summary']);
Route::get('advertisements/mine', [AdvertisementsController::class, 'mine']);
Route::get('advertisements/{advertisement}/edit', [AdvertisementsController::class, 'edit']);
Route::apiResource('advertisements', AdvertisementsController::class);
Route::apiResource('users', UserController::class);
Route::apiResource('admins', AdminsController::class);
Route::apiResource('properties', PropertiesController::class);
Route::apiResource('services', ServicesController::class);
Route::get('favorites', [FavoritesController::class, 'index']);
Route::post('favorites', [FavoritesController::class, 'store']);
Route::delete('favorites/{advertisement}', [FavoritesController::class, 'destroy']);
Route::get('cities', [CitiesController::class, 'index']);
//formulário de anúncio: preencher o endereço pelo CEP e sugerir cidades
Route::get('location/cep/{cep}', [LocationController::class, 'cep'])->middleware('throttle:30,1');
Route::get('location/cities', [LocationController::class, 'cities']);
//página "Mapa": a lista leve de pontos e o resumo de quem for clicado
Route::get('map/points', [MapController::class, 'points'])->middleware('throttle:30,1');
Route::get('map/summaries', [MapController::class, 'summaries']);
Route::post('reports', [ReportsController::class, 'store'])->middleware('throttle:10,1');
// As operações administrativas do ZIP não podem ser expostas a visitantes.
Route::middleware(['auth:sanctum', 'ability:admin_token'])->group(function () {
    Route::apiResource('cities', CitiesController::class)->except('index');
    Route::apiResource('contacts', ContactsController::class);
    Route::apiResource('medias', MediasController::class);
    Route::apiResource('reports', ReportsController::class)->except('store');
    Route::apiResource('reviews', ReviewsController::class);
    Route::apiResource('tags', TagsController::class);
    Route::apiResource('user-preferences', UserPreferencesController::class);
    Route::apiResource('advertisement-tags', AdvertisementTagsController::class);
});

Route::post('users/login', [AuthController::class, 'login'])->name('login');
Route::post('users/google', [AuthController::class, 'loginWithGoogle'])->middleware('throttle:6,1')->name('login.google');
Route::post('users/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,1')->name('password.email');
Route::post('users/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1')->name('password.update');
Route::post('users/logout', [AuthController::class, 'logout']);
Route::get('/email/verify/{id}/{hash}', EmailVerificationController::class)
    ->middleware(['auth:sanctum', 'throttle:6,1'])
    ->name('verification.verify');
Route::get('/advertisements/all/{id}', [AdvertisementsController::class, 'getAllFromUser']);
Route::get('/advertisements/properties/{id}', [AdvertisementsController::class, 'getAllPropertiesFromUser']);
Route::get('/advertisements/services/{id}', [AdvertisementsController::class, 'getAllServicesFromUser']);


