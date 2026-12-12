<?php

use Modules\Essentials\Http\Controllers\AttendanceController;
use Modules\Essentials\Http\Controllers\DashboardController;
use Modules\Essentials\Http\Controllers\DocumentController;
use Modules\Essentials\Http\Controllers\DocumentShareController;
use Modules\Essentials\Http\Controllers\EssentialsAllowanceAndDeductionController;
use Modules\Essentials\Http\Controllers\EssentialsController;
use Modules\Essentials\Http\Controllers\EssentialsHolidayController;
use Modules\Essentials\Http\Controllers\EssentialsLeaveController;
use Modules\Essentials\Http\Controllers\EssentialsLeaveTypeController;
use Modules\Essentials\Http\Controllers\EssentialsMessageController;
use Modules\Essentials\Http\Controllers\EssentialsSettingsController;
use Modules\Essentials\Http\Controllers\InstallController;
use Modules\Essentials\Http\Controllers\KnowledgeBaseController;
use Modules\Essentials\Http\Controllers\PayrollController;
use Modules\Essentials\Http\Controllers\ReminderController;
use Modules\Essentials\Http\Controllers\ShiftController;
use Modules\Essentials\Http\Controllers\ToDoController;

Route::group(['middleware' => ['web', 'authh', 'auth', 'SetSessionData', 'subscription.module:essentials_module', 'license.module:essentials', 'language', 'timezone', 'AdminSidebarMenu']], function () {
    Route::group(['prefix' => 'essentials'], function () {

        Route::get('/dashboard', [DashboardController::class, 'essentialsDashboard']);
        Route::get('/install', [InstallController::class, 'index']);
        Route::post('/install', [InstallController::class, 'install']);
        Route::post('/install/update', [InstallController::class, 'update']);
        Route::post('/install/uninstall', [InstallController::class, 'uninstall']);

        Route::get('/', [EssentialsController::class, 'index']);

        // document controller
        Route::resource('document', DocumentController::class)->only(['index', 'store', 'destroy', 'show']);
        Route::get('document/download/{id}', [DocumentController::class, 'download']);

        // document share controller
        Route::resource('document-share', DocumentShareController::class)->only(['edit', 'update']);

        // todo controller
        Route::resource('todo', ToDoController::class);

        Route::post('todo/add-comment', [ToDoController::class, 'addComment']);
        Route::delete('todo/delete-comment/{id}', [ToDoController::class, 'deleteComment']);
        Route::delete('todo/delete-document/{id}', [ToDoController::class, 'deleteDocument']);
        Route::get('todo/document/{id}/download', [ToDoController::class, 'downloadDocument'])->name('essentials.todo.document.download');
        Route::post('todo/upload-document', [ToDoController::class, 'uploadDocument']);
        Route::get('view-todo-{id}-share-docs', [ToDoController::class, 'viewSharedDocs']);

        // reminder controller
        Route::resource('reminder', ReminderController::class)->only(['index', 'store', 'update', 'destroy', 'show']);

        // message controller
        Route::get('get-new-messages', [EssentialsMessageController::class, 'getNewMessages']);
        Route::resource('messages', EssentialsMessageController::class)->only(['index', 'store', 'destroy']);

        // Allowance and deduction controller
        Route::resource('allowance-deduction', EssentialsAllowanceAndDeductionController::class);

        Route::resource('knowledge-base', KnowledgeBaseController::class);

        Route::get('user-location/{latlng}', [AttendanceController::class, 'getUserLocation']);
        Route::post('/attendance/clock-in-clock-out', [AttendanceController::class, 'clockInClockOut'])
            ->name('attendance.clockInClockOut');

    });

    Route::group(['prefix' => 'hrm'], function () {
        Route::get('/dashboard', [DashboardController::class, 'hrmDashboard']);
        Route::resource('/leave-type', EssentialsLeaveTypeController::class)->except(['destroy']);
        Route::resource('/leave', EssentialsLeaveController::class)->except(['update']);
        Route::post('/change-status', [EssentialsLeaveController::class, 'changeStatus']);
        Route::get('/leave/activity/{id}', [EssentialsLeaveController::class, 'activity']);
        Route::get('/user-leave-summary', [EssentialsLeaveController::class, 'getUserLeaveSummary']);

        Route::get('/settings', [EssentialsSettingsController::class, 'edit']);
        Route::post('/settings', [EssentialsSettingsController::class, 'update']);

        Route::post('/import-attendance', [AttendanceController::class, 'importAttendance']);
        Route::resource('/attendance', AttendanceController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
        Route::post('/clock-in-clock-out', [AttendanceController::class, 'clockInClockOut']);

        Route::post('/validate-clock-in-clock-out', [AttendanceController::class, 'validateClockInClockOut']);

        Route::get('/get-attendance-by-shift', [AttendanceController::class, 'getAttendanceByShift']);
        Route::get('/get-attendance-by-date', [AttendanceController::class, 'getAttendanceByDate']);
        Route::get('/get-attendance-row/{user_id}', [AttendanceController::class, 'getAttendanceRow']);

        Route::get(
            '/user-attendance-summary',
            [AttendanceController::class, 'getUserAttendanceSummary']
        );

        Route::resource('/payroll', PayrollController::class);
        Route::resource('/holiday', EssentialsHolidayController::class);

        Route::get('/shift/assign-users/{shift_id}', [ShiftController::class, 'getAssignUsers']);
        Route::post('/shift/assign-users', [ShiftController::class, 'postAssignUsers']);
        Route::resource('/shift', ShiftController::class)->except(['destroy']);
    });
});
