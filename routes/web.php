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
use App\Http\Controllers\ProductEntryController;
use App\Http\Controllers\ProductViewController;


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

        // Viewing (GET)
        Route::get('/list', [ProductViewController::class, 'index'])
            ->name('list');

        Route::get('/item', [ProductViewController::class, 'create'])
            ->name('item.create');

        Route::get('/{product}/image', [ProductViewController::class, 'image'])
            ->whereUuid('product')
            ->name('image');

        Route::get('/{id}', [ProductViewController::class, 'info'])
            ->whereUuid('id')
            ->name('item.edit');

        // Entries (POST / PUT / DELETE — soft delete only)
        Route::post('/item', [ProductEntryController::class, 'store'])
            ->name('item.store');

        Route::put('/item/{product}', [ProductEntryController::class, 'update'])
            ->whereUuid('product')
            ->name('item.update');

        Route::delete('/item/{product}', [ProductEntryController::class, 'destroy'])
            ->whereUuid('product')
            ->name('item.destroy');

        Route::post('/{product}/batches', [ProductEntryController::class, 'storeBatch'])
            ->whereUuid('product')
            ->name('batches.store');

        Route::put('/batches/{movement}', [ProductEntryController::class, 'updateBatch'])
            ->whereUuid('movement')
            ->name('batches.update');

        Route::delete('/batches/{movement}', [ProductEntryController::class, 'destroyBatch'])
            ->whereUuid('movement')
            ->name('batches.destroy');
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

