/**
 * Scriptorium - Application JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initFontSize();
    initUiHelpers();
    initVerseNavigation();
    initKeyboardNavigation();
    initLazyPickers();
});

// 1. Theme Management (Light, Sepia, Dark)
function initTheme() {
    const savedTheme = localStorage.getItem('bible_theme') || 'light';
    setTheme(savedTheme);

    document.querySelectorAll('[data-theme-btn]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            setTheme(btn.getAttribute('data-theme-btn'));
        });
    });
}

function setTheme(theme) {
    document.documentElement.setAttribute('data-bs-theme', theme);
    localStorage.setItem('bible_theme', theme);

    document.querySelectorAll('[data-theme-btn]').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('data-theme-btn') === theme);
    });
}

// 2. Font Size Adjustment
function initFontSize() {
    const savedSize = localStorage.getItem('bible_font_size') || '1.15';
    setFontSize(parseFloat(savedSize));

    const btnDecrease = document.getElementById('btn-font-decrease');
    const btnIncrease = document.getElementById('btn-font-increase');
    const btnReset = document.getElementById('btn-font-reset');

    if (btnDecrease) {
        btnDecrease.addEventListener('click', () => {
            const current = parseFloat(localStorage.getItem('bible_font_size') || '1.15');
            if (current > 0.85) setFontSize(current - 0.1);
        });
    }

    if (btnIncrease) {
        btnIncrease.addEventListener('click', () => {
            const current = parseFloat(localStorage.getItem('bible_font_size') || '1.15');
            if (current < 2.0) setFontSize(current + 0.1);
        });
    }

    if (btnReset) {
        btnReset.addEventListener('click', () => setFontSize(1.15));
    }
}

function setFontSize(remValue) {
    remValue = Math.round(remValue * 100) / 100;
    document.documentElement.style.setProperty('--reader-font-size', remValue + 'rem');
    localStorage.setItem('bible_font_size', remValue.toString());
}

// 3. UI Helpers (auto-submit selects & smooth scroll to top)
function initUiHelpers() {
    document.querySelectorAll('[data-auto-submit-select="true"]').forEach(select => {
        select.addEventListener('change', () => {
            if (select.form) {
                select.form.submit();
            }
        });
    });

    document.querySelectorAll('[data-scroll-top="true"]').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });
}

// 4. Verse navigation, auto-scroll, copy text/link, and touch-friendly actions
function initVerseNavigation() {
    const initialHighlighted = document.querySelector('.verse-item.highlighted, .verse-compare-row.highlighted');
    if (initialHighlighted) {
        requestAnimationFrame(() => {
            initialHighlighted.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    }

    const verseSelect = document.getElementById('select-verse');
    if (verseSelect) {
        verseSelect.addEventListener('change', () => {
            const vNum = verseSelect.value;
            if (vNum) {
                const target = document.getElementById('v-' + vNum);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    highlightElement(target);
                }
            }
        });
    }

    // Tap/click on a verse reveals its action bar (essential on touch devices)
    document.querySelectorAll('.verse-item').forEach(item => {
        item.addEventListener('click', (e) => {
            if (e.target.closest('.verse-actions')) return;
            const selection = window.getSelection();
            if (selection && selection.toString().trim().length > 0) return;

            const isAlreadyOpen = item.classList.contains('actions-open');
            document.querySelectorAll('.verse-item.actions-open').forEach(openItem => {
                openItem.classList.remove('actions-open');
            });
            if (!isAlreadyOpen) {
                item.classList.add('actions-open');
            }
        });
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.verse-item')) {
            document.querySelectorAll('.verse-item.actions-open').forEach(openItem => {
                openItem.classList.remove('actions-open');
            });
        }
    });

    document.querySelectorAll('.btn-copy-verse').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const text = btn.getAttribute('data-text') || '';
            const ref = btn.getAttribute('data-ref') || '';
            copyWithFeedback(btn, `"${text}" - ${ref}`);
        });
    });

    document.querySelectorAll('.btn-copy-verse-link').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const relativeUrl = btn.getAttribute('data-verse-url');
            if (!relativeUrl) return;
            const absoluteUrl = new URL(relativeUrl, window.location.origin).href;
            copyWithFeedback(btn, absoluteUrl);
        });
    });
}

function copyWithFeedback(btn, text) {
    const showCopied = () => {
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="bi bi-check text-success"></i>';
        setTimeout(() => { btn.innerHTML = originalHtml; }, 2000);
    };

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(showCopied).catch(() => fallbackCopy(text, showCopied));
    } else {
        fallbackCopy(text, showCopied);
    }
}

function fallbackCopy(text, onSuccess) {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();
    try {
        if (document.execCommand('copy')) {
            onSuccess();
        }
    } finally {
        document.body.removeChild(textarea);
    }
}

function highlightElement(el) {
    document.querySelectorAll('.verse-item.highlighted').forEach(item => item.classList.remove('highlighted'));
    el.classList.add('highlighted');
}

// 5. Keyboard navigation (ArrowLeft / ArrowRight for previous / next chapter)
function initKeyboardNavigation() {
    const prevLink = document.querySelector('a[data-nav-prev="true"]');
    const nextLink = document.querySelector('a[data-nav-next="true"]');
    if (!prevLink && !nextLink) return;

    document.addEventListener('keydown', (e) => {
        if (e.metaKey || e.ctrlKey || e.altKey || e.shiftKey) return;
        const target = e.target;
        if (target && (target.matches('input, textarea, select') || target.isContentEditable)) return;
        if (document.querySelector('.modal.show')) return;

        if (e.key === 'ArrowLeft' && prevLink) {
            window.location.href = prevLink.href;
        } else if (e.key === 'ArrowRight' && nextLink) {
            window.location.href = nextLink.href;
        }
    });
}

// 6. Generic JSON-driven Lazy Modal Pickers (Versions & Books)
function escapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function normalizeSearch(value) {
    return String(value || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();
}

const PICKER_CONFIGS = [
    {
        key: 'version',
        modalId: 'versionPickerModal',
        placeholderId: 'version-picker-placeholder',
        triggerSelector: '.version-picker-trigger',
        dialogSize: 'modal-lg',
        accent: 'primary',
        iconClass: 'bi-translate',
        iconBgClass: 'bg-primary-subtle text-primary',
        title: 'Selecionar Tradução / Versão',
        subtitle: (n) => `Escolha entre as ${n} versões disponíveis organizadas por idioma`,
        searchPlaceholder: 'Buscar por sigla, nome ou idioma (ex: NVI, ACF, King James, Italiano)...',
        allLabel: 'Todas',
        allBadgeClass: 'text-bg-primary-subtle text-primary',
        pillsContainerClass: 'language-filter-pills',
        pillBtnClass: 'btn-outline-primary',
        confirmBtnClass: 'btn-primary',
        bodyId: 'modalVersionListBody',
        emptyMessage: 'Nenhuma versão encontrada com o termo pesquisado.',
        counterLabel: (n) => `${n} versão(ões) listada(s)`,
        groupCountLabel: (n) => `(${n} versões)`,
        cardClass: 'version-option-card',
        radioName: 'modal_version_radio',
        layout: 'list',
        pillLabel: (group) => (group.key === 'other' ? 'Outros Idiomas' : group.title),
        searchText: (item) => `${item.code} ${item.name} ${item.lang} ${item.langName}`,
        renderCard: (item) => {
            const fullCanonBadge = item.fullCanon
                ? ' &bull; <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-0 px-1">73 livros</span>'
                : '';
            return `
                <label class="version-option-card list-group-item list-group-item-action d-flex align-items-center justify-content-between p-2.5 rounded-3 border cursor-pointer user-select-none mb-1.5"
                       data-item-id="${item.id}" data-group="${escapeHtml(item.group)}">
                    <div class="d-flex align-items-center gap-2.5 overflow-hidden flex-grow-1">
                        <div class="form-check m-0 p-0 d-flex align-items-center pe-2">
                            <input class="form-check-input picker-radio-input fs-5 m-0 cursor-pointer" type="radio" name="modal_version_radio" value="${item.id}">
                        </div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace fw-bold px-2 py-1 fs-6 flex-shrink-0 version-pill-code">
                            ${escapeHtml(item.code)}
                        </span>
                        <div class="text-truncate ms-3">
                            <div class="fw-semibold text-truncate text-body">${escapeHtml(item.name)}</div>
                            <div class="small text-muted text-truncate">${escapeHtml(item.langName)}${fullCanonBadge}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-2 flex-shrink-0">
                        <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill px-2.5 py-1 text-uppercase fw-medium">
                            ${escapeHtml(item.lang)}
                        </span>
                        <i class="bi bi-check-circle-fill text-primary fs-5 check-icon-active d-none"></i>
                    </div>
                </label>`;
        },
        applyTriggerDisplay: (triggerBtn, item) => {
            const codeBadge = triggerBtn.querySelector('.version-badge-code');
            const nameSpan = triggerBtn.querySelector('.version-btn-name');
            const langBadge = triggerBtn.querySelector('.version-btn-lang');
            if (codeBadge) codeBadge.textContent = item.code;
            if (nameSpan) nameSpan.textContent = item.name;
            if (langBadge) langBadge.textContent = String(item.lang).toUpperCase();
        },
    },
    {
        key: 'book',
        modalId: 'bookPickerModal',
        placeholderId: 'book-picker-placeholder',
        triggerSelector: '.book-picker-trigger',
        dialogSize: 'modal-xl',
        accent: 'warning',
        iconClass: 'bi-bookmarks',
        iconBgClass: 'bg-warning-subtle text-warning-emphasis',
        title: 'Selecionar Livro da Bíblia',
        subtitle: (n) => `Escolha entre os ${n} livros disponíveis (Antigo Testamento, Novo Testamento e Deuterocanônicos)`,
        searchPlaceholder: 'Buscar por livro ou sigla (ex: Gn, Gênesis, Salmos, Mateus, Rm, Apocalipse)...',
        allLabel: 'Todos',
        allBadgeClass: 'text-bg-warning-subtle text-warning-emphasis',
        pillsContainerClass: 'book-filter-pills',
        pillBtnClass: 'btn-outline-warning',
        confirmBtnClass: 'btn-warning fw-semibold text-dark',
        bodyId: 'modalBookListBody',
        emptyMessage: 'Nenhum livro encontrado com o termo pesquisado.',
        counterLabel: (n) => `${n} livro(s) listado(s)`,
        groupCountLabel: (n) => `(${n} livros)`,
        cardClass: 'book-option-card',
        radioName: 'modal_book_radio',
        layout: 'grid',
        pillLabel: (group) => (group.key === 'dc' ? 'Deuterocanônicos' : group.title),
        searchText: (item) => item.search || `${item.name} ${item.abbr}`,
        renderCard: (item) => {
            const chapLabel = item.chapters === 1 ? 'capítulo' : 'capítulos';
            return `
                <div class="col picker-item-wrapper" data-group="${escapeHtml(item.group)}">
                    <label class="book-option-card card h-100 p-2.5 rounded-3 border cursor-pointer user-select-none d-flex flex-row align-items-center justify-content-between"
                           data-item-id="${item.id}" data-group="${escapeHtml(item.group)}">
                        <div class="d-flex align-items-center gap-2 overflow-hidden flex-grow-1">
                            <div class="form-check m-0 p-0 d-flex align-items-center pe-1">
                                <input class="form-check-input picker-radio-input fs-6 m-0 cursor-pointer" type="radio" name="modal_book_radio" value="${item.id}">
                            </div>
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle font-monospace fw-bold px-1.5 py-1 fs-6 flex-shrink-0 book-pill-code">
                                ${escapeHtml(item.abbr)}
                            </span>
                            <div class="text-truncate">
                                <div class="fw-semibold text-truncate text-body small">${escapeHtml(item.name)}</div>
                                <div class="text-muted text-truncate" style="font-size: 0.75rem;">${item.chapters} ${chapLabel}</div>
                            </div>
                        </div>
                        <div class="ms-1 flex-shrink-0">
                            <i class="bi bi-check-circle-fill text-warning fs-5 check-icon-active d-none"></i>
                        </div>
                    </label>
                </div>`;
        },
        applyTriggerDisplay: (triggerBtn, item) => {
            const abbrBadge = triggerBtn.querySelector('.book-badge-abbr');
            const nameSpan = triggerBtn.querySelector('.book-btn-name');
            const chapBadge = triggerBtn.querySelector('.book-btn-chapters');
            if (abbrBadge) abbrBadge.textContent = item.abbr;
            if (nameSpan) nameSpan.textContent = item.name;
            if (chapBadge) chapBadge.textContent = `${item.chapters} caps`;

            const chapterSelect = document.getElementById('select-chapter');
            if (chapterSelect) {
                const currentChap = parseInt(chapterSelect.value || '1', 10);
                chapterSelect.innerHTML = '';
                for (let c = 1; c <= item.chapters; c++) {
                    const opt = document.createElement('option');
                    opt.value = String(c);
                    opt.textContent = String(c);
                    chapterSelect.appendChild(opt);
                }
                chapterSelect.value = currentChap <= item.chapters ? String(currentChap) : '1';
            }
        },
    },
];

function initLazyPickers() {
    PICKER_CONFIGS.forEach((config) => {
        const placeholder = document.getElementById(config.placeholderId);
        if (!placeholder) return;

        let loading = false;
        window.addEventListener('click', async (e) => {
            const btn = e.target.closest(config.triggerSelector);
            if (!btn || document.getElementById(config.modalId) || loading) return;

            e.preventDefault();
            e.stopPropagation();
            loading = true;
            btn.classList.add('disabled');

            try {
                const response = await fetch(placeholder.getAttribute('data-picker-url'), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!response.ok) throw new Error('HTTP ' + response.status);
                const data = await response.json();
                mountModalPicker(config, placeholder, data);
                btn.click();
            } catch (error) {
                placeholder.innerHTML =
                    '<div class="alert alert-danger small m-2">Não foi possível carregar o seletor. Recarregue a página e tente novamente.</div>';
            } finally {
                loading = false;
                btn.classList.remove('disabled');
            }
        }, true);
    });
}

function mountModalPicker(config, placeholder, data) {
    const groups = Array.isArray(data.groups) ? data.groups : [];
    const items = Array.isArray(data.items) ? data.items : [];
    const itemsById = new Map();
    const groupedItems = new Map();
    groups.forEach((g) => groupedItems.set(g.key, []));

    items.forEach((item) => {
        item._normalizedSearch = normalizeSearch(config.searchText(item));
        itemsById.set(String(item.id), item);
        if (groupedItems.has(item.group)) {
            groupedItems.get(item.group).push(item);
        }
    });

    const visibleGroups = groups.filter((g) => (groupedItems.get(g.key) || []).length > 0);
    const pillsHtml = [
        `<button type="button" class="btn btn-sm ${config.pillBtnClass} active rounded-pill px-3 py-1 flex-shrink-0" data-picker-filter="all">
            ${escapeHtml(config.allLabel)} <span class="badge ${config.allBadgeClass} ms-1">${items.length}</span>
        </button>`,
        ...visibleGroups.map((g) => `
            <button type="button" class="btn btn-sm ${config.pillBtnClass} rounded-pill px-3 py-1 flex-shrink-0" data-picker-filter="${escapeHtml(g.key)}">
                ${escapeHtml(config.pillLabel(g))} <span class="badge text-bg-secondary ms-1">${groupedItems.get(g.key).length}</span>
            </button>`),
    ].join('');

    const sectionsHtml = visibleGroups.map((g) => {
        const list = groupedItems.get(g.key);
        const cardsHtml = list.map((item) => config.renderCard(item)).join('');
        const bodyHtml = config.layout === 'grid'
            ? `<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-2">${cardsHtml}</div>`
            : `<div class="list-group gap-1" role="radiogroup">${cardsHtml}</div>`;

        return `
            <div class="picker-group-section mb-3" data-group-section="${escapeHtml(g.key)}">
                <div class="d-flex align-items-center justify-content-between px-1 pt-1 pb-1 mb-2 border-bottom">
                    <span class="d-flex align-items-center gap-2">
                        <span class="badge ${escapeHtml(g.badge)} px-2 py-1">${escapeHtml(g.title)}</span>
                        <span class="text-muted small fw-normal">${escapeHtml(config.groupCountLabel(list.length))}</span>
                    </span>
                </div>
                ${bodyHtml}
            </div>`;
    }).join('');

    placeholder.innerHTML = `
        <div class="modal fade" id="${config.modalId}" tabindex="-1" aria-labelledby="${config.modalId}Label" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable ${config.dialogSize}">
                <div class="modal-content shadow-lg border-0">
                    <div class="modal-header border-bottom py-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="avatar-icon ${config.iconBgClass} rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                <i class="bi ${config.iconClass} fs-5"></i>
                            </div>
                            <div>
                                <h5 class="modal-title fw-bold mb-0" id="${config.modalId}Label">${escapeHtml(config.title)}</h5>
                                <p class="small text-muted mb-0">${escapeHtml(config.subtitle(items.length))}</p>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                    </div>

                    <div class="modal-header bg-body-tertiary px-3 py-2 border-bottom flex-column align-items-stretch gap-2">
                        <div class="input-group">
                            <span class="input-group-text bg-body border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input type="search" class="form-control border-start-0 ps-1 picker-search-input" placeholder="${escapeHtml(config.searchPlaceholder)}" autocomplete="off">
                            <button class="btn btn-outline-secondary d-none picker-clear-btn" type="button" title="Limpar busca" aria-label="Limpar busca"><i class="bi bi-x-lg"></i></button>
                        </div>
                        <div class="d-flex gap-1 overflow-x-auto pb-1 ${config.pillsContainerClass}" role="tablist">
                            ${pillsHtml}
                        </div>
                    </div>

                    <div class="modal-body p-3" id="${config.bodyId}">
                        ${sectionsHtml}
                        <div class="alert alert-warning text-center my-4 d-none picker-empty-msg">
                            <i class="bi bi-search fs-3 d-block mb-2"></i>
                            ${escapeHtml(config.emptyMessage)}
                        </div>
                    </div>

                    <div class="modal-footer border-top bg-body-tertiary py-2 px-3 justify-content-between">
                        <span class="small text-muted picker-counter">${escapeHtml(config.counterLabel(items.length))}</span>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn btn-sm ${config.confirmBtnClass} px-3 picker-confirm-btn">
                                <i class="bi bi-check2 me-1"></i> Selecionar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>`;

    const modalEl = document.getElementById(config.modalId);
    const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
    const searchInput = modalEl.querySelector('.picker-search-input');
    const clearBtn = modalEl.querySelector('.picker-clear-btn');
    const listBody = modalEl.querySelector('#' + config.bodyId);
    const emptyMsg = modalEl.querySelector('.picker-empty-msg');
    const counterInfo = modalEl.querySelector('.picker-counter');
    const confirmBtn = modalEl.querySelector('.picker-confirm-btn');
    const filterPills = modalEl.querySelectorAll('[data-picker-filter]');
    const optionCards = modalEl.querySelectorAll('.' + config.cardClass);
    const groupSections = modalEl.querySelectorAll('.picker-group-section');

    let currentTargetInputId = null;
    let currentTriggerBtn = null;
    let shouldAutoSubmit = true;
    let activeFilter = 'all';

    function updateSelected(selectedId) {
        optionCards.forEach((card) => {
            const isSelected = card.getAttribute('data-item-id') === String(selectedId);
            card.classList.toggle('selected', isSelected);
            const radio = card.querySelector('.picker-radio-input');
            if (radio) radio.checked = isSelected;
        });
    }

    function filterItems() {
        const query = normalizeSearch(searchInput.value.trim());
        let visibleCount = 0;

        optionCards.forEach((card) => {
            const item = itemsById.get(card.getAttribute('data-item-id'));
            const matchesGroup = activeFilter === 'all' || (item && item.group === activeFilter);
            const matchesQuery = !query || (item && item._normalizedSearch.includes(query));
            const container = card.closest('.picker-item-wrapper') || card;

            if (matchesGroup && matchesQuery) {
                container.classList.remove('d-none');
                visibleCount++;
            } else {
                container.classList.add('d-none');
            }
        });

        groupSections.forEach((section) => {
            const selector = config.layout === 'grid'
                ? '.picker-item-wrapper:not(.d-none)'
                : '.' + config.cardClass + ':not(.d-none)';
            section.classList.toggle('d-none', section.querySelectorAll(selector).length === 0);
        });

        emptyMsg.classList.toggle('d-none', visibleCount > 0);
        counterInfo.textContent = config.counterLabel(visibleCount);
        clearBtn.classList.toggle('d-none', query.length === 0);
    }

    function applySelection(card) {
        const itemId = card.getAttribute('data-item-id');
        const item = itemsById.get(itemId);
        if (!item) return;

        updateSelected(itemId);

        const targetInput = currentTargetInputId ? document.getElementById(currentTargetInputId) : null;
        if (targetInput) {
            targetInput.value = itemId;
        }
        if (currentTriggerBtn) {
            config.applyTriggerDisplay(currentTriggerBtn, item);
        }

        modalInstance.hide();

        if (shouldAutoSubmit && targetInput && targetInput.form) {
            targetInput.form.submit();
        }
    }

    document.querySelectorAll(config.triggerSelector).forEach((btn) => {
        btn.addEventListener('click', () => {
            currentTriggerBtn = btn;
            currentTargetInputId = btn.getAttribute('data-target-input');
            shouldAutoSubmit = btn.getAttribute('data-auto-submit') === 'true';
            const targetInput = currentTargetInputId ? document.getElementById(currentTargetInputId) : null;
            updateSelected(targetInput ? targetInput.value : null);
        });
    });

    modalEl.addEventListener('show.bs.modal', () => {
        searchInput.value = '';
        activeFilter = 'all';
        filterPills.forEach((pill) => {
            pill.classList.toggle('active', pill.getAttribute('data-picker-filter') === 'all');
        });
        filterItems();
    });

    modalEl.addEventListener('shown.bs.modal', () => {
        searchInput.focus();
        const selectedCard = modalEl.querySelector('.' + config.cardClass + '.selected');
        if (selectedCard && listBody) {
            selectedCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    searchInput.addEventListener('input', filterItems);
    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            const firstVisible = config.layout === 'grid'
                ? modalEl.querySelector('.picker-item-wrapper:not(.d-none) .' + config.cardClass)
                : modalEl.querySelector('.' + config.cardClass + ':not(.d-none)');
            if (firstVisible) applySelection(firstVisible);
        }
    });

    clearBtn.addEventListener('click', () => {
        searchInput.value = '';
        searchInput.focus();
        filterItems();
    });

    filterPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            filterPills.forEach((p) => p.classList.remove('active'));
            pill.classList.add('active');
            activeFilter = pill.getAttribute('data-picker-filter');
            filterItems();
        });
    });

    optionCards.forEach((card) => {
        card.addEventListener('click', () => applySelection(card));
    });

    confirmBtn.addEventListener('click', () => {
        const selectedCard = modalEl.querySelector('.' + config.cardClass + '.selected');
        if (selectedCard) {
            applySelection(selectedCard);
        } else {
            modalInstance.hide();
        }
    });
}
