<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'app');

// Autenticação
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth');

Route::get('/me', [AuthController::class, 'me'])
    ->middleware('auth');

// Cadastro
Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register'])
    ->name('register.store');

// Comentários
Route::middleware('auth')->group(function () {
    Route::get('/comments', [CommentController::class, 'index'])
        ->name('comments.index');

    Route::post('/comments', [CommentController::class, 'store'])
        ->name('comments.store');
});
