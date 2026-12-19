<?php

declare(strict_types=1);

namespace App\Controller;

use App\Environment;
use HttpSoft\Message\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yiisoft\Http\Status;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final class SiteController
{
    private const DEFAULT_BASE_URL = 'https://scriptorium.sbs';

    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly WebViewRenderer $viewRenderer,
    ) {}

    public function index(): ResponseInterface
    {
        $url = $this->urlGenerator->generate('bible.index');
        $response = new Response(Status::FOUND);
        return $response->withHeader('Location', $url);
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
        $entries = [
            ['loc' => $baseUrl . $this->urlGenerator->generate('bible.index'), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => $baseUrl . $this->urlGenerator->generate('bible.compare'), 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => $baseUrl . $this->urlGenerator->generate('site.about'), 'changefreq' => 'monthly', 'priority' => '0.7'],
        ];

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
