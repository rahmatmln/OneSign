<script>
(function () {
    const BASE_BTN = 'min-w-[44px] h-11 sm:min-w-[36px] sm:h-9 px-2.5 rounded-lg font-label-sm text-label-sm font-semibold inline-flex items-center justify-center gap-1 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1';
    const BTN_IDLE = BASE_BTN + ' bg-surface-container-lowest text-on-surface border border-outline-variant/40 hover:bg-surface-container hover:text-primary cursor-pointer';
    const BTN_ACTIVE = BASE_BTN + ' bg-primary text-on-primary shadow-sm';
    const BTN_DISABLED = BASE_BTN + ' bg-surface-container/60 text-secondary/50 border border-outline-variant/20 cursor-not-allowed';

    const stateMap = new WeakMap();

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = String(text);
        return node;
    }

    function getDataRows(tbody) {
        return Array.from(tbody.children).filter((row) =>
            row.tagName === 'TR' &&
            !row.hasAttribute('data-empty-row') &&
            !row.hasAttribute('data-filter-empty-row')
        );
    }

    function getColCount(table, dataRows) {
        const tHeadCells = table.tHead && table.tHead.rows && table.tHead.rows[0] && table.tHead.rows[0].cells;
        if (tHeadCells && tHeadCells.length) return tHeadCells.length;
        const headerRow = table.querySelector('thead tr');
        if (headerRow && headerRow.children && headerRow.children.length) return headerRow.children.length;
        if (dataRows[0] && dataRows[0].children && dataRows[0].children.length) return dataRows[0].children.length;
        return 1;
    }

    function getPageWindow(current, total) {
        const selected = Array.from(new Set(
            [1, current - 1, current, current + 1, total].filter((p) => p >= 1 && p <= total)
        )).sort((a, b) => a - b);

        const items = [];
        for (let i = 0; i < selected.length; i++) {
            if (i > 0 && selected[i] - selected[i - 1] > 1) {
                items.push('...');
            }
            items.push(selected[i]);
        }
        return items;
    }

    function ensureFilterEmptyRow(tbody, colCount, itemLabel, show) {
        let emptyRow = Array.from(tbody.children).find((row) => row.hasAttribute('data-filter-empty-row'));
        if (!show) {
            if (emptyRow) emptyRow.style.display = 'none';
            return;
        }
        if (!emptyRow) {
            emptyRow = el('tr');
            emptyRow.setAttribute('data-filter-empty-row', '1');
            const td = el(
                'td',
                'py-10 px-space-md text-center text-secondary font-body-sm text-body-sm',
                'Tidak ada ' + itemLabel + ' yang cocok dengan filter saat ini.'
            );
            td.colSpan = colCount;
            emptyRow.appendChild(td);
            tbody.appendChild(emptyRow);
        }
        emptyRow.style.display = '';
    }

    function buildSummary(startIndex, endIndex, totalMatched, totalRows, itemLabel) {
        const box = el('div');
        if (totalMatched === 0) {
            box.appendChild(document.createTextNode('Menampilkan '));
            box.appendChild(el('span', 'font-semibold text-on-surface', '0'));
            box.appendChild(document.createTextNode(' dari '));
            box.appendChild(el('span', 'font-semibold text-on-surface', totalRows));
            box.appendChild(document.createTextNode(' ' + itemLabel));
            return box;
        }

        box.appendChild(document.createTextNode('Menampilkan '));
        box.appendChild(el('span', 'font-semibold text-on-surface', (startIndex + 1) + '-' + endIndex));
        box.appendChild(document.createTextNode(' dari '));
        box.appendChild(el('span', 'font-semibold text-on-surface', totalMatched));
        box.appendChild(document.createTextNode(' ' + itemLabel));
        if (totalMatched < totalRows) {
            box.appendChild(document.createTextNode(' (difilter dari ' + totalRows + ')'));
        }
        return box;
    }

    function initState(table) {
        let state = stateMap.get(table);
        if (state) return state;

        const bar = el(
            'div',
            'px-space-md py-3 bg-surface-container-low border-t border-outline-variant/20 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-secondary font-body-sm text-body-sm'
        );
        bar.setAttribute('data-table-pagination-bar', '1');

        // Place bar outside horizontal scroll wrapper so controls stay pinned inside the card.
        const mountTarget = table.parentElement || table;
        mountTarget.insertAdjacentElement('afterend', bar);

        state = { page: 1, bar };
        stateMap.set(table, state);
        return state;
    }

    function scrollCardIntoView(table) {
        const card = (table.parentElement && table.parentElement.parentElement) || table.parentElement || table;
        if (!card || typeof card.getBoundingClientRect !== 'function' || typeof window.scrollTo !== 'function') return;
        const rect = card.getBoundingClientRect();
        if (rect.top < 80) {
            window.scrollTo({ top: Math.max(0, (window.scrollY || 0) + rect.top - 84), behavior: 'smooth' });
        }
    }

    function render(table, resetPage) {
        const tbody = table.tBodies && table.tBodies[0] ? table.tBodies[0] : table.querySelector('tbody');
        if (!tbody) return;

        const dataRows = getDataRows(tbody);
        if (dataRows.length === 0) return;

        const state = initState(table);
        const perPage = Math.max(1, parseInt(table.dataset.paginate, 10) || 10);
        const itemLabel = table.dataset.itemLabel || 'data';

        const matchedRows = dataRows.filter((row) => row.dataset.filterHidden !== '1');
        const totalMatched = matchedRows.length;
        const totalPages = Math.max(1, Math.ceil(totalMatched / perPage));

        state.page = resetPage ? 1 : Math.min(Math.max(1, state.page), totalPages);

        const startIndex = (state.page - 1) * perPage;
        const endIndex = Math.min(startIndex + perPage, totalMatched);

        dataRows.forEach((row) => { row.style.display = 'none'; });
        matchedRows.slice(startIndex, endIndex).forEach((row) => { row.style.display = ''; });

        ensureFilterEmptyRow(tbody, getColCount(table, dataRows), itemLabel, totalMatched === 0);

        const bar = state.bar;
        bar.textContent = '';
        bar.appendChild(buildSummary(startIndex, endIndex, totalMatched, dataRows.length, itemLabel));

        if (totalMatched === 0) return;

        if (totalPages <= 1) {
            bar.appendChild(el('span', 'font-code-audit-sm text-code-audit-sm text-secondary', 'Halaman 1 dari 1'));
            return;
        }

        const nav = el('nav', 'flex flex-wrap items-center gap-1.5');
        nav.setAttribute('aria-label', 'Navigasi halaman tabel');

        const goTo = (targetPage) => {
            if (targetPage === state.page || targetPage < 1 || targetPage > totalPages) return;
            state.page = targetPage;
            render(table, false);
            scrollCardIntoView(table);
        };

        const prevBtn = el('button', state.page <= 1 ? BTN_DISABLED : BTN_IDLE);
        prevBtn.type = 'button';
        prevBtn.setAttribute('aria-label', 'Halaman sebelumnya');
        prevBtn.disabled = state.page <= 1;
        prevBtn.appendChild(el('span', 'material-symbols-outlined text-[18px]', 'chevron_left'));
        prevBtn.appendChild(el('span', 'hidden sm:inline', 'Sebelumnya'));
        if (!prevBtn.disabled) prevBtn.addEventListener('click', () => goTo(state.page - 1));
        nav.appendChild(prevBtn);

        getPageWindow(state.page, totalPages).forEach((item) => {
            if (item === '...') {
                const dots = el('span', 'px-1.5 text-secondary select-none', '...');
                dots.setAttribute('aria-hidden', 'true');
                nav.appendChild(dots);
                return;
            }
            const isCurrent = item === state.page;
            const pageBtn = el('button', isCurrent ? BTN_ACTIVE : BTN_IDLE, item);
            pageBtn.type = 'button';
            if (isCurrent) {
                pageBtn.setAttribute('aria-current', 'page');
            } else {
                pageBtn.addEventListener('click', () => goTo(item));
            }
            nav.appendChild(pageBtn);
        });

        const nextBtn = el('button', state.page >= totalPages ? BTN_DISABLED : BTN_IDLE);
        nextBtn.type = 'button';
        nextBtn.setAttribute('aria-label', 'Halaman berikutnya');
        nextBtn.disabled = state.page >= totalPages;
        nextBtn.appendChild(el('span', 'hidden sm:inline', 'Berikutnya'));
        nextBtn.appendChild(el('span', 'material-symbols-outlined text-[18px]', 'chevron_right'));
        if (!nextBtn.disabled) nextBtn.addEventListener('click', () => goTo(state.page + 1));
        nav.appendChild(nextBtn);

        bar.appendChild(nav);
    }

    function initAll() {
        document.querySelectorAll('table[data-paginate]').forEach((table) => render(table, false));
    }

    window.refreshTablePagination = function (tableOrId, resetPage = true) {
        const table = typeof tableOrId === 'string' ? document.getElementById(tableOrId) : tableOrId;
        if (table) render(table, resetPage);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
</script>
