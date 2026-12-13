/* =========================================
   LOCKET ADMIN - EVENT MANAGEMENT (DEMO)
   Data pada file ini hanya data dummy.
   Belum terhubung ke database MySQL.
   ========================================= */

(() => {
    'use strict';

    const events = [
        {
            id: 1,
            name: 'Konser Musik Senja',
            category: 'Musik',
            location: 'Surabaya',
            startDate: '2026-12-18T19:00',
            endDate: '2026-12-18T22:00',
            status: 'published',
            description: 'Nikmati malam penuh musik bersama musisi favorit dalam suasana yang hangat dan menyenangkan.'
        },
        {
            id: 2,
            name: 'Workshop UI/UX Design',
            category: 'Seminar',
            location: 'Surabaya',
            startDate: '2026-12-20T09:00',
            endDate: '2026-12-20T15:00',
            status: 'published',
            description: 'Workshop pengenalan proses riset, wireframing, prototyping, dan dasar desain antarmuka.'
        },
        {
            id: 3,
            name: 'Festival Kuliner Nusantara',
            category: 'Kuliner',
            location: 'Sidoarjo',
            startDate: '2026-12-10T10:00',
            endDate: '2026-12-10T21:00',
            status: 'published',
            description: 'Festival yang menghadirkan aneka makanan khas dari berbagai daerah di Indonesia.'
        },
        {
            id: 4,
            name: 'Surabaya Fun Run 5K',
            category: 'Olahraga',
            location: 'Surabaya',
            startDate: '2026-12-25T06:00',
            endDate: '2026-12-25T10:00',
            status: 'draft',
            description: 'Kegiatan lari santai 5 kilometer untuk komunitas dan masyarakat umum.'
        }
    ];

    const tableBody = document.getElementById('eventTableBody');
    const eventSearch = document.getElementById('eventSearch');
    const categoryFilter = document.getElementById('categoryFilter');
    const eventCount = document.getElementById('eventCount');
    const clearSearchButton = document.getElementById('clearEventSearch');
    const eventForm = document.getElementById('eventForm');
    const eventModalElement = document.getElementById('eventModal');
    const deleteModalElement = document.getElementById('deleteEventModal');
    const detailModalElement = document.getElementById('detailEventModal');

    if (!tableBody || !eventForm || !window.bootstrap) return;

    const eventModal = bootstrap.Modal.getOrCreateInstance(eventModalElement);
    const deleteModal = bootstrap.Modal.getOrCreateInstance(deleteModalElement);
    const detailModal = bootstrap.Modal.getOrCreateInstance(detailModalElement);

    const fields = {
        id: document.getElementById('eventId'),
        name: document.getElementById('eventName'),
        category: document.getElementById('eventCategory'),
        location: document.getElementById('eventLocation'),
        start: document.getElementById('eventStart'),
        end: document.getElementById('eventEnd'),
        status: document.getElementById('eventStatus'),
        description: document.getElementById('eventDescription')
    };

    let selectedDeleteId = null;
    let nextId = Math.max(...events.map(event => event.id)) + 1;

    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[character]);
    }

    function formatDateRange(startValue, endValue) {
        const start = new Date(startValue);
        const end = new Date(endValue);
        const dateOptions = { day: 'numeric', month: 'long', year: 'numeric' };
        const timeOptions = { hour: '2-digit', minute: '2-digit', hour12: false };

        const startDate = new Intl.DateTimeFormat('id-ID', dateOptions).format(start);
        const endDate = new Intl.DateTimeFormat('id-ID', dateOptions).format(end);
        const startTime = new Intl.DateTimeFormat('id-ID', timeOptions).format(start);
        const endTime = new Intl.DateTimeFormat('id-ID', timeOptions).format(end);

        if (startDate === endDate) return `${startDate} · ${startTime}–${endTime} WIB`;
        return `${startDate} ${startTime} – ${endDate} ${endTime} WIB`;
    }

    function getStatus(event) {
        if (event.status === 'draft') return { label: 'Draft', className: 'draft' };
        if (event.status === 'cancelled') return { label: 'Dibatalkan', className: 'cancelled' };

        const now = new Date();
        const start = new Date(event.startDate);
        const end = new Date(event.endDate);

        if (now < start) return { label: 'Mendatang', className: 'upcoming' };
        if (now <= end) return { label: 'Berlangsung', className: 'ongoing' };
        return { label: 'Selesai', className: 'completed' };
    }

    function showFeedback(message, type = 'success') {
        const feedback = document.getElementById('eventFeedback');
        const icon = type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill';
        const role = type === 'success' ? 'success' : 'danger';

        feedback.innerHTML = `
            <div class="alert alert-${role} alert-dismissible fade show" role="alert">
                <i class="bi ${icon} me-2"></i>${escapeHTML(message)}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>`;
    }

    function renderEvents() {
        const keyword = (eventSearch?.value || '').trim().toLocaleLowerCase('id-ID');
        const selectedCategory = categoryFilter?.value || '';

        const filteredEvents = events.filter(event => {
            const searchable = `${event.name} ${event.category} ${event.location}`.toLocaleLowerCase('id-ID');
            const matchesKeyword = !keyword || searchable.includes(keyword);
            const matchesCategory = !selectedCategory || event.category === selectedCategory;
            return matchesKeyword && matchesCategory;
        });

        clearSearchButton?.classList.toggle('is-visible', Boolean(keyword));

        if (!filteredEvents.length) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="4" class="event-empty">
                        <i class="bi bi-calendar-x"></i>
                        Tidak ada event yang sesuai dengan pencarianmu.
                    </td>
                </tr>`;
        } else {
            tableBody.innerHTML = filteredEvents.map(event => {
                const status = getStatus(event);
                return `
                    <tr>
                        <td>
                            <span class="event-name">${escapeHTML(event.name)}</span>
                            <span class="event-category">${escapeHTML(event.category)}</span>
                        </td>
                        <td>
                            <div class="event-date-location">
                                <span><i class="bi bi-calendar3"></i>${escapeHTML(formatDateRange(event.startDate, event.endDate))}</span>
                                <span><i class="bi bi-geo-alt"></i>${escapeHTML(event.location)}</span>
                            </div>
                        </td>
                        <td><span class="event-status ${status.className}">${status.label}</span></td>
                        <td>
                            <div class="event-actions">
                                <button type="button" class="event-action-button view" data-action="view" data-id="${event.id}" aria-label="Lihat ${escapeHTML(event.name)}" title="Lihat detail">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button type="button" class="event-action-button edit" data-action="edit" data-id="${event.id}" aria-label="Edit ${escapeHTML(event.name)}" title="Edit event">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button type="button" class="event-action-button delete" data-action="delete" data-id="${event.id}" aria-label="Hapus ${escapeHTML(event.name)}" title="Hapus event">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                        </td>
                    </tr>`;
            }).join('');
        }

        eventCount.textContent = `Menampilkan ${filteredEvents.length} dari ${events.length} data`;
    }

    function resetForm() {
        eventForm.reset();
        eventForm.classList.remove('was-validated');
        fields.id.value = '';
        fields.status.value = 'published';
        fields.end.setCustomValidity('');
    }

    function openCreateModal() {
        resetForm();
        document.getElementById('eventModalTitle').textContent = 'Tambah Event';
        document.getElementById('saveEventButton').innerHTML = '<i class="bi bi-check2 me-1"></i>Simpan Event';
    }

    function openEditModal(event) {
        resetForm();
        fields.id.value = event.id;
        fields.name.value = event.name;
        fields.category.value = event.category;
        fields.location.value = event.location;
        fields.start.value = event.startDate;
        fields.end.value = event.endDate;
        fields.status.value = event.status;
        fields.description.value = event.description;

        document.getElementById('eventModalTitle').textContent = 'Edit Event';
        document.getElementById('saveEventButton').innerHTML = '<i class="bi bi-check2 me-1"></i>Simpan Perubahan';
        eventModal.show();
    }

    function openDetailModal(event) {
        const status = getStatus(event);
        document.getElementById('detailEventTitle').textContent = event.name;
        document.getElementById('detailEventBody').innerHTML = `
            <div class="event-detail-list">
                <div class="event-detail-item">
                    <span class="event-detail-label">Kategori</span>
                    <div class="event-detail-value">${escapeHTML(event.category)}</div>
                </div>
                <div class="event-detail-item">
                    <span class="event-detail-label">Status</span>
                    <div class="event-detail-value"><span class="event-status ${status.className}">${status.label}</span></div>
                </div>
                <div class="event-detail-item full">
                    <span class="event-detail-label">Tanggal & Waktu</span>
                    <div class="event-detail-value">${escapeHTML(formatDateRange(event.startDate, event.endDate))}</div>
                </div>
                <div class="event-detail-item full">
                    <span class="event-detail-label">Lokasi</span>
                    <div class="event-detail-value">${escapeHTML(event.location)}</div>
                </div>
                <div class="event-detail-item full">
                    <span class="event-detail-label">Deskripsi</span>
                    <div class="event-detail-value">${escapeHTML(event.description || 'Belum ada deskripsi.').replace(/\n/g, '<br>')}</div>
                </div>
            </div>`;
        detailModal.show();
    }

    document.getElementById('addEventButton')?.addEventListener('click', openCreateModal);

    eventForm.addEventListener('submit', event => {
        event.preventDefault();

        fields.end.setCustomValidity('');
        if (fields.start.value && fields.end.value && fields.end.value <= fields.start.value) {
            fields.end.setCustomValidity('Tanggal selesai harus setelah tanggal mulai.');
        }

        if (!eventForm.checkValidity()) {
            eventForm.classList.add('was-validated');
            return;
        }

        const formEvent = {
            name: fields.name.value.trim(),
            category: fields.category.value,
            location: fields.location.value.trim(),
            startDate: fields.start.value,
            endDate: fields.end.value,
            status: fields.status.value,
            description: fields.description.value.trim()
        };

        const editingId = Number(fields.id.value);

        if (editingId) {
            const index = events.findIndex(item => item.id === editingId);
            if (index !== -1) events[index] = { ...events[index], ...formEvent };
            showFeedback('Data event berhasil diperbarui pada tampilan demo.');
        } else {
            events.unshift({ id: nextId++, ...formEvent });
            showFeedback('Event berhasil ditambahkan pada tampilan demo.');
        }

        renderEvents();
        eventModal.hide();
    });

    fields.start.addEventListener('change', () => fields.end.setCustomValidity(''));
    fields.end.addEventListener('change', () => fields.end.setCustomValidity(''));

    tableBody.addEventListener('click', event => {
        const button = event.target.closest('[data-action]');
        if (!button) return;

        const id = Number(button.dataset.id);
        const selectedEvent = events.find(item => item.id === id);
        if (!selectedEvent) return;

        if (button.dataset.action === 'view') {
            openDetailModal(selectedEvent);
        } else if (button.dataset.action === 'edit') {
            openEditModal(selectedEvent);
        } else if (button.dataset.action === 'delete') {
            selectedDeleteId = id;
            document.getElementById('deleteEventName').textContent = selectedEvent.name;
            deleteModal.show();
        }
    });

    document.getElementById('confirmDeleteEvent').addEventListener('click', () => {
        const index = events.findIndex(item => item.id === selectedDeleteId);
        if (index !== -1) {
            events.splice(index, 1);
            renderEvents();
            showFeedback('Event berhasil dihapus dari daftar demo.');
        }
        selectedDeleteId = null;
        deleteModal.hide();
    });

    eventSearch?.addEventListener('input', renderEvents);
    categoryFilter?.addEventListener('change', renderEvents);

    clearSearchButton?.addEventListener('click', () => {
        eventSearch.value = '';
        renderEvents();
        eventSearch.focus();
    });

    // Terapkan pencarian dari kolom pencarian pada topbar (parameter ?q=).
    renderEvents();
})();
