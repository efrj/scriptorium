<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Book;
use App\Entity\Verse;
use App\Search\TextNormalizer;
use PHPUnit\Framework\TestCase;

final class EntitiesTest extends TestCase
{
    public function testCanonGroupClassifiesBooks(): void
    {
        self::assertSame('ot', new Book(1, 1, 1, 'Genesis', 'Gen')->canonGroup());
        self::assertSame('ot', new Book(39, 1, 39, 'Malachi', 'Mal')->canonGroup());
        self::assertSame('dc', new Book(67, 1, 40, 'Tobit', 'Tob')->canonGroup());
        self::assertSame('nt', new Book(40, 2, 1, 'Matthew', 'Mat')->canonGroup());
    }

    public function testBookSlugDisambiguatesJobFromJohn(): void
    {
        self::assertSame('job', new Book(18, 1, 18, 'Job', 'Job', 'Jó', 'jó')->getSlug());
        self::assertSame('jo', new Book(43, 2, 4, 'John', 'Joh', 'João', 'jo')->getSlug());
        self::assertSame('gn', new Book(1, 1, 1, 'Genesis', 'Gen', 'Gênesis', 'gn')->getSlug());
    }

    public function testTextNormalizerFoldsAccentsAndCase(): void
    {
        self::assertSame('principio fe acao coracao', TextNormalizer::normalize('Princípio FÉ Ação Coração'));
        [$from, $to] = TextNormalizer::postgresTranslateChars();
        self::assertSame(mb_strlen($from), mb_strlen($to), 'PostgreSQL translate map must stay aligned');
        self::assertSame(1, preg_match('/(' . TextNormalizer::highlightPattern('fe') . ')/iu', 'a Fé viva'));
    }

    public function testVerseDecodesLegacyEntitiesButKeepsPlainAmpersand(): void
    {
        $encoded = Verse::fromArray([
            'id' => 1, 'version_id' => 1, 'book_id' => 1, 'chapter' => 1, 'verse' => 1,
            'text' => 'Pão &amp; vinho &quot;sagrados&quot;',
        ]);
        self::assertSame('Pão & vinho "sagrados"', $encoded->text);

        $plain = Verse::fromArray([
            'id' => 2, 'version_id' => 1, 'book_id' => 1, 'chapter' => 1, 'verse' => 2,
            'text' => 'Tom & Jerry & friends',
        ]);
        self::assertSame('Tom & Jerry & friends', $plain->text);
    }
}
