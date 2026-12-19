<?php

declare(strict_types=1);

/** @var string $inputName Form field name (v, v1, v2, v3) */
/** @var string $inputId Hidden input id targeted by the modal */
/** @var App\Entity\Version $version Currently selected version */
/** @var bool $autoSubmit Submit the form right after choosing */
/** @var string $title Button title attribute */
/** @var bool $compact Smaller paddings for dense toolbars */

$compact ??= false;
?>
<div class="version-picker-wrapper position-relative">
    <input type="hidden" name="<?= htmlspecialchars($inputName) ?>" id="<?= htmlspecialchars($inputId) ?>"
        value="<?= $version->id ?>" class="version-field-input">
    <button type="button"
        class="form-select form-select-sm text-start d-flex justify-content-between align-items-center w-100 version-picker-trigger"
        data-bs-toggle="modal" data-bs-target="#versionPickerModal" data-target-input="<?= htmlspecialchars($inputId) ?>"
        data-auto-submit="<?= $autoSubmit ? 'true' : 'false' ?>" title="<?= htmlspecialchars($title) ?>">
        <span class="text-truncate d-flex align-items-center gap-1.5 me-2">
            <span class="badge bg-primary text-white font-monospace version-badge-code"><?= htmlspecialchars($version->code) ?></span>
            <span class="text-truncate version-btn-name fw-medium ms-2"><?= htmlspecialchars($version->name) ?></span>
        </span>
        <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill <?= $compact ? 'px-1.5' : 'px-2' ?> py-0.5 small version-btn-lang flex-shrink-0"><?= strtoupper($version->language) ?></span>
    </button>
</div>
