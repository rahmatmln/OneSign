<?php
/**
 * OneSign - Upload Action Handler
 * Memproses pengunggahan berkas PDF dan pendaftaran antrean penandatangan
 * Politeknik Negeri Jakarta - Jurusan TIK
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth_helper.php';
require_once __DIR__ . '/../helpers/pdf_helper.php';

use setasign\Fpdi\Fpdi;

requireRole(['pemohon']);

$user = getActiveUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

// Validasi Token CSRF
$csrfToken = $_POST['csrf_token'] ?? '';
if (!validateCsrfToken($csrfToken)) {
    $_SESSION['upload_error'] = 'Validasi keamanan (CSRF) gagal. Silakan ulangi pengunggahan.';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

// Ambil dan Sanitasi Input Teks
$title           = trim($_POST['title'] ?? '');
$category        = trim($_POST['category'] ?? '');
$confidentiality = trim($_POST['confidentiality'] ?? 'internal');
$signerId        = (int)($_POST['signer_id'] ?? 0);
$notes           = trim($_POST['notes'] ?? '');

if (empty($title) || empty($category) || $signerId <= 0) {
    $_SESSION['upload_error'] = 'Seluruh kolom bertanda bintang (*) wajib diisi dengan benar.';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

if (mb_strlen($title, 'UTF-8') > 200) {
    $_SESSION['upload_error'] = 'Judul dokumen maksimal 200 karakter.';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

// Validasi Pilihan Kerahasiaan
$allowedConfidentiality = ['publik', 'internal', 'rahasia'];
if (!in_array($confidentiality, $allowedConfidentiality, true)) {
    $confidentiality = 'internal';
}

// Posisi tanda tangan yang ditentukan oleh pemohon
$pageNum   = max(1, (int)($_POST['page_number'] ?? 1));
$posX      = (float)($_POST['pos_x'] ?? -1);
$posY      = (float)($_POST['pos_y'] ?? -1);
$boxWidth  = (float)($_POST['box_width'] ?? 0);
$boxHeight = (float)($_POST['box_height'] ?? 0);

if ($posX < 0 || $posY < 0 || $posX > 2000 || $posY > 2000 || $boxWidth < 110 || $boxWidth > 800 || $boxHeight < 50 || $boxHeight > 500) {
    $_SESSION['upload_error'] = 'Posisi atau ukuran kotak tanda tangan tidak valid (ukuran 110x50 hingga 800x500 pt).';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

$pdo = Database::getConnection();

$stmtCheckCategory = $pdo->prepare("SELECT name FROM document_categories WHERE name = :name AND is_active = 1 LIMIT 1");
$stmtCheckCategory->execute([':name' => $category]);
$validCategory = $stmtCheckCategory->fetch();
if (!$validCategory) {
    $_SESSION['upload_error'] = 'Kategori dokumen yang dipilih tidak aktif atau tidak terdaftar.';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}
$category = $validCategory['name'];

// Validasi Akun Penandatangan Aktif di Basis Data
$stmtCheckSigner = $pdo->prepare("SELECT id, full_name FROM users WHERE id = :id AND role = 'penandatangan' AND is_active = 1 LIMIT 1");
$stmtCheckSigner->execute([':id' => $signerId]);
$signer = $stmtCheckSigner->fetch();

if (!$signer) {
    $_SESSION['upload_error'] = 'Dosen penandatangan yang dipilih tidak valid, tidak aktif, atau tidak terdaftar.';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

// Validasi Berkas Unggahan PDF
if (!isset($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['upload_error'] = 'Gagal mengunggah berkas PDF. Pastikan koneksi stabil dan ukuran berkas tidak melebihi batas server.';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

$fileTmpPath   = $_FILES['pdf_file']['tmp_name'];
$originalName  = basename($_FILES['pdf_file']['name']);
$fileSize      = (int)$_FILES['pdf_file']['size'];

// Cek Ukuran Berkas (Maksimal 2 MB)
if ($fileSize > MAX_UPLOAD_SIZE) {
    $_SESSION['upload_error'] = 'Ukuran berkas melebihi batas maksimal 2 MB.';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

// Validasi Ekstensi dan MIME Type Asli PDF
$fileExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
if ($fileExt !== 'pdf') {
    $_SESSION['upload_error'] = 'Format berkas tidak diizinkan. Hanya berkas berekstensi .pdf yang diperbolehkan.';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $fileTmpPath);
finfo_close($finfo);

if ($mimeType !== 'application/pdf') {
    $_SESSION['upload_error'] = 'Format konten berkas tidak valid sebagai berkas PDF murni.';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

// Periksa Magic Bytes PDF (%PDF-)
$handle = fopen($fileTmpPath, 'rb');
$headerBytes = fread($handle, 5);
fclose($handle);

if (strpos($headerBytes, '%PDF-') !== 0) {
    $_SESSION['upload_error'] = 'Struktur berkas PDF rusak atau dimanipulasi.';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

// Simpan Berkas Fisik ke Direktori uploads/originals/
$safePrefix = date('Ymd_His') . '_' . bin2hex(random_bytes(6));
$cleanFileName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $originalName);
$storedFileName = $safePrefix . '_' . $cleanFileName;
$targetPath = DIR_UPLOADS_ORIGINAL . $storedFileName;

if (!move_uploaded_file($fileTmpPath, $targetPath)) {
    $_SESSION['upload_error'] = 'Terjadi kesalahan sistem saat menyimpan berkas ke server penyimpanan.';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

// Pastikan PDF dapat diproses FPDI (menolak PDF terenkripsi atau struktur rusak sebelum disimpan ke DB).
try {
    $readablePdf = OneSignPdfEngine::prepareReadablePdf($targetPath);
    $probePdf = new Fpdi('P', 'pt');
    $pdfPageCount = $probePdf->setSourceFile($readablePdf);
    if ($pdfPageCount < 1) {
        throw new RuntimeException('Halaman PDF kosong.');
    }
    if ($pageNum > $pdfPageCount) {
        $pageNum = $pdfPageCount;
    }
} catch (\Throwable $e) {
    if (file_exists($targetPath)) {
        @unlink($targetPath);
    }
    error_log('Upload PDF parser check failed: ' . $e->getMessage());
    $_SESSION['upload_error'] = 'Berkas PDF tidak dapat diproses oleh mesin TTD (pastikan PDF tidak diproteksi kata sandi atau rusak).';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // Simpan ke tabel documents
    $stmtDoc = $pdo->prepare("
        INSERT INTO documents (requester_id, title, notes, category, confidentiality, original_filename, file_path, file_size, status)
        VALUES (:requester_id, :title, :notes, :category, :confidentiality, :original_filename, :file_path, :file_size, 'menunggu')
        RETURNING id
    ");
    $stmtDoc->execute([
        ':requester_id'       => $user['id'],
        ':title'              => $title,
        ':notes'              => (!empty($notes) ? $notes : null),
        ':category'           => $category,
        ':confidentiality'    => $confidentiality,
        ':original_filename'  => $originalName,
        ':file_path'          => $storedFileName,
        ':file_size'          => $fileSize
    ]);
    $docId = (int)$stmtDoc->fetchColumn();

    // Simpan ke document_signers dengan posisi TTD pilihan pemohon
    $stmtSigner = $pdo->prepare("
        INSERT INTO document_signers (document_id, signer_id, page_number, pos_x, pos_y, box_width, box_height, status)
        VALUES (:document_id, :signer_id, :page_number, :pos_x, :pos_y, :box_width, :box_height, 'menunggu')
    ");
    $stmtSigner->execute([
        ':document_id' => $docId,
        ':signer_id'   => $signerId,
        ':page_number' => $pageNum,
        ':pos_x'       => $posX,
        ':pos_y'       => $posY,
        ':box_width'   => $boxWidth,
        ':box_height'  => $boxHeight
    ]);

    $pdo->commit();

    // Catat ke Audit Log
    writeAuditLog('UPLOAD_DOC', $docId, 'Mengunggah naskah PDF: ' . $originalName . ' untuk ditandatangani oleh ' . $signer['full_name'] . ' (posisi TTD: hal. ' . $pageNum . ', X:' . round($posX) . ', Y:' . round($posY) . ')');

    header('Location: ' . BASE_URL . '/views/pemohon/dashboard.php?upload_success=1');
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Hapus file yang sempat terunggah jika transaksi DB gagal
    if (file_exists($targetPath)) {
        @unlink($targetPath);
    }
    error_log('Gagal menyimpan pengajuan dokumen: ' . $e->getMessage());
    $_SESSION['upload_error'] = 'Terjadi kesalahan basis data saat memproses pengajuan Anda.';
    header('Location: ' . BASE_URL . '/views/pemohon/upload.php');
    exit;
}
