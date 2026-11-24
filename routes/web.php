<?php

use App\Modules\Complaints\Presentation\AdminActionsController;
use App\Modules\Complaints\Presentation\ComplaintController;
use App\Modules\Identity\Presentation\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (Request $request) => to_route($request->user()?->role->home() ?? 'login'));

Route::middleware('guest')->group(function () {
    Route::view('masuk', 'auth.login')->name('login');
    Route::post('masuk', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::view('daftar', 'auth.register')->name('register');
    Route::post('daftar', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::view('akun', 'identity.account')->name('account');
    Route::post('keluar', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:customer')->prefix('pelanggan/pengaduan')->name('customer.complaints.')->group(function () {
        Route::get('/', [ComplaintController::class, 'customerIndex'])->name('index');
        Route::view('buat', 'complaints.customer-create')->name('create');
        Route::get('{reference}', [ComplaintController::class, 'customerShow'])->whereUlid('reference')->name('show');
    });

    Route::middleware('role:admin')->prefix('admin/pengaduan')->name('admin.complaints.')->group(function () {
        Route::get('/', [ComplaintController::class, 'adminIndex'])->name('index');
        Route::get('{reference}', [ComplaintController::class, 'adminShow'])->whereUlid('reference')->name('show');
        Route::post('{complaint:reference}/{action}', AdminActionsController::class)
            ->whereUlid('complaint')->whereIn('action', ['verifikasi', 'tugaskan', 'mulai', 'periksa', 'selesaikan'])->name('action');
    });

    Route::middleware('role:field_officer')->prefix('petugas/tugas')->name('officer.tasks.')->group(function () {
        Route::get('/', [ComplaintController::class, 'officerIndex'])->name('index');
        Route::get('{reference}', [ComplaintController::class, 'officerShow'])->whereUlid('reference')->name('show');
    });
});
