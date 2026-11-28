<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MenuQrController;
use App\Http\Controllers\BeanBatchController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\CoffeeYieldController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/lang/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['ar', 'en'], true), 404);
    session(['locale' => $locale]);

    return back();
})->name('lang');

// Public: customers open this on their phones.
Route::get('/menu', [MenuController::class, 'index'])->name('menu');

Route::middleware('guest')->group(function () {
    Route::get('/setup', [AuthController::class, 'showSetup'])->name('setup');
    Route::post('/setup', [AuthController::class, 'setup'])->middleware('throttle:5,1');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [PosController::class, 'home'])->name('home');
    Route::get('/pos', [PosController::class, 'index'])->name('pos');
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/receipt', [InvoiceController::class, 'receipt'])->name('invoices.receipt');

    Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
    Route::post('/shifts/open', [ShiftController::class, 'open'])->name('shifts.open');
    Route::post('/shifts/close', [ShiftController::class, 'close'])->name('shifts.close');

    Route::middleware('admin')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports');
        Route::get('/bean-bags', [BeanBatchController::class, 'index'])->name('batches.index');
        Route::post('/bean-bags', [BeanBatchController::class, 'store'])->name('batches.store');
        Route::post('/bean-bags/{batch}/close', [BeanBatchController::class, 'close'])->name('batches.close');
        Route::get('/menu-qr', [MenuQrController::class, 'edit'])->name('qr');
        Route::put('/menu-qr', [MenuQrController::class, 'update'])->name('qr.update');
        Route::get('/ingredient-ledger', [ReportController::class, 'ingredients'])->name('ledger');
        Route::get('/coffee-yield', [CoffeeYieldController::class, 'index'])->name('yield');

        Route::resource('ingredients', IngredientController::class)->except(['show']);
        Route::post('/ingredients/{ingredient}/adjust', [IngredientController::class, 'adjust'])->name('ingredients.adjust');

        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);

        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void');
        Route::get('/reports/export', [InvoiceController::class, 'export'])->name('invoices.export');

        Route::resource('products', ProductController::class)->except(['show']);
        Route::post('/categories', [ProductController::class, 'storeCategory'])->name('categories.store');
        Route::get('/inventory', [ProductController::class, 'inventory'])->name('inventory');
        Route::post('/inventory/{product}', [ProductController::class, 'adjust'])->name('inventory.adjust');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

        Route::get('/settings', [SettingController::class, 'edit'])->name('settings');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
