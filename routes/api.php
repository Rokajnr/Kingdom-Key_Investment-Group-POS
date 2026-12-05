<?php

use App\Http\Controllers\Api\PosApiController;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| Kingdom Key POS (read-only)
|--------------------------------------------------------------------------
| Session-authenticated like the rest of UltimatePOS. These routes are for
| later dynamic refreshes; the first screen load is server-rendered.
*/
Route::middleware(['web', 'auth', 'SetSessionData'])->prefix('pos')->group(function () {
    Route::get('/config', [PosApiController::class, 'config']);
    Route::get('/theme', [PosApiController::class, 'theme']);
    Route::get('/products', [PosApiController::class, 'products']);
    Route::get('/categories', [PosApiController::class, 'categories']);
    Route::get('/customers', [PosApiController::class, 'customers']);
    Route::get('/recent-orders', [PosApiController::class, 'recentOrders']);
    Route::get('/dashboard', [PosApiController::class, 'dashboard']);
});
