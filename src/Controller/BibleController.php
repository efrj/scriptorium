<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Book;
use App\Entity\Version;
use App\Repository\BibleRepositoryInterface;
use HttpSoft\Message\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Http\Status;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final class BibleController
{
    private const DEFAULT_VERSION_CODE = 'ACRF';
    private const COMPARE_VERSION_CODES = ['ACRF', 'NVI', 'KJV'];
    private const SEARCH_PAGE_SIZE = 50;
    private const SEARCH_MIN_LENGTH = 2;

    public function __construct(
        private readonly BibleRepositoryInterface $bibleRepo,
        private readonly WebViewRenderer $viewRenderer,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    public function index(ServerRequestInterface $request, CurrentRoute $currentRoute): ResponseInterface
    {
        $queryParams = $request->getQueryParams();

        $versions = $this->bibleRepo->getVersions();
        $books = $this->bibleRepo->getBooks();
        $currentVersion = $this->resolveVersion($queryParams['v'] ?? null, $versions);
        $currentBook = $this->resolveBook($queryParams['b'] ?? null, $books);

        if ($currentVersion === null || $currentBook === null) {
            return $this->noDataResponse();
        }

        $totalChapters = $this->bibleRepo->getChaptersCount($currentBook->id, $currentVersion->id);
        $chapter = $this->clampChapter((int) ($queryParams['c'] ?? 1), $totalChapters);
        $highlightVerse = isset($queryParams['verse']) ? (int) $queryParams['verse'] : null;

        [$prevLink, $nextLink] = $this->prevNextLinks($books, $currentBook, $chapter, $totalChapters, $currentVersion);

        return $this->viewRenderer
            ->render('bible/index', [
                'versions' => $versions,
                'testaments' => $this->bibleRepo->getTestaments(),
                'books' => $books,
                'currentVersion' => $currentVersion,
                'currentBook' => $currentBook,
                'chapter' => $chapter,
                'totalChapters' => $totalChapters,
                'verses' => $this->bibleRepo->getVerses($currentVersion->id, $currentBook->id, $chapter),
                'highlightVerse' => $highlightVerse,
                'prevLink' => $prevLink,
                'nextLink' => $nextLink,
                'urlGenerator' => $this->urlGenerator,
                'currentRoute' => $currentRoute,
            ])
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }

    public function compare(ServerRequestInterface $request, CurrentRoute $currentRoute): ResponseInterface
    {
        $queryParams = $request->getQueryParams();

        $numColumns = max(1, min(3, (int) ($queryParams['cols'] ?? 3)));

        $versions = $this->bibleRepo->getVersions();
        $books = $this->bibleRepo->getBooks();
        $currentBook = $this->resolveBook($queryParams['b'] ?? null, $books);

        $versionIds = [];
        foreach (['v1', 'v2', 'v3'] as $i => $param) {
            $version = isset($queryParams[$param])
                ? $this->resolveVersion($queryParams[$param], $versions)
                : ($this->bibleRepo->getVersionByCode(self::COMPARE_VERSION_CODES[$i]) ?? $versions[$i] ?? $versions[0] ?? null);
            if ($version !== null) {
                $versionIds[$param] = $version->id;
            }
        }

        if ($currentBook === null || $versionIds === []) {
            return $this->noDataResponse();
        }

        $selectedVersionIds = array_slice(array_values($versionIds), 0, $numColumns);

        $totalChapters = 0;
        foreach ($selectedVersionIds as $vId) {
            $totalChapters = max($totalChapters, $this->bibleRepo->getChaptersCount($currentBook->id, $vId));
        }
        $chapter = $this->clampChapter((int) ($queryParams['c'] ?? 1), $totalChapters);
        $highlightVerse = isset($queryParams['verse']) ? (int) $queryParams['verse'] : null;
        $viewMode = ($queryParams['mode'] ?? 'columns') === 'verses' ? 'verses' : 'columns';

        $selectedVersions = [];
        foreach ($selectedVersionIds as $vId) {
            $version = $this->bibleRepo->getVersionById($vId);
            if ($version !== null) {
                $selectedVersions[$vId] = $version;
            }
        }

        $comparedVerses = $this->bibleRepo->compareChapter($selectedVersionIds, $currentBook->id, $chapter);

        // Side-by-side columns reuse the compared result instead of querying again.
        $columnsData = array_fill_keys($selectedVersionIds, []);
        foreach ($comparedVerses as $versesByVersion) {
            foreach ($versesByVersion as $vId => $verse) {
                if ($verse !== null) {
                    $columnsData[$vId][] = $verse;
                }
            }
        }

        $firstVersionId = $selectedVersionIds[0];

        return $this->viewRenderer
            ->render('bible/compare', [
                'versions' => $versions,
                'testaments' => $this->bibleRepo->getTestaments(),
                'books' => $books,
                'selectedVersions' => $selectedVersions,
                'selectedVersionIds' => $selectedVersionIds,
                'currentBook' => $currentBook,
                'chapter' => $chapter,
                'totalChapters' => $totalChapters,
                'highlightVerse' => $highlightVerse,
                'comparedVerses' => $comparedVerses,
                'columnsData' => $columnsData,
                'numColumns' => $numColumns,
                'viewMode' => $viewMode,
                'v1' => $versionIds['v1'] ?? $firstVersionId,
                'v2' => $versionIds['v2'] ?? $firstVersionId,
                'v3' => $versionIds['v3'] ?? $firstVersionId,
                'urlGenerator' => $this->urlGenerator,
                'currentRoute' => $currentRoute,
            ])
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }

    public function search(ServerRequestInterface $request, CurrentRoute $currentRoute): ResponseInterface
    {
        $queryParams = $request->getQueryParams();
        $query = trim((string) ($queryParams['q'] ?? ''));

        $versions = $this->bibleRepo->getVersions();
        $currentVersion = $this->resolveVersion($queryParams['v'] ?? null, $versions);

        if ($currentVersion === null) {
            return $this->noDataResponse();
        }

        $queryTooShort = $query !== '' && mb_strlen($query) < self::SEARCH_MIN_LENGTH;
        $total = 0;
        $totalPages = 1;
        $page = max(1, (int) ($queryParams['p'] ?? 1));
        $results = [];

        if ($query !== '' && !$queryTooShort) {
            $total = $this->bibleRepo->countSearch($currentVersion->id, $query);
            $totalPages = max(1, (int) ceil($total / self::SEARCH_PAGE_SIZE));
            $page = min($page, $totalPages);
            $results = $this->bibleRepo->search(
                $currentVersion->id,
                $query,
                self::SEARCH_PAGE_SIZE,
                ($page - 1) * self::SEARCH_PAGE_SIZE,
            );
        }

        return $this->viewRenderer
            ->render('bible/search', [
                'versions' => $versions,
                'currentVersion' => $currentVersion,
                'query' => $query,
                'queryTooShort' => $queryTooShort,
                'results' => $results,
                'total' => $total,
                'page' => $page,
                'totalPages' => $totalPages,
                'urlGenerator' => $this->urlGenerator,
                'currentRoute' => $currentRoute,
            ])
            ->withHeader('Cache-Control', 'public, max-age=300');
    }

    public function apiChapters(ServerRequestInterface $request): ResponseInterface
    {
        $queryParams = $request->getQueryParams();
        $bookId = (int) ($queryParams['b'] ?? 0);
        $versionId = isset($queryParams['v']) ? (int) $queryParams['v'] : null;

        if ($this->bibleRepo->getBookById($bookId) === null) {
            return $this->jsonResponse(['error' => 'Book not found'], Status::NOT_FOUND);
        }

        return $this->jsonResponse([
            'bookId' => $bookId,
            'chapters' => $this->bibleRepo->getChaptersCount($bookId, $versionId),
        ])->withHeader('Cache-Control', 'public, max-age=86400');
    }

    /**
     * @param Version[] $versions
     */
    private function resolveVersion(mixed $id, array $versions): ?Version
    {
        if ($id !== null && (int) $id > 0) {
            $version = $this->bibleRepo->getVersionById((int) $id);
            if ($version !== null) {
                return $version;
            }
        }

        return $this->bibleRepo->getVersionByCode(self::DEFAULT_VERSION_CODE) ?? $versions[0] ?? null;
    }

    /**
     * @param Book[] $books
     */
    private function resolveBook(mixed $id, array $books): ?Book
    {
        if ($id !== null && (int) $id > 0) {
            $book = $this->bibleRepo->getBookById((int) $id);
            if ($book !== null) {
                return $book;
            }
        }

        return $books[0] ?? null;
    }

    private function clampChapter(int $chapter, int $totalChapters): int
    {
        if ($chapter < 1) {
            return 1;
        }
        return $totalChapters > 0 ? min($chapter, $totalChapters) : $chapter;
    }

    /**
     * Previous/next chapter links following the canonical book order.
     *
     * @param Book[] $books
     * @return array{0: array{v: int, b: int, c: int}|null, 1: array{v: int, b: int, c: int}|null}
     */
    private function prevNextLinks(array $books, Book $currentBook, int $chapter, int $totalChapters, Version $version): array
    {
        $orderedBooks = array_values($books);
        $index = null;
        foreach ($orderedBooks as $i => $book) {
            if ($book->id === $currentBook->id) {
                $index = $i;
                break;
            }
        }

        $prevLink = null;
        if ($chapter > 1) {
            $prevLink = ['v' => $version->id, 'b' => $currentBook->id, 'c' => $chapter - 1];
        } elseif ($index !== null) {
            // Skip books this version does not contain (e.g. deuterocanonicals).
            for ($i = $index - 1; $i >= 0; $i--) {
                $prevChapters = $this->bibleRepo->getChaptersCount($orderedBooks[$i]->id, $version->id);
                if ($prevChapters > 0) {
                    $prevLink = ['v' => $version->id, 'b' => $orderedBooks[$i]->id, 'c' => $prevChapters];
                    break;
                }
            }
        }

        $nextLink = null;
        if ($chapter < $totalChapters) {
            $nextLink = ['v' => $version->id, 'b' => $currentBook->id, 'c' => $chapter + 1];
        } elseif ($index !== null) {
            for ($i = $index + 1, $n = count($orderedBooks); $i < $n; $i++) {
                if ($this->bibleRepo->getChaptersCount($orderedBooks[$i]->id, $version->id) > 0) {
                    $nextLink = ['v' => $version->id, 'b' => $orderedBooks[$i]->id, 'c' => 1];
                    break;
                }
            }
        }

        return [$prevLink, $nextLink];
    }

    private function noDataResponse(): ResponseInterface
    {
        return $this->viewRenderer
            ->render('site/no-data')
            ->withStatus(Status::SERVICE_UNAVAILABLE)
            ->withHeader('Cache-Control', 'no-store');
    }

    /** @param array<string, mixed> $data */
    private function jsonResponse(array $data, int $status = Status::OK): ResponseInterface
    {
        $response = new Response($status);
        $response->getBody()->write((string) json_encode($data));
        return $response->withHeader('Content-Type', 'application/json; charset=UTF-8');
    }
}
