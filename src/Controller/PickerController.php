<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\BibleRepositoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

/**
 * Serves the version/book picker modals as HTML fragments so the main
 * pages no longer embed all 75 versions + 73 books on every request.
 * The fragments are fetched lazily by app.js on first picker use.
 */
final class PickerController
{
    public function __construct(
        private readonly BibleRepositoryInterface $bibleRepo,
        private readonly WebViewRenderer $viewRenderer,
    ) {}

    public function version(ServerRequestInterface $request): ResponseInterface
    {
        return $this->viewRenderer
            ->renderPartial('bible/_version_modal', [
                'versions' => $this->bibleRepo->getVersions(),
            ])
            ->withHeader('Cache-Control', 'public, max-age=300');
    }

    public function book(ServerRequestInterface $request): ResponseInterface
    {
        $versionId = (int) ($request->getQueryParams()['v'] ?? 0);

        return $this->viewRenderer
            ->renderPartial('bible/_book_modal', [
                'books' => $this->bibleRepo->getBooks(),
                'currentVersion' => $this->bibleRepo->getVersionById($versionId),
            ])
            ->withHeader('Cache-Control', 'public, max-age=300');
    }
}
