<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TransportAdminController;
use App\Http\Middleware\EnsureAdmin;
Route::middleware(['auth',EnsureAdmin::class])->group(function(){
    Route::get('/dashboard',DashboardController::class)->name('dashboard');
    Route::get('/quan-ly-tuyen',[TransportAdminController::class,'routePage'])->name('transport-routes.index');
    Route::post('/quan-ly-tuyen/luu',[TransportAdminController::class,'saveRoutes'])->name('transport-routes.save');
    Route::get('/quan-ly-chuyen',[TransportAdminController::class,'tripPage'])->name('transport-trips.index');
    Route::post('/quan-ly-chuyen/luu',[TransportAdminController::class,'saveTrips'])->name('transport-trips.save');
    Route::redirect('/admin','/dashboard');Route::redirect('/admin/tuyen','/quan-ly-tuyen');Route::redirect('/admin/chuyen','/quan-ly-chuyen');
});
