
document.addEventListener('DOMContentLoaded', function () {

    const input = document.querySelector('[data-poster-input]');
    const previewContainer = document.querySelector(
        '[data-poster-preview-container]'
    );
    const previewImage = document.querySelector(
        '[data-poster-preview-image]'
    );

    if (!input || !previewContainer || !previewImage) {
        return;
    }

    const maxSize = 5 * 1024 * 1024;

    const allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    let currentObjectUrl = null;

    input.addEventListener('change', function () {

        const file = input.files[0];

        if (!file) {
            return;
        }

        // Validasi format gambar.
        if (!allowedTypes.includes(file.type)) {

            alert('Format poster harus JPG, PNG, atau WEBP.');

            input.value = '';
            return;
        }

        // Validasi ukuran gambar.
        if (file.size > maxSize) {

            alert('Ukuran poster maksimal 5 MB.');

            input.value = '';
            return;
        }

        // Hapus URL preview sebelumnya.
        if (currentObjectUrl) {
            URL.revokeObjectURL(currentObjectUrl);
        }

        // Buat preview gambar baru.
        currentObjectUrl = URL.createObjectURL(file);

        previewImage.src = currentObjectUrl;

        previewContainer.hidden = false;

    });

    window.addEventListener('beforeunload', function () {

        if (currentObjectUrl) {
            URL.revokeObjectURL(currentObjectUrl);
        }

    });

});
