<?php

declare(strict_types=1);

/** @var string $inputId Hidden input id targeted by the modal */
/** @var App\Entity\Book $book Currently selected book */
/** @var string $language Language for the book display name */
/** @var string $title Button title attribute */
?>
<div class="book-picker-wrapper position-relative">
    <input type="hidden" name="b" id="<?= htmlspecialchars($inputId) ?>" value="<?= $book->id ?>" class="book-field-input">
    <button type="button"
        class="form-select form-select-sm text-start d-flex justify-content-between align-items-center w-100 book-picker-trigger"
        data-bs-toggle="modal" data-bs-target="#bookPickerModal" data-target-input="<?= htmlspecialchars($inputId) ?>"
        data-auto-submit="true" title="<?= htmlspecialchars($title) ?>">
        <span class="text-truncate d-flex align-items-center gap-1.5 me-2">
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle font-monospace book-badge-abbr"><?= htmlspecialchars($book->getDisplayAbbreviation($language)) ?></span>
            <span class="text-truncate book-btn-name fw-medium ms-1"><?= htmlspecialchars($book->getDisplayName($language)) ?></span>
        </span>
        <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill px-2 py-0.5 small book-btn-chapters flex-shrink-0"><?= $book->chaptersCount ?> caps</span>
    </button>
</div>
