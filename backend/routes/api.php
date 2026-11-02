<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PeriodLogController;
use Illuminate\Support\Facades\Route;

Route::get('chapters', [ContentController::class, 'chapters']);
Route::get('chapters/{slug}', [ContentController::class, 'chapter']);
Route::get('articles/{slug}', [ContentController::class, 'article']);
Route::get('search', [ContentController::class, 'search'])->middleware('throttle:60,1');

Route::get('plans', [CatalogController::class, 'plans']);
Route::get('myths', [CatalogController::class, 'myths']);
Route::get('categories', [CatalogController::class, 'categories']);
Route::get('help-lines', [CatalogController::class, 'helpLines']);
Route::get('pages', [CatalogController::class, 'pages']);
Route::get('pages/{slug}', [CatalogController::class, 'page']);
Route::get('ui', [CatalogController::class, 'ui']);
Route::get('consultants', [CatalogController::class, 'consultants']);
Route::get('clinics', [CatalogController::class, 'clinics']);
Route::get('products', [CatalogController::class, 'products']);
Route::get('products/{slug}', [CatalogController::class, 'product']);
Route::post('orders/quote', [OrderController::class, 'quote']);

Route::middleware('throttle:10,1')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
});

Route::get('auth/demo', [AuthController::class, 'demoAccounts']);
Route::post('auth/demo', [AuthController::class, 'demoLogin'])->middleware('throttle:60,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);
    Route::patch('me', [AuthController::class, 'update']);
    Route::delete('me', [AuthController::class, 'destroy']);
    Route::post('me/password', [AuthController::class, 'changePassword'])->middleware('throttle:10,1');
    Route::post('me/avatar', [AuthController::class, 'updateAvatar'])->middleware('throttle:20,1');
    Route::delete('me/avatar', [AuthController::class, 'deleteAvatar']);
    Route::post('billing/plan', [AuthController::class, 'changePlan']);

    Route::get('conversations', [ConversationController::class, 'index']);
    Route::post('conversations', [ConversationController::class, 'store'])->middleware('throttle:10,1');
    Route::get('conversations/current', [ConversationController::class, 'current']);
    Route::get('conversations/{conversation}', [ConversationController::class, 'show']);
    Route::post('conversations/{conversation}/messages', [ConversationController::class, 'reply'])->middleware('throttle:60,1');
    Route::post('conversations/{conversation}/close', [ConversationController::class, 'close']);

    Route::get('period-logs', [PeriodLogController::class, 'index']);
    Route::post('period-logs', [PeriodLogController::class, 'store'])->middleware('throttle:60,1');
    Route::patch('period-logs/{log}', [PeriodLogController::class, 'update']);
    Route::delete('period-logs/{log}', [PeriodLogController::class, 'destroy']);

    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [OrderController::class, 'store'])->middleware('throttle:20,1');
});
