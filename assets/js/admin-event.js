/* LOCKET Admin Event Management: filter database-rendered event rows. */
(() => {
    'use strict';

    const tableBody = document.getElementById('eventTableBody');
    const searchInput = document.getElementById('eventSearch');
    const categoryFilter = document.getElementById('categoryFilter');
    const countLabel = document.getElementById('eventCount');
    const clearButton = document.getElementById('clearEventSearch');

    if (!tableBody) return;

    const rows = Array.from(tableBody.querySelectorAll('tr.event-row'));
    const emptyRow = document.getElementById('eventEmptyRow');
    const totalRows = rows.length;

    function applyFilters() {
        const keyword = (searchInput?.value || '').trim().toLocaleLowerCase('id-ID');
        const selectedCategory = categoryFilter?.value || '';
        let visibleCount = 0;

        rows.forEach(row => {
            const searchable = (row.dataset.search || '').toLocaleLowerCase('id-ID');
            const category = row.dataset.category || '';
            const matchesKeyword = keyword === '' || searchable.includes(keyword);
            const matchesCategory = selectedCategory === '' || category === selectedCategory;
            const visible = matchesKeyword && matchesCategory;

            row.hidden = !visible;
            if (visible) visibleCount += 1;
        });

        if (emptyRow) emptyRow.hidden = visibleCount !== 0;
        if (countLabel) {
            countLabel.textContent = `Menampilkan ${visibleCount} dari ${totalRows} data`;
        }
        if (clearButton) clearButton.classList.toggle('is-visible', keyword.length > 0);
    }

    searchInput?.addEventListener('input', applyFilters);
    categoryFilter?.addEventListener('change', applyFilters);

    clearButton?.addEventListener('click', () => {
        if (searchInput) {
            searchInput.value = '';
            searchInput.focus();
        }
        applyFilters();
    });

    tableBody.addEventListener('submit', event => {
        const form = event.target.closest('.event-delete-form');
        if (!form) return;

        const eventName = form.dataset.eventName || 'event ini';
        if (!window.confirm(`Yakin ingin menghapus "${eventName}"? Event yang sudah memiliki pemesanan tidak dapat dihapus.`)) {
            event.preventDefault();
        }
    });

    applyFilters();
})();
