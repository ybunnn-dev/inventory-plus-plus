<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\CreditController;


Route::get('/', function () {
    return auth()->check()
        ? redirect('/dashboard')
        : redirect('/login');
});

Route::post('/login-attempt', [AuthController::class, 'login']);

Route::get('/login', [AuthController::class, 'index']);

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/pos', [PosController::class, 'index'])
        ->name('pos');

    Route::prefix('products')->name('products.')->group(function () {
        Route::redirect('/', '/products/list');

        Route::get('/list', [ProductController::class, 'index'])
            ->name('list');

        Route::get('/item', [ProductController::class, 'create'])
            ->name('item.create');

        Route::get('/item/{id}', [ProductController::class, 'edit'])
            ->whereNumber('id')
            ->name('item.edit');

        // Uncomment once your Product model & migration are ready:
        // Route::post('/item', [ProductController::class, 'store'])->name('item.store');
        // Route::put('/item/{id}', [ProductController::class, 'update'])->whereNumber('id')->name('item.update');
        // Route::delete('/item/{id}', [ProductController::class, 'destroy'])->whereNumber('id')->name('item.destroy');
    });


    Route::get('/inventory', [InventoryController::class, 'index'])
        ->name('inventory');

    Route::get('/transactions', [HistoryController::class, 'index'])
        ->name('history');

    Route::get('/reports', [ReportsController::class, 'index'])
        ->name('report');

    Route::get('/credits', [CreditController::class, 'index'])
        ->name('credits');
});

