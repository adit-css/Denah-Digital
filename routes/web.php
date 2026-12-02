<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\MapController as AdminMapController;
use App\Http\Controllers\Admin\RoomController;
use App\Http\Controllers\Admin\AiMapController;
use App\Http\Controllers\Admin\AiWallController;
use App\Http\Controllers\Admin\DoorController;
use App\Http\Controllers\Admin\DoorDesignController;
use App\Http\Controllers\Admin\DoorDesignUploadController;
use App\Http\Controllers\Admin\OpeningController;
use App\Http\Controllers\Admin\AiOpeningController;
use App\Http\Controllers\Admin\AiRoomInfoController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\Admin\DigitalMapController;
use App\Http\Controllers\Admin\DigitalMapRoomController;
use App\Http\Controllers\Admin\DigitalMapBackgroundController;
use App\Http\Controllers\Admin\DigitalMapElementController;
use App\Http\Controllers\Admin\DigitalMapDesignController;
use App\Http\Controllers\Admin\BulkMapDeletionController;
use App\Http\Controllers\Admin\BulkMapDuplicateController;
use App\Http\Controllers\Admin\BulkMapPositionController;
use App\Http\Controllers\Admin\DigitalMapLabelVisibilityController;
use App\Http\Controllers\Admin\RoomDoorMappingController;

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

    // =========================
    // MAP MANAGEMENT
    // =========================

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

    Route::delete('/admin/maps/{map}/bulk-elements', [BulkMapDeletionController::class, 'destroy'])
        ->name('admin.maps.bulk-elements.destroy');

    Route::post('/admin/maps/{map}/bulk-elements/restore', [BulkMapDeletionController::class, 'restore'])
        ->name('admin.maps.bulk-elements.restore');

    Route::post('/admin/maps/{map}/bulk-elements/duplicate', [BulkMapDuplicateController::class, 'duplicate'])
        ->name('admin.maps.bulk-elements.duplicate');

    Route::put('/admin/maps/{map}/bulk-positions', [BulkMapPositionController::class, 'update'])
        ->name('admin.maps.bulk-elements.update-positions');

    // =========================
    // ROOM MANAGEMENT
    // =========================

    Route::get('/admin/maps/{map}/rooms', [RoomController::class, 'index'])
        ->name('admin.maps.rooms.index');

    Route::post('/admin/maps/{map}/rooms', [RoomController::class, 'store'])
        ->name('admin.maps.rooms.store');

    Route::put('/admin/maps/{map}/rooms/bulk-facilities', [DigitalMapRoomController::class, 'bulkUpdateFacilities'])
        ->name('admin.maps.rooms.bulk-facilities');

    Route::put('/admin/maps/{map}/rooms/bulk-update', [DigitalMapRoomController::class, 'bulkUpdate'])
        ->name('admin.maps.rooms.bulk-update');

    Route::put('/admin/maps/{map}/rooms/{room}', [RoomController::class, 'update'])
        ->name('admin.maps.rooms.update');

    Route::delete('/admin/maps/{map}/rooms/{room}', [RoomController::class, 'destroy'])
        ->name('admin.maps.rooms.destroy');

    // =========================
    // AI MAP ANALYSIS
    // =========================

    Route::post('/admin/maps/{map}/ai/analyze', [AiMapController::class, 'analyze'])
        ->name('admin.maps.ai.analyze');

    Route::post('/admin/maps/{map}/ai/apply', [AiMapController::class, 'apply'])
        ->name('admin.maps.ai.apply');

    // =========================
    // AI WALL ANALYSIS
    // =========================

    Route::post('/admin/maps/{map}/ai/walls/analyze', [AiWallController::class, 'analyze'])
        ->name('admin.maps.ai.walls.analyze');

    Route::post('/admin/maps/{map}/ai/walls/apply', [AiWallController::class, 'apply'])
        ->name('admin.maps.ai.walls.apply');

    // =========================
    // AI OPENING ANALYSIS
    // =========================

    Route::post('/admin/maps/{map}/ai/openings/analyze', [AiOpeningController::class, 'analyze'])
        ->name('admin.maps.ai.openings.analyze');

    Route::post('/admin/maps/{map}/ai/openings/apply', [AiOpeningController::class, 'apply'])
        ->name('admin.maps.ai.openings.apply');

    // AI Room Information: suggestions are reviewed before they are applied.
    Route::post('/admin/maps/{map}/ai/room-info/analyze', [AiRoomInfoController::class, 'analyze'])
        ->name('admin.maps.ai.room-info.analyze');

    Route::post('/admin/maps/{map}/ai/room-info/apply', [AiRoomInfoController::class, 'apply'])
        ->name('admin.maps.ai.room-info.apply');

    // =========================
    // DOOR MANAGEMENT
    // =========================

    Route::get('/admin/maps/{map}/doors', [DoorController::class, 'index'])
        ->name('admin.maps.doors.index');

    Route::post('/admin/maps/{map}/doors', [DoorController::class, 'store'])
        ->name('admin.maps.doors.store');

    // Update posisi/koordinat Door yang sudah ada.
    Route::put('/admin/maps/{map}/doors/{door}', [DoorController::class, 'update'])
        ->name('admin.maps.doors.update');

    Route::delete('/admin/maps/{map}/doors/{door}', [DoorController::class, 'destroy'])
        ->name('admin.maps.doors.destroy');

    Route::post('/admin/maps/{map}/openings/sync', [OpeningController::class, 'sync'])
        ->name('admin.maps.openings.sync');

    Route::put('/admin/maps/{map}/openings/{opening}', [OpeningController::class, 'update'])
        ->name('admin.maps.openings.update');

    // =========================
    // DIGITAL MAP EDITOR
    // =========================

    Route::get('/admin/maps/{map}/digital', [DigitalMapController::class, 'index'])
        ->name('admin.maps.digital.index');

    Route::put('/admin/maps/{map}/digital/history', [DigitalMapController::class, 'updateHistory'])
        ->name('admin.maps.digital.history.update');

    Route::post('/admin/maps/{map}/digital/rooms', [DigitalMapRoomController::class, 'store'])
        ->name('admin.maps.digital.rooms.store');

    Route::post('/admin/maps/{map}/digital/rooms/identity-fields', [DigitalMapRoomController::class, 'syncIdentityField'])
        ->name('admin.maps.digital.rooms.identity-fields.sync');

    Route::put('/admin/maps/{map}/digital/rooms/bulk', [DigitalMapRoomController::class, 'bulkUpdate'])
        ->name('admin.maps.digital.rooms.bulk-update');

    Route::put('/admin/maps/{map}/digital/rooms/geometry/bulk', [DigitalMapRoomController::class, 'bulkGeometryUpdate'])
        ->name('admin.maps.digital.rooms.geometry-bulk');

    Route::post('/admin/maps/{map}/digital/rooms/{room}/duplicate', [DigitalMapRoomController::class, 'duplicate'])
        ->name('admin.maps.digital.rooms.duplicate');

    Route::put('/admin/maps/{map}/digital/rooms/{room}', [DigitalMapRoomController::class, 'update'])
        ->name('admin.maps.digital.rooms.update');

    Route::delete('/admin/maps/{map}/digital/rooms/{room}', [DigitalMapRoomController::class, 'destroy'])
        ->name('admin.maps.digital.rooms.destroy');

    Route::post('/admin/maps/{map}/digital/validate', [DigitalMapController::class, 'validateGeometry'])
        ->name('admin.maps.digital.validate');

    Route::put('/admin/maps/{map}/digital/background', [DigitalMapBackgroundController::class, 'update'])
        ->name('admin.maps.digital.background.update');

    Route::put('/admin/maps/{map}/digital/canvas', [DigitalMapBackgroundController::class, 'updateCanvasSize'])
        ->name('admin.maps.digital.canvas.update');

    Route::post('/admin/maps/{map}/digital/elements', [DigitalMapElementController::class, 'store'])
        ->name('admin.maps.digital.elements.store');

    Route::put('/admin/maps/{map}/digital/elements/{element}', [DigitalMapElementController::class, 'update'])
        ->name('admin.maps.digital.elements.update');

    Route::delete('/admin/maps/{map}/digital/elements/{element}', [DigitalMapElementController::class, 'destroy'])
        ->name('admin.maps.digital.elements.destroy');

    // Upload dan penerapan desain ruangan/fasilitas.
    Route::post('/admin/maps/{map}/digital/designs', [DigitalMapDesignController::class, 'store'])
        ->name('admin.maps.digital.designs.store');

    Route::put('/admin/maps/{map}/digital/designs/apply', [DigitalMapDesignController::class, 'apply'])
        ->name('admin.maps.digital.designs.apply');

    Route::put('/admin/maps/{map}/digital/designs/{design}', [DigitalMapDesignController::class, 'update'])
        ->name('admin.maps.digital.designs.update');

    // Upload model pintu custom dan update desain pintu tersimpan.
    Route::post('/admin/maps/{map}/digital/door-designs', [DoorDesignUploadController::class, 'store'])
        ->name('admin.maps.digital.door-designs.store');

    Route::put('/admin/maps/{map}/doors/{door}/design', [DoorDesignController::class, 'update'])
        ->name('admin.maps.doors.design.update');

    // Visibilitas label pada denah digital dan halaman pengunjung.
    Route::put('/admin/maps/{map}/digital/labels', [DigitalMapLabelVisibilityController::class, 'update'])
        ->name('admin.maps.digital.labels.update');

    // Manajemen pemetaan pintu/door dan opening ke ruangan.
    Route::get(
        '/admin/maps/{map}/door-mapping',
        [RoomDoorMappingController::class, 'index']
    )->name('admin.maps.door-mapping.index');

    Route::put(
        '/admin/maps/{map}/door-mapping/doors/{door}',
        [RoomDoorMappingController::class, 'updateDoor']
    )->name('admin.maps.door-mapping.doors.update');

    Route::put(
        '/admin/maps/{map}/door-mapping/openings/{opening}',
        [RoomDoorMappingController::class, 'updateOpening']
    )->name('admin.maps.door-mapping.openings.update');

    Route::put(
        '/admin/maps/{map}/door-mapping/rooms/{room}/identities',
        [RoomDoorMappingController::class, 'updateRoomIdentities']
    )->name('admin.maps.door-mapping.rooms.identities.update');

    Route::put(
        '/admin/maps/{map}/door-mapping/rooms/{room}/requirement',
        [RoomDoorMappingController::class, 'updateRoomRequirement']
    )->name('admin.maps.door-mapping.rooms.requirement.update');
});
