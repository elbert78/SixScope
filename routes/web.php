<?php

use App\Livewire\Compare;
use App\Livewire\Home;
use App\Livewire\Profile;
use App\Livewire\Screener;
use App\Livewire\StockShow;
use App\Livewire\Watchlist;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');
Route::get('/screener', Screener::class)->name('screener');
Route::get('/stocks/{stock:ticker}', StockShow::class)->name('stocks.show');
Route::get('/compare', Compare::class)->name('compare');

Route::middleware('auth')->group(function () {
    Route::get('/watchlist', Watchlist::class)->name('watchlist');
    Route::get('/profile', Profile::class)->name('profile');
});
