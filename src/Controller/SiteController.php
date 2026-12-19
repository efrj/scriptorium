<?php

declare(strict_types=1);

namespace App\Controller;

use HttpSoft\Message\Response;
use Psr\Http\Message\ResponseInterface;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\Yii\View\Renderer\WebViewRenderer;

final class SiteController
{
    /**
     * Summary of __construct
     * @param UrlGeneratorInterface $urlGenerator
     * @param WebViewRenderer $viewRenderer
     */
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly WebViewRenderer $viewRenderer,
    ) {
    }

    /**
     * Summary of index
     * @return ResponseInterface
     */
    public function index(): ResponseInterface
    {
        $url = $this->urlGenerator->generate('bible.index');
        $response = new Response(302);
        return $response->withHeader('Location', $url);
    }

    /**
     * Renders the About page explaining the project, GitHub repository, and collaboration info.
     * @return ResponseInterface
     */
    public function about(): ResponseInterface
    {
        return $this->viewRenderer->render('site/about');
    }
}
