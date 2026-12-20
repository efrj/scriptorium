<?php

declare(strict_types=1);

namespace App\Tests\I18n;

use App\Entity\Book;
use App\I18n\BookTranslations;
use PHPUnit\Framework\TestCase;

final class BookTranslationsTest extends TestCase
{
    public function testEverySupportedLanguageCoversAll73Books(): void
    {
        $languages = BookTranslations::supportedLanguages();
        self::assertGreaterThanOrEqual(12, count($languages));

        foreach ($languages as $lang) {
            for ($bookId = 1; $bookId <= 73; $bookId++) {
                $name = BookTranslations::getName($bookId, $lang);
                $abbr = BookTranslations::getAbbreviation($bookId, $lang);
                self::assertNotNull($name, "Missing book #{$bookId} name for language '{$lang}'");
                self::assertNotSame('', trim($name), "Empty book #{$bookId} name for language '{$lang}'");
                self::assertNotNull($abbr, "Missing book #{$bookId} abbreviation for language '{$lang}'");
                self::assertNotSame('', trim($abbr), "Empty book #{$bookId} abbreviation for language '{$lang}'");
            }
        }
    }

    public function testBookResolvesLocalizedNamesAndAbbreviationsAcrossLanguages(): void
    {
        $john = new Book(43, 2, 4, 'John', 'Joh', 'João', 'jo', 21);

        self::assertSame('João', $john->getDisplayName('pt'));
        self::assertSame('João', $john->getDisplayName('pt-PT'));
        self::assertSame('John', $john->getDisplayName('en'));
        self::assertSame('John', $john->getDisplayName('en-US'));
        self::assertSame('Juan', $john->getDisplayName('es'));
        self::assertSame('Jean', $john->getDisplayName('fr'));
        self::assertSame('Johannes', $john->getDisplayName('de'));
        self::assertSame('Giovanni', $john->getDisplayName('it'));
        self::assertSame('Ioannes', $john->getDisplayName('la'));
        self::assertSame('От Иоанна', $john->getDisplayName('ru'));
        self::assertSame('约翰福音', $john->getDisplayName('zh'));
        self::assertSame('ヨハネによる福音書', $john->getDisplayName('ja'));
        self::assertSame('요한복음', $john->getDisplayName('ko'));
        self::assertSame('יוחנן', $john->getDisplayName('he'));

        self::assertSame('Jn', $john->getDisplayAbbreviation('es'));
        self::assertSame('Joh', $john->getDisplayAbbreviation('de'));
        self::assertSame('Gv', $john->getDisplayAbbreviation('it'));

        // Unmapped language falls back gracefully to Portuguese display name.
        self::assertSame('João', $john->getDisplayName('chr'));
    }
}
