<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

Route::get('tap/success', [\App\Http\Controllers\Payment\WebhookController::class, 'success'])->name('payment.success');
Route::get('tap/error', [\App\Http\Controllers\Payment\WebhookController::class, 'error'])->name('payment.error');


Route::group(['prefix' => 'v1', 'middleware' => [\App\Http\Middleware\Localization::class]], function () {
    Route::post('lookups', [Api\HomeController::class, 'getLookUps']);
        Route::get('shopify/products-test', [Api\HomeController::class, 'shopifyProductsTest']);
    Route::get('shopify/collections-test', [Api\HomeController::class, 'shopifyCollectionsTest']);
    Route::get('shopify/product-collections-test/{productId}', [Api\HomeController::class, 'shopifyProductCollectionsTest']);
    Route::post('shopify/sync-categories', [Api\HomeController::class, 'syncShopifyCategories']);
    Route::post('shopify/sync-products', [Api\HomeController::class, 'syncShopifyProducts']);
    Route::post('login', [Api\UserController::class, 'login']);
    Route::post('register', [Api\UserController::class, 'register']);
    Route::post('refresh-token', [Api\UserController::class, 'refreshToken']);
    Route::get('settings', [Api\CompetitionController::class, 'settings']);
    Route::group(['middleware' => ['api.auth', \App\Http\Middleware\Localization::class]], function () {
        // Profile
        Route::get('profile', [Api\UserController::class, 'profile']);
        Route::put('update-profile', [Api\UserController::class, 'update']);
        Route::post('soft-delete', [Api\UserController::class, 'softDelete']);
        Route::post('logout', [Api\UserController::class, 'logout']);

        Route::post('home', [Api\HomeController::class, 'home']);

        // Products
        Route::group(['prefix' => 'products'], function () {
            Route::post('index', [Api\ProductController::class, 'index']);
            Route::get('/{id}', [Api\ProductController::class, 'show']);
            Route::post('by-category/{id}', [Api\ProductController::class, 'byCategory']);
            Route::post('by-brand/{id}', [Api\ProductController::class, 'byBrand']);

            // Favorite
            Route::post('favorites', [Api\ProductController::class, 'favorites']);
            Route::post('toggle-favorite/{id}', [Api\ProductController::class, 'toggleFavorite']);
        });

        // Reviews
        Route::group(['prefix' => 'reviews'], function () {
            Route::post('/', [Api\ReviewController::class, 'index']);
        });

        // Cart
        Route::group(['prefix' => 'cart'], function () {
            Route::get('/', [Api\CartController::class, 'index']);
            Route::post('add-items', [Api\CartController::class, 'addItem']);
            Route::delete('/items/{cartItem}', [Api\CartController::class, 'removeItem']);
        });

        // Questions
        Route::group(['prefix' => 'questions'], function () {
            Route::get('/random', [Api\QuestionController::class, 'random']);
        });

        // Competition
        Route::group(['prefix' => 'competition'], function () {

            Route::get('stages', [Api\CompetitionController::class, 'stages']);
            Route::get('stages/{id}', [Api\CompetitionController::class, 'stageQuestions']);
            Route::post('stages/{id}/start', [Api\CompetitionController::class, 'start']);
            Route::get('attempts/{id}/questions', [Api\CompetitionController::class, 'attemptQuestions']);
            Route::post('attempts/{id}/submit', [Api\CompetitionController::class, 'submit']);
        });

        Route::group(['prefix' => 'rewards-claim'], function () {
            Route::get('/', [Api\RewardController::class, 'index']);
            Route::post('/', [Api\RewardController::class, 'claim']);
        });

        // The signed-in customer's own wallet ledger, for the wallet screen.
        Route::get('wallet-transactions', [Api\WalletTransactionController::class, 'index']);

        // Cart
        Route::group(['prefix' => 'order'], function () {
            Route::get('/', [Api\OrderController::class, 'index']);
            Route::post('/', [Api\OrderController::class, 'store']);
            Route::get('/{id}', [Api\OrderController::class, 'show']);
        });
    });
});
