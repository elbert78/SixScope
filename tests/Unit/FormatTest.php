<?php

namespace Tests\Unit;

use App\Support\Format;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FormatTest extends TestCase
{
    public function test_nulls_render_as_na(): void
    {
        $this->assertSame('N/A', Format::rupiah(null));
        $this->assertSame('N/A', Format::marketCap(null));
        $this->assertSame('N/A', Format::percent(null));
        $this->assertSame('N/A', Format::ratio(null));
        $this->assertSame('N/A', Format::multiple(null));
        $this->assertSame('N/A', Format::signedRupiah(null));
        $this->assertSame('N/A', Format::date(null));
        $this->assertSame('N/A', Format::time(null));
    }

    /** I18N-3 */
    public function test_i18n_3_rupiah_follows_the_locale(): void
    {
        $this->assertSame('Rp 9,875', Format::rupiah(9875.0, 'en'));
        $this->assertSame('Rp 9.875', Format::rupiah(9875.0, 'id'));
        $this->assertSame('Rp 50', Format::rupiah(50.0, 'id'));
    }

    /** I18N-3 */
    public function test_i18n_3_large_amounts_follow_the_locale(): void
    {
        $this->assertSame('Rp 1,234.5T', Format::marketCap(1_234_500_000_000_000.0, 'en'));
        $this->assertSame('Rp 1.234,5 T', Format::marketCap(1_234_500_000_000_000.0, 'id'));
        $this->assertSame('Rp 850.2B', Format::marketCap(850_200_000_000.0, 'en'));
        $this->assertSame('Rp 850,2 M', Format::marketCap(850_200_000_000.0, 'id'));
        $this->assertSame('Rp 12.3M', Format::marketCap(12_300_000.0, 'en'));
        $this->assertSame('Rp 12,3 jt', Format::marketCap(12_300_000.0, 'id'));
        $this->assertSame('Rp 5,000', Format::marketCap(5_000.0, 'en'));
        $this->assertSame('Rp 5.000', Format::marketCap(5_000.0, 'id'));
    }

    /** I18N-3 */
    public function test_i18n_3_percent_follows_the_locale(): void
    {
        $this->assertSame('3.25%', Format::percent(3.25, false, 'en'));
        $this->assertSame('3,25%', Format::percent(3.25, false, 'id'));
        $this->assertSame('+1.20%', Format::percent(1.2, true, 'en'));
        $this->assertSame('+1,20%', Format::percent(1.2, true, 'id'));
        $this->assertSame('-0.50%', Format::percent(-0.5, true, 'en'));
        $this->assertSame('0.00%', Format::percent(0.0, true, 'en'));
    }

    /** I18N-3 */
    public function test_i18n_3_numbers_and_multiples_follow_the_locale(): void
    {
        $this->assertSame('15.32', Format::ratio(15.321, 'en'));
        $this->assertSame('15,32', Format::ratio(15.321, 'id'));
        $this->assertSame('12.22×', Format::multiple(12.2231, 'en'));
        $this->assertSame('12,22×', Format::multiple(12.2231, 'id'));
        $this->assertSame('7,123.5', Format::number(7123.45, 1, 'en'));
        $this->assertSame('7.123,5', Format::number(7123.45, 1, 'id'));
    }

    public function test_signed_rupiah(): void
    {
        $this->assertSame('+Rp 1,250', Format::signedRupiah(1250.0, 'en'));
        $this->assertSame('+Rp 1.250', Format::signedRupiah(1250.0, 'id'));
        $this->assertSame('-Rp 50', Format::signedRupiah(-50.0, 'en'));
        $this->assertSame('Rp 0', Format::signedRupiah(0.0, 'id'));
    }

    /** I18N-3 */
    public function test_i18n_3_dates_follow_the_locale(): void
    {
        $this->assertSame('15 Dec 2026', Format::date('2026-12-15', 'en'));
        $this->assertSame('15 Des 2026', Format::date('2026-12-15', 'id'));
    }

    public function test_time_is_shown_in_jakarta_time(): void
    {
        $this->assertSame('14:15 WIB', Format::time(Carbon::parse('2026-12-15 07:15:00', 'UTC')));
    }

    public function test_formatter_uses_the_current_locale_by_default(): void
    {
        app()->setLocale('id');
        $this->assertSame('Rp 9.875', Format::rupiah(9875.0));

        app()->setLocale('en');
        $this->assertSame('Rp 9,875', Format::rupiah(9875.0));
    }

    public function test_change_class(): void
    {
        $this->assertSame('text-positive', Format::changeClass(1.0));
        $this->assertSame('text-negative', Format::changeClass(-1.0));
        $this->assertSame('text-muted', Format::changeClass(0.0));
        $this->assertSame('text-muted', Format::changeClass(null));
    }
}
