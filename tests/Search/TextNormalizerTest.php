<?php

declare(strict_types=1);

namespace App\Tests\Search;

use App\Search\TextNormalizer;
use PHPUnit\Framework\TestCase;

final class TextNormalizerTest extends TestCase
{
    public function testNormalizesAsciiAndAccentedLatin(): void
    {
        self::assertSame('hello world', TextNormalizer::normalize('Hello WORLD'));
        self::assertSame('principio fe acao coracao', TextNormalizer::normalize('Princípio FÉ Ação Coração'));
        self::assertSame('uber ao', TextNormalizer::normalize('Über ÆŒ'));
    }

    public function testPreservesNonLatinScriptsWhileStrippingCombiningMarks(): void
    {
        // Cyrillic stays Cyrillic (important for PostgreSQL search parity).
        self::assertSame('в начале', TextNormalizer::normalize('В НАЧАЛЕ'));

        // Hebrew niqqud (combining marks) are stripped while consonants stay intact.
        self::assertSame('בראשית', TextNormalizer::normalize('בְּרֵאשִׁית'));
    }

    public function testPostgresTranslateMapIsAligned(): void
    {
        [$from, $to] = TextNormalizer::postgresTranslateChars();
        self::assertGreaterThan(0, mb_strlen($from, 'UTF-8'));
        self::assertSame(mb_strlen($from, 'UTF-8'), mb_strlen($to, 'UTF-8'));
    }

    public function testHighlightPatternMatchesBothAccentedAndPlainQueries(): void
    {
        $unaccented = '/(' . TextNormalizer::highlightPattern('principio') . ')/iu';
        self::assertSame(1, preg_match($unaccented, 'No princípio Deus criou'));
        self::assertSame(1, preg_match($unaccented, 'NO PRINCÍPIO'));

        // Searching WITH accents must still highlight unaccented or differently accented text.
        $accented = '/(' . TextNormalizer::highlightPattern('princípio') . ')/iu';
        self::assertSame(1, preg_match($accented, 'No principio sem acento'));
        self::assertSame(1, preg_match($accented, 'No princípio com acento'));

        // Non-Latin scripts highlight cleanly as well.
        $cyrillic = '/(' . TextNormalizer::highlightPattern('начале') . ')/iu';
        self::assertSame(1, preg_match($cyrillic, 'В начале сотворил Бог'));
    }
}
