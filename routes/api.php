<?php

use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\TeamController;
use App\Http\Middleware\PublicApiCache;
use Illuminate\Support\Facades\Route;

// GET – veřejná data s krátkou HTTP cache
Route::middleware(PublicApiCache::class.':60')->group(function () {
Route::get('/events-with-gallery', [EventController::class, 'gallery']);
Route::get('/events', [EventController::class, 'index']); // Pro získání všech kvízů
Route::get('/upcoming-events', [EventController::class, 'upcoming']);
Route::get('/events/{id}', [EventController::class, 'show'])->whereNumber('id'); // Pro zobrazení konkrétního kvízu
Route::get('/events/{id}/teams', [TeamController::class, 'showTeamsByEvent'])->whereNumber('id'); // Pro získání týmů, které se zúčastnily daného kvízu
Route::get('/event-results/{id?}', [ResultController::class, 'showResultsByEvent'])->whereNumber('id'); // Pro získání výsledků daného kvízu


Route::get('/teams', [TeamController::class, 'index']); // Pro získání všech týmů s počtem účastí
Route::get('/teams/{id}', [TeamController::class, 'show'])->whereNumber('id'); // Tým podle ID
});

// Aktuální stav (kapacita, registrace) – bez HTTP cache
Route::get('/events/next', [EventController::class, 'next']);
Route::get('/events/{id}/registrations', [RegistrationController::class, 'showRegistrations'])->whereNumber('id');

// POST
Route::post('/events/{id}/register', [RegistrationController::class, 'register'])->middleware('throttle:12,1');