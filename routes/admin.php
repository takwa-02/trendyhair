<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api;


Route::group([
    'prefix' => '/v1/admin',
    'middleware' => [\App\Http\Middleware\Localization::class],
], function () {
    Route::prefix('auth')->group(function () {
        Route::post('login', [Api\Dashboard\AdminController::class, 'login']);
        Route::post('refresh-token', [Api\Dashboard\AdminController::class, 'refreshToken']);

        Route::group(['middleware' => ['api.admin.auth', \App\Http\Middleware\Localization::class]], function () {
            Route::get('profile', [Api\Dashboard\AdminController::class, 'profile']);
            Route::put('update-profile', [Api\Dashboard\AdminController::class, 'updateProfile']);
            Route::post('logout', [Api\Dashboard\AdminController::class, 'logout']);
        });
    });

    Route::group(['middleware' => ['api.admin.auth', \App\Http\Middleware\Localization::class]], function () {

        Route::prefix('roles')->group(function () {
            Route::get('/', [Api\Dashboard\RoleController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\RoleController::class, 'show']);
            Route::get('/permissions/all', [Api\Dashboard\RoleController::class, 'getAllPermissions']);
            Route::post('/', [Api\Dashboard\RoleController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\RoleController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\RoleController::class, 'destroy']);
        });

        Route::prefix('admins')->group(function () {
            Route::get('/', [Api\Dashboard\AdminController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\AdminController::class, 'show']);
            Route::post('/', [Api\Dashboard\AdminController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\AdminController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\AdminController::class, 'destroy']);
        });

        Route::prefix('question')->group(function () {
            Route::get('/', [Api\Dashboard\QuestionController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\QuestionController::class, 'show']);
            Route::post('/', [Api\Dashboard\QuestionController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\QuestionController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\QuestionController::class, 'destroy']);
        });

        Route::prefix('review')->group(function () {
            Route::get('/', [Api\Dashboard\ReviewController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\ReviewController::class, 'show']);
            Route::post('/', [Api\Dashboard\ReviewController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\ReviewController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\ReviewController::class, 'destroy']);
        });

        Route::prefix('banner')->group(function () {
            Route::get('/', [Api\Dashboard\BannerController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\BannerController::class, 'show']);
            Route::post('/', [Api\Dashboard\BannerController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\BannerController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\BannerController::class, 'destroy']);
        });

        Route::prefix('category')->group(function () {
            Route::get('/', [Api\Dashboard\CategoryController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\CategoryController::class, 'show']);
            Route::post('/', [Api\Dashboard\CategoryController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\CategoryController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\CategoryController::class, 'destroy']);
        });

        Route::prefix('brand')->group(function () {
            Route::get('/', [Api\Dashboard\BrandController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\BrandController::class, 'show']);
            Route::post('/', [Api\Dashboard\BrandController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\BrandController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\BrandController::class, 'destroy']);
        });

        Route::prefix('products')->group(function () {
            Route::get('/', [Api\Dashboard\ProductController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\ProductController::class, 'show']);
            Route::post('/', [Api\Dashboard\ProductController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\ProductController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\ProductController::class, 'destroy']);
        });

        Route::prefix('governorate')->group(function () {
            Route::get('/', [Api\Dashboard\GovernorateController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\GovernorateController::class, 'show']);
            Route::post('/', [Api\Dashboard\GovernorateController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\GovernorateController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\GovernorateController::class, 'destroy']);
        });

        Route::prefix('city')->group(function () {
            Route::get('/', [Api\Dashboard\CityController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\CityController::class, 'show']);
            Route::post('/', [Api\Dashboard\CityController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\CityController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\CityController::class, 'destroy']);
        });

        Route::prefix('users')->group(function () {
            Route::get('/', [Api\Dashboard\UserController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\UserController::class, 'show']);
            Route::post('/', [Api\Dashboard\UserController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\UserController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\UserController::class, 'destroy']);
        });

        // Read-only wallet ledger for the dashboard wallets screen.
        Route::get('wallet-transactions', [Api\Dashboard\WalletTransactionController::class, 'index']);

        // Headline figures for the dashboard home tiles.
        Route::get('statistics', [Api\Dashboard\StatisticController::class, 'index']);

        // Settings key/value store (content + competition rules).
        Route::get('settings', [Api\Dashboard\SettingController::class, 'index']);
        Route::put('settings', [Api\Dashboard\SettingController::class, 'update']);

        Route::prefix('orders')->group(function () {
            Route::get('/', [Api\Dashboard\OrderController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\OrderController::class, 'show']);
            Route::post('change-status/{id}', [Api\Dashboard\OrderController::class, 'changeStatus']);
        });

        Route::prefix('competition-stages')->group(function () {
            Route::get('/', [Api\Dashboard\CompetitionStageController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\CompetitionStageController::class, 'show']);
            Route::post('/', [Api\Dashboard\CompetitionStageController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\CompetitionStageController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\CompetitionStageController::class, 'destroy']);
        });

        Route::prefix('competition-questions')->group(function () {
            Route::get('/', [Api\Dashboard\CompetitionQuestionController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\CompetitionQuestionController::class, 'show']);
            Route::post('/', [Api\Dashboard\CompetitionQuestionController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\CompetitionQuestionController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\CompetitionQuestionController::class, 'destroy']);
        });

        Route::prefix('competition-answers')->group(function () {
            Route::get('/', [Api\Dashboard\CompetitionAnswerController::class, 'index']);
            Route::get('{id}', [Api\Dashboard\CompetitionAnswerController::class, 'show']);
            Route::post('/', [Api\Dashboard\CompetitionAnswerController::class, 'store']);
            Route::put('{id}', [Api\Dashboard\CompetitionAnswerController::class, 'update']);
            Route::delete('{id}', [Api\Dashboard\CompetitionAnswerController::class, 'destroy']);
        });
    });
});
