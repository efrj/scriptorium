<?php

declare(strict_types=1);

namespace App\Search;

use Normalizer;
use Transliterator;

/**
 * Folds text for accent-insensitive search: lowercases and strips
 * diacritics (Latin accents, Hebrew niqqud, etc.) so that, for example,
 * "principio" finds "princípio".
 */
final class TextNormalizer
{
    /**
     * Accent map for PostgreSQL translate(): [accented chars, plain chars].
     * Applied after lower(), so only lowercase forms are needed.
     *
     * @return array{0: string, 1: string}
     */
    public static function postgresTranslateChars(): array
    {
        $groups = [
            'a' => 'àáâãäåāăąǎạảấầẩẫậắằẳẵặæ',
            'c' => 'çćĉċč',
            'd' => 'ďđð',
            'e' => 'èéêëēĕėęěẹẻẽếềểễệ',
            'g' => 'ĝğġģ',
            'h' => 'ĥħ',
            'i' => 'ìíîïĩīĭįıịỉ',
            'j' => 'ĵ',
            'k' => 'ķ',
            'l' => 'ĺļľŀł',
            'n' => 'ñńņňŋ',
            'o' => 'òóôõöøōŏőọỏốồổỗộớờởỡợœ',
            'r' => 'ŕř',
            's' => 'śŝşšș',
            't' => 'ţťț',
            'u' => 'ùúûüũūŭůűųụủứừửữự',
            'y' => 'ýÿŷ',
            'z' => 'źżž',
        ];

        $from = '';
        $to = '';
        foreach ($groups as $plain => $accented) {
            $from .= $accented;
            $to .= str_repeat($plain, mb_strlen($accented, 'UTF-8'));
        }
        return [$from, $to];
    }

    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');

        if (class_exists(Transliterator::class)) {
            $transliterator = Transliterator::create('Any-Latin; Latin-ASCII');
            if ($transliterator !== null) {
                $result = $transliterator->transliterate($text);
                if ($result !== false) {
                    return self::stripCombiningMarks($result);
                }
            }
        }

        return self::stripCombiningMarks($text);
    }

    /**
     * Regex fragment that matches the query accent-insensitively, for
     * highlighting matches in the original (accented) text.
     */
    public static function highlightPattern(string $query): string
    {
        $variants = [
            'a' => 'aàáâãäåāăąǎạảấầẩẫậắằẳẵặæ',
            'e' => 'eèéêëēĕėęěẹẻẽếềểễệ',
            'i' => 'iìíîïĩīĭįıịỉ',
            'o' => 'oòóôõöøōŏőọỏốồổỗộớờởỡợœ',
            'u' => 'uùúûüũūŭůűųụủứừửữự',
            'c' => 'cçćĉċč',
            'n' => 'nñńņň',
            's' => 'sśŝşšș',
            'y' => 'yýÿŷ',
            'z' => 'zźżž',
            'l' => 'lĺļľŀł',
            'r' => 'rŕř',
            'g' => 'gĝğġģ',
            't' => 'tţťț',
            'd' => 'dďđð',
        ];

        $pattern = '';
        foreach (mb_str_split(mb_strtolower($query, 'UTF-8')) as $char) {
            $pattern .= isset($variants[$char])
                ? '[' . $variants[$char] . mb_strtoupper($variants[$char], 'UTF-8') . ']'
                : preg_quote($char, '/');
        }
        return $pattern;
    }

    private static function stripCombiningMarks(string $text): string
    {
        if (class_exists(Normalizer::class)) {
            $decomposed = Normalizer::normalize($text, Normalizer::FORM_D);
            if ($decomposed !== false) {
                $stripped = preg_replace('/\p{Mn}+/u', '', $decomposed);
                if ($stripped !== null) {
                    return $stripped;
                }
            }
        }
        return $text;
    }
}
