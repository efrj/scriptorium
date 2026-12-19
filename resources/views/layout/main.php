<?php

declare(strict_types=1);

/** @var Yiisoft\View\WebView $this */
/** @var App\Web\AssetHelper $asset */
/** @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator */
/** @var string $content */

$currentUrl = (string)($_SERVER['REQUEST_URI'] ?? '');
$currentPath = (string)(parse_url($currentUrl, PHP_URL_PATH) ?: '/');
?>
<!DOCTYPE html>
<html lang="pt-BR" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->getTitle() ? $this->getTitle() . ' - Scriptorium' : 'Scriptorium' ?></title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    
    <!-- Google Fonts: Inter & Merriweather -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Merriweather:ital,wght@0,300;0,400;0,700;1,300;1,400&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5.3 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?= $asset->url('/css/style.css') ?>" rel="stylesheet">
</head>
<body>

    <!-- Main Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-bible sticky-top">
        <div class="container-fluid px-lg-4">
            <a class="navbar-brand d-flex align-items-center gap-2" href="/bible">
                <i class="bi bi-book-half fs-4"></i>
                <span>Scriptorium</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?= $currentPath === '/' || $currentPath === '/bible' ? 'active' : '' ?>" href="/bible">
                            <i class="bi bi-book me-1"></i> Leitor
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_starts_with($currentPath, '/bible/compare') ? 'active' : '' ?>" href="/bible/compare">
                            <i class="bi bi-columns-gap me-1"></i> Comparador (até 3 versões)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_starts_with($currentPath, '/bible/search') ? 'active' : '' ?>" href="/bible/search">
                            <i class="bi bi-search me-1"></i> Buscar
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= str_starts_with($currentPath, '/about') ? 'active' : '' ?>" href="/about">
                            <i class="bi bi-info-circle me-1"></i> Sobre
                        </a>
                    </li>
                </ul>

                <!-- Theme & Font Size Controls -->
                <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                    <!-- Font size adjuster -->
                    <div class="btn-group btn-group-sm" role="group" title="Tamanho da Fonte">
                        <button type="button" class="btn btn-outline-light" id="btn-font-decrease" title="Diminuir Fonte">A-</button>
                        <button type="button" class="btn btn-outline-light" id="btn-font-reset" title="Tamanho Padrão">A</button>
                        <button type="button" class="btn btn-outline-light" id="btn-font-increase" title="Aumentar Fonte">A+</button>
                    </div>

                    <!-- Theme toggle dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-light dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-palette"></i> Tema
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li><button class="dropdown-item d-flex align-items-center gap-2" data-theme-btn="light"><i class="bi bi-sun"></i> Claro</button></li>
                            <li><button class="dropdown-item d-flex align-items-center gap-2" data-theme-btn="sepia"><i class="bi bi-book"></i> Sépia (Leitura)</button></li>
                            <li><button class="dropdown-item d-flex align-items-center gap-2" data-theme-btn="dark"><i class="bi bi-moon-stars"></i> Noturno</button></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content Container -->
    <main class="main-content py-4">
        <?= $content ?>
    </main>

    <!-- Footer -->
    <footer class="site-footer mt-auto pt-5 pb-4">
        <div class="container-xl">
            <div class="row g-4 pb-4">
                <!-- Brand & Description -->
                <div class="col-lg-5">
                    <a class="footer-brand d-inline-flex align-items-center gap-2 text-decoration-none mb-2" href="/bible">
                        <i class="bi bi-book-half fs-4"></i>
                        <span>Scriptorium</span>
                    </a>
                    <p class="text-muted small mb-3 footer-description">
                        Plataforma aberta de leitura e estudos bíblicos com 75 traduções e versões das Sagradas Escrituras, leitura paralela e comparativa.
                    </p>
                    <a href="mailto:contato@scriptorium.sbs" class="footer-contact-link d-inline-flex align-items-center gap-2 small text-decoration-none">
                        <i class="bi bi-envelope"></i>
                        <span>contato@scriptorium.sbs</span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="col-sm-6 col-lg-3">
                    <h6 class="footer-heading text-uppercase small fw-bold mb-3">Navegação</h6>
                    <ul class="list-unstyled small mb-0 footer-links">
                        <li class="mb-2">
                            <a href="/bible"><i class="bi bi-book me-2"></i>Leitor Bíblico</a>
                        </li>
                        <li class="mb-2">
                            <a href="/bible/compare"><i class="bi bi-columns-gap me-2"></i>Comparador de Versões</a>
                        </li>
                        <li class="mb-2">
                            <a href="/bible/search"><i class="bi bi-search me-2"></i>Buscar nas Escrituras</a>
                        </li>
                        <li>
                            <a href="/about"><i class="bi bi-info-circle me-2"></i>Sobre o Projeto</a>
                        </li>
                    </ul>
                </div>

                <!-- Open Source & Collaboration -->
                <div class="col-sm-6 col-lg-4">
                    <h6 class="footer-heading text-uppercase small fw-bold mb-3">Código Aberto &amp; Colaboração</h6>
                    <p class="text-muted small mb-3">
                        O Scriptorium está disponível no GitHub sob licença MIT. Propostas de melhorias, sugestões e contribuições são sempre bem-vindas!
                    </p>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="https://github.com/efrj/scriptorium" target="_blank" rel="noopener noreferrer" class="btn btn-sm footer-github-btn d-inline-flex align-items-center gap-2">
                            <i class="bi bi-github fs-6"></i>
                            <span>GitHub do Projeto</span>
                        </a>
                        <a href="https://github.com/efrj/scriptorium/issues" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
                            <i class="bi bi-lightbulb"></i>
                            <span>Propor Melhoria</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="footer-bottom pt-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-muted">
                <div>
                    &copy; <?= date('Y') ?> <strong>Scriptorium</strong> &bull; Código aberto sob licença MIT
                </div>
                <div class="d-flex align-items-center gap-3">
                    <a href="/about" class="footer-bottom-link text-decoration-none">Sobre</a>
                    <a href="mailto:contato@scriptorium.sbs" class="footer-bottom-link text-decoration-none" title="E-mail de contato">
                        <i class="bi bi-envelope me-1"></i>Contato
                    </a>
                    <a href="https://github.com/efrj/scriptorium" target="_blank" rel="noopener noreferrer" class="footer-bottom-link d-inline-flex align-items-center gap-1 text-decoration-none" title="Repositório no GitHub" aria-label="Repositório no GitHub">
                        <i class="bi bi-github fs-5"></i>
                        <span>efrj/scriptorium</span>
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5.3 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= $asset->url('/js/app.js') ?>"></script>
</body>
</html>
