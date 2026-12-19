<?php

declare(strict_types=1);

namespace App\Web;

use Yiisoft\Aliases\Aliases;

final class AssetHelper
{
    private readonly string $publicDir;

    public function __construct(Aliases $aliases)
    {
        $this->publicDir = $aliases->get('@public');
    }

    public function url(string $path): string
    {
        $normalizedPath = '/' . ltrim($path, '/');
        $file = $this->publicDir . $normalizedPath;
        $version = is_file($file) ? (string) filemtime($file) : '1';

        return $normalizedPath . '?v=' . $version;
    }
}
