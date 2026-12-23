<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChonGheController;
Route::get('/chon-ghe/{phuongTien}', [ChonGheController::class, 'index'])->whereIn('phuongTien', ['xe-khach','tau-hoa','may-bay'])->name('chon-ghe.index');
Route::post('/chon-ghe/giu-ghe', [\App\Http\Controllers\DatabaseBookingController::class, 'hold'])->middleware('throttle:120,1')->name('chon-ghe.giu');
Route::post('/chon-ghe/{phuongTien}', [ChonGheController::class, 'tiepTuc'])->whereIn('phuongTien', ['xe-khach','tau-hoa','may-bay'])->name('chon-ghe.tiep-tuc');
