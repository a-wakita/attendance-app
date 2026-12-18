<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\User\AttendanceController;
use App\Http\Controllers\User\AttendanceListController;
use App\Http\Controllers\User\AttendanceDetailController;
use App\Http\Controllers\User\AttendanceApplicationController;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\Admin\AttendanceListController as AdminAttendanceListController;
use App\Http\Controllers\Admin\AttendanceDetailController as AdminAttendanceDetailController;
use App\Models\AttendanceRecord;
use App\Http\Requests\User\StoreAttendanceCorrectionRequest;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\StaffAttendanceController;
use App\Http\Controllers\Admin\AttendanceApplicationController as AdminAttendanceApplicationController;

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

// 修正申請一覧（一般ユーザー・管理者共通）
Route::get('/stamp_correction_request/list', function () {
    if (auth()->user()->role === 'admin') {
        return app(AdminAttendanceApplicationController::class)
            ->index();
    }

    abort_unless(auth()->user()->role === 'user', 403);

    return app(AttendanceApplicationController::class)
        ->index();
})->middleware('auth')->name('application.list');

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

// 管理者用勤怠詳細
Route::get('/admin/attendance/{attendanceRecord}', [AdminAttendanceDetailController::class, 'show'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.attendance.show');

// 管理者用勤怠修正
Route::post('/admin/attendance/{attendanceRecord}', [AdminAttendanceDetailController::class, 'update'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.attendance.update');

// 勤怠詳細画面への遷移
Route::get('/attendance/{attendanceRecord}', function (AttendanceRecord $attendanceRecord) {
    if (auth()->user()->role === 'admin') {
        return redirect()->route('admin.attendance.show', [
            'attendanceRecord' => $attendanceRecord->id,
        ]);
    }

    abort_unless(auth()->user()->role === 'user', 403);

    return app(AttendanceDetailController::class)
        ->show($attendanceRecord);
})->middleware('auth')->name('attendance.show');

// 勤怠修正・修正申請
Route::post('/attendance/{attendanceRecord}', function (
    StoreAttendanceCorrectionRequest $request,
    AttendanceRecord $attendanceRecord
) {
    if (auth()->user()->role === 'admin') {
        return app(AdminAttendanceDetailController::class)
            ->update($request, $attendanceRecord);
    }

    abort_unless(auth()->user()->role === 'user', 403);

    return app(AttendanceDetailController::class)
        ->store($request, $attendanceRecord);
})->middleware('auth')->name('attendance.correction.store');

// 管理者用スタッフ一覧
Route::get('/admin/staff/list', [StaffController::class, 'index'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.staff.list');

// 管理者用スタッフ別月次勤怠一覧
Route::get('/admin/attendance/staff/{user}', [StaffAttendanceController::class, 'index'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.staff.attendance');

    // 管理者用スタッフ別月次勤怠CSV出力
Route::post('/export', [StaffAttendanceController::class, 'export'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.attendance.export');
// 管理者用修正申請詳細
Route::get(
    '/stamp_correction_request/approve/{application}',
    [AdminAttendanceApplicationController::class, 'show']
)
    ->middleware(['auth', 'role:admin'])
    ->name('admin.application.show');

// 管理者用修正申請承認
Route::post(
    '/stamp_correction_request/approve/{application}',
    [AdminAttendanceApplicationController::class, 'approve']
)
    ->middleware(['auth', 'role:admin'])
    ->name('admin.application.approve');

