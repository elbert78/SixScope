<?php

namespace Tests\Feature;

use App\Support\ChartPalette;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DesignTokensTest extends TestCase
{
    private const PALETTE = 'gray|slate|zinc|neutral|stone|blue|indigo|violet|purple|pink|rose|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky';

    /**
     * @return array<string, string>
     */
    private function views(): array
    {
        $contents = [];

        foreach (File::allFiles(resource_path('views')) as $file) {
            $contents[$file->getRelativePathname()] = $file->getContents();
        }

        return $contents;
    }

    /** DES-3 */
    public function test_des_3_views_use_no_raw_palette_colours(): void
    {
        $pattern = '/\b(?:bg|text|border|ring|divide|placeholder|from|to|via|fill|stroke|outline|shadow|accent|caret|decoration)-(?:'.self::PALETTE.')-\d{2,3}\b/';

        foreach ($this->views() as $name => $source) {
            $this->assertDoesNotMatchRegularExpression($pattern, $source, "Raw palette colour in {$name}");
        }
    }

    /** DES-3 */
    public function test_des_3_views_contain_no_hex_colours(): void
    {
        foreach ($this->views() as $name => $source) {
            $this->assertDoesNotMatchRegularExpression('/(?<![\w&\/])#[0-9a-fA-F]{3,8}\b(?![\w;-])/', $source, "Hex colour in {$name}");
        }
    }

    /** DES-3 */
    public function test_des_3_only_the_two_factor_qr_code_sits_on_white(): void
    {
        $offenders = [];

        foreach ($this->views() as $name => $source) {
            if (preg_match('/\b(?:bg|border)-(?:white|black)\b/', $source) && ! str_contains($name, 'settings.blade.php')) {
                $offenders[] = $name;
            }
        }

        $this->assertSame([], $offenders, 'bg-white is only allowed behind the 2FA QR code.');
        $this->assertStringContainsString('bg-white', $this->views()['livewire/settings.blade.php']);
    }

    /** DES-1, DES-2 */
    public function test_des_1_accent_is_mint_teal_and_status_colours_differ_from_it(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        preg_match('/--color-accent:\s*(#[0-9a-f]{6})/i', $css, $accent);
        preg_match('/--color-positive:\s*(#[0-9a-f]{6})/i', $css, $positive);
        preg_match('/--color-negative:\s*(#[0-9a-f]{6})/i', $css, $negative);

        $this->assertNotEmpty($accent);
        $this->assertNotSame('#3b82f6', strtolower($accent[1]));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast($accent[1], '#0b1426'));
        $this->assertNotSame(strtolower($accent[1]), strtolower($positive[1]));
        $this->assertNotSame(strtolower($positive[1]), strtolower($negative[1]));
        $this->assertStringNotContainsString('--color-accent: #3b82f6', $css);
    }

    /** DES-4 */
    public function test_des_4_card_and_range_toggle_components_exist(): void
    {
        $card = file_get_contents(resource_path('views/components/card.blade.php'));
        $this->assertStringContainsString('border-navy-700', $card);
        $this->assertStringContainsString('bg-navy-900', $card);
        $this->assertStringContainsString('rounded-card', $card);

        $this->assertStringContainsString('--radius-card: 1rem', file_get_contents(resource_path('css/app.css')));

        $toggle = file_get_contents(resource_path('views/components/range-toggle.blade.php'));
        $this->assertStringContainsString('rounded-full', $toggle);
        $this->assertStringContainsString('bg-accent', $toggle);
    }

    /** DES-5 */
    public function test_des_5_chart_series_start_with_the_accent(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        preg_match('/--color-accent:\s*(#[0-9a-f]{6})/i', $css, $accent);

        $this->assertSame(strtolower($accent[1]), strtolower(ChartPalette::SERIES[0]));
        $this->assertStringNotContainsString('#3b82f6', file_get_contents(resource_path('js/price-chart.js')));
    }

    private function contrast(string $foreground, string $background): float
    {
        $a = $this->luminance($foreground);
        $b = $this->luminance($background);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    private function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(
            fn (string $c): float => (($v = hexdec($c) / 255) <= 0.03928) ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4,
            str_split(ltrim($hex, '#'), 2),
        );

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
