<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InboundController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\OutboundController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StockTransferAdjustController;
use Illuminate\Support\Facades\Route;

// ส่วนล็อกอิน: ต้องเข้าได้โดยไม่ต้องล็อกอิน (อยู่นอกกลุ่ม auth)
Route::get('/login', [LoginController::class, 'showEmailForm'])->name('login');
Route::post('/login', [LoginController::class, 'sendCode'])
    ->middleware('throttle:login-send')
    ->name('login.send');
Route::get('/login/code', [LoginController::class, 'showCodeForm'])->name('login.code');
Route::post('/login/code', [LoginController::class, 'verifyCode'])
    ->middleware('throttle:login-verify')
    ->name('login.verify');

// ทุกหน้าที่เหลือต้องล็อกอินและต้องยังเปิดใช้งานบัญชีอยู่
Route::middleware(['auth', 'active.user'])->group(function () {

    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/inbound', [InboundController::class, 'create'])->name('inbound.create');
    Route::post('/inbound', [InboundController::class, 'store'])->name('inbound.store');

    Route::get('/outbound', [OutboundController::class, 'create'])->name('outbound.create');
    Route::post('/outbound', [OutboundController::class, 'store'])->name('outbound.store');

    Route::get('/transfer-adjust', [StockTransferAdjustController::class, 'index'])->name('stock.transfer-adjust');
    Route::post('/transfer', [StockTransferAdjustController::class, 'transfer'])->name('stock.transfer');
    Route::post('/adjust', [StockTransferAdjustController::class, 'adjust'])->name('stock.adjust');

    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');

    Route::get('/movements', [StockMovementController::class, 'index'])->name('movements.index');
    Route::get('/movements/export', [StockMovementController::class, 'exportCsv'])->name('movements.export');
    Route::get('/movements/documents/{documentNo}', [StockMovementController::class, 'document'])
        ->where('documentNo', '[A-Za-z0-9\-_]+')
        ->name('movements.document');

    Route::get('/labels', [LabelController::class, 'index'])->name('labels.index');

    Route::prefix('master')->name('master.')->group(function () {
        Route::get('/', [MasterDataController::class, 'index'])->name('index');

        Route::post('/categories', [MasterDataController::class, 'storeCategory'])->name('categories.store');
        Route::patch('/categories/{category}/toggle', [MasterDataController::class, 'toggleCategory'])->name('categories.toggle');

        Route::post('/warehouses', [MasterDataController::class, 'storeWarehouse'])->name('warehouses.store');
        Route::patch('/warehouses/{warehouse}/toggle', [MasterDataController::class, 'toggleWarehouse'])->name('warehouses.toggle');

        Route::post('/locations', [MasterDataController::class, 'storeLocation'])->name('locations.store');
        Route::patch('/locations/{location}/toggle', [MasterDataController::class, 'toggleLocation'])->name('locations.toggle');

        Route::post('/products', [MasterDataController::class, 'storeProduct'])->name('products.store');
        Route::patch('/products/{product}/toggle', [MasterDataController::class, 'toggleProduct'])->name('products.toggle');
    });

    // จัดการผู้ใช้งานและกลับยอดสต็อก: เฉพาะผู้ดูแลระบบที่ผ่าน Gate manage-users
    Route::middleware('can:manage-users')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');

            Route::post('/movements/{movement}/reverse', [StockMovementController::class, 'reverse'])
                ->name('movements.reverse');
        });

});