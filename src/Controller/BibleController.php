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

    /**
     * Legacy / form-submission reader endpoint (/bible?v=...&b=...&c=...).
     * Redirects cleanly to the canonical friendly URL /biblia/{version}/{book}/{chapter}.
     */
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
        $highlightVerse = $this->parseHighlightVerse($queryParams['verse'] ?? null);

        $hasLegacyParams = isset($queryParams['v']) || isset($queryParams['b']) || isset($queryParams['c']);
        $status = $hasLegacyParams ? Status::MOVED_PERMANENTLY : Status::FOUND;

        return $this->redirectResponse(
            $this->readUrl($currentVersion, $currentBook, $chapter, $highlightVerse),
            $status,
        );
    }

    /**
     * Canonical friendly reader endpoint (/biblia/{version}/{book}/{chapter}).
     */
    public function read(ServerRequestInterface $request, CurrentRoute $currentRoute): ResponseInterface
    {
        $versions = $this->bibleRepo->getVersions();
        $books = $this->bibleRepo->getBooks();

        if ($versions === [] || $books === []) {
            return $this->noDataResponse();
        }

        $versionArg = (string) ($currentRoute->getArgument('version') ?? '');
        $bookArg = $currentRoute->getArgument('book');
        $chapterArg = $currentRoute->getArgument('chapter');
        $highlightVerse = $this->parseHighlightVerse($request->getQueryParams()['verse'] ?? null);

        $currentVersion = $this->bibleRepo->getVersionByCode($versionArg);
        if ($currentVersion === null) {
            return $this->notFoundResponse($currentRoute);
        }

        if ($bookArg === null) {
            $firstBookId = $this->bibleRepo->getFirstBookIdForVersion($currentVersion->id);
            $defaultBook = ($firstBookId !== null ? $this->bibleRepo->getBookById($firstBookId) : null) ?? $books[0];
            return $this->redirectResponse(
                $this->readUrl($currentVersion, $defaultBook, 1, $highlightVerse),
                Status::MOVED_PERMANENTLY,
            );
        }

        $currentBook = $this->bibleRepo->getBookBySlug($bookArg);
        if ($currentBook === null) {
            return $this->notFoundResponse($currentRoute);
        }

        $totalChapters = $this->bibleRepo->getChaptersCount($currentBook->id, $currentVersion->id);
        if ($chapterArg === null) {
            return $this->redirectResponse(
                $this->readUrl($currentVersion, $currentBook, 1, $highlightVerse),
                Status::MOVED_PERMANENTLY,
            );
        }

        $chapter = $this->clampChapter((int) $chapterArg, $totalChapters);

        // Enforce a single canonical URL per passage (lowercase slugs, clamped chapter).
        if (
            $versionArg !== $currentVersion->getSlug()
            || $bookArg !== $currentBook->getSlug()
            || $chapterArg !== (string) $chapter
        ) {
            return $this->redirectResponse(
                $this->readUrl($currentVersion, $currentBook, $chapter, $highlightVerse),
                Status::MOVED_PERMANENTLY,
            );
        }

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

    /**
     * Legacy / form-submission compare endpoint (/bible/compare?b=...&c=...&v1=...&v2=...&v3=...).
     * Redirects cleanly to the canonical friendly URL /comparar/{book}/{chapter}.
     */
    public function compare(ServerRequestInterface $request, CurrentRoute $currentRoute): ResponseInterface
    {
        $queryParams = $request->getQueryParams();
        $numColumns = max(1, min(3, (int) ($queryParams['cols'] ?? 3)));

        $versions = $this->bibleRepo->getVersions();
        $books = $this->bibleRepo->getBooks();
        $currentBook = $this->resolveBook($queryParams['b'] ?? null, $books);

        $selectedVersions = [];
        foreach (['v1', 'v2', 'v3'] as $i => $param) {
            $version = isset($queryParams[$param])
                ? $this->resolveVersion($queryParams[$param], $versions)
                : ($this->bibleRepo->getVersionByCode(self::COMPARE_VERSION_CODES[$i]) ?? $versions[$i] ?? $versions[0] ?? null);
            if ($version !== null) {
                $selectedVersions[] = $version;
            }
        }

        if ($currentBook === null || $selectedVersions === []) {
            return $this->noDataResponse();
        }

        $selectedVersions = array_slice($selectedVersions, 0, $numColumns);

        $totalChapters = 0;
        foreach ($selectedVersions as $ver) {
            $totalChapters = max($totalChapters, $this->bibleRepo->getChaptersCount($currentBook->id, $ver->id));
        }
        $chapter = $this->clampChapter((int) ($queryParams['c'] ?? 1), $totalChapters);
        $highlightVerse = $this->parseHighlightVerse($queryParams['verse'] ?? null);
        $viewMode = ($queryParams['mode'] ?? 'columns') === 'verses' ? 'verses' : 'columns';

        $status = $queryParams !== [] ? Status::MOVED_PERMANENTLY : Status::FOUND;

        return $this->redirectResponse(
            $this->compareUrl($currentBook, $chapter, $selectedVersions, $viewMode, $highlightVerse),
            $status,
        );
    }

    /**
     * Canonical friendly compare endpoint (/comparar/{book}/{chapter}?v=acrf,nvi,kjv).
     */
    public function compareFriendly(ServerRequestInterface $request, CurrentRoute $currentRoute): ResponseInterface
    {
        $versions = $this->bibleRepo->getVersions();
        $books = $this->bibleRepo->getBooks();

        if ($versions === [] || $books === []) {
            return $this->noDataResponse();
        }

        $bookArg = (string) ($currentRoute->getArgument('book') ?? '');
        $chapterArg = $currentRoute->getArgument('chapter');
        $queryParams = $request->getQueryParams();

        $currentBook = $this->bibleRepo->getBookBySlug($bookArg);
        if ($currentBook === null) {
            return $this->notFoundResponse($currentRoute);
        }

        $selectedVersionList = $this->resolveCompareVersionsFromQuery($queryParams['v'] ?? null, $versions);
        $numColumns = count($selectedVersionList);
        $selectedVersionIds = array_map(static fn(Version $v): int => $v->id, $selectedVersionList);

        $totalChapters = 0;
        foreach ($selectedVersionIds as $vId) {
            $totalChapters = max($totalChapters, $this->bibleRepo->getChaptersCount($currentBook->id, $vId));
        }

        $highlightVerse = $this->parseHighlightVerse($queryParams['verse'] ?? null);
        $viewMode = ($queryParams['mode'] ?? 'columns') === 'verses' ? 'verses' : 'columns';

        if ($chapterArg === null) {
            return $this->redirectResponse(
                $this->compareUrl($currentBook, 1, $selectedVersionList, $viewMode, $highlightVerse),
                Status::MOVED_PERMANENTLY,
            );
        }

        $chapter = $this->clampChapter((int) $chapterArg, $totalChapters);
        if ($bookArg !== $currentBook->getSlug() || $chapterArg !== (string) $chapter) {
            return $this->redirectResponse(
                $this->compareUrl($currentBook, $chapter, $selectedVersionList, $viewMode, $highlightVerse),
                Status::MOVED_PERMANENTLY,
            );
        }

        $selectedVersions = [];
        foreach ($selectedVersionList as $ver) {
            $selectedVersions[$ver->id] = $ver;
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

        $defaultCompareVersions = $this->defaultCompareVersions($versions);
        $v1 = $selectedVersionIds[0];
        $v2 = $selectedVersionIds[1] ?? ($defaultCompareVersions[1]->id ?? $v1);
        $v3 = $selectedVersionIds[2] ?? ($defaultCompareVersions[2]->id ?? $v1);

        $compareQuery = $this->compareQueryParams($selectedVersionList, $viewMode, null);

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
                'v1' => $v1,
                'v2' => $v2,
                'v3' => $v3,
                'compareQuery' => $compareQuery,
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

    /**
     * @param non-empty-array<int, Version> $versions
     * @return non-empty-list<Version>
     */
    private function resolveCompareVersionsFromQuery(mixed $rawVersions, array $versions): array
    {
        $resolved = [];
        if (is_string($rawVersions) && trim($rawVersions) !== '') {
            foreach (explode(',', $rawVersions) as $code) {
                $code = trim($code);
                if ($code === '') {
                    continue;
                }
                $version = $this->bibleRepo->getVersionByCode($code);
                if ($version !== null) {
                    $resolved[] = $version;
                }
                if (count($resolved) === 3) {
                    break;
                }
            }
        }

        if ($resolved !== []) {
            return $resolved;
        }

        return $this->defaultCompareVersions($versions);
    }

    /**
     * @param non-empty-array<int, Version> $versions
     * @return non-empty-list<Version>
     */
    private function defaultCompareVersions(array $versions): array
    {
        $ordered = array_values($versions);
        $defaults = [];
        foreach (self::COMPARE_VERSION_CODES as $i => $code) {
            $version = $this->bibleRepo->getVersionByCode($code) ?? $ordered[$i] ?? $ordered[0];
            $defaults[] = $version;
        }

        return $defaults;
    }

    private function clampChapter(int $chapter, int $totalChapters): int
    {
        if ($chapter < 1) {
            return 1;
        }
        return $totalChapters > 0 ? min($chapter, $totalChapters) : $chapter;
    }

    private function parseHighlightVerse(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $verse = (int) $value;
        return $verse > 0 ? $verse : null;
    }

    private function readUrl(Version $version, Book $book, int $chapter, ?int $highlightVerse = null): string
    {
        $query = $highlightVerse !== null ? ['verse' => $highlightVerse] : [];
        return $this->urlGenerator->generate(
            'bible.read',
            [
                'version' => $version->getSlug(),
                'book' => $book->getSlug(),
                'chapter' => (string) $chapter,
            ],
            $query,
        );
    }

    /**
     * @param list<Version> $selectedVersions
     */
    private function compareUrl(
        Book $book,
        int $chapter,
        array $selectedVersions,
        string $viewMode,
        ?int $highlightVerse = null,
    ): string {
        return $this->urlGenerator->generate(
            'bible.compare.read',
            [
                'book' => $book->getSlug(),
                'chapter' => (string) $chapter,
            ],
            $this->compareQueryParams($selectedVersions, $viewMode, $highlightVerse),
        );
    }

    /**
     * @param list<Version> $selectedVersions
     * @return array<string, string|int>
     */
    private function compareQueryParams(array $selectedVersions, string $viewMode, ?int $highlightVerse): array
    {
        $slugs = array_map(static fn(Version $v): string => $v->getSlug(), $selectedVersions);
        $defaultSlugs = array_map('strtolower', self::COMPARE_VERSION_CODES);

        $query = [];
        if ($slugs !== $defaultSlugs) {
            $query['v'] = implode(',', $slugs);
        }
        if ($viewMode === 'verses') {
            $query['mode'] = 'verses';
        }
        if ($highlightVerse !== null) {
            $query['verse'] = $highlightVerse;
        }

        return $query;
    }

    /**
     * Previous/next chapter links following the canonical book order.
     *
     * @param Book[] $books
     * @return array{0: array{version: string, book: string, chapter: int}|null, 1: array{version: string, book: string, chapter: int}|null}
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

        $versionSlug = $version->getSlug();
        $prevLink = null;
        if ($chapter > 1) {
            $prevLink = ['version' => $versionSlug, 'book' => $currentBook->getSlug(), 'chapter' => $chapter - 1];
        } elseif ($index !== null) {
            // Skip books this version does not contain (e.g. deuterocanonicals).
            for ($i = $index - 1; $i >= 0; $i--) {
                $prevChapters = $this->bibleRepo->getChaptersCount($orderedBooks[$i]->id, $version->id);
                if ($prevChapters > 0) {
                    $prevLink = ['version' => $versionSlug, 'book' => $orderedBooks[$i]->getSlug(), 'chapter' => $prevChapters];
                    break;
                }
            }
        }

        $nextLink = null;
        if ($chapter < $totalChapters) {
            $nextLink = ['version' => $versionSlug, 'book' => $currentBook->getSlug(), 'chapter' => $chapter + 1];
        } elseif ($index !== null) {
            for ($i = $index + 1, $n = count($orderedBooks); $i < $n; $i++) {
                if ($this->bibleRepo->getChaptersCount($orderedBooks[$i]->id, $version->id) > 0) {
                    $nextLink = ['version' => $versionSlug, 'book' => $orderedBooks[$i]->getSlug(), 'chapter' => 1];
                    break;
                }
            }
        }

        return [$prevLink, $nextLink];
    }

    private function redirectResponse(string $location, int $status): ResponseInterface
    {
        return (new Response($status))->withHeader('Location', $location);
    }

    private function notFoundResponse(CurrentRoute $currentRoute): ResponseInterface
    {
        return $this->viewRenderer
            ->render(dirname(__DIR__) . '/Web/NotFound/template', [
                'urlGenerator' => $this->urlGenerator,
                'currentRoute' => $currentRoute,
            ])
            ->withStatus(Status::NOT_FOUND);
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
