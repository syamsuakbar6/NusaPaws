<?php

use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GroomingBookingController as AdminGroomingBookingController;
use App\Http\Controllers\Admin\GroomingServiceController as AdminGroomingServiceController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Auth\AccountRecoveryController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\GroomingBookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/produk', [CatalogController::class, 'products'])->name('catalog.products');
Route::get('/grooming', [CatalogController::class, 'grooming'])->name('catalog.grooming');
Route::post('/midtrans/notification', [MidtransController::class, 'webhook'])->name('midtrans.webhook');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');

    Route::get('/forgot-email', [AccountRecoveryController::class, 'create'])->name('password.forgot-email');
    Route::post('/forgot-email', [AccountRecoveryController::class, 'store'])->name('password.forgot-email.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/akun', [AccountSettingsController::class, 'edit'])->name('account.settings');
    Route::put('/akun/profil', [AccountSettingsController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('/akun/password', [AccountSettingsController::class, 'updatePassword'])->name('account.password.update');
    Route::put('/akun/email', [AccountSettingsController::class, 'updateEmail'])->name('account.email.update');

    Route::get('/hewan', [PetController::class, 'index'])->name('pets.index');
    Route::post('/hewan', [PetController::class, 'store'])->name('pets.store');
    Route::delete('/hewan/{pet}', [PetController::class, 'destroy'])->name('pets.destroy');

    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang/{product}', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/keranjang/{product}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/{product}', [CartController::class, 'remove'])->name('cart.remove');

    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/pesanan', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order}/terima', [OrderController::class, 'confirmReceipt'])->name('orders.confirm-receipt');
    Route::post('/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/booking-grooming', [GroomingBookingController::class, 'index'])->name('grooming.bookings.index');
    Route::post('/booking-grooming', [GroomingBookingController::class, 'store'])->name('grooming.bookings.store');
    Route::get('/booking-grooming/{booking}', [GroomingBookingController::class, 'show'])->name('grooming.bookings.show');

    Route::post('/pembayaran/{payment}/bukti', [PaymentController::class, 'uploadProof'])->name('payments.proof.upload');
    Route::get('/pembayaran/{payment}/bukti', [PaymentController::class, 'showProof'])->name('payments.proof.show');
    Route::post('/pembayaran/{payment}/midtrans/token', [MidtransController::class, 'token'])->name('payments.midtrans.token');
    Route::post('/pembayaran/{payment}/midtrans/sync', [MidtransController::class, 'sync'])->name('payments.midtrans.sync');

    Route::get('/pesanan/{order}/struk', [ReceiptController::class, 'order'])->name('receipts.order');
    Route::get('/booking-grooming/{booking}/struk', [ReceiptController::class, 'grooming'])->name('receipts.grooming');

    Route::post('/ulasan/item/{orderItem}', [ReviewController::class, 'storeOrderItem'])->name('reviews.order-item.store');
    Route::post('/ulasan/grooming/{booking}', [ReviewController::class, 'storeGroomingBooking'])->name('reviews.grooming.store');

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::post('/notifications/read-all', [AdminNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
        Route::post('/notifications/{notificationId}/read', [AdminNotificationController::class, 'markAsRead'])->name('notifications.read');

        Route::resource('products', AdminProductController::class)->except(['show']);
        Route::resource('grooming-services', AdminGroomingServiceController::class)->except(['show']);

        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/ship', [AdminOrderController::class, 'ship'])->name('orders.ship');
        Route::post('/orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->name('orders.cancel');

        Route::get('/grooming-bookings', [AdminGroomingBookingController::class, 'index'])->name('grooming-bookings.index');
        Route::patch('/grooming-bookings/{booking}/status', [AdminGroomingBookingController::class, 'updateStatus'])->name('grooming-bookings.status');

        Route::get('/payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::post('/payments/{payment}/approve', [AdminPaymentController::class, 'approve'])->name('payments.approve');
        Route::post('/payments/{payment}/reject', [AdminPaymentController::class, 'reject'])->name('payments.reject');
    });
});
