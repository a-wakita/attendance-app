<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\User\AttendanceController;
use App\Http\Controllers\User\AttendanceListController;
use App\Http\Controllers\User\AttendanceDetailController;
use App\Http\Controllers\User\AttendanceApplicationController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});
Route::get('/attendance', [AttendanceController::class, 'index'])
    ->middleware('auth');
Route::post('/attendance', [AttendanceController::class, 'store'])
    ->middleware('auth');
// 一般ユーザーの勤怠一覧
Route::get('/attendance/list', [AttendanceListController::class, 'index'])
    ->middleware('auth')
    ->name('attendance.list');

Route::get('/attendance/{attendanceRecord}', [AttendanceDetailController::class, 'show'])
    ->middleware('auth')
    ->name('attendance.show');
Route::post('/attendance/{attendanceRecord}', [AttendanceDetailController::class, 'store'])
    ->middleware('auth')
    ->name('attendance.correction.store');

// 一般ユーザーの修正申請一覧
Route::get('/stamp_correction_request/list', [AttendanceApplicationController::class, 'index'])
    ->middleware('auth')
    ->name('application.list');    

// 一般ユーザーの修正申請詳細
Route::get('/application/{application}', [AttendanceApplicationController::class, 'show'])
    ->middleware('auth')
    ->name('application.show');    