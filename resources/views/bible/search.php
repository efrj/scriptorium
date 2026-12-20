<?php

declare(strict_types=1);

/** @var App\Entity\Version[] $versions */
/** @var App\Entity\Version $currentVersion */
/** @var string $query */
/** @var bool $queryTooShort */
/** @var int $total */
/** @var int $page */
/** @var int $totalPages */
/** @var array<int, array{verse: App\Entity\Verse, book: App\Entity\Book, version: App\Entity\Version}> $results */
/** @var Yiisoft\View\WebView $this */
/** @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator */

$this->setTitle('Buscar nas Escrituras');
$this->setParameter('metaRobots', 'noindex, follow');
$this->setParameter('metaDescription', "Pesquise palavras e passagens na Bíblia ({$currentVersion->name}) no Scriptorium.");
$url = static fn(string $name, array $args = [], array $query = []): string => htmlspecialchars($urlGenerator->generate($name, $args, $query));
?>

<div class="container-xl">
    <!-- Search Form -->
    <div class="reading-toolbar shadow-sm mb-4">
        <form method="GET" action="<?= $url('bible.search') ?>" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <label class="form-label small text-muted mb-1"><i class="bi bi-translate me-1"></i>Versão / Tradução:</label>
                <?= $this->render('bible/_version_picker_button', [
                    'inputName' => 'v',
                    'inputId' => 'version-input-v',
                    'version' => $currentVersion,
                    'autoSubmit' => $query !== '',
                    'title' => 'Escolher Versão',
                ]) ?>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label small text-muted mb-1"><i class="bi bi-search me-1"></i>Termo ou Frase:</label>
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Ex: No princípio, Amor, Jesus, Fé..." value="<?= htmlspecialchars($query) ?>" required autofocus>
            </div>

            <div class="col-12 col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="bi bi-search me-1"></i> Pesquisar
                </button>
            </div>
        </form>
    </div>

    <!-- Search Results -->
    <?php if ($queryTooShort): ?>
        <div class="alert alert-info text-center my-4 py-4">
            <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
            Digite ao menos 2 caracteres para pesquisar.
        </div>
    <?php elseif ($query !== ''): ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="h5 mb-0">Resultados da busca por: <span class="text-primary">"<?= htmlspecialchars($query) ?>"</span></h4>
            <span class="badge bg-secondary"><?= number_format($total, 0, ',', '.') ?> versículos encontrados</span>
        </div>

        <?php if (empty($results)): ?>
            <div class="alert alert-warning text-center my-4 py-4">
                <i class="bi bi-exclamation-triangle fs-3 d-block mb-2"></i>
                Nenhum versículo encontrado contendo "<strong><?= htmlspecialchars($query) ?></strong>" na versão <?= htmlspecialchars($currentVersion->name) ?>.
            </div>
        <?php else: ?>
            <?php $highlightRegex = '/(' . App\Search\TextNormalizer::highlightPattern($query) . ')/iu'; ?>
            <div class="reader-container p-4 mb-5">
                <?php foreach ($results as $item): ?>
                    <?php 
                        $verse = $item['verse'];
                        $book = $item['book'];
                        $bookName = $book->getDisplayName($currentVersion->language);
                        $highlightedText = preg_replace($highlightRegex, '<mark class="bg-warning-subtle fw-semibold px-1 rounded">$1</mark>', htmlspecialchars($verse->text));
                    ?>
                    <div class="verse-compare-row">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <a href="<?= $url('bible.read', ['version' => $currentVersion->getSlug(), 'book' => $book->getSlug(), 'chapter' => (string) $verse->chapter], ['verse' => $verse->verse]) ?>" class="fw-bold text-decoration-none">
                                <i class="bi bi-book me-1"></i> <?= htmlspecialchars($bookName) ?> <?= $verse->chapter ?>:<?= $verse->verse ?>
                            </a>
                            <a href="<?= $url('bible.compare.read', ['book' => $book->getSlug(), 'chapter' => (string) $verse->chapter], ['verse' => $verse->verse]) ?>" class="btn btn-xs btn-outline-primary py-0 px-2 small" title="Comparar em outras versões">
                                <i class="bi bi-columns-gap me-1"></i> Comparar
                            </a>
                        </div>
                        <div class="bible-text-area fs-6">
                            <?= $highlightedText ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <?php
                $searchUrl = static fn(int $p): string => $url('bible.search', [], ['q' => $query, 'v' => $currentVersion->id, 'p' => $p]);
                $window = range(max(1, $page - 2), min($totalPages, $page + 2));
                ?>
                <nav aria-label="Páginas da busca" class="mb-5">
                    <ul class="pagination justify-content-center flex-wrap">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= $searchUrl($page - 1) ?>">Anterior</a>
                        </li>
                        <?php if ($window[0] > 1): ?>
                            <li class="page-item"><a class="page-link" href="<?= $searchUrl(1) ?>">1</a></li>
                            <li class="page-item disabled"><span class="page-link">…</span></li>
                        <?php endif; ?>
                        <?php foreach ($window as $p): ?>
                            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= $searchUrl($p) ?>"><?= $p ?></a>
                            </li>
                        <?php endforeach; ?>
                        <?php if (end($window) < $totalPages): ?>
                            <li class="page-item disabled"><span class="page-link">…</span></li>
                            <li class="page-item"><a class="page-link" href="<?= $searchUrl($totalPages) ?>"><?= $totalPages ?></a></li>
                        <?php endif; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= $searchUrl($page + 1) ?>">Próxima</a>
                        </li>
                    </ul>
                    <p class="text-center text-muted small">Página <?= $page ?> de <?= number_format($totalPages, 0, ',', '.') ?></p>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    <?php else: ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-search display-3 text-secondary opacity-50 d-block mb-3"></i>
            <p class="lead">Digite uma palavra ou frase para buscar em toda a Bíblia.</p>
        </div>
    <?php endif; ?>
</div>

<div id="version-picker-placeholder" data-picker-url="<?= $urlGenerator->generate('api.pickers.version') ?>"></div>

