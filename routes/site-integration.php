<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;

Route::middleware('auth')->group(function(){
    Route::get('/ho-so-bao-mat',[ProfileController::class,'index'])->name('profile.index');
    Route::post('/ho-so-bao-mat',[ProfileController::class,'update'])->name('profile.update');
    Route::post('/ho-so-bao-mat/mat-khau',[ProfileController::class,'password'])->middleware('throttle:travel-auth')->name('profile.password');
    Route::redirect('/cai-dat','/ho-so-bao-mat');
});
Route::view('/dieu-khoan-su-dung','pages.terms')->name('terms');
Route::view('/chinh-sach-bao-mat','pages.privacy')->name('privacy');

// Old passenger URLs lead into the single connected booking flow.
foreach(['may-bay'=>'flight','xe-khach'=>'bus','tau-hoa'=>'train'] as $type=>$prefix){
    Route::get('/thong-tin-hanh-khach-'.$type,function(\Illuminate\Http\Request $request)use($type){
        $flow=$request->session()->get('database_booking');
        return $flow&&$flow['type']===$type&&!empty($flow['selected'])
            ? redirect()->route('dien-thong-tin.index',['phuongTien'=>$type,'flow'=>$flow['key']])
            : redirect()->route('tim-chuyen',$type)->with('status','Vui lòng chọn chuyến và ghế trước khi nhập thông tin hành khách.');
    })->name($prefix.'.passenger.index');
    Route::post('/thong-tin-hanh-khach-'.$type,fn()=>redirect()->route($prefix.'.passenger.index',[],303))->name($prefix.'.passenger.store');
}
