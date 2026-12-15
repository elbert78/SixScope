<?php

use App\Http\Controllers\InviteController;
use App\Http\Controllers\LocaleController;
use App\Livewire\Admin\Sync;
use App\Livewire\Admin\Universe;
use App\Livewire\Admin\Users;
use App\Livewire\Compare;
use App\Livewire\Home;
use App\Livewire\Screener;
use App\Livewire\Settings;
use App\Livewire\StockShow;
use App\Livewire\Watchlist;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/invites/{token}', [InviteController::class, 'show'])->name('invites.show');
    Route::post('/invites/{token}', [InviteController::class, 'accept'])->name('invites.accept');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', Home::class)->name('home');
    Route::get('/screener', Screener::class)->name('screener');
    Route::get('/stocks/{stock:ticker}', StockShow::class)->name('stocks.show');
    Route::get('/compare', Compare::class)->name('compare');
    Route::get('/watchlist', Watchlist::class)->name('watchlist');
    Route::get('/settings', Settings::class)->name('settings');
    Route::post('/locale', LocaleController::class)->name('locale.update');

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/users', Users::class)->name('admin.users');
        Route::get('/universe', Universe::class)->name('admin.universe');
        Route::get('/sync', Sync::class)->name('admin.sync');
    });
});
