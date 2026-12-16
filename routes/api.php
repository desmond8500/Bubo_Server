<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\JournalController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/reset-password', [PasswordResetController::class, 'reset']);
});

// Mot de passe oublié : un code par e-mail, au plus 3 demandes par minute.
Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:3,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/password', [AuthController::class, 'changePassword'])->middleware('throttle:10,1');

    // Données communes : visibles par tous. Les autres sont limitées à leur propriétaire.
    foreach (SyncController::MODELS as $uri => $model) {
        $shared = in_array($uri, SyncController::SHARED, true);

        Route::get("/{$uri}", fn (Request $request) => $shared
            ? $model::with('auteur:id,name')->orderByDesc('id')->get()
            : $model::where('user_id', $request->user()->id)->orderByDesc('id')->get());
    }

    Route::post('/sync', SyncController::class);

    // Téléchargement du catalogue (données communes) : /api/export/marques?format=csv
    Route::get('/export/{type}', ExportController::class)->whereIn('type', ExportController::TYPES);

    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::patch('/users/{user}', [UserController::class, 'update']);
        Route::post('/users/{user}/password', [UserController::class, 'resetPassword']);
        Route::get('/journal', [JournalController::class, 'index']);
    });
});
