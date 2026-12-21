<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\BibleController;
use App\Controller\PickerController;
use App\Controller\SiteController;
use App\Db\ConnectionFactory;
use App\Repository\BibleRepository;
use App\Web\AssetHelper;
use App\Web\LayoutHelper;
use App\Web\NotFound\NotFoundHandler;
use HttpSoft\Message\ResponseFactory;
use HttpSoft\Message\ServerRequest;
use HttpSoft\Message\StreamFactory;
use HttpSoft\Message\Uri;
use PHPUnit\Framework\TestCase;
use Yiisoft\Aliases\Aliases;
use Yiisoft\Db\Driver\Pdo\AbstractPdoConnection;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\FastRoute\UrlGenerator;
use Yiisoft\Router\Route;
use Yiisoft\Router\RouteCollection;
use Yiisoft\Router\RouteCollector;
use Yiisoft\View\WebView;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final class HttpControllersTest extends TestCase
{
    private BibleRepository $repo;
    private WebViewRenderer $viewRenderer;
    private UrlGenerator $urlGenerator;
    private CurrentRoute $currentRoute;

    protected function setUp(): void
    {
        $this->repo = $this->createSeededRepository(seedData: true);
        [$this->viewRenderer, $this->urlGenerator, $this->currentRoute] = $this->createWebStack();
    }

    public function testSiteIndexRedirectsToFriendlyBibleUrl(): void
    {
        $controller = new SiteController($this->urlGenerator, $this->viewRenderer, $this->repo);
        $response = $controller->index();

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/biblia/acrf/gn/1', $response->getHeaderLine('Location'));
    }

    public function testSiteAboutRendersOpenGraphCanonicalAndCacheControl(): void
    {
        $controller = new SiteController($this->urlGenerator, $this->viewRenderer, $this->repo);
        $response = $controller->about();
        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('max-age=3600', $response->getHeaderLine('Cache-Control'));
        self::assertStringContainsString('Sobre o Scriptorium', $body);
        self::assertStringContainsString('property="og:title"', $body);
        self::assertStringContainsString('rel="canonical"', $body);
        self::assertStringContainsString('contato@scriptorium.sbs', $body);
    }

    public function testSiteSitemapIncludesFriendlyVersionsBooksAndCompareUrls(): void
    {
        $controller = new SiteController($this->urlGenerator, $this->viewRenderer, $this->repo);
        $request = new ServerRequest(uri: new Uri('https://scriptorium.sbs/sitemap.xml'));
        $response = $controller->sitemap($request);
        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('application/xml', $response->getHeaderLine('Content-Type'));
        self::assertStringContainsString('<loc>https://scriptorium.sbs/biblia/acrf/gn/1</loc>', $body);
        self::assertStringContainsString('<loc>https://scriptorium.sbs/biblia/kjv/gn/1</loc>', $body);
        self::assertStringContainsString('<loc>https://scriptorium.sbs/biblia/acrf/job/1</loc>', $body);
        self::assertStringContainsString('<loc>https://scriptorium.sbs/comparar/gn/1</loc>', $body);
        self::assertStringContainsString('<loc>https://scriptorium.sbs/about</loc>', $body);
    }

    public function testLegacyBibleIndexRedirects301ToFriendlyUrlWithClampedChapter(): void
    {
        $controller = new BibleController($this->repo, $this->viewRenderer, $this->urlGenerator);
        $request = new ServerRequest(queryParams: ['v' => '1', 'b' => '1', 'c' => '999', 'verse' => '1']);
        $response = $controller->index($request, $this->currentRoute);

        self::assertSame(301, $response->getStatusCode());
        self::assertSame('/biblia/acrf/gn/2?verse=1', $response->getHeaderLine('Location'));
    }

    public function testFriendlyBibleReadRendersCanonicalPassageAndFriendlyLinks(): void
    {
        $controller = new BibleController($this->repo, $this->viewRenderer, $this->urlGenerator);
        $route = $this->matchedRoute('bible.read', ['version' => 'acrf', 'book' => 'gn', 'chapter' => '2']);
        $response = $controller->read(new ServerRequest(), $route);
        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('public, max-age=3600', $response->getHeaderLine('Cache-Control'));
        self::assertStringContainsString('Segundo capítulo', $body);
        self::assertStringContainsString('href="https://scriptorium.sbs/biblia/acrf/gn/2"', $body);
        self::assertStringContainsString('Gênesis capítulo 2', $body);
        self::assertStringContainsString('btn-copy-verse-link', $body);
        self::assertStringContainsString('data-verse-url="/biblia/acrf/gn/2?verse=1"', $body);
        self::assertStringContainsString('data-nav-prev="true"', $body);
        self::assertStringContainsString('href="/biblia/acrf/gn/1"', $body);
        self::assertStringNotContainsString('onchange=', $body);
        self::assertStringNotContainsString('onclick=', $body);
    }

    public function testFriendlyBibleReadRedirectsNonCanonicalCaseAliasAndOutOfRangeChapter(): void
    {
        $controller = new BibleController($this->repo, $this->viewRenderer, $this->urlGenerator);

        // Uppercase version + English book abbreviation + chapter overflow -> 301 to canonical URL.
        $route = $this->matchedRoute('bible.read', ['version' => 'ACRF', 'book' => 'Gen', 'chapter' => '99']);
        $response = $controller->read(new ServerRequest(), $route);
        self::assertSame(301, $response->getStatusCode());
        self::assertSame('/biblia/acrf/gn/2', $response->getHeaderLine('Location'));

        // Accented "jó" redirects cleanly to canonical "job".
        $jobRoute = $this->matchedRoute('bible.read', ['version' => 'acrf', 'book' => 'jó', 'chapter' => '1']);
        $jobResponse = $controller->read(new ServerRequest(), $jobRoute);
        self::assertSame(301, $jobResponse->getStatusCode());
        self::assertSame('/biblia/acrf/job/1', $jobResponse->getHeaderLine('Location'));
    }

    public function testFriendlyBibleReadReturns404ForUnknownVersionOrBook(): void
    {
        $controller = new BibleController($this->repo, $this->viewRenderer, $this->urlGenerator);

        $badVersion = $controller->read(
            new ServerRequest(),
            $this->matchedRoute('bible.read', ['version' => 'unknown', 'book' => 'gn', 'chapter' => '1']),
        );
        self::assertSame(404, $badVersion->getStatusCode());

        $badBook = $controller->read(
            new ServerRequest(),
            $this->matchedRoute('bible.read', ['version' => 'acrf', 'book' => 'nonexistent', 'chapter' => '1']),
        );
        self::assertSame(404, $badBook->getStatusCode());
    }

    public function testBibleIndexReturns503WhenDatabaseHasNoData(): void
    {
        $emptyRepo = $this->createSeededRepository(seedData: false);
        $controller = new BibleController($emptyRepo, $this->viewRenderer, $this->urlGenerator);

        $response = $controller->index(new ServerRequest(), $this->currentRoute);

        self::assertSame(503, $response->getStatusCode());
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
    }

    public function testLegacyCompareRedirects301ToFriendlyCompareUrl(): void
    {
        $controller = new BibleController($this->repo, $this->viewRenderer, $this->urlGenerator);
        $response = $controller->compare(
            new ServerRequest(queryParams: ['b' => '1', 'c' => '1', 'cols' => '2', 'v1' => '1', 'v2' => '2', 'mode' => 'verses']),
            $this->currentRoute,
        );

        self::assertSame(301, $response->getStatusCode());
        self::assertSame('/comparar/gn/1?v=acrf%2Ckjv&mode=verses', $response->getHeaderLine('Location'));
    }

    public function testFriendlyCompareRendersBothModes(): void
    {
        $controller = new BibleController($this->repo, $this->viewRenderer, $this->urlGenerator);
        $route = $this->matchedRoute('bible.compare.read', ['book' => 'gn', 'chapter' => '1']);

        $columnsResponse = $controller->compareFriendly(
            new ServerRequest(queryParams: ['v' => 'acrf,kjv', 'mode' => 'columns']),
            $route,
        );
        $columnsBody = (string) $columnsResponse->getBody();
        self::assertSame(200, $columnsResponse->getStatusCode());
        self::assertSame('public, max-age=3600', $columnsResponse->getHeaderLine('Cache-Control'));
        self::assertStringContainsString('No princípio Deus criou', $columnsBody);
        self::assertStringContainsString('rel="canonical"', $columnsBody);

        $versesResponse = $controller->compareFriendly(
            new ServerRequest(queryParams: ['v' => 'acrf,kjv', 'mode' => 'verses']),
            $route,
        );
        self::assertSame(200, $versesResponse->getStatusCode());
        self::assertStringContainsString('In the beginning', (string) $versesResponse->getBody());
    }

    public function testBibleSearchEnforcesMinLengthAndNoindexAndLinksToFriendlyUrls(): void
    {
        $controller = new BibleController($this->repo, $this->viewRenderer, $this->urlGenerator);

        $shortResponse = $controller->search(
            new ServerRequest(queryParams: ['v' => '1', 'q' => 'a']),
            $this->currentRoute,
        );
        $shortBody = (string) $shortResponse->getBody();
        self::assertSame(200, $shortResponse->getStatusCode());
        self::assertStringContainsString('Digite ao menos 2 caracteres', $shortBody);
        self::assertStringContainsString('content="noindex, follow"', $shortBody);

        $matchResponse = $controller->search(
            new ServerRequest(queryParams: ['v' => '1', 'q' => 'principio']),
            $this->currentRoute,
        );
        $matchBody = (string) $matchResponse->getBody();
        self::assertSame(200, $matchResponse->getStatusCode());
        self::assertSame('public, max-age=300', $matchResponse->getHeaderLine('Cache-Control'));
        self::assertStringContainsString('<mark', $matchBody);
        self::assertStringContainsString('href="/biblia/acrf/gn/1?verse=1"', $matchBody);
        self::assertStringContainsString('href="/comparar/gn/1?verse=1"', $matchBody);
    }

    public function testApiChaptersReturnsJsonAnd404ForUnknownBook(): void
    {
        $controller = new BibleController($this->repo, $this->viewRenderer, $this->urlGenerator);

        $ok = $controller->apiChapters(new ServerRequest(queryParams: ['b' => '1', 'v' => '1']));
        self::assertSame(200, $ok->getStatusCode());
        self::assertSame('public, max-age=86400', $ok->getHeaderLine('Cache-Control'));
        self::assertSame(['bookId' => 1, 'chapters' => 2], json_decode((string) $ok->getBody(), true));

        $notFound = $controller->apiChapters(new ServerRequest(queryParams: ['b' => '999']));
        self::assertSame(404, $notFound->getStatusCode());
        self::assertSame(['error' => 'Book not found'], json_decode((string) $notFound->getBody(), true));
    }

    public function testPickerControllerReturnsCachedJsonPayloads(): void
    {
        $controller = new PickerController($this->repo);

        $versions = $controller->version(new ServerRequest());
        self::assertSame(200, $versions->getStatusCode());
        self::assertStringContainsString('application/json', $versions->getHeaderLine('Content-Type'));
        self::assertSame('public, max-age=3600', $versions->getHeaderLine('Cache-Control'));
        $versionsPayload = json_decode((string) $versions->getBody(), true);
        self::assertIsArray($versionsPayload);
        self::assertCount(4, $versionsPayload['groups']);
        self::assertSame('ACRF', $versionsPayload['items'][0]['code']);
        self::assertSame('pt', $versionsPayload['items'][0]['group']);

        $books = $controller->book(new ServerRequest(queryParams: ['v' => '1']));
        self::assertSame(200, $books->getStatusCode());
        self::assertStringContainsString('application/json', $books->getHeaderLine('Content-Type'));
        self::assertSame('public, max-age=3600', $books->getHeaderLine('Cache-Control'));
        $booksPayload = json_decode((string) $books->getBody(), true);
        self::assertIsArray($booksPayload);
        self::assertCount(3, $booksPayload['groups']);
        self::assertSame('Gênesis', $booksPayload['items'][0]['name']);
        self::assertSame('at', $booksPayload['items'][0]['group']);
    }

    public function testNotFoundHandlerReturns404(): void
    {
        $handler = new NotFoundHandler($this->urlGenerator, $this->currentRoute, $this->viewRenderer);
        $response = $handler->handle(new ServerRequest());

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('404', (string) $response->getBody());
    }

    /**
     * @param array<string, string> $arguments
     */
    private function matchedRoute(string $name, array $arguments): CurrentRoute
    {
        $currentRoute = new CurrentRoute();
        $currentRoute->setRouteWithArguments(Route::get('/')->name($name), $arguments);
        return $currentRoute;
    }

    private function createSeededRepository(bool $seedData): BibleRepository
    {
        $connection = ConnectionFactory::create([
            'driver' => 'sqlite',
            'host' => '',
            'port' => '',
            'database' => '',
            'username' => '',
            'password' => '',
            'sqlitePath' => ':memory:',
        ]);
        self::assertInstanceOf(AbstractPdoConnection::class, $connection);

        $pdo = $connection->getActivePDO();
        $pdo->exec('CREATE TABLE testaments (id INTEGER PRIMARY KEY, name VARCHAR(50) NOT NULL, name_pt VARCHAR(50) NOT NULL)');
        $pdo->exec('CREATE TABLE books (id INTEGER PRIMARY KEY, testament_id INTEGER NOT NULL, position INTEGER NOT NULL, name VARCHAR(100) NOT NULL, abbreviation VARCHAR(10) NOT NULL, name_pt VARCHAR(100) NOT NULL, abbreviation_pt VARCHAR(10) NOT NULL, chapters_count INTEGER DEFAULT 0)');
        $pdo->exec('CREATE TABLE versions (id INTEGER PRIMARY KEY, code VARCHAR(20) NOT NULL, name VARCHAR(150) NOT NULL, language VARCHAR(10) NOT NULL)');
        $pdo->exec('CREATE TABLE verses (id INTEGER PRIMARY KEY, version_id INTEGER NOT NULL, book_id INTEGER NOT NULL, chapter INTEGER NOT NULL, verse INTEGER NOT NULL, text TEXT NOT NULL)');

        if ($seedData) {
            $pdo->exec("INSERT INTO testaments VALUES (1,'Old','Antigo'),(2,'New','Novo')");
            $pdo->exec("INSERT INTO books VALUES (1,1,1,'Genesis','Gen','Gênesis','gn',2),(18,1,18,'Job','Job','Jó','jó',1)");
            $pdo->exec("INSERT INTO versions VALUES (1,'ACRF','Almeida Fiel','pt'),(2,'KJV','King James','en')");
            $pdo->exec("INSERT INTO verses VALUES (1,1,1,1,1,'No princípio Deus criou'),(2,1,1,2,1,'Segundo capítulo'),(3,2,1,1,1,'In the beginning'),(4,1,18,1,1,'Havia um homem na terra de Uz')");
        }

        return new BibleRepository($connection);
    }

    /**
     * @return array{0: WebViewRenderer, 1: UrlGenerator, 2: CurrentRoute}
     */
    private function createWebStack(): array
    {
        $root = dirname(__DIR__, 2);
        $aliases = new Aliases([
            '@root' => $root,
            '@resources' => $root . '/resources',
            '@views' => $root . '/resources/views',
            '@public' => $root . '/public',
        ]);

        /** @var list<\Yiisoft\Router\Group> $routes */
        $routes = require $root . '/config/common/routes.php';
        $collector = (new RouteCollector())->addRoute(...$routes);
        $routeCollection = new RouteCollection($collector);
        $currentRoute = new CurrentRoute();
        $urlGenerator = new UrlGenerator($routeCollection, $currentRoute);

        $webView = (new WebView($aliases->get('@views')))
            ->setParameters([
                'aliases' => $aliases,
                'asset' => new AssetHelper($aliases),
                'layout' => new LayoutHelper($urlGenerator, $currentRoute),
                'urlGenerator' => $urlGenerator,
                'currentRoute' => $currentRoute,
            ]);

        $renderer = new WebViewRenderer(
            new ResponseFactory(),
            new StreamFactory(),
            $aliases,
            $webView,
            '@resources/views',
            '@resources/views/layout/main.php',
        );

        return [$renderer, $urlGenerator, $currentRoute];
    }
}
