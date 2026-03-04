<?php

use App\Http\Controllers\MediaProcessingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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


Route::group(['prefix' => 'v1'], static function () {
    Route::get('/test', function () {
        return response()->json(['message' => phpinfo()], 200);
    });

    Route::get('health', function () {
        return response()->json([
            'status' => __('ok'),
            'app_name' => env('APP_NAME'),
            'php_version' => PHP_VERSION,
            'app_version' => app()->version(),
            'in_maintainance_mode' => app()->isDownForMaintenance(),
            'locale' => app()->getLocale(),
            'message' => __('up and running'),
            'timezone' => now()->getTimezone(),
        ]);
    });

    Route::post('process-chunks', [MediaProcessingController::class, 'processChunks']);
});
