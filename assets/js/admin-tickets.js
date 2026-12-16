'use strict';

(() => {
    const addModalElement = document.getElementById('addTicketModal');
    const editModalElement = document.getElementById('editTicketModal');
    const viewModalElement = document.getElementById('viewTicketModal');
    const deleteModalElement = document.getElementById('deleteTicketModal');

    if (!window.bootstrap) {
        return;
    }

    const editModal = editModalElement
        ? bootstrap.Modal.getOrCreateInstance(editModalElement)
        : null;
    const viewModal = viewModalElement
        ? bootstrap.Modal.getOrCreateInstance(viewModalElement)
        : null;
    const deleteModal = deleteModalElement
        ? bootstrap.Modal.getOrCreateInstance(deleteModalElement)
        : null;

    const parseTicket = (button) => {
        try {
            return JSON.parse(button.dataset.ticket || '{}');
        } catch (error) {
            console.error('Data tiket tidak dapat dibaca.', error);
            return null;
        }
    };

    const formatRupiah = (value) => {
        const amount = Number(value || 0);
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(amount);
    };

    document.querySelectorAll('.view-ticket-button').forEach((button) => {
        button.addEventListener('click', () => {
            const ticket = parseTicket(button);
            if (!ticket || !viewModal) return;

            document.getElementById('viewTicketName').textContent = ticket.ticket_name || '-';
            document.getElementById('viewTicketEvent').textContent = ticket.event_name || '-';
            document.getElementById('viewTicketPrice').textContent = formatRupiah(ticket.price);
            document.getElementById('viewTicketQuota').textContent = Number(ticket.quota || 0).toLocaleString('id-ID');
            document.getElementById('viewTicketSold').textContent = Number(ticket.sold || 0).toLocaleString('id-ID');
            document.getElementById('viewTicketRemaining').textContent = Number(ticket.remaining || 0).toLocaleString('id-ID');

            const statusElement = document.getElementById('viewTicketStatus');
            statusElement.textContent = ticket.status || '-';
            statusElement.className = `ticket-detail-status ${ticket.status === 'Habis' ? 'soldout' : 'available'}`;

            viewModal.show();
        });
    });

    document.querySelectorAll('.edit-ticket-button').forEach((button) => {
        button.addEventListener('click', () => {
            const ticket = parseTicket(button);
            if (!ticket || !editModal) return;

            document.getElementById('editTicketId').value = ticket.id || '';
            document.getElementById('editTicketEventId').value = ticket.event_id || '';
            document.getElementById('editTicketEventName').textContent = ticket.event_name || '-';
            document.getElementById('editTicketName').value = ticket.ticket_name || '';
            document.getElementById('editTicketPrice').value = ticket.price || '0.00';
            document.getElementById('editTicketQuota').value = ticket.quota || 1;

            editModal.show();
        });
    });

    document.querySelectorAll('.delete-ticket-button').forEach((button) => {
        button.addEventListener('click', () => {
            if (!deleteModal) return;

            document.getElementById('deleteTicketId').value = button.dataset.ticketId || '';
            document.getElementById('deleteTicketEventId').value = button.dataset.eventId || '';
            document.getElementById('deleteTicketName').textContent = button.dataset.ticketName || 'ini';

            deleteModal.show();
        });
    });

    // Enter pada pencarian langsung mengirim filter; perubahan dropdown tidak mengubah data diam-diam.
    const ticketSearch = document.querySelector('.ticket-toolbar input[name="search"]');
    if (ticketSearch) {
        ticketSearch.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                ticketSearch.value = '';
            }
        });
    }
})();
