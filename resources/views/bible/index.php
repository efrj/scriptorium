<?php

declare(strict_types=1);

/** @var App\Entity\Version[] $versions */
/** @var App\Entity\Testament[] $testaments */
/** @var App\Entity\Book[] $books */
/** @var App\Entity\Version $currentVersion */
/** @var App\Entity\Book $currentBook */
/** @var int $chapter */
/** @var int $totalChapters */
/** @var App\Entity\Verse[] $verses */
/** @var int|null $highlightVerse */
/** @var array|null $prevLink */
/** @var array|null $nextLink */
/** @var Yiisoft\View\WebView $this */
/** @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator */

$bookName = $currentBook->getDisplayName($currentVersion->language);
$title = "{$bookName} {$chapter} - {$currentVersion->name}";
$this->setTitle($title);
$this->setParameter('metaDescription', "Leia {$bookName} capítulo {$chapter} na tradução {$currentVersion->name} ({$currentVersion->code}) no Scriptorium.");
$this->setParameter('canonicalPath', $urlGenerator->generate('bible.read', [
    'version' => $currentVersion->getSlug(),
    'book' => $currentBook->getSlug(),
    'chapter' => (string) $chapter,
]));
$url = static fn(string $name, array $args = [], array $query = []): string => htmlspecialchars($urlGenerator->generate($name, $args, $query));
$readUrl = static fn(array $link, array $query = []): string => $url('bible.read', [
    'version' => (string) $link['version'],
    'book' => (string) $link['book'],
    'chapter' => (string) $link['chapter'],
], $query);
?>

<div class="container-xl">
    <!-- Top Control / Selector Bar -->
    <div class="reading-toolbar shadow-sm mb-4">
        <form method="GET" action="<?= $url('bible.index') ?>" class="row g-2 align-items-center">
            <!-- Version Selector Modal Trigger -->
            <div class="col-12 col-md-4">
                <label class="form-label small text-muted mb-1"><i class="bi bi-translate me-1"></i>Versão /
                    Tradução:</label>
                <?= $this->render('bible/_version_picker_button', [
                    'inputName' => 'v',
                    'inputId' => 'version-input-v',
                    'version' => $currentVersion,
                    'autoSubmit' => true,
                    'title' => 'Clique para escolher entre as ' . count($versions) . ' versões',
                ]) ?>
            </div>

            <!-- Book Selector Modal Trigger -->
            <div class="col-6 col-md-3">
                <label class="form-label small text-muted mb-1"><i class="bi bi-bookmarks me-1"></i>Livro:</label>
                <?= $this->render('bible/_book_picker_button', [
                    'inputId' => 'book-input-b',
                    'book' => $currentBook,
                    'language' => $currentVersion->language,
                    'title' => 'Clique para escolher entre os ' . count($books) . ' livros',
                ]) ?>
            </div>

            <!-- Chapter Selector -->
            <div class="col-3 col-md-2">
                <label class="form-label small text-muted mb-1" for="select-chapter"><i class="bi bi-hash me-1"></i>Capítulo:</label>
                <select name="c" id="select-chapter" class="form-select form-select-sm" data-auto-submit-select="true">
                    <?php for ($c = 1; $c <= $totalChapters; $c++): ?>
                        <option value="<?= $c ?>" <?= $c === $chapter ? 'selected' : '' ?>>
                            <?= $c ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <!-- Verse Jump Selector -->
            <div class="col-3 col-md-2">
                <label class="form-label small text-muted mb-1"><i class="bi bi-list-ol me-1"></i>Versículo:</label>
                <select id="select-verse" class="form-select form-select-sm">
                    <option value="">Ir para...</option>
                    <?php foreach ($verses as $v): ?>
                        <option value="<?= $v->verse ?>" <?= $highlightVerse === $v->verse ? 'selected' : '' ?>>
                            Versículo <?= $v->verse ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Compare Shortcut -->
            <div class="col-12 col-md-1 d-flex align-items-end">
                <a href="<?= $url('bible.compare.read', ['book' => $currentBook->getSlug(), 'chapter' => (string) $chapter]) ?>"
                    class="btn btn-sm btn-outline-primary w-100" title="Comparar este capítulo com outras versões"
                    aria-label="Comparar este capítulo com outras versões">
                    <i class="bi bi-columns-gap"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Chapter Header & Navigation Buttons -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <?php if ($prevLink): ?>
                <a href="<?= $readUrl($prevLink) ?>"
                    class="btn btn-outline-secondary btn-sm px-3" data-nav-prev="true" title="Capítulo anterior (seta ←)">
                    <i class="bi bi-chevron-left me-1"></i> Anterior
                </a>
            <?php else: ?>
                <button class="btn btn-outline-secondary btn-sm px-3" disabled><i class="bi bi-chevron-left me-1"></i>
                    Anterior</button>
            <?php endif; ?>
        </div>

        <div class="text-center">
            <h2 class="h3 mb-0 fw-bold"><?= htmlspecialchars($bookName) ?> <?= $chapter ?></h2>
            <div class="text-muted small">
                <span class="badge bg-secondary"><?= htmlspecialchars($currentVersion->code) ?></span>
                <?= htmlspecialchars($currentVersion->name) ?>
            </div>
        </div>

        <div>
            <?php if ($nextLink): ?>
                <a href="<?= $readUrl($nextLink) ?>"
                    class="btn btn-outline-secondary btn-sm px-3" data-nav-next="true" title="Próximo capítulo (seta →)">
                    Próximo <i class="bi bi-chevron-right ms-1"></i>
                </a>
            <?php else: ?>
                <button class="btn btn-outline-secondary btn-sm px-3" disabled>Próximo <i
                        class="bi bi-chevron-right ms-1"></i></button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Reading Content Area -->
    <div class="reader-container p-4 p-md-5 mb-5">
        <div class="bible-text-area">
            <?php if (empty($verses)): ?>
                <div class="alert alert-info text-center my-4">
                    <i class="bi bi-info-circle me-2"></i> Nenhum versículo encontrado para este capítulo nesta tradução.
                </div>
            <?php else: ?>
                <?php foreach ($verses as $verse): ?>
                    <?php
                    $isHighlighted = ($highlightVerse !== null && $highlightVerse === $verse->verse);
                    $verseRef = "{$bookName} {$chapter}:{$verse->verse} ({$currentVersion->code})";
                    $verseLink = $url('bible.read', [
                        'version' => $currentVersion->getSlug(),
                        'book' => $currentBook->getSlug(),
                        'chapter' => (string) $chapter,
                    ], ['verse' => $verse->verse]);
                    ?>
                    <div class="verse-item <?= $isHighlighted ? 'highlighted' : '' ?>" id="v-<?= $verse->verse ?>">
                        <span class="verse-number"><?= $verse->verse ?></span>
                        <span class="verse-text"><?= htmlspecialchars($verse->text) ?></span>
                        <span class="verse-actions">
                            <button type="button" class="btn btn-xs btn-outline-secondary btn-copy-verse py-0 px-1"
                                title="Copiar versículo" aria-label="Copiar versículo <?= $verse->verse ?>"
                                data-text="<?= htmlspecialchars($verse->text) ?>"
                                data-ref="<?= htmlspecialchars($verseRef) ?>">
                                <i class="bi bi-clipboard"></i>
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-secondary btn-copy-verse-link py-0 px-1 ms-1"
                                title="Copiar link do versículo" aria-label="Copiar link do versículo <?= $verse->verse ?>"
                                data-verse-url="<?= $verseLink ?>">
                                <i class="bi bi-link-45deg"></i>
                            </button>
                            <a href="<?= $url('bible.compare.read', ['book' => $currentBook->getSlug(), 'chapter' => (string) $chapter], ['verse' => $verse->verse]) ?>"
                                class="btn btn-xs btn-outline-primary py-0 px-1 ms-1"
                                title="Comparar este versículo em até 3 versões"
                                aria-label="Comparar versículo <?= $verse->verse ?> em até 3 versões">
                                <i class="bi bi-columns-gap"></i>
                            </a>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <div class="d-flex justify-content-between align-items-center mb-5">
        <?php if ($prevLink): ?>
            <a href="<?= $readUrl($prevLink) ?>"
                class="btn btn-outline-secondary">
                <i class="bi bi-chevron-left me-1"></i> Capítulo Anterior
            </a>
        <?php else: ?>
            <span></span>
        <?php endif; ?>

        <a href="#top" class="btn btn-light border btn-sm" data-scroll-top="true">
            <i class="bi bi-arrow-up me-1"></i> Voltar ao topo
        </a>

        <?php if ($nextLink): ?>
            <a href="<?= $readUrl($nextLink) ?>"
                class="btn btn-outline-secondary">
                Próximo Capítulo <i class="bi bi-chevron-right ms-1"></i>
            </a>
        <?php endif; ?>
    </div>
</div>

<div id="version-picker-placeholder" data-picker-url="<?= $urlGenerator->generate('api.pickers.version') ?>"></div>
<div id="book-picker-placeholder" data-picker-url="<?= $urlGenerator->generate('api.pickers.book', [], ['v' => $currentVersion->id]) ?>"></div>