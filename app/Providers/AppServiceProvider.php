<?php

namespace App\Providers;

use App\Services\News\NewsFeedSource;
use App\Services\News\RssNewsFeedSource;
use App\Services\StockData\FundamentalsProvider;
use App\Services\StockData\GithubTradingCalendarSource;
use App\Services\StockData\GithubUniverseSource;
use App\Services\StockData\PriceHistoryProvider;
use App\Services\StockData\QuoteProvider;
use App\Services\StockData\TradingCalendarSource;
use App\Services\StockData\UniverseSource;
use App\Services\StockData\Yahoo\YahooClient;
use App\Services\StockData\Yahoo\YahooFundamentalsProvider;
use App\Services\StockData\Yahoo\YahooPriceHistoryProvider;
use App\Services\StockData\Yahoo\YahooQuoteProvider;
use App\Support\Sleeper;
use App\Support\SystemSleeper;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * Each data domain sits behind its own interface so a paid source can replace one later.
     */
    public function register(): void
    {
        $this->app->singleton(Sleeper::class, SystemSleeper::class);

        // One client instance so the 1 s throttle holds across every Yahoo provider.
        $this->app->singleton(YahooClient::class);

        $this->app->singleton(QuoteProvider::class, YahooQuoteProvider::class);
        $this->app->singleton(PriceHistoryProvider::class, YahooPriceHistoryProvider::class);
        $this->app->singleton(FundamentalsProvider::class, YahooFundamentalsProvider::class);
        $this->app->singleton(UniverseSource::class, GithubUniverseSource::class);
        $this->app->singleton(TradingCalendarSource::class, GithubTradingCalendarSource::class);
        $this->app->singleton(NewsFeedSource::class, RssNewsFeedSource::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(8));
    }
}
