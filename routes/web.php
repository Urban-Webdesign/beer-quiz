<?php

use App\Http\Controllers\SpaController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Vue SPA: veřejný web nepotřebuje session ani cookies. Bez nich se na každý
// požadavek nesahá do databáze (session) a odpověď jde cachovat. Je to invokable
// controller (ne closure), takže funguje `php artisan route:cache`.
Route::get('/{vue_capture?}', SpaController::class)
    ->where('vue_capture', '[\/\w\.-]*')
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        AddQueuedCookiesToResponse::class,
        EncryptCookies::class,
        VerifyCsrfToken::class,
        PreventRequestForgery::class,
    ]);
