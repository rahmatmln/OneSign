<?php
/**
 * OneSign - Halaman Verifikasi Tanda Tangan Digital (Publik)
 * Halaman ini dapat diakses tanpa login untuk memverifikasi keaslian tanda tangan
 * Politeknik Negeri Jakarta - Jurusan TIK
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth_helper.php';

$token = strtolower(trim((string)($_GET['token'] ?? $_POST['token'] ?? '')));
$verifyData = null;
$isValid = false;
$docCode = '';
$confidentiality = 'internal';
$confidentialityLabel = 'Internal Kampus';
$isConfidential = false;
$canViewSensitiveDetails = true;
$expectedPdfHash = '';
$pdfCheckResult = null;

/**
 * Validasi PDF unggahan (maks. 2 MB) lalu cocokkan SHA-256 dengan salinan resmi.
 */
function verifyUploadedPdfIntegrity(array $file, string $expectedHash): array {
    $errCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
        return [
            'status'  => 'error',
            'title'   => 'Ukuran File Melebihi Batas',
            'message' => 'Ukuran file PDF melebihi batas maksimal 2 MB. Pilih file PDF yang ukurannya 2 MB atau lebih kecil.',
        ];
    }
    if ($errCode === UPLOAD_ERR_NO_FILE) {
        return [
            'status'  => 'error',
            'title'   => 'File PDF Belum Dipilih',
            'message' => 'Pilih satu file PDF terlebih dahulu untuk memeriksa keutuhan dokumen.',
        ];
    }
    if ($errCode !== UPLOAD_ERR_OK) {
        return [
            'status'  => 'error',
            'title'   => 'Gagal Membaca File',
            'message' => 'File PDF tidak dapat diproses oleh server. Pilih ulang file lalu coba lagi.',
        ];
    }

    $tmpPath = (string)($file['tmp_name'] ?? '');
    $fileSize = (int)($file['size'] ?? 0);
    $fileName = basename((string)($file['name'] ?? ''));

    if ($tmpPath === '' || !is_uploaded_file($tmpPath) || $fileSize <= 0) {
        return [
            'status'  => 'error',
            'title'   => 'File PDF Kosong',
            'message' => 'File yang dipilih kosong atau tidak valid. Pilih file PDF hasil unduhan OneSign.',
        ];
    }

    if ($fileSize > MAX_UPLOAD_SIZE) {
        return [
            'status'  => 'error',
            'title'   => 'Ukuran File Melebihi Batas',
            'message' => 'Ukuran file PDF melebihi batas maksimal 2 MB. Pilih file PDF yang ukurannya 2 MB atau lebih kecil.',
        ];
    }

    if (strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) !== 'pdf') {
        return [
            'status'  => 'error',
            'title'   => 'Format File Tidak Didukung',
            'message' => 'Hanya file berekstensi .pdf yang dapat diperiksa.',
        ];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo ? finfo_file($finfo, $tmpPath) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $handle = fopen($tmpPath, 'rb');
    $headerBytes = $handle ? fread($handle, 5) : '';
    if ($handle) {
        fclose($handle);
    }

    if ($mimeType !== 'application/pdf' || strpos((string)$headerBytes, '%PDF-') !== 0) {
        return [
            'status'  => 'error',
            'title'   => 'Bukan Dokumen PDF Sah',
            'message' => 'Isi file bukan struktur PDF yang valid. Pastikan Anda memilih file .pdf asli.',
        ];
    }

    if ($expectedHash === '' || preg_match('/^[a-f0-9]{64}$/i', $expectedHash) !== 1) {
        return [
            'status'  => 'unavailable',
            'title'   => 'Sidik Jari PDF Tidak Tersedia',
            'message' => 'Salinan hash dokumen asli di server belum tersedia untuk dibandingkan.',
        ];
    }

    $uploadedHash = hash_file('sha256', $tmpPath);
    if ($uploadedHash === false) {
        return [
            'status'  => 'error',
            'title'   => 'Gagal Menghitung Hash',
            'message' => 'Server gagal membaca file PDF. Coba unggah ulang file tersebut.',
        ];
    }

    if (hash_equals(strtolower($expectedHash), strtolower($uploadedHash))) {
        return [
            'status'        => 'match',
            'title'         => 'Isi PDF Asli dan Utuh',
            'message'       => 'File PDF ini identik dengan dokumen resmi yang ditandatangani di OneSign. Isi dokumen belum diubah dan QR sesuai dengan file ini.',
            'uploaded_hash' => substr($uploadedHash, 0, 16),
        ];
    }

    return [
        'status'        => 'mismatch',
        'title'         => 'Isi PDF Tidak Cocok',
        'message'       => 'Sidik jari file PDF ini berbeda dari dokumen resmi di server. Isi PDF mungkin sudah diubah setelah ditandatangani, atau QR pada file ini berasal dari dokumen lain.',
        'uploaded_hash' => substr($uploadedHash, 0, 16),
    ];
}

if (!empty($token) && preg_match('/^[a-f0-9]{32}$/', $token)) {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("
        SELECT 
            ds.signed_at,
            ds.signer_ip,
            ds.verify_token,
            ds.signer_id,
            u.full_name AS signer_name,
            u.email AS signer_email,
            u.identifier_number AS signer_nip,
            d.id AS doc_id,
            d.title AS doc_title,
            d.category AS doc_category,
            d.confidentiality AS doc_confidentiality,
            d.signed_file_path,
            d.signed_file_hash,
            d.requester_id,
            u_req.full_name AS requester_name,
            u_req.identifier_number AS requester_nim
        FROM document_signers ds
        JOIN users u ON ds.signer_id = u.id
        JOIN documents d ON ds.document_id = d.id
        JOIN users u_req ON d.requester_id = u_req.id
        WHERE ds.verify_token = :token AND ds.status = 'disetujui'
        LIMIT 1
    ");
    $stmt->execute([':token' => $token]);
    $verifyData = $stmt->fetch();

    if ($verifyData) {
        $isValid = true;
        $docCode = sprintf('DOC-%04d', (int)$verifyData['doc_id']);
        $confidentiality = $verifyData['doc_confidentiality'] ?? 'internal';
        $isConfidential = ($confidentiality === 'rahasia');
        $activeUser = getActiveUser();
        $canViewSensitiveDetails = !$isConfidential || (
            $activeUser !== null && (
                (int)$activeUser['id'] === (int)$verifyData['requester_id']
                || (int)$activeUser['id'] === (int)$verifyData['signer_id']
                || $activeUser['role'] === 'admin'
            )
        );
        $confidentialityLabels = [
            'publik'   => 'Publik',
            'internal' => 'Internal Kampus',
            'rahasia'  => 'Rahasia',
        ];
        $confidentialityLabel = $confidentialityLabels[$confidentiality] ?? 'Internal Kampus';

        $expectedPdfHash = strtolower((string)($verifyData['signed_file_hash'] ?? ''));
        if ($expectedPdfHash === '' && !empty($verifyData['signed_file_path'])) {
            // Fallback untuk dokumen lama yang belum menyimpan kolom signed_file_hash.
            $resolvedSigned = resolveUploadPath(DIR_UPLOADS_SIGNED, $verifyData['signed_file_path']);
            if ($resolvedSigned !== '' && file_exists($resolvedSigned)) {
                $computedHash = hash_file('sha256', $resolvedSigned);
                if ($computedHash !== false) {
                    $expectedPdfHash = strtolower($computedHash);
                }
            }
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            if (!$canViewSensitiveDetails) {
                $pdfCheckResult = [
                    'status'  => 'error',
                    'title'   => 'Akses Dibatasi',
                    'message' => 'Pemeriksaan keutuhan berkas Rahasia hanya tersedia bagi pihak terkait setelah masuk akun.',
                ];
            } else {
                $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
                if (empty($_FILES) && $contentLength > MAX_UPLOAD_SIZE) {
                    $pdfCheckResult = [
                        'status'  => 'error',
                        'title'   => 'Ukuran File Melebihi Batas',
                        'message' => 'Ukuran file PDF melebihi batas maksimal 2 MB. Pilih file PDF yang ukurannya 2 MB atau lebih kecil.',
                    ];
                } else {
                    $pdfCheckResult = verifyUploadedPdfIntegrity($_FILES['pdf_file'] ?? [], $expectedPdfHash);
                }
            }
        }
    }
}

if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    $baseUrl = rtrim(BASE_URL, '/');
    if ($isValid) {
        $signedAtFormatted = !empty($verifyData['signed_at'])
            ? (new DateTime($verifyData['signed_at']))->format('d F Y, H:i:s') . ' WIB'
            : '-';
        echo json_encode([
            'valid'                 => true,
            'doc_code'              => $docCode,
            'confidentiality'       => $confidentiality,
            'confidentiality_label' => $confidentialityLabel,
            'is_confidential'       => $isConfidential,
            'can_view_sensitive'    => $canViewSensitiveDetails,
            'is_authenticated'      => isAuthenticated(),
            'pdf_check'             => $pdfCheckResult,
            'verify_url'            => $baseUrl . '/views/verify.php?token=' . $token,
            'login_url'             => $baseUrl . '/views/auth/login.php?verify_token=' . urlencode($token),
            'document'              => [
                'title'          => $canViewSensitiveDetails ? $verifyData['doc_title'] : null,
                'category'       => $canViewSensitiveDetails ? ($verifyData['doc_category'] ?? null) : null,
                'requester_name' => $canViewSensitiveDetails ? $verifyData['requester_name'] : null,
                'requester_nim'  => $canViewSensitiveDetails ? ($verifyData['requester_nim'] ?? null) : null,
            ],
            'signer'                => [
                'name'      => $verifyData['signer_name'],
                'nip'       => $canViewSensitiveDetails ? ($verifyData['signer_nip'] ?? null) : null,
                'email'     => $canViewSensitiveDetails ? $verifyData['signer_email'] : null,
                'signed_at' => $canViewSensitiveDetails ? $signedAtFormatted : null,
                'ip'        => ($activeUser !== null && $canViewSensitiveDetails) ? ($verifyData['signer_ip'] ?? null) : null,
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode([
            'valid'   => false,
            'reason'  => $token === '' ? 'missing_token' : 'not_found',
            'message' => $token === ''
                ? 'Kode verifikasi tidak ditemukan di tautan.'
                : 'Tanda tangan tidak dikenali atau token verifikasi tidak terdaftar di sistem OneSign.',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title><?= $isValid ? 'Tanda Tangan Terverifikasi' : 'Verifikasi Gagal' ?> - OneSign</title>
    
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    
    <style>
        @layer base {
            html, body { margin: 0; padding: 0; }
            body { overscroll-behavior: none; }
            button:not(:disabled),
            a[href],
            summary,
            label[for],
            input[type="file"]::file-selector-button {
                cursor: pointer;
            }
            button:disabled {
                cursor: not-allowed;
            }
            button:focus-visible,
            a:focus-visible,
            summary:focus-visible,
            input:focus-visible {
                outline: 2px solid #00236f;
                outline-offset: 2px;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
            }
        }
        ::-webkit-scrollbar { display: none; }
    </style>
    
    <?php require __DIR__ . '/layouts/tailwind_config.php'; ?>
</head>
<body class="bg-background font-body-md text-on-surface antialiased selection:bg-primary selection:text-on-primary">
<div class="fixed top-4 right-4 z-50">
    <button type="button" class="button" id="button" title="Toggle Dark mode" aria-label="Toggle Dark mode">
        <i class="fas fa-moon" id="icon"></i>
    </button>
</div>
<main class="min-h-screen w-full flex flex-col items-center justify-center p-4">

<?php if ($isValid): ?>
    <nav aria-label="Navigasi pemindai" class="w-full max-w-md mb-3">
        <a href="<?= rtrim(BASE_URL, '/') ?>/views/scan.php"
           class="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-xl border border-surface-container bg-surface-container-lowest hover:bg-surface-container-low active:scale-[0.99] text-primary font-body-md text-body-md font-semibold shadow-xl transition-colors">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>
            <span>Pindai Dokumen Lain</span>
        </a>
    </nav>
    <div class="w-full max-w-md bg-surface-container-lowest rounded-xl shadow-xl border border-surface-container overflow-hidden">
        
        <!-- Status Header -->
        <div class="bg-emerald-50 border-b border-emerald-200 px-6 py-5 flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-emerald-800 text-[24px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">verified</span>
            </div>
            <div>
                <h1 class="font-headline-sm text-headline-sm text-emerald-900">Tanda Tangan Sah</h1>
                <p class="font-body-sm text-body-sm text-emerald-800">Dokumen ini telah ditandatangani secara digital melalui OneSign</p>
            </div>
        </div>

        <!-- Detail Informasi -->
        <div class="px-6 py-5 flex flex-col gap-4">

            <?php if ($isConfidential && !$canViewSensitiveDetails): ?>
                <div class="rounded-lg bg-surface-container-low border border-outline p-3.5 text-on-surface flex flex-col gap-2">
                    <div class="flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 flex-shrink-0" aria-hidden="true">lock</span>
                        <p class="font-body-sm text-body-sm text-on-surface leading-relaxed">
                            Dokumen ini berklasifikasi Rahasia. Judul, identitas pemohon, rincian pengesahan, dan pemeriksaan berkas disembunyikan untuk akses publik.
                        </p>
                    </div>
                    <?php if ($activeUser === null): ?>
                        <a href="<?= BASE_URL ?>/views/auth/login.php?verify_token=<?= urlencode($token) ?>"
                           class="inline-flex items-center gap-1.5 min-h-[44px] self-start px-2 text-primary font-label-md text-label-md underline underline-offset-2 hover:text-primary-container focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary rounded cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
                            <span>Masuk ke OneSign untuk melihat detail</span>
                        </a>
                    <?php else: ?>
                        <p class="font-body-sm text-body-sm text-on-surface font-medium">
                            Akun yang sedang masuk tidak memiliki izin melihat detail dokumen ini.
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <h2 class="font-label-sm text-label-sm text-secondary uppercase tracking-wider">Detail Dokumen</h2>

            <!-- ID Dokumen & Klasifikasi -->
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 flex-shrink-0" aria-hidden="true">qr_code_2</span>
                <div class="min-w-0">
                    <div class="font-label-sm text-label-sm text-secondary">ID Dokumen &amp; Klasifikasi</div>
                    <div class="mt-0.5 flex flex-wrap items-center gap-2">
                        <span class="font-body-md text-on-surface font-mono font-semibold"><?= htmlspecialchars($docCode, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php
                            $clsBadgeClass = match ($confidentiality) {
                                'rahasia' => 'bg-error-container text-on-error-container border-error/40',
                                'publik'  => 'bg-emerald-50 text-emerald-900 border-emerald-700/40',
                                default   => 'bg-surface-container text-primary border-primary/30',
                            };
                        ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold border <?= $clsBadgeClass ?>">
                            <?= htmlspecialchars($confidentialityLabel, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                </div>
            </div>

            <hr class="border-surface-container-high">

            <!-- Judul Dokumen -->
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 flex-shrink-0" aria-hidden="true">description</span>
                <div class="min-w-0">
                    <div class="font-label-sm text-label-sm text-secondary">Judul Dokumen</div>
                    <?php if ($canViewSensitiveDetails): ?>
                        <div class="font-body-md text-on-surface break-words"><?= htmlspecialchars($verifyData['doc_title'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php if (!empty($verifyData['doc_category'])): ?>
                            <div class="font-body-sm text-body-sm text-secondary mt-0.5">Kategori: <?= htmlspecialchars($verifyData['doc_category'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="font-body-md text-secondary">Disembunyikan untuk akses publik (Dokumen Rahasia)</div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($canViewSensitiveDetails): ?>
                <hr class="border-surface-container-high">

                <!-- Pemohon -->
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 flex-shrink-0" aria-hidden="true">account_circle</span>
                    <div class="min-w-0">
                        <div class="font-label-sm text-label-sm text-secondary">Pemohon Dokumen</div>
                        <div class="font-body-md text-on-surface break-words"><?= htmlspecialchars($verifyData['requester_name'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php if (!empty($verifyData['requester_nim'])): ?>
                            <div class="font-body-sm text-body-sm text-secondary font-mono mt-0.5">NIM: <?= htmlspecialchars($verifyData['requester_nim'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <hr class="border-surface-container-high">

            <h2 class="font-label-sm text-label-sm text-secondary uppercase tracking-wider">Detail Penandatangan</h2>

            <?php if ($canViewSensitiveDetails): ?>
                <!-- NIP -->
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 flex-shrink-0" aria-hidden="true">badge</span>
                    <div class="min-w-0">
                        <div class="font-label-sm text-label-sm text-secondary">Nomor Induk Pegawai (NIP)</div>
                        <div class="font-body-md text-on-surface break-all"><?= !empty($verifyData['signer_nip']) ? htmlspecialchars($verifyData['signer_nip'], ENT_QUOTES, 'UTF-8') : '-' ?></div>
                    </div>
                </div>

                <hr class="border-surface-container-high">
            <?php endif; ?>

            <!-- Nama -->
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 flex-shrink-0" aria-hidden="true">person</span>
                <div class="min-w-0">
                    <div class="font-label-sm text-label-sm text-secondary">Nama Penandatangan</div>
                    <div class="font-headline-sm text-headline-sm text-on-surface break-words"><?= htmlspecialchars($verifyData['signer_name'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>

            <?php if ($canViewSensitiveDetails): ?>
                <hr class="border-surface-container-high">

                <!-- Email -->
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 flex-shrink-0" aria-hidden="true">mail</span>
                    <div class="min-w-0">
                        <div class="font-label-sm text-label-sm text-secondary">Email</div>
                        <div class="font-body-md text-on-surface break-all"><?= htmlspecialchars($verifyData['signer_email'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>

                <hr class="border-surface-container-high">

                <!-- Waktu -->
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 flex-shrink-0" aria-hidden="true">schedule</span>
                    <div class="min-w-0">
                        <div class="font-label-sm text-label-sm text-secondary">Waktu Penandatanganan</div>
                        <div class="font-body-md text-on-surface">
                            <?php 
                                echo !empty($verifyData['signed_at'])
                                    ? (new DateTime($verifyData['signed_at']))->format('d F Y, H:i:s') . ' WIB'
                                    : '-';
                            ?>
                        </div>
                    </div>
                </div>

                <?php if ($activeUser !== null): ?>
                    <hr class="border-surface-container-high">

                    <!-- IP Address -->
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 flex-shrink-0" aria-hidden="true">language</span>
                        <div class="min-w-0">
                            <div class="font-label-sm text-label-sm text-secondary">Alamat IP Penandatangan</div>
                            <div class="font-body-md text-on-surface font-mono"><?= htmlspecialchars($verifyData['signer_ip'] ?? '-', ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <hr class="border-surface-container-high">

                <?php
                    $pdfVerifyBox = [
                        'prefix'         => 'verify',
                        'heading_tag'    => 'h2',
                        'token'          => $token,
                        'form_action'    => '?token=' . urlencode($token),
                        'button_variant' => 'primary',
                        'initial_result' => $pdfCheckResult,
                        'collapsible'    => true,
                    ];
                    require __DIR__ . '/layouts/pdf_verify_box.php';
                ?>
            <?php endif; ?>
        </div>

        <footer class="bg-surface-container-low px-6 py-3 border-t border-surface-container">
            <p class="font-body-sm text-body-sm text-secondary text-center">
                OneSign &middot; Jurusan Teknik Informatika dan Komputer &middot; Politeknik Negeri Jakarta
            </p>
        </footer>
    </div>

<?php else: ?>
    <div class="w-full max-w-md bg-surface-container-lowest rounded-xl shadow-xl border border-surface-container overflow-hidden">
        
        <!-- Status Header -->
        <div class="bg-red-50 border-b border-red-200 px-6 py-5 flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-red-800 text-[24px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">gpp_bad</span>
            </div>
            <div>
                <h1 class="font-headline-sm text-headline-sm text-red-900">Verifikasi Gagal</h1>
                <p class="font-body-sm text-body-sm text-red-800">Tanda tangan tidak dikenali atau token tidak valid</p>
            </div>
        </div>

        <div class="px-6 py-5 space-y-4">
            <?php if ($token === ''): ?>
                <p class="font-body-md text-secondary">
                    Kode verifikasi tidak ditemukan di tautan. Pindai ulang QR code pada dokumen resmi OneSign.
                </p>
            <?php else: ?>
                <p class="font-body-md text-secondary">
                    Dokumen yang Anda periksa tidak terdaftar dalam sistem OneSign, atau kode verifikasi yang dipindai sudah tidak berlaku. 
                    Pastikan QR code yang Anda scan berasal dari dokumen resmi yang ditandatangani melalui sistem OneSign.
                </p>
            <?php endif; ?>
            <div class="pt-1">
                <a href="<?= rtrim(BASE_URL, '/') ?>/views/scan.php"
                   class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-label-md text-label-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">qr_code_scanner</span>
                    <span>Buka Pemindai QR</span>
                </a>
            </div>
        </div>

        <footer class="bg-surface-container-low px-6 py-3 border-t border-surface-container">
            <p class="font-body-sm text-body-sm text-secondary text-center">
                OneSign &middot; Jurusan Teknik Informatika dan Komputer &middot; Politeknik Negeri Jakarta
            </p>
        </footer>
    </div>
<?php endif; ?>

</main>
</body>
</html>
