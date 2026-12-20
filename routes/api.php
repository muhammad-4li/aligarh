<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Landlord\Api\NinjaClientWebHookController;
use App\Http\Middleware\VerifyLandlordWebhook;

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
Route::get('/', function(){
	return "welcome Landlord API";
});

// Invoice Ninja webhook: creates/updates a school. Requires the shared secret header.
Route::middleware(VerifyLandlordWebhook::class)->group(function () {
    Route::post('client/create', [NinjaClientWebHookController::class, 'create']);
    Route::post('client/update', [NinjaClientWebHookController::class, 'update']);
});