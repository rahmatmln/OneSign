<?php
/**
 * OneSign - Download Action Handler
 * Mengalirkan berkas PDF yang telah disahkan dengan Dynamic Security Watermarking (FR-04)
 * Menegakkan aturan bisnis BR-03 (Mandatory Watermark) dan BR-04 (Akses Dokumen Rahasia)
 * Politeknik Negeri Jakarta - Jurusan TIK
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth_helper.php';
require_once __DIR__ . '/../helpers/pdf_helper.php';

if (!isAuthenticated()) {
    http_response_code(401);
    die('Akses Ditolak: Anda wajib masuk ke akun terlebih dahulu.');
}

$user  = getActiveUser();
$docId = (int)($_GET['doc_id'] ?? $_GET['id'] ?? 0);

if ($docId <= 0) {
    http_response_code(400);
    die('Parameter berkas tidak valid.');
}

$pdo = Database::getConnection();
$doc = OneSignPdfEngine::findDocumentWithSigner($pdo, $docId);

if (!$doc) {
    http_response_code(404);
    die('Dokumen tidak ditemukan dalam repositori.');
}

if ($doc['status'] !== 'disetujui') {
    http_response_code(403);
    die('Akses Dibatasi: Dokumen belum disahkan secara elektronik oleh dosen penandatangan.');
}

// Hanya dokumen publik yang boleh diunduh bebas; internal/rahasia khusus pihak terkait dan admin.
if ($doc['confidentiality'] !== 'publik') {
    $isRequester = ((int)$user['id'] === (int)$doc['requester_id']);
    $isSigner    = ((int)$user['id'] === (int)$doc['signer_id']);
    $isAdmin     = ($user['role'] === 'admin');

    if (!$isRequester && !$isSigner && !$isAdmin) {
        http_response_code(403);
        die('Akses Ditolak: Anda tidak memiliki wewenang untuk mengunduh berkas ini.');
    }
}

$signedPath = OneSignPdfEngine::resolveSignedDocumentPath($doc, $pdo);
if (empty($signedPath) || !file_exists($signedPath)) {
    http_response_code(500);
    die('Berkas bertanda tangan tidak tersedia. Hubungi administrator.');
}

writeAuditLog('DOWNLOAD_DOC', $docId, 'Mengunduh berkas. Identitas: ' . $user['full_name'] . ' (' . $user['role'] . ')');

$cleanTitle = preg_replace('/[^a-zA-Z0-9_-]/', '_', $doc['title']);
$downloadFilename = 'OneSign_' . strtoupper($doc['confidentiality']) . '_' . $cleanTitle . '.pdf';

while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $downloadFilename . '"');
header('Content-Length: ' . filesize($signedPath));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

readfile($signedPath);
exit;

