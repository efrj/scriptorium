<?php

declare(strict_types=1);

namespace App\Search;

use Normalizer;

/**
 * Folds text for accent-insensitive search: lowercases and strips
 * diacritics (Latin accents, Hebrew niqqud, etc.) while preserving
 * non-Latin scripts so that, for example, "principio" finds "princípio"
 * and Cyrillic/CJK/Hebrew queries continue to match across all drivers.
 */
final class TextNormalizer
{
    /**
     * Lowercase accented Latin characters grouped by their plain ASCII base.
     * Shared by PostgreSQL translate(), SQLite folding, and highlight regexes.
     *
     * @var array<string, string>
     */
    private const ACCENT_GROUPS = [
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

    /** @var array{0: string, 1: string}|null */
    private static ?array $postgresChars = null;

    /** @var array<string, string>|null */
    private static ?array $latinFoldMap = null;

    /**
     * Accent map for PostgreSQL translate(): [accented chars, plain chars].
     * Applied after lower(), so only lowercase forms are needed.
     *
     * @return array{0: string, 1: string}
     */
    public static function postgresTranslateChars(): array
    {
        if (self::$postgresChars !== null) {
            return self::$postgresChars;
        }

        $from = '';
        $to = '';
        foreach (self::ACCENT_GROUPS as $plain => $accented) {
            $from .= $accented;
            $to .= str_repeat($plain, mb_strlen($accented, 'UTF-8'));
        }

        return self::$postgresChars = [$from, $to];
    }

    public static function normalize(string $text): string
    {
        if (!preg_match('/[\x80-\xFF]/', $text)) {
            return strtolower($text);
        }

        $folded = strtr($text, self::latinFoldMap());
        if (!preg_match('/[\x80-\xFF]/', $folded)) {
            return strtolower($folded);
        }

        return self::stripCombiningMarks(mb_strtolower($folded, 'UTF-8'));
    }

    /**
     * Regex fragment that matches the query accent-insensitively, for
     * highlighting matches in the original (accented) text.
     */
    public static function highlightPattern(string $query): string
    {
        $normalized = self::normalize($query);
        $pattern = '';

        foreach (mb_str_split($normalized) as $char) {
            if (isset(self::ACCENT_GROUPS[$char])) {
                $chars = $char . self::ACCENT_GROUPS[$char];
                $pattern .= '[' . $chars . mb_strtoupper($chars, 'UTF-8') . ']';
            } else {
                $pattern .= preg_quote($char, '/');
            }
        }

        return $pattern;
    }

    /**
     * @return array<string, string>
     */
    private static function latinFoldMap(): array
    {
        if (self::$latinFoldMap !== null) {
            return self::$latinFoldMap;
        }

        $map = [];
        foreach (self::ACCENT_GROUPS as $plain => $accented) {
            foreach (mb_str_split($accented) as $ch) {
                $map[$ch] = $plain;
                $map[mb_strtoupper($ch, 'UTF-8')] = $plain;
            }
        }

        return self::$latinFoldMap = $map;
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
