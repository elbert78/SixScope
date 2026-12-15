<?php

namespace App\Services\News;

/**
 * Turns feed markup into plain text and cuts snippets (NEWS-2).
 */
class TextCleaner
{
    /**
     * Decodes entities, strips tags and collapses whitespace.
     */
    public static function plain(string $html): string
    {
        $text = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    /**
     * Cuts on a word boundary and ends with an ellipsis; the result never exceeds $limit characters.
     */
    public static function truncate(string $text, int $limit): string
    {
        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit - 1);
        $space = mb_strrpos($cut, ' ');

        if ($space !== false && $space > 0) {
            $cut = mb_substr($cut, 0, $space);
        }

        return rtrim($cut, " \t,;:.-–—").'…';
    }
}
