<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\BibleController;
use App\Controller\PickerController;
use App\Controller\SiteController;
use App\Db\ConnectionFactory;
use App\Repository\BibleRepository;
use App\Web\AssetHelper;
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

    public function testSiteIndexRedirectsToBible(): void
    {
        $controller = new SiteController($this->urlGenerator, $this->viewRenderer);
        $response = $controller->index();

        self::assertSame(302, $response->getStatusCode());
        self::assertSame('/bible', $response->getHeaderLine('Location'));
    }

    public function testSiteAboutRendersOpenGraphCanonicalAndCacheControl(): void
    {
        $controller = new SiteController($this->urlGenerator, $this->viewRenderer);
        $response = $controller->about();
        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('max-age=3600', $response->getHeaderLine('Cache-Control'));
        self::assertStringContainsString('Sobre o Scriptorium', $body);
        self::assertStringContainsString('property="og:title"', $body);
        self::assertStringContainsString('rel="canonical"', $body);
        self::assertStringContainsString('contato@scriptorium.sbs', $body);
    }

    public function testSiteSitemapReturnsValidXml(): void
    {
        $controller = new SiteController($this->urlGenerator, $this->viewRenderer);
        $request = new ServerRequest(uri: new Uri('https://scriptorium.sbs/sitemap.xml'));
        $response = $controller->sitemap($request);
        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('application/xml', $response->getHeaderLine('Content-Type'));
        self::assertStringContainsString('<loc>https://scriptorium.sbs/bible</loc>', $body);
        self::assertStringContainsString('<loc>https://scriptorium.sbs/bible/compare</loc>', $body);
        self::assertStringContainsString('<loc>https://scriptorium.sbs/about</loc>', $body);
    }

    public function testBibleIndexClampsChapterAndRendersMeta(): void
    {
        $controller = new BibleController($this->repo, $this->viewRenderer, $this->urlGenerator);
        $request = new ServerRequest(queryParams: ['v' => '1', 'b' => '1', 'c' => '999']);
        $response = $controller->index($request, $this->currentRoute);
        $body = (string) $response->getBody();

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('public, max-age=3600', $response->getHeaderLine('Cache-Control'));
        // Book 1 has 2 chapters in version 1, so c=999 clamps to chapter 2.
        self::assertStringContainsString('Segundo capítulo', $body);
        self::assertStringContainsString('rel="canonical"', $body);
        self::assertStringContainsString('Gênesis capítulo 2', $body);
        self::assertStringContainsString('btn-copy-verse-link', $body);
        self::assertStringContainsString('data-nav-prev="true"', $body);
        self::assertStringNotContainsString('onchange=', $body);
        self::assertStringNotContainsString('onclick=', $body);
    }

    public function testBibleIndexReturns503WhenDatabaseHasNoData(): void
    {
        $emptyRepo = $this->createSeededRepository(seedData: false);
        $controller = new BibleController($emptyRepo, $this->viewRenderer, $this->urlGenerator);

        $response = $controller->index(new ServerRequest(), $this->currentRoute);

        self::assertSame(503, $response->getStatusCode());
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
    }

    public function testBibleCompareRendersBothModes(): void
    {
        $controller = new BibleController($this->repo, $this->viewRenderer, $this->urlGenerator);

        $columnsResponse = $controller->compare(
            new ServerRequest(queryParams: ['b' => '1', 'c' => '1', 'cols' => '99', 'mode' => 'columns']),
            $this->currentRoute,
        );
        self::assertSame(200, $columnsResponse->getStatusCode());
        self::assertSame('public, max-age=3600', $columnsResponse->getHeaderLine('Cache-Control'));
        self::assertStringContainsString('No princípio Deus criou', (string) $columnsResponse->getBody());

        $versesResponse = $controller->compare(
            new ServerRequest(queryParams: ['b' => '1', 'c' => '1', 'cols' => '2', 'mode' => 'verses']),
            $this->currentRoute,
        );
        self::assertSame(200, $versesResponse->getStatusCode());
        self::assertStringContainsString('In the beginning', (string) $versesResponse->getBody());
    }

    public function testBibleSearchEnforcesMinLengthAndNoindexAndHighlights(): void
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
        self::assertStringContainsString('princípio', $matchBody);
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

    public function testPickerControllerReturnsCachedFragments(): void
    {
        $controller = new PickerController($this->repo, $this->viewRenderer);

        $versions = $controller->version(new ServerRequest());
        self::assertSame(200, $versions->getStatusCode());
        self::assertStringContainsString('max-age=300', $versions->getHeaderLine('Cache-Control'));
        self::assertStringContainsString('ACRF', (string) $versions->getBody());

        $books = $controller->book(new ServerRequest(queryParams: ['v' => '1']));
        self::assertSame(200, $books->getStatusCode());
        self::assertStringContainsString('Gênesis', (string) $books->getBody());
    }

    public function testNotFoundHandlerReturns404(): void
    {
        $handler = new NotFoundHandler($this->urlGenerator, $this->currentRoute, $this->viewRenderer);
        $response = $handler->handle(new ServerRequest());

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('404', (string) $response->getBody());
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
            $pdo->exec("INSERT INTO books VALUES (1,1,1,'Genesis','Gen','Gênesis','gn',2)");
            $pdo->exec("INSERT INTO versions VALUES (1,'ACRF','Almeida Fiel','pt'),(2,'KJV','King James','en')");
            $pdo->exec("INSERT INTO verses VALUES (1,1,1,1,1,'No princípio Deus criou'),(2,1,1,2,1,'Segundo capítulo'),(3,2,1,1,1,'In the beginning')");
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
