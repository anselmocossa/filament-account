<?php

use Filament\Account\Http\Controllers\DownloadDataExportController;
use Filament\Account\Http\Controllers\NotMeController;
use Illuminate\Support\Facades\Route;

/*
 * Links that arrive by e-mail, so they live outside the panel and are signed.
 * The ones that need a signed-in person are panel routes (AccountPlugin).
 */
Route::middleware(['web', 'signed', 'throttle:20,1'])
    ->prefix('filament-account')
    ->name('filament-account.')
    ->group(function (): void {
        Route::get('not-me/{activity}', NotMeController::class)->name('not-me');
        Route::get('export/{export}', DownloadDataExportController::class)->name('export');
    });
