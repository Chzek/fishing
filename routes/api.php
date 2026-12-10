<?php

use Fishinglog\Http\Controllers\Api\v1\AnglerApiController;
use Fishinglog\Http\Controllers\Api\v1\ExplorerApiController;
use Fishinglog\Http\Controllers\Api\v1\LakeApiController;
use Fishinglog\Http\Controllers\Api\v1\RecordApiController;
use Fishinglog\Http\Controllers\Api\v1\ReferenceApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
|
*/

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1')->group(function () {
    // Stateless NAS-to-NAS sync endpoints (authenticated via Bearer NAS_API_TOKEN or admin guard inside SyncApiController)
    Route::post('/sync/push', [Fishinglog\Http\Controllers\Api\v1\SyncApiController::class, 'push']);
    Route::get('/sync/pull', [Fishinglog\Http\Controllers\Api\v1\SyncApiController::class, 'pull']);
    Route::post('/sync/media/verify', [Fishinglog\Http\Controllers\Api\v1\SyncApiController::class, 'verifyMedia']);
    Route::post('/sync/media/chunk', [Fishinglog\Http\Controllers\Api\v1\SyncApiController::class, 'uploadMediaChunk']);
    Route::get('/sync/media/download', [Fishinglog\Http\Controllers\Api\v1\SyncApiController::class, 'downloadMedia']);

    // Session + CSRF authenticated API endpoints consumed by the web app & offline PWA
    Route::middleware('api.session')->group(function () {
        Route::get('/reference-data', [ReferenceApiController::class, 'index']);

        Route::get('/records', [RecordApiController::class, 'index']);
        Route::post('/records', [RecordApiController::class, 'store']);
        Route::get('/records/{record}', [RecordApiController::class, 'show']);

        Route::get('/lakes', [LakeApiController::class, 'index']);
        Route::get('/lakes/nearby', [LakeApiController::class, 'nearby']);
        Route::get('/lakes/{lake}', [LakeApiController::class, 'show']);

        Route::get('/anglers', [AnglerApiController::class, 'index']);
        Route::get('/anglers/{angler}', [AnglerApiController::class, 'show']);

        Route::get('/explorer/lakes', [ExplorerApiController::class, 'lakes']);
        Route::get('/explorer/lake/{lake}', [ExplorerApiController::class, 'lakeDetail']);
    });
});
