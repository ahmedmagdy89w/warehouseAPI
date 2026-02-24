<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\InventoryItemController;
use App\Http\Controllers\Api\StockController;
use App\Http\Controllers\Api\StockTransferController;
use App\Http\Controllers\Api\WarehouseController;
use App\Http\Controllers\Api\WarehouseInventoryController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// Authentication  (public — no token required)
// =========================================================================
Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->name('register');
    Route::post('login',    [AuthController::class, 'login'])->name('login');
});

// =========================================================================
// Public read-only routes  (no token required)
// =========================================================================

// Cross-warehouse inventory list with filters
Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');

// Warehouses
Route::get('warehouses',                              [WarehouseController::class, 'index'])->name('warehouses.index');
Route::get('warehouses/{warehouse}',                  [WarehouseController::class, 'show'])->name('warehouses.show');
Route::get('warehouses/{warehouse}/inventory',        WarehouseInventoryController::class)->name('warehouses.inventory');

// Inventory items
Route::get('inventory-items',                         [InventoryItemController::class, 'index'])->name('inventory-items.index');
Route::get('inventory-items/{inventory_item}',        [InventoryItemController::class, 'show'])->name('inventory-items.show');

// Stocks
Route::get('stocks',                                  [StockController::class, 'index'])->name('stocks.index');
Route::get('stocks/{stock}',                          [StockController::class, 'show'])->name('stocks.show');

// Stock transfers
Route::get('stock-transfers',                         [StockTransferController::class, 'index'])->name('stock-transfers.index');
Route::get('stock-transfers/{stock_transfer}',        [StockTransferController::class, 'show'])->name('stock-transfers.show');

// =========================================================================
// Authenticated routes  (Bearer token required)
// =========================================================================
Route::middleware('auth:sanctum')->group(function () {

    // Auth
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me',      [AuthController::class, 'me'])->name('me');
    });

    // Warehouses — write operations
    Route::post('warehouses',              [WarehouseController::class, 'store'])->name('warehouses.store');
    Route::put('warehouses/{warehouse}',   [WarehouseController::class, 'update'])->name('warehouses.update');
    Route::patch('warehouses/{warehouse}', [WarehouseController::class, 'update']);
    Route::delete('warehouses/{warehouse}',[WarehouseController::class, 'destroy'])->name('warehouses.destroy');

    // Inventory items — write operations
    Route::post('inventory-items',                       [InventoryItemController::class, 'store'])->name('inventory-items.store');
    Route::put('inventory-items/{inventory_item}',       [InventoryItemController::class, 'update'])->name('inventory-items.update');
    Route::patch('inventory-items/{inventory_item}',     [InventoryItemController::class, 'update']);
    Route::delete('inventory-items/{inventory_item}',    [InventoryItemController::class, 'destroy'])->name('inventory-items.destroy');

    // Stocks — write operations
    Route::post('stocks',               [StockController::class, 'store'])->name('stocks.store');
    Route::put('stocks/{stock}',        [StockController::class, 'update'])->name('stocks.update');
    Route::patch('stocks/{stock}',      [StockController::class, 'update']);
    Route::delete('stocks/{stock}',     [StockController::class, 'destroy'])->name('stocks.destroy');

    // Stock transfers — only creation (index/show are public)
    Route::post('stock-transfers',      [StockTransferController::class, 'store'])->name('stock-transfers.store');
});
