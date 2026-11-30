<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerAccountController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\OnlineOrderController;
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

// Customer accounts, kept apart from staff accounts.
Route::get('/account', [CustomerAccountController::class, 'show'])->name('account');
Route::post('/account/register', [CustomerAccountController::class, 'register'])->middleware('throttle:10,1,customer-register')->name('account.register');
Route::post('/account/login', [CustomerAccountController::class, 'login'])->middleware('throttle:10,1,customer-login')->name('account.login');
Route::post('/account/logout', [CustomerAccountController::class, 'logout'])->name('account.logout');

// The delivery person's secret link.
Route::get('/driver/{token}', [DriverController::class, 'show'])->whereUuid('token')->name('driver.show');
Route::post('/driver/{token}/location', [DriverController::class, 'location'])->whereUuid('token')->middleware('throttle:600,1,driver')->name('driver.location');
Route::post('/driver/{token}/delivered', [DriverController::class, 'delivered'])->whereUuid('token')->name('driver.delivered');

// Public ordering. Each limit has its own counter so tracking never blocks ordering or logging in.
Route::post('/order', [CustomerOrderController::class, 'store'])->middleware('throttle:8,1,order')->name('order.store');
Route::get('/order/{tracking}', [CustomerOrderController::class, 'track'])->whereUuid('tracking')->name('order.track');
Route::get('/order/{tracking}/status', [CustomerOrderController::class, 'status'])->whereUuid('tracking')->middleware('throttle:600,1,track')->name('order.status');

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

    Route::get('/online-orders', [OnlineOrderController::class, 'index'])->name('online.index');
    Route::get('/online-orders/feed', [OnlineOrderController::class, 'feed'])->name('online.feed');
    Route::post('/online-orders/{order}/accept', [OnlineOrderController::class, 'accept'])->name('online.accept');
    Route::post('/online-orders/{order}/advance', [OnlineOrderController::class, 'advance'])->name('online.advance');
    Route::post('/online-orders/{order}/reject', [OnlineOrderController::class, 'reject'])->name('online.reject');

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

        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::put('/customers/{customer}/password', [CustomerController::class, 'password'])->name('customers.password');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');

        Route::get('/settings', [SettingController::class, 'edit'])->name('settings');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
