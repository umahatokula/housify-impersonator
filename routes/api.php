<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SsoController;

// SSO token exchange and userinfo
Route::post('/sso/token', [SsoController::class, 'exchangeToken']);
Route::get('/user', [SsoController::class, 'user']);
Route::post('/login', [SsoController::class, 'login']);
