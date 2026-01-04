<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SsoController;

Route::get('/', function () {
    return view('welcome');
});

// Issue an SSO code and redirect back with ?code=...
Route::get('/sso/authorize', [SsoController::class, 'authorizeRedirect'])->name('sso.authorize');
