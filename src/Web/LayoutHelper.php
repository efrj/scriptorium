<?php

declare(strict_types=1);

namespace App\Web;

use App\Environment;
use Yiisoft\Router\CurrentRoute;
use Yiisoft\Router\UrlGeneratorInterface;
use Yiisoft\View\WebView;

/**
 * Provides navigation, URL generation, and SEO metadata helpers for the
 * main layout without cluttering the view template with PHP logic.
 */
final class LayoutHelper
{
    private const SITE_NAME = 'Scriptorium';
    private const DEFAULT_BASE_URL = 'https://scriptorium.sbs';
    private const DEFAULT_DESCRIPTION = 'Scriptorium: leitura e estudos bíblicos com 75 traduções, comparação de até 3 versões lado a lado e busca textual.';

    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly CurrentRoute $currentRoute,
    ) {}

    public function navActive(string ...$routeNames): string
    {
        return in_array($this->currentRoute->getName(), $routeNames, true) ? 'active' : '';
    }

    /**
     * @param array<string, string> $arguments
     * @param array<string, mixed> $query
     */
    public function url(string $routeName, array $arguments = [], array $query = []): string
    {
        return $this->urlGenerator->generate($routeName, $arguments, $query);
    }

    public function pageTitle(WebView $view): string
    {
        $title = $view->getTitle();
        return $title !== '' ? $title . ' - ' . self::SITE_NAME : self::SITE_NAME;
    }

    public function metaDescription(WebView $view): string
    {
        return (string) $view->getParameter('metaDescription', self::DEFAULT_DESCRIPTION);
    }

    public function metaRobots(WebView $view): string
    {
        return (string) $view->getParameter('metaRobots', '');
    }

    public function canonicalUrl(WebView $view): string
    {
        $canonicalPath = (string) $view->getParameter('canonicalPath', '');
        if ($canonicalPath === '') {
            return '';
        }

        $baseUrl = rtrim((string) Environment::get('APP_URL', self::DEFAULT_BASE_URL), '/');
        return $baseUrl . $canonicalPath;
    }
}
