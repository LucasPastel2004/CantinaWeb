<?php
/**
 * Cantina Web — Colégio Monteiro Lobato
 * Script Parcial: Busca Instantânea sem Acentos, Filtros e Tira-Dúvidas dos Manuais
 */

defined('CANTINA_SISTEMA') or die('Acesso direto não permitido.');
?>
<script>
(function () {
    const searchInput = document.getElementById('manualSearchInput');
    const clearBtn = document.getElementById('manualSearchClear');
    const resultCount = document.getElementById('manualResultCount');
    const toggleFaqsBtn = document.getElementById('manualToggleFaqs');
    const emptyState = document.getElementById('manualEmptyState');
    const emptyResetBtn = document.getElementById('manualEmptyReset');
    const filterPills = document.querySelectorAll('.manual-pill[data-filter]');
    const sections = document.querySelectorAll('[data-manual-section]');
    const tocLinks = document.querySelectorAll('.manual-toc-link[data-toc-target]');
    const faqItems = document.querySelectorAll('details.manual-faq-item');

    if (!searchInput || sections.length === 0) {
        return;
    }

    let activeFilter = 'todos';
    let faqsExpanded = false;

    function normalizeText(value) {
        return String(value || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();
    }

    function applyFilterAndSearch() {
        const query = normalizeText(searchInput.value);
        const hasQuery = query.length > 0;

        if (clearBtn) {
            clearBtn.classList.toggle('d-none', !hasQuery);
        }

        let visibleSections = 0;
        let matchedItems = 0;

        sections.forEach(function (section) {
            const cat = section.getAttribute('data-category') || '';
            const matchesCategory = (activeFilter === 'todos' || cat === activeFilter);

            if (!matchesCategory) {
                section.classList.add('d-none');
                return;
            }

            const items = section.querySelectorAll('[data-search-item]');
            let sectionHasVisibleItem = false;

            items.forEach(function (item) {
                const content = normalizeText(item.textContent);
                const matchesSearch = !hasQuery || content.indexOf(query) !== -1;

                item.classList.toggle('d-none', !matchesSearch);
                if (matchesSearch) {
                    sectionHasVisibleItem = true;
                    matchedItems++;
                    if (hasQuery && item.tagName === 'DETAILS') {
                        item.open = true;
                    }
                }
            });

            section.classList.toggle('d-none', !sectionHasVisibleItem);
            if (sectionHasVisibleItem) {
                visibleSections++;
            }
        });

        if (emptyState) {
            emptyState.classList.toggle('d-none', visibleSections > 0);
        }

        if (resultCount) {
            if (!hasQuery && activeFilter === 'todos') {
                resultCount.textContent = 'Mostrando todo o guia';
            } else if (visibleSections === 0) {
                resultCount.textContent = 'Nenhum tópico encontrado';
            } else {
                resultCount.textContent = matchedItems + (matchedItems === 1 ? ' tópico encontrado' : ' tópicos encontrados');
            }
        }
    }

    searchInput.addEventListener('input', applyFilterAndSearch);

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            searchInput.value = '';
            applyFilterAndSearch();
            searchInput.focus();
        });
    }

    if (emptyResetBtn) {
        emptyResetBtn.addEventListener('click', function () {
            searchInput.value = '';
            activeFilter = 'todos';
            filterPills.forEach(function (pill) {
                pill.classList.toggle('is-active', pill.getAttribute('data-filter') === 'todos');
            });
            applyFilterAndSearch();
        });
    }

    filterPills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            activeFilter = pill.getAttribute('data-filter') || 'todos';
            filterPills.forEach(function (btn) {
                btn.classList.toggle('is-active', btn === pill);
            });
            applyFilterAndSearch();
        });
    });

    if (toggleFaqsBtn && faqItems.length > 0) {
        toggleFaqsBtn.addEventListener('click', function () {
            faqsExpanded = !faqsExpanded;
            faqItems.forEach(function (faq) {
                faq.open = faqsExpanded;
            });
            toggleFaqsBtn.textContent = faqsExpanded ? 'Recolher dúvidas' : 'Abrir todas as dúvidas';
        });
    }

    if (tocLinks.length > 0) {
        tocLinks.forEach(function (link) {
            link.addEventListener('click', function () {
                const targetId = link.getAttribute('data-toc-target');
                if (activeFilter !== 'todos') {
                    activeFilter = 'todos';
                    filterPills.forEach(function (btn) {
                        btn.classList.toggle('is-active', btn.getAttribute('data-filter') === 'todos');
                    });
                    applyFilterAndSearch();
                }
                tocLinks.forEach(function (l) {
                    l.classList.toggle('is-active', l === link);
                });
                const targetEl = targetId ? document.getElementById(targetId) : null;
                if (targetEl) {
                    targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    }
})();
</script>
