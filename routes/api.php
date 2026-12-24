<?php

use App\Http\Controllers\Api\AppReleaseController;
use App\Http\Controllers\Api\SharedLinkController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\FileController;
use App\Http\Controllers\Api\V1\FolderController;
use App\Http\Controllers\Api\V1\VaultAuthController;
use App\Http\Controllers\Api\V1\VaultFileController;
use App\Http\Controllers\Api\V1\VaultFolderController;
use Illuminate\Support\Facades\Route;

Route::get('/app/version', [AppReleaseController::class, 'version']);

// Public Share Link Endpoints
Route::get('/s/{token}', [SharedLinkController::class, 'showPublic']);
Route::post('/s/{token}/download', [SharedLinkController::class, 'downloadPublic']);

Route::get("/s/{token}", function (string $token) {
    return view("shared-link", ["token" => $token]);
});

Route::prefix('v1')->group(function () {
    Route::get('/app/version', [AppReleaseController::class, 'version']);

    Route::get('/health', function () {
        return response()->json([
            'success' => true,
            'message' => 'CloudVault API v1 is operational.',
            'data' => [
                'version' => '1.1.0',
                'timestamp' => now()->toIso8601String(),
            ],
        ]);
    });

    // Public Auth & OTP Endpoints
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
        Route::post('/resend-pin', [AuthController::class, 'resendVerificationPin']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    });

    // Protected Endpoints (Requires Bearer Token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Folder Management
        Route::get('/folders', [FolderController::class, 'index']);
        Route::post('/folders', [FolderController::class, 'store']);
        Route::patch('/folders/{uuid}', [FolderController::class, 'update']);
        Route::delete('/folders/{uuid}', [FolderController::class, 'destroy']);
        Route::post('/folders/{uuid}/restore', [FolderController::class, 'restore']);
        Route::delete('/folders/{uuid}/force', [FolderController::class, 'forceDestroy']);

        // File Management, Bulk Actions, Thumbnails, Stream Preview & Download
        Route::get('/files', [FileController::class, 'index']);
        Route::post('/files/upload', [FileController::class, 'upload']);
        Route::post('/files/bulk-trash', [FileController::class, 'bulkTrash']);
        Route::post('/files/bulk-delete', [FileController::class, 'bulkForceDelete']);
        Route::get('/files/{uuid}/thumbnail', [FileController::class, 'thumbnail']);
        Route::get('/files/{uuid}/preview', [FileController::class, 'preview']);
        Route::get('/files/{uuid}/download', [FileController::class, 'download']);
        Route::patch('/files/{uuid}', [FileController::class, 'update']);
        Route::post('/files/{uuid}/favorite', [FileController::class, 'toggleFavorite']);
        Route::delete('/files/{uuid}', [FileController::class, 'destroy']);
        Route::post('/files/{uuid}/restore', [FileController::class, 'restore']);
        Route::delete('/files/{uuid}/force', [FileController::class, 'forceDestroy']);

        // Secured File Share Links
        Route::get('/files/{uuid}/share', [SharedLinkController::class, 'showActive']);
        Route::post('/files/{uuid}/share', [SharedLinkController::class, 'store']);
        Route::delete('/files/{uuid}/share', [SharedLinkController::class, 'revoke']);

        // Trash Bin (All Trashed Folders + Files)
        Route::get('/trash', [FileController::class, 'trash']);

        // Storage Summary & Empty Trash
        Route::get('/storage/summary', [FileController::class, 'storageSummary']);
        Route::delete('/trash/empty', [FileController::class, 'emptyTrash']);

        Route::get('/shared-links', [SharedLinkController::class, 'index']);
        Route::delete('/shared-links/{id}', [SharedLinkController::class, 'destroy']);

        // Personal Vault (Phase 1 Auth + Phase 2 Protected Data)
        Route::prefix('vault')->group(function () {
            Route::get('/status', [VaultAuthController::class, 'status']);
            Route::post('/setup-pin', [VaultAuthController::class, 'setupPin']);
            Route::post('/unlock', [VaultAuthController::class, 'unlock']);
            Route::post('/lock', [VaultAuthController::class, 'lock']);
            Route::post('/change-pin', [VaultAuthController::class, 'changePin']);
            Route::post('/forgot-pin', [VaultAuthController::class, 'forgotPin']);
            Route::post('/verify-reset-otp', [VaultAuthController::class, 'verifyResetOtp']);
            Route::post('/reset-pin', [VaultAuthController::class, 'resetPin']);

            Route::middleware('vault.unlocked')->group(function () {
                // Vault Folders
                Route::get('/folders', [VaultFolderController::class, 'index']);
                Route::post('/folders', [VaultFolderController::class, 'store']);
                Route::patch('/folders/{uuid}', [VaultFolderController::class, 'update']);
                Route::delete('/folders/{uuid}', [VaultFolderController::class, 'destroy']);

                // Vault Files
                Route::get('/files', [VaultFileController::class, 'index']);
                Route::post('/files/upload', [VaultFileController::class, 'upload']);
                Route::post('/files/move-in', [VaultFileController::class, 'moveToVault']);
                Route::post('/files/move-out', [VaultFileController::class, 'moveOutOfVault']);
                Route::post('/files/bulk-delete', [VaultFileController::class, 'bulkDelete']);
                Route::get('/files/{uuid}/thumbnail', [VaultFileController::class, 'thumbnail']);
                Route::get('/files/{uuid}/preview', [VaultFileController::class, 'preview']);
                Route::get('/files/{uuid}/download', [VaultFileController::class, 'download']);
                Route::patch('/files/{uuid}', [VaultFileController::class, 'update']);
                Route::delete('/files/{uuid}', [VaultFileController::class, 'destroy']);
            });
        });
    });
});
