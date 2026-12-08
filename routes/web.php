<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/productos', [StoreController::class, 'index'])->name('store');
Route::get('/productos/{product}', [StoreController::class, 'show'])->name('products.show');

Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/register', [AuthController::class, 'register'])->name('register');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// El carrito funciona sin sesión; para pedir sí hay que iniciarla.
Route::middleware('can:customer')->controller(CartController::class)->prefix('carrito')->name('cart.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/{product}', 'store')->name('store');
    Route::patch('/{product}', 'update')->name('update');
    Route::delete('/{product}', 'destroy')->name('destroy');
});

Route::middleware('auth')->group(function () {
    Route::middleware('can:customer')->group(function () {
        Route::get('/checkout', [OrderController::class, 'create'])->name('checkout');
        Route::post('/pedidos', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/mis-pedidos', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/mis-pedidos/{order}', [OrderController::class, 'show'])->name('orders.show')->can('view', 'order');
        Route::post('/mis-pedidos/{order}/pagar', [PaymentController::class, 'pay'])->name('orders.pay')->can('view', 'order');
        Route::post('/mis-pedidos/{order}/verificar-pago', [PaymentController::class, 'verify'])->name('orders.verify-payment')->can('view', 'order');
        Route::get('/pagos/retorno', [PaymentController::class, 'callback'])->name('payments.return');
    });

    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/perfil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// Panel: cada rol entra solo a sus módulos (ver los gates en AppServiceProvider).
Route::middleware('can:staff')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('index');
    Route::get('/reporte.pdf', [Admin\DashboardController::class, 'pdf'])->name('report');
    Route::get('/reporte.xlsx', [Admin\DashboardController::class, 'excel'])->name('report.excel');

    Route::controller(Admin\ProductController::class)->prefix('productos')->name('products.')->group(function () {
        Route::middleware('can:manage-stock')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/exportar/{format}', 'export')->whereIn('format', ['xlsx', 'pdf'])->name('export');
            Route::patch('/{product}/stock', 'updateStock')->name('stock');
        });
        Route::middleware('can:admin')->group(function () {
            Route::post('/', 'store')->name('store');
            Route::put('/{product}', 'update')->name('update');
            Route::delete('/{product}', 'destroy')->name('destroy');
            Route::patch('/{product}/reactivar', 'restore')->name('restore');
        });
    });

    Route::middleware('can:admin')->controller(Admin\CategoryController::class)->prefix('categorias')->name('categories.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::delete('/{category}', 'destroy')->name('destroy');
    });

    Route::middleware('can:manage-orders')->controller(Admin\OrderController::class)->prefix('pedidos')->name('orders.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/exportar/{format}', 'export')->whereIn('format', ['xlsx', 'pdf'])->name('export');
        Route::get('/{order}', 'show')->name('show');
        Route::patch('/{order}', 'update')->name('update');
    });

    Route::middleware('can:admin')->controller(Admin\UserController::class)->prefix('usuarios')->name('users.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::patch('/{user}', 'update')->name('update');
        Route::delete('/{user}', 'destroy')->name('destroy');
    });
});
