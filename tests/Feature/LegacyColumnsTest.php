<?php

namespace Tests\Feature;

use App\Models\Stock;
use App\Support\Format;
use App\Support\RatioCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacyColumnsTest extends TestCase
{
    use RefreshDatabase;

    /** Section 7 */
    public function test_the_legacy_ratio_columns_are_gone_from_stocks_and_the_quote_columns_stay(): void
    {
        foreach (['pe_ratio', 'pb_ratio', 'dividend_yield', 'revenue_growth'] as $column) {
            $this->assertFalse(Schema::hasColumn('stocks', $column), "stocks.{$column} should be dropped");
        }

        foreach (['market_cap', 'price', 'previous_close', 'data_date', 'as_of', 'sector', 'industry'] as $column) {
            $this->assertTrue(Schema::hasColumn('stocks', $column), "stocks.{$column} should stay");
        }
    }

    /** SCR-4 */
    public function test_saved_screens_have_a_columns_column(): void
    {
        $this->assertTrue(Schema::hasColumn('saved_screens', 'columns'));
    }

    public function test_the_stock_factory_creates_ratios_on_request(): void
    {
        $this->assertNull(Stock::factory()->create()->ratios);
        $this->assertSame(12.5, Stock::factory()->withRatios(['pe' => 12.5])->create()->ratios->pe);
    }

    public function test_ratio_catalog_formats_values_and_missing(): void
    {
        $this->assertSame('N/A', RatioCatalog::format('pe', null));
        $this->assertSame('12.50×', RatioCatalog::format('pe', 12.5));
        $this->assertSame('18.50%', RatioCatalog::format('roe', 18.5));
        $this->assertSame('+8.50%', RatioCatalog::format('revenue_growth', 8.5));
        $this->assertSame('Rp 1,200.0T', RatioCatalog::format('market_cap', 1.2e15));
        $this->assertSame('12.3B', RatioCatalog::format('float_shares', 12.34e9));
        $this->assertSame('10 Mar 2026', RatioCatalog::format('last_ex_dividend_date', CarbonImmutable::parse('2026-03-10')));
        $this->assertSame('1.2T', Format::compact(1.2e12));
    }

    public function test_every_ratio_has_a_label_in_both_languages(): void
    {
        foreach (['en', 'id'] as $locale) {
            app()->setLocale($locale);

            foreach (RatioCatalog::keys() as $key) {
                $this->assertNotSame('ratios.labels.'.$key, RatioCatalog::label($key), "{$locale} label for {$key}");
            }

            foreach (RatioCatalog::GROUPS as $group) {
                $this->assertNotSame('ratios.groups.'.$group, __('ratios.groups.'.$group));
            }
        }
    }
}
