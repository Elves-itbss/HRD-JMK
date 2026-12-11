<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HrController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/', [HrController::class, 'index'])->name('home');
    Route::get('/{page}', [HrController::class, 'index'])->whereIn('page', ['Employees', 'Attendance', 'Payroll']);
    Route::post('/employees/{id?}', [HrController::class, 'employee'])->whereNumber('id');
    Route::post('/attendance/{id}', [HrController::class, 'attendance'])->whereNumber('id');
    Route::post('/payroll/{id}', [HrController::class, 'payroll'])->whereNumber('id');
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
});

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']);
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store']);
});
