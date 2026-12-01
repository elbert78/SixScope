<?php

namespace Tests\Unit;

use App\Support\Format;
use PHPUnit\Framework\TestCase;

class FormatTest extends TestCase
{
    public function test_nulls_render_as_na(): void
    {
        $this->assertSame('N/A', Format::rupiah(null));
        $this->assertSame('N/A', Format::marketCap(null));
        $this->assertSame('N/A', Format::percent(null));
        $this->assertSame('N/A', Format::ratio(null));
        $this->assertSame('N/A', Format::signedRupiah(null));
    }

    public function test_rupiah(): void
    {
        $this->assertSame('Rp 9,875', Format::rupiah(9875.0));
        $this->assertSame('Rp 50', Format::rupiah(50.0));
    }

    public function test_market_cap(): void
    {
        $this->assertSame('Rp 1,234.5T', Format::marketCap(1_234_500_000_000_000.0));
        $this->assertSame('Rp 850.2B', Format::marketCap(850_200_000_000.0));
        $this->assertSame('Rp 5,000,000', Format::marketCap(5_000_000.0));
    }

    public function test_percent(): void
    {
        $this->assertSame('3.25%', Format::percent(3.25));
        $this->assertSame('+1.20%', Format::percent(1.2, true));
        $this->assertSame('-0.50%', Format::percent(-0.5, true));
        $this->assertSame('0.00%', Format::percent(0.0, true));
    }

    public function test_ratio(): void
    {
        $this->assertSame('15.32', Format::ratio(15.321));
    }

    public function test_signed_rupiah(): void
    {
        $this->assertSame('+Rp 125', Format::signedRupiah(125.0));
        $this->assertSame('-Rp 50', Format::signedRupiah(-50.0));
        $this->assertSame('Rp 0', Format::signedRupiah(0.0));
    }

    public function test_change_class(): void
    {
        $this->assertSame('text-positive', Format::changeClass(1.0));
        $this->assertSame('text-negative', Format::changeClass(-1.0));
        $this->assertSame('text-gray-400', Format::changeClass(0.0));
        $this->assertSame('text-gray-400', Format::changeClass(null));
    }
}
