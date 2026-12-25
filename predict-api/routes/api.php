<?php

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| These are registered without a framework-supplied prefix (see
| bootstrap/app.php), so paths here are exactly what clients request.
|
*/

Route::get('/', fn () => app()->version());

Route::prefix('v2')->controller(ApiController::class)->group(function () {
    Route::get('/satellites', 'listSatellites');
    Route::get('/satellites/{id}', 'getSatellite');
    Route::get('/satellites/{id}/tle', 'getTle');
    Route::post('/satellites/{id}/tle/refresh', 'refreshTle');
    Route::post('/satellites/{id}/tle/backfill', 'backfillTle');
    Route::get('/coordinates/{id}', 'coordinates');
    Route::get('/healthcheck', 'healthCheck');
});
