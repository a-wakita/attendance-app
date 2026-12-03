<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\User\AttendanceController;
use App\Http\Controllers\User\AttendanceListController;
use App\Http\Controllers\User\AttendanceDetailController;
use App\Http\Controllers\User\AttendanceApplicationController;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\Admin\AttendanceListController as AdminAttendanceListController;
Route::get('/', function () {
    return view('welcome');
});

// 一般ユーザーの勤怠打刻
Route::get('/attendance', [AttendanceController::class, 'index'])
    ->middleware(['auth', 'role:user']);

Route::post('/attendance', [AttendanceController::class, 'store'])
    ->middleware(['auth', 'role:user']);

// 一般ユーザーの勤怠一覧
Route::get('/attendance/list', [AttendanceListController::class, 'index'])
    ->middleware(['auth', 'role:user'])
    ->name('attendance.list');

// 一般ユーザーの勤怠詳細
Route::get('/attendance/{attendanceRecord}', [AttendanceDetailController::class, 'show'])
    ->middleware(['auth', 'role:user'])
    ->name('attendance.show');

Route::post('/attendance/{attendanceRecord}', [AttendanceDetailController::class, 'store'])
    ->middleware(['auth', 'role:user'])
    ->name('attendance.correction.store');

// 一般ユーザーの修正申請一覧
Route::get('/stamp_correction_request/list', [AttendanceApplicationController::class, 'index'])
    ->middleware(['auth', 'role:user'])
    ->name('application.list');

// 一般ユーザーの修正申請詳細
Route::get('/application/{application}', [AttendanceApplicationController::class, 'show'])
    ->middleware(['auth', 'role:user'])
    ->name('application.show');

// 管理者ログイン画面
Route::get('/admin/login', function () {
    return view('admin.admin-login');
})->middleware('guest')->name('admin.login');

// 管理者ログイン処理
Route::post('/admin/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware(['guest', 'throttle:login']);

// 管理者ログアウト
Route::post('/admin/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.logout');

Route::get('/admin/attendance/list', [AdminAttendanceListController::class, 'index'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.attendance.list');