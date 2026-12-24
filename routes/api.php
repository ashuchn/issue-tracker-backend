<?php

use App\Http\Controllers\API\Auth\LoginController;
use App\Http\Controllers\API\Auth\RegisterController;
use App\Http\Controllers\OrganisationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/auth/login', [LoginController::class, 'login']);
Route::post('/auth/signup', [RegisterController::class, 'signup']);

Route::middleware(['auth:sanctum', 'role:Superadmin'])->group(function(){
    Route::post('organisation/create', [OrganisationController::class,'createOrganisation']);
    Route::post('organisation/create/user', [OrganisationController::class, 'addUsersToOrganisation']);
    Route::get('organisations', [OrganisationController::class, 'getAllOrganisations']);
    Route::post('organisation/users', [OrganisationController::class,'fetchUserInOrganisation']);
});