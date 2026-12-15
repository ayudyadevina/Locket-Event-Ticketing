
<?php

/*
|--------------------------------------------------------------------------
| LOCKET ALERT COMPONENT
|--------------------------------------------------------------------------
| Komponen notifikasi untuk seluruh halaman publik dan admin.
|
| Penggunaan:
|
| <?= renderFlashAlerts() ?>
|
| <?= locketAlert('success', 'Event berhasil ditambahkan!') ?>
| <?= locketAlert('error', 'Gagal menyimpan event.') ?>
| <?= locketAlert('warning', 'Periksa kembali data Anda.') ?>
| <?= locketAlert('info', 'Informasi terbaru tersedia.') ?>
|
| Backend:
|
| setFlash('success', 'Event berhasil ditambahkan!');
| setFlash('error', 'Gagal menyimpan event.');
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| 1. MEMBUAT ALERT MANUAL
|--------------------------------------------------------------------------
*/

if (!function_exists('locketAlert')) {

    function locketAlert(
        string $type,
        string $message,
        bool $dismissible = true
    ): string {

        $map = [
            'success' => [
                'success',
                'bi-check-circle-fill'
            ],

            'error' => [
                'danger',
                'bi-exclamation-circle-fill'
            ],

            'danger' => [
                'danger',
                'bi-exclamation-circle-fill'
            ],

            'warning' => [
                'warning',
                'bi-exclamation-triangle-fill'
            ],

            'info' => [
                'info',
                'bi-info-circle-fill'
            ],
        ];

        [$class, $icon] = $map[$type] ?? $map['info'];

        $html = '<div class="alert alert-' . $class
            . ' lk-alert d-flex align-items-start gap-2'
            . ($dismissible ? ' alert-dismissible fade show' : '')
            . '" role="' . ($class === 'danger' ? 'alert' : 'status') . '"'
            . ' aria-atomic="true"'
            . ($class === 'success' ? ' data-autodismiss="6000"' : '')
            . '>';

        $html .= '<i class="bi ' . $icon
            . ' flex-shrink-0 mt-1" aria-hidden="true"></i>';

        $html .= '<div class="flex-grow-1">'
            . htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    'UTF-8'
            )
            . '</div>';

        if ($dismissible) {
            $html .= '<button type="button"'
                . ' class="btn-close"'
                . ' data-lk-alert-close'
                . ' aria-label="Tutup notifikasi"></button>';
        }

        $html .= '</div>';

        return $html;
    }
}


/*
|--------------------------------------------------------------------------
| 2. MENAMPILKAN FLASH ALERT
|--------------------------------------------------------------------------
| Mengambil pesan dari session melalui getFlash().
| Setiap pesan hanya ditampilkan satu kali.
|--------------------------------------------------------------------------
*/

if (!function_exists('renderFlashAlerts')) {

    function renderFlashAlerts(): string
    {
        // Pastikan auth.php sudah menyediakan getFlash().
        if (!function_exists('getFlash')) {
            return '';
        }

        $html = '';

        foreach (['success', 'error', 'warning', 'info'] as $type) {

            $message = getFlash($type);

            if (
                $message !== null &&
                is_scalar($message) &&
                (string) $message !== ''
            ) {
                $html .= locketAlert(
                    $type,
                    (string) $message
                );
            }
        }

        if ($html === '') {
            return '';
        }

        return '<div class="lk-alert-stack mb-3"'
            . ' aria-live="polite"'
            . ' aria-relevant="additions text">'
            . $html
            . '</div>';
    }
}
