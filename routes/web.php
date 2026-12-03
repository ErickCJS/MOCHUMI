<?php

use App\Http\Controllers\AppScriptController;
use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AssetController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InventoryExportController;
use App\Http\Controllers\Api\InventoryImportController;
use App\Http\Controllers\Api\MovementController;
use App\Http\Controllers\Api\OfficeController;
use App\Http\Controllers\Api\ReturnRequestController;
use App\Http\Controllers\Api\UserManagementController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

Route::get('/', function (Request $request) {
    return $request->user()
        ? redirect()->route('main')
        : response()->view('app');
})->name('home');

Route::get('/login', fn (Request $request) => $request->user()
    ? redirect()->route('main')
    : redirect()->route('home')
)->name('login');

// Panel principal: todas las funcionalidades quedan protegidas por sesión.
Route::view('/main', 'app')->middleware('auth')->name('main');
Route::get('/assets/mochumi-app.js', AppScriptController::class)->name('mochumi.app.js');

Route::prefix('api')->middleware('throttle:120,1')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('api.login');
    Route::get('/offices/public', [AuthController::class, 'publicOffices'])->name('api.offices.public');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('api.register');
});

Route::prefix('api')->middleware(['auth', 'throttle:120,1'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::post('/account/password', [AuthController::class, 'changePassword'])->name('api.account.password');
    Route::get('/assets', [AssetController::class, 'index'])->name('api.assets.index');
    Route::get('/assets/table', [AssetController::class, 'table'])->name('api.assets.table');
    Route::post('/assets', [AssetController::class, 'store'])->name('api.assets.store');
    Route::get('/assets/history', [AssetController::class, 'history'])->name('api.assets.history');
    Route::post('/assets/delete', [AssetController::class, 'destroy'])->name('api.assets.delete');
    Route::post('/assets/movements', [MovementController::class, 'store'])->name('api.assets.movements');
    Route::get('/return-requests', [ReturnRequestController::class, 'index'])->name('api.return-requests.index');
    Route::post('/return-requests', [ReturnRequestController::class, 'store'])->name('api.return-requests.store');
    Route::post('/return-requests/close', [ReturnRequestController::class, 'close'])->name('api.return-requests.close');
    Route::get('/offices', [OfficeController::class, 'index'])->name('api.offices.index');
    Route::post('/offices', [OfficeController::class, 'store'])->name('api.offices.store');
    Route::post('/offices/toggle', [OfficeController::class, 'toggle'])->name('api.offices.toggle');
    Route::get('/users', [UserManagementController::class, 'index'])->name('api.users.index');
    Route::post('/users', [UserManagementController::class, 'store'])->name('api.users.store');
    Route::post('/users/toggle', [UserManagementController::class, 'toggle'])->name('api.users.toggle');
    Route::post('/import/preview', [InventoryImportController::class, 'preview'])->name('api.import.preview');
    Route::post('/import/confirm', [InventoryImportController::class, 'confirm'])->name('api.import.confirm');
    Route::get('/activity', [ActivityController::class, 'index'])->name('api.activity.index');
});

Route::middleware('auth')->prefix('exports')->group(function (): void {
    Route::get('/excel', [InventoryExportController::class, 'excel'])->name('exports.excel');
    Route::get('/pdf', [InventoryExportController::class, 'pdf'])->name('exports.pdf');
});
