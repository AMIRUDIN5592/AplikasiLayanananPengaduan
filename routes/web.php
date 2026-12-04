<?php

use App\Modules\Complaints\Presentation\AdminActionsController;
use App\Modules\Complaints\Presentation\ComplaintController;
use App\Modules\Complaints\Presentation\OfficerActionsController;
use App\Modules\Districts\Presentation\DistrictController;
use App\Modules\Identity\Presentation\AuthController;
use App\Modules\Identity\Presentation\OfficerManagementController;
use App\Modules\Identity\Presentation\UserManagementController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (Request $request) => to_route($request->user()?->role->home() ?? 'login'));

Route::middleware('guest')->group(function () {
    Route::view('masuk', 'auth.login')->name('login');
    Route::post('masuk', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::get('daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('daftar', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::view('akun', 'identity.account')->name('account');
    Route::post('keluar', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:customer')->prefix('pelanggan/pengaduan')->name('customer.complaints.')->group(function () {
        Route::get('/', [ComplaintController::class, 'customerIndex'])->name('index');
        Route::get('data', [ComplaintController::class, 'customerData'])->name('data');
        Route::view('buat', 'complaints.customer-create')->name('create');
        Route::get('{reference}', [ComplaintController::class, 'customerShow'])->whereUlid('reference')->name('show');
    });

    Route::middleware('role:admin,super_admin')->prefix('admin/pengaduan')->name('admin.complaints.')->group(function () {
        Route::get('/', [ComplaintController::class, 'adminIndex'])->name('index');
        Route::get('data', [ComplaintController::class, 'adminData'])->name('data');
        Route::get('{reference}/progress', [ComplaintController::class, 'adminProgress'])->whereUlid('reference')->name('progress');
        Route::get('{reference}', [ComplaintController::class, 'adminShow'])->whereUlid('reference')->name('show');
        Route::post('{complaint:reference}/{action}', AdminActionsController::class)
            ->whereUlid('complaint')->whereIn('action', ['verifikasi', 'tugaskan', 'mulai', 'periksa', 'selesaikan'])->name('action');
    });

    Route::middleware('role:admin,super_admin')->prefix('admin/kecamatan')->name('admin.districts.')->group(function () {
        Route::get('/', [DistrictController::class, 'index'])->name('index');
        Route::get('data', [DistrictController::class, 'data'])->name('data');
        Route::get('buat', [DistrictController::class, 'create'])->name('create');
        Route::post('/', [DistrictController::class, 'store'])->name('store');
        Route::get('{district}/ubah', [DistrictController::class, 'edit'])->whereNumber('district')->name('edit');
        Route::put('{district}', [DistrictController::class, 'update'])->whereNumber('district')->name('update');
        Route::post('{district}/status', [DistrictController::class, 'toggleStatus'])->whereNumber('district')->name('toggle-status');
    });

    Route::middleware('role:admin,super_admin')->prefix('admin/petugas')->name('admin.officers.')->group(function () {
        Route::get('/', [OfficerManagementController::class, 'index'])->name('index');
        Route::get('data', [OfficerManagementController::class, 'data'])->name('data');
        Route::get('buat', [OfficerManagementController::class, 'create'])->name('create');
        Route::post('/', [OfficerManagementController::class, 'store'])->name('store');
        Route::get('{user}/ubah', [OfficerManagementController::class, 'edit'])->whereNumber('user')->name('edit');
        Route::put('{user}', [OfficerManagementController::class, 'update'])->whereNumber('user')->name('update');
        Route::post('{user}/status', [OfficerManagementController::class, 'toggleStatus'])->whereNumber('user')->name('toggle-status');
    });

    Route::middleware('role:super_admin')->prefix('superadmin/pengguna')->name('superadmin.users.')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::get('data', [UserManagementController::class, 'data'])->name('data');
        Route::get('buat', [UserManagementController::class, 'create'])->name('create');
        Route::post('/', [UserManagementController::class, 'store'])->name('store');
        Route::get('{user}/ubah', [UserManagementController::class, 'edit'])->whereNumber('user')->name('edit');
        Route::put('{user}', [UserManagementController::class, 'update'])->whereNumber('user')->name('update');
        Route::post('{user}/status', [UserManagementController::class, 'toggleStatus'])->whereNumber('user')->name('toggle-status');
    });

    Route::middleware('role:field_officer')->prefix('petugas/tugas')->name('officer.tasks.')->group(function () {
        Route::get('/', [ComplaintController::class, 'officerIndex'])->name('index');
        Route::get('data', [ComplaintController::class, 'officerData'])->name('data');
        Route::get('{reference}', [ComplaintController::class, 'officerShow'])->whereUlid('reference')->name('show');
        Route::post('{complaint:reference}/{action}', OfficerActionsController::class)
            ->whereUlid('complaint')->whereIn('action', ['mulai', 'selesaikan'])->name('action');
    });
});
