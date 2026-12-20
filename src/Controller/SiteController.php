<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Version;
use App\Environment;
use App\Repository\BibleRepositoryInterface;
use HttpSoft\Message\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;
use Yiisoft\Http\Status;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final class SiteController
{
    private const DEFAULT_BASE_URL = 'https://scriptorium.sbs';
    private const DEFAULT_VERSION_CODE = 'ACRF';
    private const DEUTEROCANONICAL_VERSION_CODES = ['BAM', 'PASTORAL', 'CAP'];
    private const FEATURED_VERSION_CODES = ['acrf', 'nvi', 'ara', 'bam', 'kjv'];

    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly WebViewRenderer $viewRenderer,
        private readonly ?BibleRepositoryInterface $bibleRepo = null,
    ) {}

    public function index(): ResponseInterface
    {
        $url = $this->resolveDefaultReadUrl() ?? $this->urlGenerator->generate('bible.index');
        return (new Response(Status::FOUND))->withHeader('Location', $url);
    }

    /**
     * Renders the About page explaining the project, GitHub repository, and collaboration info.
     */
    public function about(): ResponseInterface
    {
        return $this->viewRenderer
            ->render('site/about')
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }

    public function sitemap(ServerRequestInterface $request): ResponseInterface
    {
        $baseUrl = $this->resolveBaseUrl($request);
        $entries = $this->buildSitemapEntries($baseUrl);

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($entries as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= "  <url>\n";
            $xml .= "    <loc>{$loc}</loc>\n";
            $xml .= "    <changefreq>{$entry['changefreq']}</changefreq>\n";
            $xml .= "    <priority>{$entry['priority']}</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";

        $response = new Response(Status::OK);
        $response->getBody()->write($xml);

        return $response
            ->withHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->withHeader('Cache-Control', 'public, max-age=3600');
    }

    private function resolveDefaultReadUrl(): ?string
    {
        if ($this->bibleRepo === null) {
            return null;
        }

        try {
            $versions = $this->bibleRepo->getVersions();
            $books = $this->bibleRepo->getBooks();
            if ($versions === [] || $books === []) {
                return null;
            }

            $version = $this->bibleRepo->getVersionByCode(self::DEFAULT_VERSION_CODE) ?? $versions[0];
            $firstBook = $books[0];

            return $this->urlGenerator->generate('bible.read', [
                'version' => $version->getSlug(),
                'book' => $firstBook->getSlug(),
                'chapter' => '1',
            ]);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Builds canonical 200-OK URLs for the sitemap: About, every version's
     * first available book, all 73 books in the primary reader, and all 73
     * books in the comparator. Falls back to static URLs if DB is unavailable.
     *
     * @return list<array{loc: string, changefreq: string, priority: string}>
     */
    private function buildSitemapEntries(string $baseUrl): array
    {
        $entries = [];
        $seen = [];
        $add = static function (string $path, string $changefreq, string $priority) use (&$entries, &$seen, $baseUrl): void {
            $loc = $baseUrl . $path;
            if (isset($seen[$loc])) {
                return;
            }
            $seen[$loc] = true;
            $entries[] = [
                'loc' => $loc,
                'changefreq' => $changefreq,
                'priority' => $priority,
            ];
        };

        $versions = [];
        $books = [];
        if ($this->bibleRepo !== null) {
            try {
                $versions = $this->bibleRepo->getVersions();
                $books = $this->bibleRepo->getBooks();
            } catch (Throwable) {
                $versions = [];
                $books = [];
            }
        }

        if ($versions === [] || $books === []) {
            $add($this->urlGenerator->generate('bible.index'), 'weekly', '1.0');
            $add($this->urlGenerator->generate('bible.compare'), 'weekly', '0.8');
            $add($this->urlGenerator->generate('site.about'), 'monthly', '0.7');
            return $entries;
        }

        $booksById = [];
        foreach ($books as $book) {
            $booksById[$book->id] = $book;
        }

        $primaryVersion = $this->bibleRepo->getVersionByCode(self::DEFAULT_VERSION_CODE) ?? $versions[0];
        $dcVersion = $this->resolveDeuterocanonicalVersion($primaryVersion);

        // 1. Primary home landing & About page.
        $add(
            $this->urlGenerator->generate('bible.read', [
                'version' => $primaryVersion->getSlug(),
                'book' => $books[0]->getSlug(),
                'chapter' => '1',
            ]),
            'weekly',
            '1.0',
        );
        $add($this->urlGenerator->generate('site.about'), 'monthly', '0.7');

        // 2. Entry chapter for every Bible translation (using its first populated book).
        foreach ($versions as $version) {
            $firstBookId = $this->bibleRepo->getFirstBookIdForVersion($version->id);
            $entryBook = ($firstBookId !== null ? ($booksById[$firstBookId] ?? null) : null) ?? $books[0];
            $priority = in_array($version->getSlug(), self::FEATURED_VERSION_CODES, true) ? '0.9' : '0.7';
            $add(
                $this->urlGenerator->generate('bible.read', [
                    'version' => $version->getSlug(),
                    'book' => $entryBook->getSlug(),
                    'chapter' => '1',
                ]),
                'monthly',
                $priority,
            );
        }

        // 3. All books in the primary Portuguese reader (using a 73-book edition for deuterocanonicals).
        foreach ($books as $book) {
            $version = $book->canonGroup() === 'dc' ? $dcVersion : $primaryVersion;
            $add(
                $this->urlGenerator->generate('bible.read', [
                    'version' => $version->getSlug(),
                    'book' => $book->getSlug(),
                    'chapter' => '1',
                ]),
                'monthly',
                '0.8',
            );
        }

        // 4. All books in the multi-version comparator.
        foreach ($books as $book) {
            $add(
                $this->urlGenerator->generate('bible.compare.read', [
                    'book' => $book->getSlug(),
                    'chapter' => '1',
                ]),
                'monthly',
                '0.7',
            );
        }

        return $entries;
    }

    private function resolveDeuterocanonicalVersion(Version $fallback): Version
    {
        if ($this->bibleRepo === null) {
            return $fallback;
        }

        foreach (self::DEUTEROCANONICAL_VERSION_CODES as $code) {
            $version = $this->bibleRepo->getVersionByCode($code);
            if ($version !== null) {
                return $version;
            }
        }

        return $fallback;
    }

    private function resolveBaseUrl(ServerRequestInterface $request): string
    {
        $configured = trim((string) Environment::get('APP_URL', ''));
        if ($configured !== '') {
            return rtrim($configured, '/');
        }

        $uri = $request->getUri();
        $host = $uri->getHost();
        if ($host === '') {
            return self::DEFAULT_BASE_URL;
        }

        $scheme = $uri->getScheme() !== '' ? $uri->getScheme() : 'https';
        $port = $uri->getPort();
        $defaultPort = ($scheme === 'https' && $port === 443) || ($scheme === 'http' && $port === 80);

        return $scheme . '://' . $host . ($port !== null && !$defaultPort ? ':' . $port : '');
    }
}
