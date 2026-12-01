<?php

namespace App\Providers;

use App\Services\StockData\DemoStockDataProvider;
use App\Services\StockData\StockDataProvider;
use App\Services\StockData\YahooStockDataProvider;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(StockDataProvider::class, fn () => match (config('stockdata.provider')) {
            'demo' => new DemoStockDataProvider,
            'yahoo' => new YahooStockDataProvider,
            default => throw new InvalidArgumentException('Unknown STOCK_DATA_PROVIDER: '.config('stockdata.provider')),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(8));
    }
}
