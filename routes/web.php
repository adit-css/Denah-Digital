<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\MapController as AdminMapController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\AiMapController;
use App\Http\Controllers\MapController;

Route::get('/', [MapController::class, 'index']);

// =========================
// AUTH
// =========================

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.process');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

Route::middleware(['auth', 'admin'])->group(function () {

    // SEMUA ROUTE ADMIN DI SINI
    Route::get('/admin/maps', [AdminMapController::class, 'index'])
        ->name('admin.maps.index');
    
    Route::post('/admin/maps', [AdminMapController::class, 'store'])
        ->name('admin.maps.store');

    Route::put('/admin/maps/{map}', [AdminMapController::class, 'update'])
        ->name('admin.maps.update');

    Route::delete('/admin/maps/{map}', [AdminMapController::class, 'destroy'])
        ->name('admin.maps.destroy');
        
    Route::post('/admin/maps/{map}/activate', [AdminMapController::class, 'activate'])
        ->name('admin.maps.activate');
    
    Route::get('/admin/maps/{map}/rooms', [RoomController::class, 'index'])
        ->name('admin.maps.rooms.index');
    
    Route::post('/admin/maps/{map}/rooms', [RoomController::class, 'store'])
        ->name('admin.maps.rooms.store');

        
    Route::put('/admin/maps/{map}/rooms/{room}', [RoomController::class, 'update'])
        ->name('admin.maps.rooms.update');

    Route::delete(
        '/admin/maps/{map}/rooms/{room}',
        [RoomController::class, 'destroy']
    )->name('admin.maps.rooms.destroy');
    
    Route::post('/admin/maps/{map}/ai/analyze', [AiMapController::class, 'analyze'])
        ->name('admin.maps.ai.analyze');
    
    Route::post(
        '/admin/maps/{map}/ai/apply',
        [AiMapController::class, 'apply']
    )->name('admin.maps.ai.apply');

});
