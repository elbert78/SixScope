<?php

namespace App\Services\News;

use App\Services\StockData\StockDataUnavailableException;
use Carbon\CarbonImmutable;
use SimpleXMLElement;
use Throwable;

/**
 * Parses RSS 2.0 and Atom into FeedEntry values. Namespaces (media:, content:, dc:) are ignored except
 * dc:date as a date fallback; full article bodies (content:encoded, atom content) are only a last-resort snippet source.
 */
class FeedParser
{
    private const ZONES = ['WIB' => '+0700', 'WITA' => '+0800', 'WIT' => '+0900', 'GMT' => '+0000', 'UTC' => '+0000'];

    /**
     * @return list<FeedEntry>
     *
     * @throws StockDataUnavailableException when the body is not parseable XML
     */
    public function parse(string $body, NewsFeed $feed): array
    {
        $xml = $this->load($body, $feed);
        $entries = [];

        foreach ($xml->xpath("//*[local-name()='item' or local-name()='entry']") ?: [] as $node) {
            $entry = $this->entry($node);

            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    private function load(string $body, NewsFeed $feed): SimpleXMLElement
    {
        $body = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', ltrim($body, "\xEF\xBB\xBF \t\r\n"));
        $previous = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string($body, SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);

            if ($xml === false) {
                libxml_clear_errors();
                $xml = simplexml_load_string($this->repairEntities($body), SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
            }

            if ($xml === false) {
                $message = trim((string) (libxml_get_errors()[0]->message ?? 'invalid XML'));

                throw new StockDataUnavailableException("{$feed->name} returned a feed that could not be parsed: {$message}");
            }

            return $xml;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * Fixes bare ampersands and HTML-only named entities such as &nbsp; outside CDATA, which XML rejects.
     */
    private function repairEntities(string $body): string
    {
        $body = (string) preg_replace_callback(
            '/&([a-zA-Z][a-zA-Z0-9]*);/',
            function (array $m): string {
                if (in_array($m[1], ['amp', 'lt', 'gt', 'quot', 'apos'], true)) {
                    return $m[0];
                }

                $decoded = html_entity_decode($m[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');

                return $decoded === $m[0] ? '&amp;'.$m[1].';' : htmlspecialchars($decoded, ENT_XML1);
            },
            $body,
        );

        return (string) preg_replace('/&(?!(?:[a-zA-Z][a-zA-Z0-9]*|#\d+|#x[0-9a-fA-F]+);)/', '&amp;', $body);
    }

    private function entry(SimpleXMLElement $node): ?FeedEntry
    {
        $headline = TextCleaner::plain($this->text($node, 'title'));
        $url = $this->link($node);

        if ($headline === '' || $url === '') {
            return null;
        }

        $headline = mb_substr($headline, 0, 500);
        $snippet = $this->snippet($node, $headline);

        return new FeedEntry($headline, $snippet, $url, $this->publishedAt($node));
    }

    private function snippet(SimpleXMLElement $node, string $headline): ?string
    {
        foreach (['description', 'summary', 'encoded', 'content'] as $name) {
            $text = TextCleaner::plain($this->text($node, $name));

            if ($text !== '' && $text !== $headline) {
                return TextCleaner::truncate($text, (int) config('news.snippet_length', 300));
            }
        }

        return null;
    }

    private function link(SimpleXMLElement $node): string
    {
        $fallback = '';

        foreach ($node->xpath("*[local-name()='link']") ?: [] as $link) {
            $href = trim((string) ($link['href'] ?? ''));
            $rel = (string) ($link['rel'] ?? 'alternate');
            $candidate = $href !== '' ? $href : trim((string) $link);

            if ($candidate === '') {
                continue;
            }

            if ($rel === 'alternate') {
                return $candidate;
            }

            $fallback = $fallback !== '' ? $fallback : $candidate;
        }

        if ($fallback !== '') {
            return $fallback;
        }

        $guid = $this->text($node, 'guid');

        return preg_match('~^https?://~i', $guid) === 1 ? $guid : '';
    }

    private function publishedAt(SimpleXMLElement $node): CarbonImmutable
    {
        foreach (['pubDate', 'published', 'date', 'updated'] as $name) {
            $raw = $this->text($node, $name);

            if ($raw === '') {
                continue;
            }

            $parsed = $this->date($raw);

            if ($parsed !== null) {
                return $parsed;
            }
        }

        return CarbonImmutable::now();
    }

    /**
     * RFC 822 or ISO 8601; textual Indonesian zones (WIB, WITA, WIT) are mapped, a missing zone means WIB.
     */
    public function date(string $raw): ?CarbonImmutable
    {
        $raw = (string) preg_replace_callback(
            '/\b(WIB|WITA|WIT|GMT|UTC)\b/',
            fn (array $m): string => self::ZONES[$m[1]],
            trim($raw),
        );

        try {
            $date = CarbonImmutable::parse($raw, 'Asia/Jakarta');
        } catch (Throwable) {
            return null;
        }

        // A clock-skewed feed must not pin an item to the top of the list.
        return $date->isAfter(now()->addHour()) ? CarbonImmutable::now() : $date;
    }

    private function text(SimpleXMLElement $node, string $localName): string
    {
        $found = $node->xpath("*[local-name()='{$localName}']");

        return $found ? trim((string) $found[0]) : '';
    }
}
