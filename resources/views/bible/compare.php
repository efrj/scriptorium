<?php

declare(strict_types=1);

/** @var App\Entity\Version[] $versions */
/** @var App\Entity\Testament[] $testaments */
/** @var App\Entity\Book[] $books */
/** @var array<int, App\Entity\Version> $selectedVersions */
/** @var int[] $selectedVersionIds */
/** @var App\Entity\Book $currentBook */
/** @var int $chapter */
/** @var int $totalChapters */
/** @var int|null $highlightVerse */
/** @var array<int, array<int, App\Entity\Verse|null>> $comparedVerses */
/** @var array<int, App\Entity\Verse[]> $columnsData */
/** @var int $numColumns */
/** @var string $viewMode */
/** @var int $v1 */
/** @var int $v2 */
/** @var int $v3 */
/** @var Yiisoft\View\WebView $this */
/** @var Yiisoft\Router\UrlGeneratorInterface $urlGenerator */

$this->setTitle("Comparar {$currentBook->getDisplayName()} {$chapter} em {$numColumns} versões");
$versionCodes = implode(', ', array_map(static fn($v) => $v->code, $selectedVersions));
$this->setParameter('metaDescription', "Compare {$currentBook->getDisplayName()} capítulo {$chapter} lado a lado nas traduções {$versionCodes} no Scriptorium.");
$this->setParameter('canonicalPath', $urlGenerator->generate('bible.compare', [], ['b' => $currentBook->id, 'c' => $chapter, 'cols' => $numColumns, 'v1' => $v1, 'v2' => $v2, 'v3' => $v3]));

$colWidthClass = match($numColumns) {
    1 => 'col-12',
    2 => 'col-12 col-lg-6',
    default => 'col-12 col-lg-4',
};
$url = static fn(string $name, array $query = []): string => htmlspecialchars($urlGenerator->generate($name, [], $query));
?>

<div class="container-fluid px-lg-4">
    <!-- Comparison Control Form -->
    <div class="reading-toolbar shadow-sm mb-4">
        <form method="GET" action="<?= $url('bible.compare') ?>" class="row g-2 align-items-center">
            <!-- Columns count selector -->
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1" for="select-cols"><i class="bi bi-layout-three-columns me-1"></i>Qtd. Versões:</label>
                <select name="cols" id="select-cols" class="form-select form-select-sm" data-auto-submit-select="true">
                    <option value="1" <?= $numColumns === 1 ? 'selected' : '' ?>>1 Versão</option>
                    <option value="2" <?= $numColumns === 2 ? 'selected' : '' ?>>2 Versões</option>
                    <option value="3" <?= $numColumns === 3 ? 'selected' : '' ?>>3 Versões</option>
                </select>
            </div>

<?php
$versionMap = [];
foreach ($versions as $v) {
    $versionMap[$v->id] = $v;
}
$ver1 = $versionMap[$v1] ?? $versions[0];
$ver2 = $versionMap[$v2] ?? ($versions[1] ?? $versions[0]);
$ver3 = $versionMap[$v3] ?? ($versions[2] ?? $versions[0]);
?>

<?php foreach ([1 => $ver1, 2 => $ver2, 3 => $ver3] as $colNum => $colVersion): ?>
                <?php if ($colNum <= $numColumns): ?>
                    <div class="col-6 col-md-2">
                        <label class="form-label small text-muted mb-1"><i class="bi bi-<?= $colNum ?>-circle me-1"></i>Versão <?= $colNum ?>:</label>
                        <?= $this->render('bible/_version_picker_button', [
                            'inputName' => 'v' . $colNum,
                            'inputId' => 'version-input-v' . $colNum,
                            'version' => $colVersion,
                            'autoSubmit' => true,
                            'title' => 'Escolher Versão ' . $colNum,
                            'compact' => true,
                        ]) ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <!-- Book Selector Modal Trigger -->
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted mb-1"><i class="bi bi-bookmarks me-1"></i>Livro:</label>
                <?= $this->render('bible/_book_picker_button', [
                    'inputId' => 'book-input-b',
                    'book' => $currentBook,
                    'language' => $ver1->language ?? 'pt',
                    'title' => 'Escolher Livro',
                ]) ?>
            </div>

            <!-- Chapter Selector -->
            <div class="col-3 col-md-1">
                <label class="form-label small text-muted mb-1" for="select-chapter"><i class="bi bi-hash me-1"></i>Cap.:</label>
                <select name="c" id="select-chapter" class="form-select form-select-sm" data-auto-submit-select="true">
                    <?php for ($c = 1; $c <= $totalChapters; $c++): ?>
                        <option value="<?= $c ?>" <?= $c === $chapter ? 'selected' : '' ?>>
                            <?= $c ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <!-- View Mode (Columns vs Row-by-Row) -->
            <div class="col-3 col-md-1">
                <label class="form-label small text-muted mb-1" for="select-mode"><i class="bi bi-eye me-1"></i>Modo:</label>
                <select name="mode" id="select-mode" class="form-select form-select-sm" data-auto-submit-select="true">
                    <option value="columns" <?= $viewMode === 'columns' ? 'selected' : '' ?>>Colunas</option>
                    <option value="verses" <?= $viewMode === 'verses' ? 'selected' : '' ?>>Linhas</option>
                </select>
            </div>
        </form>
    </div>

    <!-- Title Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="h4 mb-1 fw-bold">
                <?= htmlspecialchars($currentBook->getDisplayName()) ?> <?= $chapter ?>
                <span class="text-muted fw-normal fs-6"> - Comparação de <?= $numColumns ?> <?= $numColumns === 1 ? 'Versão' : 'Versões' ?></span>
            </h3>
        </div>

        <div class="d-flex gap-2">
            <?php if ($chapter > 1): ?>
                <a href="<?= $url('bible.compare', ['cols' => $numColumns, 'v1' => $v1, 'v2' => $v2, 'v3' => $v3, 'b' => $currentBook->id, 'c' => $chapter - 1, 'mode' => $viewMode]) ?>" class="btn btn-outline-secondary btn-sm" data-nav-prev="true" title="Capítulo anterior (seta ←)">
                    <i class="bi bi-chevron-left me-1"></i> Cap. <?= $chapter - 1 ?>
                </a>
            <?php endif; ?>

            <?php if ($chapter < $totalChapters): ?>
                <a href="<?= $url('bible.compare', ['cols' => $numColumns, 'v1' => $v1, 'v2' => $v2, 'v3' => $v3, 'b' => $currentBook->id, 'c' => $chapter + 1, 'mode' => $viewMode]) ?>" class="btn btn-outline-secondary btn-sm" data-nav-next="true" title="Próximo capítulo (seta →)">
                    Cap. <?= $chapter + 1 ?> <i class="bi bi-chevron-right ms-1"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($viewMode === 'columns'): ?>
        <!-- MODE 1: Side-by-Side Parallel Columns -->
        <div class="row g-3 mb-5">
            <?php foreach ($selectedVersionIds as $idx => $vId): ?>
                <?php 
                    $verObj = $selectedVersions[$vId] ?? null;
                    $colVerses = $columnsData[$vId] ?? [];
                ?>
                <div class="<?= $colWidthClass ?>">
                    <div class="compare-col shadow-sm">
                        <div class="compare-header d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-primary badge-version me-1"><?= htmlspecialchars($verObj ? $verObj->code : "V$vId") ?></span>
                                <strong class="small"><?= htmlspecialchars($verObj ? $verObj->name : '') ?></strong>
                            </div>
                            <span class="badge bg-light text-dark border"><?= strtoupper($verObj->language ?? 'PT') ?></span>
                        </div>
                        <div class="compare-body bible-text-area">
                            <?php if (empty($colVerses)): ?>
                                <p class="text-muted small my-3">Nenhum versículo disponível nesta tradução para este capítulo.</p>
                            <?php else: ?>
                                <?php foreach ($colVerses as $v): ?>
                                    <?php 
                                        $isHighlighted = ($highlightVerse !== null && $highlightVerse === $v->verse);
                                        $ref = "{$currentBook->getDisplayName($verObj->language)} {$chapter}:{$v->verse} ({$verObj->code})";
                                    ?>
                                    <div class="verse-item <?= $isHighlighted ? 'highlighted' : '' ?>" id="col-<?= $vId ?>-v-<?= $v->verse ?>">
                                        <span class="verse-number"><?= $v->verse ?></span>
                                        <span class="verse-text"><?= htmlspecialchars($v->text) ?></span>
                                        <span class="verse-actions">
                                            <button type="button" class="btn btn-xs btn-outline-secondary btn-copy-verse py-0 px-1" data-text="<?= htmlspecialchars($v->text) ?>" data-ref="<?= htmlspecialchars($ref) ?>" title="Copiar versículo" aria-label="Copiar versículo <?= $v->verse ?>">
                                                <i class="bi bi-clipboard"></i>
                                            </button>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <!-- MODE 2: Verse-by-Verse Row Comparison -->
        <div class="reader-container p-4 mb-5">
            <?php if (empty($comparedVerses)): ?>
                <div class="alert alert-info text-center">Nenhum versículo encontrado.</div>
            <?php else: ?>
                <?php foreach ($comparedVerses as $verseNum => $vMap): ?>
                    <?php $isHighlighted = ($highlightVerse !== null && $highlightVerse === $verseNum); ?>
                    <div class="verse-compare-row <?= $isHighlighted ? 'highlighted' : '' ?>" id="v-<?= $verseNum ?>">
                        <div class="d-flex align-items-center mb-2">
                            <span class="badge bg-dark fs-6 me-2"><?= $currentBook->getDisplayName() ?> <?= $chapter ?>:<?= $verseNum ?></span>
                        </div>
                        <div class="row g-2">
                            <?php foreach ($selectedVersionIds as $vId): ?>
                                <?php 
                                    $verObj = $selectedVersions[$vId] ?? null;
                                    $vObj = $vMap[$vId] ?? null;
                                    $vText = $vObj ? $vObj->text : '—';
                                ?>
                                <div class="<?= $colWidthClass ?>">
                                    <div class="p-2 border rounded bg-light-subtle h-100">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="badge bg-secondary badge-version"><?= htmlspecialchars($verObj ? $verObj->code : "V$vId") ?></span>
                                            <small class="text-muted"><?= htmlspecialchars($verObj ? $verObj->name : '') ?></small>
                                        </div>
                                        <div class="bible-text-area fs-6">
                                            <?= htmlspecialchars($vText) ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<div id="version-picker-placeholder" data-picker-url="<?= $urlGenerator->generate('api.pickers.version') ?>"></div>
<div id="book-picker-placeholder" data-picker-url="<?= $urlGenerator->generate('api.pickers.book', [], ['v' => $ver1->id]) ?>"></div>

