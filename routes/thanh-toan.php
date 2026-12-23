<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DienThongTinController;
use App\Http\Controllers\BookingPaymentController;

Route::get('/dien-thong-tin/{phuongTien}', [DienThongTinController::class, 'index'])
    ->whereIn('phuongTien', ['xe-khach', 'tau-hoa', 'may-bay'])->name('dien-thong-tin.index');
Route::post('/dien-thong-tin/{phuongTien}', [DienThongTinController::class, 'store'])
    ->whereIn('phuongTien', ['xe-khach', 'tau-hoa', 'may-bay'])->name('dien-thong-tin.store');

// ========================================
// THANH TOÁN VÀ KẾT QUẢ ĐẶT VÉ DEMO
// ========================================
Route::prefix('thanh-toan')
    ->name('thanh-toan.')
    ->group(function () {

        Route::get('/tra-cuu', [BookingPaymentController::class, 'traCuu'])->name('tra-cuu');
        Route::get('/don/{maDatCho}', [BookingPaymentController::class, 'chiTiet'])->where('maDatCho', '[A-Za-z0-9]+')->name('don');
        Route::post('/thu-lai/{maDatCho}', [BookingPaymentController::class, 'thuLai'])->where('maDatCho', '[A-Za-z0-9]+')->name('thu-lai')->block(10, 10);

        Route::get(
            '/ket-qua/{maDatCho}',
            [BookingPaymentController::class, 'ketQua']
        )
            ->where('maDatCho', '[A-Za-z0-9]+')
            ->name('ket-qua');

        Route::get(
            '/{dichVu}',
            [BookingPaymentController::class, 'index']
        )
            ->whereIn('dichVu', [
                'may-bay',
                'xe-khach',
                'tau-hoa',
            ])
            ->name('index');

        Route::post(
            '/{dichVu}',
            [BookingPaymentController::class, 'xuLyThanhToan']
        )
            ->whereIn('dichVu', [
                'may-bay',
                'xe-khach',
                'tau-hoa',
            ])
            ->name('xu-ly')->block(10, 10);

    });
