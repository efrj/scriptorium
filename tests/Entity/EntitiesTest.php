<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Book;
use App\Entity\Verse;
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
