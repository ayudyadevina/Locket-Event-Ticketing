/**
 * LOCKET - Shared Frontend JavaScript (main.js)
 * Berisi helper alert reusable (NFR-07), format Rupiah, dan validasi form client-side (NFR-03).
 */
(() => {
    'use strict';

    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, ch => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[ch]);
    }

    function formatRupiah(amount, withDecimals = false) {
        const numeric = Number(amount) || 0;
        return 'Rp' + new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: withDecimals ? 2 : 0,
            maximumFractionDigits: withDecimals ? 2 : 0
        }).format(numeric);
    }

    /**
     * Menampilkan alert Bootstrap 5 secara dinamis ke #locketAlertContainer atau target tertentu.
     */
    function showAlert(message, type = 'success', targetId = 'locketAlertContainer') {
        const container = document.getElementById(targetId) || document.getElementById('locketAlertContainer');
        if (!container || !message) return;

        const map = {
            success: { cls: 'alert-success', icon: 'bi-check-circle-fill' },
            error:   { cls: 'alert-danger',  icon: 'bi-exclamation-circle-fill' },
            danger:  { cls: 'alert-danger',  icon: 'bi-exclamation-circle-fill' },
            warning: { cls: 'alert-warning', icon: 'bi-exclamation-triangle-fill' },
            info:    { cls: 'alert-info',    icon: 'bi-info-circle-fill' }
        };
        const cfg = map[type] || map.info;

        container.innerHTML = `
            <div class="alert ${cfg.cls} alert-dismissible fade show lk-alert" role="alert">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi ${cfg.icon} flex-shrink-0 mt-1" aria-hidden="true"></i>
                    <div class="flex-grow-1">${escapeHTML(message)}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>`;
    }

    /**
     * Validasi form Event (NFR-03): memastikan nama, kategori, lokasi,
     * tanggal mulai, serta tanggal selesai > tanggal mulai valid sebelum submit.
     */
    function attachEventFormValidation(formElement) {
        if (!formElement) return;

        const startInput = formElement.querySelector('[name="start_date"], #eventStart');
        const endInput = formElement.querySelector('[name="end_date"], #eventEnd');

        const validateDates = () => {
            if (!startInput || !endInput) return true;
            endInput.setCustomValidity('');
            if (startInput.value && endInput.value && endInput.value <= startInput.value) {
                endInput.setCustomValidity('Tanggal selesai harus setelah tanggal mulai.');
                return false;
            }
            return true;
        };

        startInput?.addEventListener('change', validateDates);
        endInput?.addEventListener('change', validateDates);

        formElement.addEventListener('submit', event => {
            validateDates();
            if (!formElement.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                showAlert('Mohon periksa kembali isian form event yang belum lengkap atau belum valid.', 'error');
            }
            formElement.classList.add('was-validated');
        });
    }

    /**
     * Validasi umum untuk form dengan atribut data-lk-validate
     */
    
    // Validasi form umum dan form event
    document.querySelectorAll(
        'form[data-lk-validate], form[data-event-form]'
    ).forEach(form => {

        if (
            form.dataset.lkValidate === 'event' ||
            form.hasAttribute('data-event-form')
        ) {
            attachEventFormValidation(form);
            return;
        }

        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }

            form.classList.add('was-validated');
        });
    });

    // Validasi kolom pencarian publik/admin (maksimal 150 karakter, tidak memblokir pencarian kosong saat reset)
    document.querySelectorAll('form[role="search"] input[name="q"]').forEach(input => {
        input.maxLength = 150;
    });

    window.LocketUI = {
        escapeHTML,
        formatRupiah,
        showAlert,
        attachEventFormValidation
    };
})();


/*
|--------------------------------------------------------------------------
| LOCKET ALERT INTERACTION
|--------------------------------------------------------------------------
| Menangani tombol close dan auto-dismiss notification.
|--------------------------------------------------------------------------
*/

(function () {
    'use strict';

    // Menutup alert dengan transisi Bootstrap.
    function closeLocketAlert(alert) {
        if (!alert || alert.dataset.closing === 'true') {
            return;
        }

        alert.dataset.closing = 'true';

        alert.classList.remove('show');

        window.setTimeout(function () {
            alert.remove();
        }, 180);
    }

    // Tombol close manual.
    document.addEventListener('click', function (event) {
        const target = event.target;

        if (!(target instanceof Element)) {
            return;
        }

        const button = target.closest('[data-lk-alert-close]');

        if (!button) {
            return;
        }

        const alert = button.closest('.lk-alert');

        closeLocketAlert(alert);
    });

    // Auto-dismiss untuk alert yang memiliki data-autodismiss.
    function initLocketAlerts() {
        const alerts = document.querySelectorAll(
            '.lk-alert[data-autodismiss]'
        );

        alerts.forEach(function (alert) {
            const delay = Number(alert.dataset.autodismiss);

            if (!Number.isFinite(delay) || delay <= 0) {
                return;
            }

            window.setTimeout(function () {
                closeLocketAlert(alert);
            }, delay);
        });
    }

    // Pastikan DOM sudah siap.
    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initLocketAlerts
        );
    } else {
        initLocketAlerts();
    }

})();
