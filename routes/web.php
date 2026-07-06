<?php

use App\Http\Controllers\MediaController;
use App\Livewire\Daily\Wizard;
use App\Livewire\Settings\Brands\Edit as BrandEdit;
use App\Livewire\Settings\Brands\Index as BrandIndex;
use App\Livewire\Settings\Platforms\Index as PlatformIndex;
use App\Livewire\Settings\Styles\Editor as StyleEditor;
use App\Livewire\Settings\Styles\Index as StyleIndex;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| Auntiedote has exactly one home: the daily flow at "/". Fortify handles the
| login wall (no public registration). Settings is a separate, rarely-visited
| area, deliberately walled off from the daily path.
|
*/

Route::middleware('auth')->group(function () {
    // The one home. She lands here on every sign-in — the daily flow.
    Route::get('/', Wizard::class)->name('home');

    // Private media proxy — everything in S3 is private, served behind auth.
    Route::prefix('media')->name('media.')->group(function () {
        Route::get('brands/{brand}/qr', [MediaController::class, 'brandQr'])->name('brand.qr');
        Route::get('brands/{brand}/logo', [MediaController::class, 'brandLogo'])->name('brand.logo');
        Route::get('styles/{style}/background', [MediaController::class, 'styleBackground'])->name('style.background');
        Route::get('photos/{photo}', [MediaController::class, 'photo'])->name('photo');
        Route::get('renders/{render}', [MediaController::class, 'renderShow'])->name('render.show');
        Route::get('renders/{render}/download', [MediaController::class, 'renderDownload'])->name('render.download');
    });

    // Settings — walled off from the daily path.
    Route::view('/settings', 'settings.index')->name('settings.index');

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('brands', BrandIndex::class)->name('brands.index');
        Route::get('brands/create', BrandEdit::class)->name('brands.create');
        Route::get('brands/{brand}/edit', BrandEdit::class)->name('brands.edit');

        Route::get('styles', StyleIndex::class)->name('styles.index');
        Route::get('styles/create', StyleEditor::class)->name('styles.create');
        Route::get('styles/{style}/edit', StyleEditor::class)->name('styles.edit');

        // Platforms are owner-only; she never needs to touch them.
        Route::get('platforms', PlatformIndex::class)->name('platforms.index')->middleware('can:owner');
    });
});
