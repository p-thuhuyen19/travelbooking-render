<?php

use App\Http\Controllers\PhanQuyenController;
use App\Http\Middleware\TravelPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.permissions.')
    ->group(function () {

        Route::redirect('phan-quyen/dang-nhap', '/dang-nhap')->name('login');

        Route::post(
            'phan-quyen/dang-xuat',
            function (Request $request) {

                Auth::guard('travel')->logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route('login');

            }
        )->name('logout');

        Route::get(
            'quan-ly-phan-quyen',
            [PhanQuyenController::class, 'index']
        )->middleware(
            TravelPermission::class . ':permissions,view'
        )->name('index');

        Route::post(
            'quan-ly-phan-quyen',
            [PhanQuyenController::class, 'update']
        )->middleware([
            TravelPermission::class . ':permissions,edit',
            'throttle:30,1'
        ])->name('update');

        Route::post(
            'quan-ly-phan-quyen/nhan-vien',
            [PhanQuyenController::class, 'assign']
        )->middleware([
            TravelPermission::class . ':permissions,edit',
            'throttle:30,1'
        ])->name('assign');

    });
