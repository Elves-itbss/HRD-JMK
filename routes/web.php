<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HrController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SecurityController;
use App\Http\Middleware\Workspace;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::view('challenge', 'challenge');
    Route::post('challenge', [SecurityController::class, 'verify'])->middleware('throttle:5,1');
    Route::middleware(Workspace::class.':admin')->group(function () {
        Route::get('/', [HrController::class, 'index'])->name('home');
        Route::get('/{page}', [HrController::class, 'index'])->whereIn('page', ['Employees', 'Attendance']);
        Route::post('divisions/{id?}', [HrController::class, 'division'])->whereNumber('id');
        Route::delete('divisions/{id}', [HrController::class, 'removeDivision'])->whereNumber('id');
        Route::post('/employees/{id?}', [HrController::class, 'employee'])->whereNumber('id');
        Route::post('/office-settings', [HrController::class, 'officeSettings']);
        Route::get('/import/{type}/template/{format}', [ImportController::class, 'template'])->whereIn('type', ['employees', 'attendance'])->whereIn('format', ['csv', 'xlsx']);
        Route::post('/import/{type}', [ImportController::class, 'upload'])->whereIn('type', ['employees', 'attendance']);
        Route::post('accounts/{id}', [PortalController::class, 'account']);
        Route::get('export/{month}', [PortalController::class, 'export']);
    });
    Route::middleware(Workspace::class.':staff')->group(function () {
        Route::post('profile', [PortalController::class, 'profile']);
        Route::post('clock', [PortalController::class, 'clock']);
        Route::post('requests', [PortalController::class, 'submit']);
        Route::get('letters/{id}', [PortalController::class, 'letter']);
        Route::post('surveys/{id}', [PortalController::class, 'respond']);
        Route::get('slips/{id}', [PortalController::class, 'download']);
        Route::get('calendar', [PortalController::class, 'calendar']);
    });
    Route::middleware(Workspace::class)->group(function () {
        Route::get('/Payroll', [HrController::class, 'index'])->defaults('page', 'Payroll');
        Route::post('/payroll-settings', [HrController::class, 'paySettings']);
        Route::post('/salary/{id}', [HrController::class, 'salary']);
        Route::post('/payroll/{id}', [HrController::class, 'payroll'])->whereNumber('id');
        Route::post('/attendance/{id}', [HrController::class, 'attendance'])->whereNumber('id');
        Route::get('portal/{tab?}', [PortalController::class, 'index'])->whereIn('tab', ['attendance', 'company', 'reports', 'security', 'requests', 'profile', 'work']);
        Route::post('security/enable', [SecurityController::class, 'verify'])->middleware('throttle:5,1');
        Route::post('security/password', [SecurityController::class, 'password'])->middleware('throttle:5,1');
        Route::post('review/{id}', [PortalController::class, 'review']);
        Route::post('posts', [PortalController::class, 'post']);
        Route::post('tasks/{id}', [PortalController::class, 'complete']);
        Route::get('updates', [PortalController::class, 'updates']);
    });
});
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});
