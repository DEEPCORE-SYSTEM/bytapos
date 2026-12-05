<?php

use App\Http\Controllers\Api\MonitorController;
use App\Http\Controllers\Api\SunatController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laravel\Passport\Http\Controllers\AuthorizationController;

Route::middleware(['auth:api', 'subscription.active'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['auth:web', 'subscription.active'])->get('/test-web-auth', function (Request $request) {
    $user = Auth::user();

    return response()->json([
        'authenticated' => Auth::check(),
        'user' => $user ? $user->username : null,
        'business_id' => session('user.business_id'),
    ]);
});

Route::middleware(['auth:api', 'subscription.active'])->prefix('notifications')->group(function () {
    Route::get('/', [App\Http\Controllers\NotificationController::class, 'getNotifications']);
    Route::get('/unread', [App\Http\Controllers\NotificationController::class, 'getUnreadNotifications']);
    Route::post('/{id}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead']);
    Route::post('/mark-all-read', [App\Http\Controllers\NotificationController::class, 'markAllAsRead']);
    Route::post('/subscribe-push', [App\Http\Controllers\NotificationController::class, 'subscribeToPush']);
    Route::post('/unsubscribe-push', [App\Http\Controllers\NotificationController::class, 'unsubscribeFromPush']);
    Route::get('/settings', [App\Http\Controllers\NotificationController::class, 'getNotificationSettings']);
    Route::put('/settings', [App\Http\Controllers\NotificationController::class, 'updateNotificationSettings']);
    Route::post('/test', [App\Http\Controllers\NotificationController::class, 'sendTestNotification']);
    Route::get('/stats', [App\Http\Controllers\NotificationController::class, 'getNotificationStats']);
    Route::delete('/clean', [App\Http\Controllers\NotificationController::class, 'cleanOldNotifications']);
});

Route::middleware(['auth:api', 'subscription.active'])->prefix('audit')->group(function () {
    Route::get('/logs', [App\Http\Controllers\AuditController::class, 'getAuditLogs']);
    Route::get('/stats', [App\Http\Controllers\AuditController::class, 'getAuditStats']);
    Route::get('/user/{userId}/activity', [App\Http\Controllers\AuditController::class, 'getUserActivity']);
    Route::get('/entity/{entityType}/{entityId}/history', [App\Http\Controllers\AuditController::class, 'getEntityHistory']);
    Route::get('/suspicious-activity', [App\Http\Controllers\AuditController::class, 'detectSuspiciousActivity']);
    Route::post('/export', [App\Http\Controllers\AuditController::class, 'exportAuditLogs']);
    Route::delete('/clean', [App\Http\Controllers\AuditController::class, 'cleanOldLogs']);
    Route::get('/summary', [App\Http\Controllers\AuditController::class, 'getAuditSummary']);
    Route::get('/config', [App\Http\Controllers\AuditController::class, 'getAuditConfig']);
    Route::put('/config', [App\Http\Controllers\AuditController::class, 'updateAuditConfig']);
});

Route::post('/oauth/token', [AccessTokenController::class, 'issueToken'])
    ->middleware(['throttle:10,1']);

Route::get('/oauth/authorize', [AuthorizationController::class, 'authorize'])
    ->middleware(['auth']);

Route::middleware(['auth:api', 'subscription.active', 'throttle:30,1'])->prefix('sunat')->group(function () {
    Route::post('/ruc', [SunatController::class, 'consultarRuc'])->name('sunat.ruc');
    Route::post('/dni', [SunatController::class, 'consultarDni'])->name('sunat.dni');
    Route::get('/status', [SunatController::class, 'status'])->name('sunat.status');
});

// Monitoreo externo: token propio (MONITOR_TOKEN), no usa usuarios. Sin token = 404.
Route::middleware(['monitor.token'])->prefix('monitor')->group(function () {
    Route::get('/ping', [MonitorController::class, 'ping'])->name('monitor.ping');
    Route::get('/status', [MonitorController::class, 'status'])->name('monitor.status');
});
