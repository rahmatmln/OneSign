<?php
/**
 * OneSign - Global Constants
 * Politeknik Negeri Jakarta - Jurusan TIK
 */

// URL Dasar Aplikasi (bisa dioverride lewat config/database.local.php untuk produksi)
$_localAppConfig = is_file(__DIR__ . '/database.local.php') ? (require __DIR__ . '/database.local.php') : [];
define('BASE_URL', rtrim((string)((is_array($_localAppConfig) && !empty($_localAppConfig['base_url'])) ? $_localAppConfig['base_url'] : 'http://localhost/onesign'), '/'));
unset($_localAppConfig);

// Batasan Pengunggahan Berkas PDF (2 MB dalam bytes)
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024);

// Direktori Penyimpanan Berkas
define('DIR_UPLOADS_ORIGINAL', __DIR__ . '/../uploads/originals/');
define('DIR_UPLOADS_SIGNED', __DIR__ . '/../uploads/signed/');
define('DIR_UPLOADS_SIGNATURES', __DIR__ . '/../uploads/signatures/');

// Selesaikan path fisik dari nama file (tetap kompatibel dengan path absolut lama di database)
function resolveUploadPath(string $baseDir, ?string $storedPath): string {
    if (empty($storedPath)) {
        return '';
    }
    return $baseDir . basename(str_replace('\\', '/', $storedPath));
}

// Zona Waktu Sistem
date_default_timezone_set('Asia/Jakarta');
