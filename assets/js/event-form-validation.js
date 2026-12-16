(() => {
    'use strict';

    function getField(form, name) {
        return form.elements.namedItem(name);
    }

    function setError(field, message = '') {
        if (field) {
            field.setCustomValidity(message);
        }
    }

    function validateEventForm(form) {
        const category = getField(form, 'category_id');
        const name = getField(form, 'name');
        const description = getField(form, 'description');
        const location = getField(form, 'location');
        const startDate = getField(form, 'start_date');
        const endDate = getField(form, 'end_date');
        const status = getField(form, 'status');

        const fields = [
            category,
            name,
            description,
            location,
            startDate,
            endDate,
            status
        ];

        fields.forEach(field => setError(field));

        // Kategori
        if (category && !category.value) {
            setError(category, 'Pilih kategori event.');
        }

        // Nama event
        if (name) {
            const value = name.value.trim();

            if (!value) {
                setError(name, 'Nama event wajib diisi.');
            } else if (value.length > 150) {
                setError(name, 'Nama event maksimal 150 karakter.');
            }
        }

        // Deskripsi
        if (description && description.value.length > 65535) {
            setError(description, 'Deskripsi terlalu panjang.');
        }

        // Lokasi
        if (location) {
            const value = location.value.trim();

            if (!value) {
                setError(location, 'Lokasi event wajib diisi.');
            } else if (value.length > 150) {
                setError(location, 'Lokasi maksimal 150 karakter.');
            }
        }

        // Tanggal dan waktu
        if (startDate && !startDate.value) {
            setError(startDate, 'Tanggal mulai wajib diisi.');
        }

        if (endDate && !endDate.value) {
            setError(endDate, 'Tanggal selesai wajib diisi.');
        }

        if (startDate?.value && endDate?.value) {
            const start = new Date(startDate.value).getTime();
            const end = new Date(endDate.value).getTime();

            if (end <= start) {
                setError(
                    endDate,
                    'Tanggal selesai harus setelah tanggal mulai.'
                );
            }
        }

        // Status event
        const allowedStatuses = [
            'draft',
            'published',
            'cancelled'
        ];

        if (status && !allowedStatuses.includes(status.value)) {
            setError(status, 'Pilih status event yang valid.');
        }

        return form.checkValidity();
    }

    document.addEventListener('DOMContentLoaded', () => {
        const forms = document.querySelectorAll(
            'form[data-event-form]'
        );

        forms.forEach(form => {
            // Validasi dikendalikan oleh JavaScript.
            form.noValidate = true;

            form.addEventListener('submit', event => {
                const valid = validateEventForm(form);

                form.classList.add('was-validated');

                if (!valid) {
                    event.preventDefault();
                    event.stopPropagation();

                    const firstInvalid = form.querySelector(':invalid');

                    if (firstInvalid) {
                        firstInvalid.focus();
                        firstInvalid.reportValidity();
                    }
                }
            });

            // Perbarui validasi saat pengguna memperbaiki input.
            form.addEventListener('input', () => {
                if (form.classList.contains('was-validated')) {
                    validateEventForm(form);
                }
            });

            form.addEventListener('change', () => {
                if (form.classList.contains('was-validated')) {
                    validateEventForm(form);
                }
            });
        });
    });
})();
