<?php

namespace Tests\Support;

use App\Support\Sleeper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;

/**
 * Network-free news tests: Http::fake with the trimmed real feeds under tests/Fixtures/news.
 * Call setUpNews() from setUp() after parent::setUp().
 */
trait FakesNews
{
    protected FakeSleeper $sleeper;

    protected function setUpNews(string $now = '2026-12-15 14:00:00'): void
    {
        Http::preventStrayRequests();
        $this->sleeper = new FakeSleeper;
        $this->app->instance(Sleeper::class, $this->sleeper);
        $this->travelTo(CarbonImmutable::parse($now, 'Asia/Jakarta'));
    }

    protected function newsFixture(string $name): string
    {
        return file_get_contents(base_path("tests/Fixtures/news/{$name}.xml"));
    }

    /**
     * Every configured feed answers with its own fixture; $overrides replaces the response of a feed key.
     *
     * @param  array<string, mixed>  $overrides  feed key => response (a string body or Http::response())
     */
    protected function fakeFeeds(array $overrides = []): void
    {
        $fakes = [];

        foreach ((array) config('news.feeds') as $key => $feed) {
            $fakes[$feed['url']] = $overrides[$key] ?? Http::response($this->newsFixture($key));
        }

        Http::fake($fakes);
    }
}
