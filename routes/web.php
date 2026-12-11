<?php

use App\Http\Controllers\Admin\AppReleaseController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FileUploadController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StorageController;
use App\Http\Controllers\Admin\TrashController;
use App\Http\Controllers\Admin\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');

    Route::middleware(['admin.auth'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/password', [AuthController::class, 'showChangePassword'])->name('password.edit');
        Route::post('/password', [AuthController::class, 'changePassword'])->name('password.update');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/{userId}', [UserManagementController::class, 'show'])->name('users.show');
        Route::post('/users/{userId}/quota', [UserManagementController::class, 'updateQuota'])->name('users.quota');
        Route::post('/users/{userId}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('users.status');
        Route::delete('/users/{userId}', [UserManagementController::class, 'destroy'])->name('users.destroy');

        Route::prefix('files')->name('files.')->group(function () {
            Route::get('/', [FileUploadController::class, 'browse'])->name('browse');
            Route::post('/folders', [FileUploadController::class, 'createFolder'])->name('folders.create');
            Route::patch('/{fileId}/rename', [FileUploadController::class, 'rename'])->name('rename');
            Route::patch('/{fileId}/move', [FileUploadController::class, 'move'])->name('move');
            Route::get('/{fileId}/download', [FileUploadController::class, 'download'])->name('download');
            Route::get('/{fileId}/preview', [FileUploadController::class, 'previewFile'])->name('preview');
            Route::delete('/{fileId}', [FileUploadController::class, 'deleteFile'])->name('delete');
        });

        Route::get('/upload-for-user', [FileUploadController::class, 'uploadForm'])->name('upload.form');
        Route::post('/upload-for-user', [FileUploadController::class, 'uploadForUser'])->name('upload.store');

        Route::prefix('trash')->name('trash.')->group(function () {
            Route::get('/', [TrashController::class, 'index'])->name('index');
            Route::post('/restore-all', [TrashController::class, 'restoreAll'])->name('restore-all');
            Route::post('/{fileId}/restore', [TrashController::class, 'restore'])->name('restore');
            Route::delete('/empty', [TrashController::class, 'empty'])->name('empty');
            Route::delete('/{fileId}/force', [TrashController::class, 'forceDelete'])->name('force');
        });

        Route::get('/storage', [StorageController::class, 'index'])->name('storage.index');

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/smtp/test', [SettingsController::class, 'testSmtp'])->name('settings.smtp.test');
        Route::post('/settings/send-app-link', [SettingsController::class, 'sendAppLink'])->name('settings.send_app_link');

        Route::get('/app-update', [AppReleaseController::class, 'edit'])->name('app-update.edit');
        Route::delete('/app-update/{release}', [AppReleaseController::class, 'destroy'])->name('app-update.destroy');
        Route::post('/app-update', [AppReleaseController::class, 'update'])->name('app-update.update');
    });
});
Route::get("/s/{token}", function (string $token) {
    return view("shared-link", ["token" => $token]);
});

Route::get("/s/{token}", [\App\Http\Controllers\Api\SharedLinkController::class, "openPage"]);
Route::post("/s/{token}/download", [\App\Http\Controllers\Api\SharedLinkController::class, "downloadPublic"]);
