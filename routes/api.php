<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\ColumnController;
use App\Http\Controllers\CardController;

// Autenticação
Route::post('/login', [AuthController::class, 'login']);
Route::post('/refresh', [AuthController::class, 'refresh']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth.token');

// Endpoints públicos
Route::get('/boards', [BoardController::class, 'index']);
Route::get('/boards/{boardId}', [BoardController::class, 'show']);
Route::get('/cards/{cardId}', [CardController::class, 'show']);

// Endpoints privados (protegidos pelo token)
Route::middleware('auth.token')->group(function () {

    // Boards
    Route::post('/boards', [BoardController::class, 'store']);
    Route::patch('/boards/{boardId}', [BoardController::class, 'update']);
    Route::delete('/boards/{boardId}', [BoardController::class, 'destroy']);

    // Columns
    Route::post('/boards/{boardId}/columns', [ColumnController::class, 'store']);
    Route::patch('/columns/{columnId}', [ColumnController::class, 'update']);
    Route::delete('/columns/{columnId}', [ColumnController::class, 'destroy']);

    // Cards
    Route::post('/columns/{columnId}/cards', [CardController::class, 'store']);
    Route::patch('/cards/{cardId}', [CardController::class, 'update']);
    Route::delete('/cards/{cardId}', [CardController::class, 'destroy']);

    // Exemplo de rota de perfil do usuário logado
    Route::get('/user-profile', function (Request $request) {
        return $request->user; // retorna usuário logado
    });
});
