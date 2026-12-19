<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Web\AssetHelper;
use PHPUnit\Framework\TestCase;
use Yiisoft\Aliases\Aliases;

final class AssetHelperTest extends TestCase
{
    public function testAppendsFilemtimeForExistingAsset(): void
    {
        $publicDir = dirname(__DIR__, 2) . '/public';
        $helper = new AssetHelper(new Aliases(['@public' => $publicDir]));

        $expectedMtime = (string) filemtime($publicDir . '/css/style.css');
        self::assertSame('/css/style.css?v=' . $expectedMtime, $helper->url('/css/style.css'));
        self::assertSame('/css/style.css?v=' . $expectedMtime, $helper->url('css/style.css'));
    }

    public function testFallsBackToVersionOneForMissingAsset(): void
    {
        $publicDir = dirname(__DIR__, 2) . '/public';
        $helper = new AssetHelper(new Aliases(['@public' => $publicDir]));

        self::assertSame('/css/does-not-exist.css?v=1', $helper->url('/css/does-not-exist.css'));
    }
}
