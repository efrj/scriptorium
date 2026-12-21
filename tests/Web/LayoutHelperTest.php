<?php

declare(strict_types=1);

namespace App\Tests\Web;

use App\Web\LayoutHelper;
use PHPUnit\Framework\TestCase;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\FastRoute\UrlGenerator;
use Yiisoft\Router\Route;
use Yiisoft\Router\RouteCollection;
use Yiisoft\Router\RouteCollector;
use Yiisoft\View\WebView;

final class LayoutHelperTest extends TestCase
{
    public function testFormatsTitleDescriptionRobotsAndCanonical(): void
    {
        [$helper, $view] = $this->createHelper();

        self::assertSame('Scriptorium', $helper->pageTitle($view));
        self::assertStringContainsString('75 traduções', $helper->metaDescription($view));
        self::assertSame('', $helper->metaRobots($view));
        self::assertSame('', $helper->canonicalUrl($view));

        $view->setTitle('João 3');
        $view->setParameter('metaDescription', 'Leia João 3');
        $view->setParameter('metaRobots', 'noindex, follow');
        $view->setParameter('canonicalPath', '/biblia/acrf/jo/3');

        self::assertSame('João 3 - Scriptorium', $helper->pageTitle($view));
        self::assertSame('Leia João 3', $helper->metaDescription($view));
        self::assertSame('noindex, follow', $helper->metaRobots($view));
        self::assertSame('https://scriptorium.sbs/biblia/acrf/jo/3', $helper->canonicalUrl($view));
    }

    public function testResolvesNavActiveAndRouteUrls(): void
    {
        [$helper] = $this->createHelper('bible.read');

        self::assertSame('active', $helper->navActive('bible.index', 'bible.read'));
        self::assertSame('', $helper->navActive('site.about'));
        self::assertSame('/about', $helper->url('site.about'));
    }

    /**
     * @return array{0: LayoutHelper, 1: WebView}
     */
    private function createHelper(?string $matchedRouteName = null): array
    {
        $root = dirname(__DIR__, 2);
        /** @var list<\Yiisoft\Router\Group> $routes */
        $routes = require $root . '/config/common/routes.php';
        $collector = (new RouteCollector())->addRoute(...$routes);
        $currentRoute = new CurrentRoute();
        if ($matchedRouteName !== null) {
            $currentRoute->setRouteWithArguments(Route::get('/')->name($matchedRouteName), []);
        }
        $urlGenerator = new UrlGenerator(new RouteCollection($collector), $currentRoute);

        return [
            new LayoutHelper($urlGenerator, $currentRoute),
            new WebView($root . '/resources/views'),
        ];
    }
}
