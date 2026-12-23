<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransportAdminController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AdminProfileController;
use App\Http\Controllers\DatDichVuController;
use App\Http\Controllers\QuanLyUuDaiController;
use App\Http\Controllers\QuanLyNhanVienController;
use App\Http\Controllers\KhachHangController;
use App\Http\Controllers\NhaCungCapController;
use App\Http\Controllers\QuanLyThanhToanController;
use App\Http\Controllers\QuanLyDanhGiaController;
use App\Http\Controllers\VeController;

Route::middleware(\App\Http\Middleware\AdminAccess::class)
    ->prefix('admin/ho-so-bao-mat')->name('admin.profile.')->group(function () {
        Route::get('/', [AdminProfileController::class, 'index'])->name('index');
        Route::post('/', [AdminProfileController::class, 'update'])->middleware('throttle:6,1')->name('update');
    });

Route::prefix('admin')->name('admin.')->middleware(\App\Http\Middleware\AdminAccess::class)->group(function () {
    Route::get('quan-ly-nhan-vien', [QuanLyNhanVienController::class, 'index'])->name('staff.index');
    Route::post('quan-ly-nhan-vien', [QuanLyNhanVienController::class, 'update'])->name('staff.update');
    Route::get('quan-ly-uu-dai', [QuanLyUuDaiController::class, 'index'])->name('offers.index');
    Route::post('quan-ly-uu-dai/{id?}', [QuanLyUuDaiController::class, 'save'])->whereNumber('id')->name('offers.save');
    Route::get('quan-ly-dat-dich-vu', [DatDichVuController::class, 'index'])->name('orders.index');
    Route::post('quan-ly-dat-dich-vu/{id}', [DatDichVuController::class, 'update'])->whereNumber('id')->name('orders.update');
    Route::get('ve', [VeController::class, 'index'])->name('ve.index');
    Route::get('ve/soat-ve', [VeController::class, 'scanner'])->name('ve.scanner');
    Route::post('ve/soat-ve', [VeController::class, 'check'])->name('ve.check');
    Route::get('ve/export', [VeController::class, 'export'])->name('ve.export');
    Route::post('ve/{id}/phat-hanh', [VeController::class, 'issue'])->whereNumber('id')->name('ve.issue');
    Route::post('ve/{id}/huy', [VeController::class, 'cancel'])->whereNumber('id')->name('ve.cancel');
    Route::post('ve/{id}/gui-email', [VeController::class, 'send'])->whereNumber('id')->name('ve.send');
    Route::get('quan-ly-danh-gia', [QuanLyDanhGiaController::class, 'index'])->name('reviews.index');
    Route::post('quan-ly-danh-gia', [QuanLyDanhGiaController::class, 'update'])->name('reviews.update');
    Route::get('quan-ly-thanh-toan', [QuanLyThanhToanController::class, 'index'])->name('payments.index');
    Route::post('quan-ly-thanh-toan', [QuanLyThanhToanController::class, 'update'])->name('payments.update');
    Route::get('khach-hang/export', [KhachHangController::class, 'export'])->name('khach-hang.export');
    Route::resource('khach-hang', KhachHangController::class)->only(['index', 'update', 'destroy']);
    Route::get('nha-cung-cap/export', [NhaCungCapController::class, 'export'])->name('nha-cung-cap.export');
    Route::resource('nha-cung-cap', NhaCungCapController::class)->only(['index', 'store', 'update', 'destroy']);
});

Route::get('/dashboard', DashboardController::class)->middleware(\App\Http\Middleware\AdminAccess::class)->name('dashboard');
Route::redirect('/admin', '/dashboard')->name('admin.index');
Route::get('/quan-ly-tuyen', [TransportAdminController::class, 'routePage'])->middleware(\App\Http\Middleware\AdminAccess::class)->name('transport-routes.index');
Route::get('/quan-ly-chuyen', [TransportAdminController::class, 'tripPage'])->middleware(\App\Http\Middleware\AdminAccess::class)->name('transport-trips.index');

Route::post('/quan-ly-tuyen/luu', [TransportAdminController::class, 'saveRoutes'])->middleware(\App\Http\Middleware\AdminAccess::class)->name('transport-routes.save');

Route::post('/quan-ly-chuyen/luu', [TransportAdminController::class, 'saveTrips'])->middleware(\App\Http\Middleware\AdminAccess::class)->name('transport-trips.save');

// Nhập danh sách từ Excel/CSV. Tên route bắt đầu bằng tên module nên AdminAccess kiểm tra đúng quyền từng trang.
foreach ([
    ['quan-ly-tuyen', 'transport-routes', \App\Imports\RouteImport::class],
    ['quan-ly-chuyen', 'transport-trips', \App\Imports\TripImport::class],
    ['admin/nha-cung-cap', 'admin.nha-cung-cap', \App\Imports\SupplierImport::class],
    ['admin/khach-hang', 'admin.khach-hang', \App\Imports\CustomerImport::class],
    ['admin/quan-ly-uu-dai', 'admin.offers', \App\Imports\OfferImport::class],
    ['admin/quan-ly-nhan-vien', 'admin.staff', \App\Imports\StaffImport::class],
] as [$path, $name, $importer]) {
    Route::middleware(\App\Http\Middleware\AdminAccess::class)->group(function () use ($path, $name, $importer) {
        Route::get("/$path/nhap/file-mau", [\App\Http\Controllers\ImportController::class, 'template'])->defaults('importer', $importer)->name("$name.import.template");
        Route::post("/$path/nhap", [\App\Http\Controllers\ImportController::class, 'store'])->defaults('importer', $importer)->name("$name.import.store");
    });
}
