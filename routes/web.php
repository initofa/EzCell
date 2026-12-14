<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Customer;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\Teknisi;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------- Publik (Layar 1 & 2)
Route::get('/', [LandingController::class, 'index'])->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/daftar', [RegisterController::class, 'createCustomer'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'storeCustomer'])->name('register.store');
    Route::get('/daftar-mitra', [RegisterController::class, 'createTechnician'])->name('register.technician');
    Route::post('/daftar-mitra', [RegisterController::class, 'storeTechnician'])->name('register.technician.store');

    // Google OAuth: khusus Customer (K8)
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
    Route::get('/auth/google/persetujuan', [GoogleController::class, 'consent'])->name('google.consent');
    Route::post('/auth/google/persetujuan', [GoogleController::class, 'complete'])->name('google.complete');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');

    // Berkas privat & dokumen order (semua lewat Policy)
    Route::get('/berkas/order/{order}/{kind}', [FileController::class, 'orderPhoto'])->name('files.order');
    Route::get('/berkas/dokumen/{document}', [FileController::class, 'technicianDocument'])->name('files.document');
    Route::get('/order/{order}/e-receipt', [ReceiptController::class, 'receipt'])->name('receipts.show');
    Route::get('/order/{order}/garansi', [ReceiptController::class, 'warranty'])->name('warranty.show');
});

// ---------------------------------------------------------------- Customer (Layar 3, 4, 7, 8)
Route::middleware(['auth', 'role:customer'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/', [Customer\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/pesanan/baru', [Customer\OrderController::class, 'create'])->name('orders.create');
    Route::post('/pesanan', [Customer\OrderController::class, 'store'])->name('orders.store');
    Route::get('/pesanan/{order}', [Customer\OrderController::class, 'show'])->name('orders.show');
    Route::get('/pesanan/{order}/radar', [Customer\OrderController::class, 'radar'])->name('orders.radar');
    Route::post('/pesanan/{order}/teknisi', [Customer\OrderController::class, 'selectTechnician'])->name('orders.select-technician');
    Route::post('/pesanan/{order}/batal', [Customer\OrderController::class, 'cancel'])->name('orders.cancel');

    Route::post('/pesanan/{order}/estimasi/setujui', [Customer\EstimationController::class, 'approve'])->name('estimation.approve');
    Route::post('/pesanan/{order}/estimasi/tolak', [Customer\EstimationController::class, 'reject'])->name('estimation.reject');

    Route::post('/pesanan/{order}/bayar', [Customer\PaymentController::class, 'store'])->name('payment.store');
    Route::post('/pesanan/{order}/bayar/sinkron', [Customer\PaymentController::class, 'sync'])->name('payment.sync');

    Route::post('/pesanan/{order}/ulasan', [Customer\ReviewController::class, 'store'])->name('review.store');
    Route::post('/pesanan/{order}/komplain', [Customer\ComplaintController::class, 'store'])->name('complaints.store');

    Route::get('/profil', [Customer\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [Customer\ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profil', [Customer\ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ---------------------------------------------------------------- Teknisi (Layar 5 & 6)
Route::middleware(['auth', 'role:teknisi'])->prefix('teknisi')->name('teknisi.')->group(function () {
    Route::get('/', [Teknisi\DashboardController::class, 'index'])->name('dashboard');
    Route::post('/online', [Teknisi\DashboardController::class, 'toggleOnline'])->name('online');

    Route::get('/pesanan/{order}', [Teknisi\OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order}/terima', [Teknisi\OrderController::class, 'accept'])->name('orders.accept');
    Route::post('/pesanan/{order}/tolak', [Teknisi\OrderController::class, 'reject'])->name('orders.reject');
    Route::post('/pesanan/{order}/perangkat-diterima', [Teknisi\OrderController::class, 'receive'])->name('orders.receive');
    Route::post('/pesanan/{order}/perangkat-dikembalikan', [Teknisi\OrderController::class, 'returned'])->name('orders.returned');
    Route::post('/pesanan/{order}/diagnosis', [Teknisi\DiagnosisController::class, 'store'])->name('diagnosis.store');
    Route::post('/pesanan/{order}/qc', [Teknisi\ProgressController::class, 'store'])->name('progress.store');

    Route::get('/pendapatan', [Teknisi\EarningController::class, 'index'])->name('earnings');
    Route::get('/profil', [Teknisi\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [Teknisi\ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profil', [Teknisi\ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ---------------------------------------------------------------- Admin (Layar 8)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/teknisi', [Admin\TechnicianController::class, 'index'])->name('technicians.index');
    Route::get('/teknisi/{technician}', [Admin\TechnicianController::class, 'show'])->name('technicians.show');
    Route::post('/teknisi/{technician}/setujui', [Admin\TechnicianController::class, 'approve'])->name('technicians.approve')->middleware('permission:verifikasi-teknisi');
    Route::post('/teknisi/{technician}/tolak', [Admin\TechnicianController::class, 'reject'])->name('technicians.reject')->middleware('permission:verifikasi-teknisi');

    Route::get('/master', [Admin\MasterController::class, 'index'])->name('master.index');
    Route::post('/master', [Admin\MasterController::class, 'store'])->name('master.store');
    Route::put('/master/{category}', [Admin\MasterController::class, 'update'])->name('master.update');
    Route::delete('/master/{category}', [Admin\MasterController::class, 'destroy'])->name('master.destroy');

    Route::get('/pesanan', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/keuangan', [Admin\FinanceController::class, 'index'])->name('finance.index');
    Route::get('/komplain', [Admin\ComplaintController::class, 'index'])->name('complaints.index');
    Route::put('/komplain/{complaint}', [Admin\ComplaintController::class, 'update'])->name('complaints.update');
    Route::get('/pengguna', [Admin\UserController::class, 'index'])->name('users.index');
    Route::delete('/pengguna/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
});
