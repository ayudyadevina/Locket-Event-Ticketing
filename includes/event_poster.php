
<?php

/**
 * LOCKET Event Poster Handler
 * Allowed: JPG, JPEG, PNG, WEBP
 * Maximum size: 5 MB
 */

function uploadEventPoster(array $file): ?string
{
    if (!isset($file['error'])) {
        return null;
    }

    if (is_array($file['error'])) {
        throw new InvalidArgumentException('File poster tidak valid.');
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException(
            'Upload poster gagal. Silakan coba kembali.'
        );
    }

    if (
        empty($file['tmp_name']) ||
        !is_uploaded_file($file['tmp_name'])
    ) {
        throw new InvalidArgumentException('File upload tidak valid.');
    }

    $maxSize = 5 * 1024 * 1024;

    if ($file['size'] > $maxSize) {
        throw new InvalidArgumentException(
            'Ukuran poster maksimal 5 MB.'
        );
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowedTypes[$mime])) {
        throw new InvalidArgumentException(
            'Format poster harus JPG, PNG, atau WEBP.'
        );
    }

    $imageInfo = @getimagesize($file['tmp_name']);

    if (
        $imageInfo === false ||
        ($imageInfo['mime'] ?? '') !== $mime
    ) {
        throw new InvalidArgumentException(
            'File yang diunggah bukan gambar yang valid.'
        );
    }

    $uploadDirectory = dirname(__DIR__) . '/uploads/events';

    if (
        !is_dir($uploadDirectory) &&
        !mkdir($uploadDirectory, 0755, true) &&
        !is_dir($uploadDirectory)
    ) {
        throw new RuntimeException(
            'Folder penyimpanan poster gagal dibuat.'
        );
    }

    $filename = bin2hex(random_bytes(16))
        . '.'
        . $allowedTypes[$mime];

    $destination = $uploadDirectory . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException(
            'Poster gagal disimpan ke server.'
        );
    }

    return 'uploads/events/' . $filename;
}


/**
 * Membuat URL poster untuk ditampilkan di browser.
 */
function eventPosterPublicUrl(?string $poster): string
{
    $poster = trim((string) $poster);

    if ($poster === '') {
        return '';
    }

    if (filter_var($poster, FILTER_VALIDATE_URL)) {
        return $poster;
    }

    if (str_starts_with($poster, '/')) {
        return $poster;
    }

    return rtrim(BASE_URL, '/') . '/' . ltrim($poster, '/');
}


/**
 * Menghapus poster lokal yang dibuat oleh sistem LOCKET.
 */
function deleteEventPoster(?string $poster): void
{
    if (!$poster) {
        return;
    }

    $poster = str_replace('\\', '/', $poster);

    if (!preg_match(
        '~^uploads/events/[a-f0-9]{32}\.(jpg|png|webp)$~i',
        $poster
    )) {
        return;
    }

    $filePath = dirname(__DIR__) . '/' . $poster;

    if (is_file($filePath)) {
        unlink($filePath);
    }
}
