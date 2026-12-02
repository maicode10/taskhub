<?php

use App\Http\Controllers\BackupController;
use Illuminate\Support\Facades\Route;

// MEMBER 4 - BACKUP AND RESTORE (admin only)
Route::middleware(['auth', 'role:admin'])->prefix('admin/backups')->name('admin.backups.')->group(function () {

    // the file name must look like taskhub_20261203_143000.sql
    $fileRule = 'taskhub_[0-9]{8}_[0-9]{6}\.sql';

    Route::get('/',                          [BackupController::class, 'index'])->name('index');
    Route::post('/',                         [BackupController::class, 'store'])->name('store');
    Route::post('/{file}/restore',           [BackupController::class, 'restore'])->where('file', $fileRule)->name('restore');
    Route::get('/{file}/download',           [BackupController::class, 'download'])->where('file', $fileRule)->name('download');
});
