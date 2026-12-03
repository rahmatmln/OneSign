<?php
/**
 * OneSign - Halaman Pemindai & Verifikasi QR Dokumen
 * Dapat diakses publik tanpa login maupun melalui portal setelah masuk
 * Politeknik Negeri Jakarta - Jurusan TIK
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../helpers/auth_helper.php';

$baseUrl = rtrim(BASE_URL, '/');
$isLoggedIn = isAuthenticated();
$pageTitle = 'Pindai QR Dokumen';

if ($isLoggedIn):
    require_once __DIR__ . '/layouts/header.php';
else:
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pindai QR Dokumen - OneSign</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    <style>
        @layer base {
            html, body { margin: 0; padding: 0; }
            body { overscroll-behavior: none; }
        }
    </style>

    <?php require __DIR__ . '/layouts/tailwind_config.php'; ?>
</head>
<body class="bg-background font-body-md text-on-surface antialiased selection:bg-primary selection:text-on-primary min-h-screen flex flex-col">
    <header class="bg-surface-container-lowest border-b border-outline/30 px-4 sm:px-8 h-16 flex items-center justify-between">
        <a href="<?= $baseUrl ?>/views/scan.php"
           class="font-headline-lg text-headline-lg font-bold text-primary tracking-tight cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary rounded">
            OneSign
        </a>
        <div class="flex items-center gap-3">
            <!-- Dark / Light Mode Toggle -->
            <button type="button" class="button" id="button" title="Toggle Dark mode" aria-label="Toggle Dark mode">
                <i class="fas fa-moon" id="icon"></i>
            </button>
            <a href="<?= $baseUrl ?>/views/auth/login.php"
               class="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-lg border border-outline bg-surface-container-lowest hover:bg-surface-container-low text-primary font-label-md text-label-md transition-colors cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
                <span>Masuk ke Portal</span>
            </a>
        </div>
    </header>

    <main class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">
<?php endif; ?>

<style>
    @layer base {
        button:not(:disabled),
        a[href],
        select:not(:disabled),
        label[for],
        [role="tab"],
        input[type="file"]::file-selector-button {
            cursor: pointer;
        }
        button:disabled,
        select:disabled {
            cursor: not-allowed;
        }
        button:focus-visible,
        a:focus-visible,
        select:focus-visible,
        input:focus-visible,
        [tabindex]:focus-visible {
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
</style>

<script defer src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>

<section class="space-y-2">
    <h1 class="font-headline-lg text-headline-lg font-bold text-on-surface tracking-tight">
        Pindai QR Dokumen
    </h1>
    <p class="font-body-md text-body-md text-secondary max-w-2xl">
        Unggah atau tempel satu gambar QR (maks. 1 MB), atau gunakan kamera untuk memeriksa keaslian dokumen OneSign.
    </p>
</section>

<section class="bg-surface-container-lowest rounded-xl border border-outline/40 shadow-sm overflow-hidden">
    <!-- Tab navigasi metode pemindaian -->
    <div role="tablist" aria-label="Metode pemindaian QR" class="flex border-b border-outline/30 px-4 sm:px-6 gap-2 bg-surface-container-lowest">
        <button type="button"
                id="tab-image"
                role="tab"
                aria-selected="true"
                aria-controls="panel-image"
                tabindex="0"
                class="inline-flex items-center gap-2 min-h-[44px] px-3 sm:px-4 border-b-2 border-primary text-primary font-label-md text-label-md transition-colors">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">qr_code_2</span>
            <span>Pindai Gambar</span>
        </button>
        <button type="button"
                id="tab-camera"
                role="tab"
                aria-selected="false"
                aria-controls="panel-camera"
                tabindex="-1"
                class="inline-flex items-center gap-2 min-h-[44px] px-3 sm:px-4 border-b-2 border-transparent text-secondary hover:text-on-surface font-label-md text-label-md transition-colors">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">photo_camera</span>
            <span>Kamera</span>
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-outline/30">
        <!-- Kolom kiri: input gambar atau kamera -->
        <div class="p-4 sm:p-6">
            <div id="panel-image" role="tabpanel" aria-labelledby="tab-image">
                <input id="qr-file-input"
                       type="file"
                       accept="image/png,image/jpeg,image/webp,image/gif"
                       class="sr-only">

                <div id="qr-dropzone"
                     class="min-h-[300px] sm:min-h-[340px] rounded-xl border-2 border-dashed border-outline bg-surface-container-low/60 p-5 sm:p-6 flex flex-col items-center justify-center text-center transition-colors">
                    <div id="dropzone-empty" class="flex flex-col items-center gap-4 max-w-sm">
                        <div class="w-14 h-14 rounded-xl bg-surface-container flex items-center justify-center text-primary border border-outline/30">
                            <span class="material-symbols-outlined text-[30px]" aria-hidden="true">upload_file</span>
                        </div>
                        <div class="space-y-1">
                            <p class="font-headline-sm text-headline-sm text-on-surface">
                                Letakkan gambar QR di sini
                            </p>
                            <p class="font-body-sm text-body-sm text-secondary">
                                Satu gambar saja (PNG, JPG, WEBP, GIF), ukuran maksimal 1 MB.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center justify-center gap-2.5 pt-1">
                            <button type="button"
                                    id="btn-choose-image"
                                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-lg bg-primary hover:bg-primary-container active:scale-[0.99] text-on-primary font-label-md text-label-md shadow-sm transition-colors">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">upload</span>
                                <span>Pilih Gambar</span>
                            </button>
                            <button type="button"
                                    id="btn-paste-image"
                                    class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-lg border border-outline bg-surface-container-lowest hover:bg-surface-container active:scale-[0.99] text-on-surface font-label-md text-label-md transition-colors">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">content_paste</span>
                                <span>Tempel (Ctrl+V)</span>
                            </button>
                        </div>
                    </div>

                    <div id="image-preview-wrap" class="hidden w-full flex flex-col items-center gap-4">
                        <img id="image-preview"
                             src=""
                             alt="Pratinjau gambar QR yang dipilih"
                             width="400"
                             height="300"
                             class="w-full max-h-[240px] aspect-[4/3] object-contain rounded-lg bg-surface-container-lowest border border-outline/40 p-2">
                        <div class="w-full flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">
                            <div class="text-left min-w-0">
                                <p id="preview-file-name" class="font-label-md text-label-md text-on-surface truncate"></p>
                                <p id="preview-file-meta" class="font-body-sm text-body-sm text-secondary"></p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <button type="button"
                                        id="btn-replace-image"
                                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-label-md text-label-md transition-colors">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">swap_horiz</span>
                                    <span>Ganti Gambar</span>
                                </button>
                                <button type="button"
                                        id="btn-remove-image"
                                        class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 rounded-lg border border-outline bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-md text-label-md transition-colors">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="panel-camera" role="tabpanel" aria-labelledby="tab-camera" hidden class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div id="camera-select-wrap" class="hidden flex-1 min-w-[200px] space-y-1">
                        <label for="camera-select" class="block font-label-sm text-label-sm text-secondary">
                            Pilih Kamera
                        </label>
                        <select id="camera-select"
                                class="w-full min-h-[44px] px-3 rounded-lg border border-outline bg-surface-container-lowest text-on-surface font-body-md text-body-md">
                        </select>
                    </div>
                    <button type="button"
                            id="btn-toggle-camera"
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-label-md text-label-md shadow-sm transition-colors">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">videocam</span>
                        <span id="btn-toggle-camera-text">Aktifkan Kamera</span>
                    </button>
                </div>

                <div class="relative w-full aspect-[4/3] rounded-xl overflow-hidden bg-inverse-surface border border-outline flex items-center justify-center">
                    <video id="camera-video"
                           playsinline
                           muted
                           width="640"
                           height="480"
                           class="hidden w-full h-full object-cover"></video>

                    <div id="camera-idle-state" class="p-6 text-center text-inverse-on-surface space-y-2 max-w-xs">
                        <span class="material-symbols-outlined text-[36px]" aria-hidden="true">photo_camera</span>
                        <p id="camera-idle-message" class="font-body-md text-body-md">
                            Kamera belum aktif. Klik "Aktifkan Kamera" untuk mulai memindai QR dokumen.
                        </p>
                    </div>

                    <div id="camera-reticle"
                         aria-hidden="true"
                         class="hidden pointer-events-none absolute inset-0 flex items-center justify-center">
                        <div class="w-48 h-48 sm:w-56 sm:h-56 rounded-xl border-2 border-white/90 shadow-[0_0_0_9999px_rgba(11,28,48,0.35)]"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom kanan: hasil pemindaian -->
        <div class="p-4 sm:p-6 flex flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">
                    Hasil Pemindaian
                </h2>
                <button type="button"
                        id="btn-clear-result"
                        class="hidden inline-flex items-center gap-1.5 min-h-[44px] px-3.5 rounded-lg border border-outline bg-surface-container-lowest hover:bg-surface-container active:scale-[0.99] text-on-surface font-label-md text-label-md transition-colors">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
                    <span>Bersihkan</span>
                </button>
            </div>

            <div class="flex items-center gap-2 font-body-sm text-body-sm" aria-live="polite">
                <span id="status-dot" class="w-2.5 h-2.5 rounded-full bg-outline shrink-0" aria-hidden="true"></span>
                <span id="status-text" class="text-secondary">Menunggu kode QR.</span>
            </div>

            <!-- State 1: Empty -->
            <div id="result-empty"
                 class="flex-1 min-h-[240px] rounded-xl border border-outline/40 bg-surface-container-low/50 p-6 flex flex-col items-center justify-center text-center gap-2.5">
                <span class="material-symbols-outlined text-[34px] text-secondary" aria-hidden="true">qr_code_scanner</span>
                <p class="font-headline-sm text-headline-sm text-on-surface">
                    Hasil pemindaian akan tampil di sini
                </p>
                <p class="font-body-sm text-body-sm text-secondary max-w-xs">
                    Pilih satu gambar QR, tempel dari clipboard, atau pindai langsung lewat kamera perangkat.
                </p>
            </div>

            <!-- State 2: Loading -->
            <div id="result-loading"
                 class="hidden flex-1 min-h-[240px] rounded-xl border border-outline/40 bg-surface-container-low/50 p-6 flex flex-col items-center justify-center text-center gap-3">
                <span class="material-symbols-outlined text-[34px] text-primary" aria-hidden="true">hourglass_top</span>
                <p id="loading-title" class="font-headline-sm text-headline-sm text-on-surface">
                    Memindai gambar...
                </p>
                <p id="loading-desc" class="font-body-sm text-body-sm text-secondary max-w-xs">
                    Membaca kode QR pada berkas yang dipilih.
                </p>
            </div>

            <!-- State 3: Error -->
            <div id="result-error"
                 class="hidden flex-1 rounded-xl border border-error/40 bg-error-container text-on-error-container p-5 flex flex-col gap-3">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-[24px] shrink-0 mt-0.5" aria-hidden="true">error</span>
                    <div class="space-y-1 min-w-0">
                        <h3 id="error-title" class="font-headline-sm text-headline-sm font-bold">
                            Pemindaian Gagal
                        </h3>
                        <p id="error-message" class="font-body-md text-body-md break-words"></p>
                    </div>
                </div>

                <div id="error-raw-wrap" class="hidden rounded-lg bg-surface-container-lowest border border-error/30 p-3 space-y-1 text-on-surface">
                    <p class="font-label-sm text-label-sm text-secondary">Isi QR Terbaca (bukan tautan OneSign)</p>
                    <p id="error-raw-text" class="font-code-audit text-code-audit break-all"></p>
                </div>

                <div class="pt-1">
                    <button type="button"
                            id="btn-error-retry"
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-lg border border-outline bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-md text-label-md transition-colors">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
                        <span>Coba Lagi</span>
                    </button>
                </div>
            </div>

            <!-- State 4: Valid OneSign Result -->
            <div id="result-valid" class="hidden space-y-4">
                <div class="rounded-xl border border-outline/40 bg-surface-container-lowest overflow-hidden">
                    <div class="bg-emerald-50 border-b border-emerald-200 px-5 py-4 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-emerald-800 text-[22px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">verified</span>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-headline-sm text-headline-sm font-bold text-emerald-900">
                                    Tanda Tangan Sah
                                </h3>
                                <p id="valid-doc-code" class="font-code-audit text-code-audit text-emerald-800 font-semibold"></p>
                            </div>
                        </div>
                        <span id="valid-cls-badge" class="inline-flex items-center px-2.5 py-1 rounded text-[11px] font-semibold border shrink-0"></span>
                    </div>

                    <div class="p-5 flex flex-col gap-4">
                        <div id="valid-confidential-notice" class="hidden rounded-lg bg-surface-container-low border border-outline/50 p-3.5 space-y-2">
                            <div class="flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 shrink-0" aria-hidden="true">lock</span>
                                <p id="valid-confidential-text" class="font-body-sm text-body-sm text-on-surface"></p>
                            </div>
                            <a id="valid-login-link"
                               href="#"
                               class="hidden inline-flex items-center gap-1.5 min-h-[44px] px-3 rounded-lg border border-outline bg-surface-container-lowest hover:bg-surface-container text-primary font-label-md text-label-md transition-colors">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
                                <span>Masuk untuk Melihat Detail</span>
                            </a>
                        </div>

                        <dl class="flex flex-col gap-3">
                            <div id="valid-title-row" class="space-y-0.5">
                                <dt class="font-label-sm text-label-sm text-secondary">Judul Dokumen</dt>
                                <dd id="valid-doc-title" class="font-body-md text-body-md text-on-surface font-semibold break-words"></dd>
                            </div>
                            <div class="space-y-0.5">
                                <dt class="font-label-sm text-label-sm text-secondary">Penandatangan</dt>
                                <dd id="valid-signer-name" class="font-body-md text-body-md text-on-surface font-semibold break-words"></dd>
                                <dd id="valid-signer-nip" class="font-code-audit text-code-audit text-secondary font-mono"></dd>
                            </div>
                            <div id="valid-signed-at-row" class="space-y-0.5">
                                <dt class="font-label-sm text-label-sm text-secondary">Waktu Penandatanganan</dt>
                                <dd id="valid-signed-at" class="font-body-md text-body-md text-on-surface font-semibold"></dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-2.5">
                    <a id="result-open-link"
                       href="#"
                       class="flex-1 inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-lg bg-primary hover:bg-primary-container active:scale-[0.99] text-on-primary font-label-md text-label-md shadow-sm transition-colors">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">open_in_new</span>
                        <span>Buka Halaman Verifikasi</span>
                    </a>
                    <button type="button"
                            id="result-copy-link"
                            class="inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-lg border border-outline bg-surface-container-lowest hover:bg-surface-container active:scale-[0.99] text-on-surface font-label-md text-label-md transition-colors">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">content_copy</span>
                        <span id="result-copy-label">Salin Tautan</span>
                    </button>
                </div>

                <div id="scan-pdf-verify-wrap">
                    <?php
                        $pdfVerifyBox = [
                            'prefix'         => 'scan',
                            'heading_tag'    => 'h4',
                            'button_variant' => 'secondary',
                            'compact'        => true,
                        ];
                        require __DIR__ . '/layouts/pdf_verify_box.php';
                    ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    'use strict';

    const MAX_IMAGE_BYTES = 1024 * 1024;
    const MAX_PDF_BYTES = <?= (int)MAX_UPLOAD_SIZE ?>;
    const ALLOWED_MIME = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
    const CAMERA_SCAN_INTERVAL_MS = 200;

    const tabImage = document.getElementById('tab-image');
    const tabCamera = document.getElementById('tab-camera');
    const panelImage = document.getElementById('panel-image');
    const panelCamera = document.getElementById('panel-camera');

    const fileInput = document.getElementById('qr-file-input');
    const dropzone = document.getElementById('qr-dropzone');
    const dropzoneEmpty = document.getElementById('dropzone-empty');
    const previewWrap = document.getElementById('image-preview-wrap');
    const previewImg = document.getElementById('image-preview');
    const previewFileName = document.getElementById('preview-file-name');
    const previewFileMeta = document.getElementById('preview-file-meta');

    const btnChooseImage = document.getElementById('btn-choose-image');
    const btnPasteImage = document.getElementById('btn-paste-image');
    const btnReplaceImage = document.getElementById('btn-replace-image');
    const btnRemoveImage = document.getElementById('btn-remove-image');

    const cameraSelectWrap = document.getElementById('camera-select-wrap');
    const cameraSelect = document.getElementById('camera-select');
    const btnToggleCamera = document.getElementById('btn-toggle-camera');
    const btnToggleCameraText = document.getElementById('btn-toggle-camera-text');
    const cameraVideo = document.getElementById('camera-video');
    const cameraIdleState = document.getElementById('camera-idle-state');
    const cameraIdleMessage = document.getElementById('camera-idle-message');
    const cameraReticle = document.getElementById('camera-reticle');

    const btnClearResult = document.getElementById('btn-clear-result');
    const statusDot = document.getElementById('status-dot');
    const statusText = document.getElementById('status-text');

    const resultEmpty = document.getElementById('result-empty');
    const resultLoading = document.getElementById('result-loading');
    const loadingTitle = document.getElementById('loading-title');
    const loadingDesc = document.getElementById('loading-desc');

    const resultError = document.getElementById('result-error');
    const errorTitle = document.getElementById('error-title');
    const errorMessage = document.getElementById('error-message');
    const errorRawWrap = document.getElementById('error-raw-wrap');
    const errorRawText = document.getElementById('error-raw-text');
    const btnErrorRetry = document.getElementById('btn-error-retry');

    const resultValid = document.getElementById('result-valid');
    const validDocCode = document.getElementById('valid-doc-code');
    const validClsBadge = document.getElementById('valid-cls-badge');
    const validConfidentialNotice = document.getElementById('valid-confidential-notice');
    const validConfidentialText = document.getElementById('valid-confidential-text');
    const validLoginLink = document.getElementById('valid-login-link');
    const validTitleRow = document.getElementById('valid-title-row');
    const validDocTitle = document.getElementById('valid-doc-title');
    const validSignerName = document.getElementById('valid-signer-name');
    const validSignerNip = document.getElementById('valid-signer-nip');
    const validSignedAt = document.getElementById('valid-signed-at');
    const resultOpenLink = document.getElementById('result-open-link');
    const resultCopyLink = document.getElementById('result-copy-link');
    const resultCopyLabel = document.getElementById('result-copy-label');

    const scanCanvas = document.createElement('canvas');
    const scanCtx = scanCanvas.getContext('2d', { willReadFrequently: true });

    let activePreviewUrl = null;
    let cameraStream = null;
    let cameraTimer = null;
    let activeTab = 'image';
    let lastVerifyUrl = '';
    let lastVerifyToken = '';
    let isVerifyingToken = false;

    const scanPdfWidget = window.OneSignPdfVerify.init({
        prefix: 'scan',
        maxBytes: MAX_PDF_BYTES,
        getToken: function () { return lastVerifyToken; }
    });

    function setResultView(mode, statusLabel, dotClass, textClass) {
        resultEmpty.classList.toggle('hidden', mode !== 'empty');
        resultLoading.classList.toggle('hidden', mode !== 'loading');
        resultError.classList.toggle('hidden', mode !== 'error');
        resultValid.classList.toggle('hidden', mode !== 'valid');
        btnClearResult.classList.toggle('hidden', mode === 'empty');

        statusText.textContent = statusLabel;
        statusText.className = textClass || 'text-secondary';
        statusDot.className = 'w-2.5 h-2.5 rounded-full shrink-0 ' + dotClass;
    }

    function showEmptyResult() {
        lastVerifyUrl = '';
        lastVerifyToken = '';
        resultCopyLabel.textContent = 'Salin Tautan';
        scanPdfWidget.reset();
        setResultView('empty', 'Menunggu kode QR.', 'bg-outline', 'text-secondary');
    }

    function showLoadingResult(title, desc) {
        loadingTitle.textContent = title;
        loadingDesc.textContent = desc;
        setResultView('loading', title, 'bg-primary', 'text-primary');
    }

    function showErrorResult(title, message, rawText) {
        errorTitle.textContent = title;
        errorMessage.textContent = message;
        if (rawText) {
            errorRawText.textContent = rawText;
            errorRawWrap.classList.remove('hidden');
        } else {
            errorRawText.textContent = '';
            errorRawWrap.classList.add('hidden');
        }
        setResultView('error', 'Pemindaian gagal.', 'bg-error', 'text-error');
    }

    function clearSelectedImage() {
        if (activePreviewUrl) {
            URL.revokeObjectURL(activePreviewUrl);
            activePreviewUrl = null;
        }
        fileInput.value = '';
        previewImg.removeAttribute('src');
        previewFileName.textContent = '';
        previewFileMeta.textContent = '';
        previewWrap.classList.add('hidden');
        dropzoneEmpty.classList.remove('hidden');
    }

    function resetAll() {
        clearSelectedImage();
        showEmptyResult();
    }

    function activateTab(tabName, moveFocus) {
        activeTab = tabName;
        const isImage = tabName === 'image';

        tabImage.setAttribute('aria-selected', isImage ? 'true' : 'false');
        tabImage.tabIndex = isImage ? 0 : -1;
        tabImage.classList.toggle('border-primary', isImage);
        tabImage.classList.toggle('text-primary', isImage);
        tabImage.classList.toggle('border-transparent', !isImage);
        tabImage.classList.toggle('text-secondary', !isImage);

        tabCamera.setAttribute('aria-selected', !isImage ? 'true' : 'false');
        tabCamera.tabIndex = !isImage ? 0 : -1;
        tabCamera.classList.toggle('border-primary', !isImage);
        tabCamera.classList.toggle('text-primary', !isImage);
        tabCamera.classList.toggle('border-transparent', isImage);
        tabCamera.classList.toggle('text-secondary', isImage);

        panelImage.hidden = !isImage;
        panelCamera.hidden = isImage;

        if (isImage) {
            stopCamera();
        }
        if (moveFocus) {
            (isImage ? tabImage : tabCamera).focus();
        }
    }

    tabImage.addEventListener('click', function () {
        activateTab('image', false);
    });
    tabCamera.addEventListener('click', function () {
        activateTab('camera', false);
    });
    [tabImage, tabCamera].forEach(function (tab) {
        tab.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                e.preventDefault();
                activateTab(activeTab === 'image' ? 'camera' : 'image', true);
            }
        });
    });

    function extractOneSignToken(rawText) {
        const cleaned = String(rawText || '').trim();
        if (/^[a-f0-9]{32}$/i.test(cleaned)) {
            return cleaned.toLowerCase();
        }
        try {
            const parsed = new URL(cleaned);
            const token = (parsed.searchParams.get('token') || '').trim();
            if (/^[a-f0-9]{32}$/i.test(token)) {
                return token.toLowerCase();
            }
        } catch (err) {
            return null;
        }
        return null;
    }

    function runJsQrOnRegion(source, sx, sy, sw, sh, targetMaxSide) {
        if (typeof window.jsQR !== 'function') {
            throw new Error('Pustaka pembaca QR belum siap. Muat ulang halaman lalu coba kembali.');
        }
        const scale = Math.min(1, targetMaxSide / Math.max(sw, sh));
        const cw = Math.max(1, Math.round(sw * scale));
        const ch = Math.max(1, Math.round(sh * scale));

        scanCanvas.width = cw;
        scanCanvas.height = ch;
        scanCtx.fillStyle = '#ffffff';
        scanCtx.fillRect(0, 0, cw, ch);
        scanCtx.drawImage(source, sx, sy, sw, sh, 0, 0, cw, ch);

        const imgData = scanCtx.getImageData(0, 0, cw, ch);
        const result = window.jsQR(imgData.data, cw, ch, { inversionAttempts: 'attemptBoth' });
        return result ? result.data : null;
    }

    // Multi-pass full + cropped tiles so small QR codes inside full-page screenshots still decode reliably.
    function decodeQrFromImage(img) {
        const w = img.naturalWidth || img.width;
        const h = img.naturalHeight || img.height;
        if (!w || !h) {
            return null;
        }

        let found = runJsQrOnRegion(img, 0, 0, w, h, 1600);
        if (found) return found;

        if (Math.max(w, h) > 900) {
            found = runJsQrOnRegion(img, 0, 0, w, h, 1000);
            if (found) return found;
        }

        const halfW = Math.round(w * 0.58);
        const halfH = Math.round(h * 0.58);
        const regions = [
            [0, 0, halfW, halfH],
            [Math.max(0, w - halfW), 0, halfW, halfH],
            [0, Math.max(0, h - halfH), halfW, halfH],
            [Math.max(0, w - halfW), Math.max(0, h - halfH), halfW, halfH],
            [Math.round(w * 0.2), Math.round(h * 0.2), Math.round(w * 0.6), Math.round(h * 0.6)]
        ];

        for (let i = 0; i < regions.length; i++) {
            const r = regions[i];
            found = runJsQrOnRegion(img, r[0], r[1], r[2], r[3], 1100);
            if (found) return found;
        }
        return null;
    }

    function formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        const kb = bytes / 1024;
        if (kb < 1024) return kb.toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(2) + ' MB';
    }

    function applyClassificationBadge(confidentiality, label) {
        const base = 'inline-flex items-center px-2.5 py-1 rounded text-[11px] font-semibold border shrink-0 ';
        if (confidentiality === 'rahasia') {
            validClsBadge.className = base + 'bg-error-container text-on-error-container border-error/40';
        } else if (confidentiality === 'publik') {
            validClsBadge.className = base + 'bg-emerald-50 text-emerald-900 border-emerald-700/40';
        } else {
            validClsBadge.className = base + 'bg-surface-container text-primary border-primary/30';
        }
        validClsBadge.textContent = label || 'Internal Kampus';
    }

    async function verifyDecodedPayload(rawText) {
        const token = extractOneSignToken(rawText);
        if (!token) {
            showErrorResult(
                'QR Bukan Dokumen OneSign',
                'Kode QR terbaca, tetapi tidak mengandung token verifikasi OneSign yang valid.',
                String(rawText || '').slice(0, 300)
            );
            return;
        }

        if (isVerifyingToken) return;
        isVerifyingToken = true;
        showLoadingResult('Memeriksa keaslian dokumen...', 'Mencocokkan token verifikasi dengan basis data OneSign.');

        try {
            const response = await fetch('verify.php?token=' + encodeURIComponent(token) + '&format=json', {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) {
                throw new Error('Server verifikasi merespons status ' + response.status + '.');
            }
            const data = await response.json();

            if (!data.valid) {
                showErrorResult(
                    'Verifikasi Gagal',
                    data.message || 'Token verifikasi tidak terdaftar di sistem OneSign.',
                    null
                );
                return;
            }

            validDocCode.textContent = data.doc_code || '';
            applyClassificationBadge(data.confidentiality, data.confidentiality_label);

            const validSignedAtRow = document.getElementById('valid-signed-at-row');
            const scanPdfVerifyWrap = document.getElementById('scan-pdf-verify-wrap');

            if (data.is_confidential && !data.can_view_sensitive) {
                validConfidentialNotice.classList.remove('hidden');
                validConfidentialText.textContent = data.is_authenticated
                    ? 'Dokumen berklasifikasi Rahasia. Akun yang sedang masuk tidak memiliki izin melihat detail dokumen ini.'
                    : 'Dokumen berklasifikasi Rahasia. Judul, identitas pemohon, rincian pengesahan, dan pemeriksaan berkas disembunyikan untuk akses publik.';

                if (!data.is_authenticated && data.login_url) {
                    validLoginLink.href = data.login_url;
                    validLoginLink.classList.remove('hidden');
                } else {
                    validLoginLink.classList.add('hidden');
                }
                validTitleRow.classList.add('hidden');
                validSignerNip.classList.add('hidden');
                if (validSignedAtRow) validSignedAtRow.classList.add('hidden');
                if (scanPdfVerifyWrap) scanPdfVerifyWrap.classList.add('hidden');
            } else {
                validConfidentialNotice.classList.add('hidden');
                validLoginLink.classList.add('hidden');
                validTitleRow.classList.remove('hidden');
                validDocTitle.textContent = (data.document && data.document.title) ? data.document.title : '-';
                validSignerNip.classList.remove('hidden');
                if (validSignedAtRow) validSignedAtRow.classList.remove('hidden');
                if (scanPdfVerifyWrap) scanPdfVerifyWrap.classList.remove('hidden');
            }

            validSignerName.textContent = (data.signer && data.signer.name) ? data.signer.name : '-';
            validSignerNip.textContent = (data.signer && data.signer.nip) ? 'NIP. ' + data.signer.nip : '';
            validSignedAt.textContent = (data.signer && data.signer.signed_at) ? data.signer.signed_at : '-';

            lastVerifyToken = token;
            scanPdfWidget.reset();
            lastVerifyUrl = data.verify_url || ('verify.php?token=' + encodeURIComponent(token));
            resultOpenLink.href = 'verify.php?token=' + encodeURIComponent(token);
            resultCopyLabel.textContent = 'Salin Tautan';

            setResultView('valid', 'Tanda tangan terverifikasi.', 'bg-emerald-700', 'text-emerald-800 font-medium');
        } catch (err) {
            showErrorResult(
                'Gagal Menghubungi Server',
                err && err.message ? err.message : 'Terjadi gangguan jaringan saat memeriksa token.',
                null
            );
        } finally {
            isVerifyingToken = false;
        }
    }

    function validateSingleImageFile(fileList) {
        if (!fileList || fileList.length === 0) {
            return { ok: false, title: 'Tidak Ada Gambar', message: 'Pilih atau tempel satu gambar QR terlebih dahulu.' };
        }
        if (fileList.length > 1) {
            return { ok: false, title: 'Terlalu Banyak Berkas', message: 'Unggah atau tempel satu gambar saja dalam satu waktu.' };
        }
        const file = fileList[0];
        const mime = (file.type || '').toLowerCase();
        if (!ALLOWED_MIME.includes(mime)) {
            return { ok: false, title: 'Format Tidak Didukung', message: 'Gunakan satu berkas gambar berformat PNG, JPG, WEBP, atau GIF.' };
        }
        if (file.size > MAX_IMAGE_BYTES) {
            return {
                ok: false,
                title: 'Ukuran Gambar Melebihi Batas',
                message: 'Ukuran gambar ' + (file.size / 1048576).toFixed(2) + ' MB melebihi batas maksimal 1 MB. Kecilkan atau potong area QR terlebih dahulu.'
            };
        }
        return { ok: true, file: file };
    }

    function handleImageFiles(fileList, sourceNameFallback) {
        const check = validateSingleImageFile(fileList);
        if (!check.ok) {
            clearSelectedImage();
            showErrorResult(check.title, check.message, null);
            return;
        }

        const file = check.file;
        clearSelectedImage();

        activePreviewUrl = URL.createObjectURL(file);
        previewImg.src = activePreviewUrl;
        previewFileName.textContent = file.name || sourceNameFallback || 'gambar-clipboard.png';
        previewFileMeta.textContent = formatFileSize(file.size) + ' • Siap dipindai';
        dropzoneEmpty.classList.add('hidden');
        previewWrap.classList.remove('hidden');

        showLoadingResult('Memindai gambar...', 'Mencari kode QR pada gambar yang dipilih.');

        previewImg.onload = function () {
            try {
                const decoded = decodeQrFromImage(previewImg);
                if (!decoded) {
                    showErrorResult(
                        'QR Tidak Terdeteksi',
                        'Tidak ditemukan kode QR yang terbaca pada gambar ini. Pastikan gambar tidak buram atau potong lebih dekat ke area QR.',
                        null
                    );
                    return;
                }
                verifyDecodedPayload(decoded);
            } catch (err) {
                showErrorResult(
                    'Gagal Memproses Gambar',
                    err && err.message ? err.message : 'Tidak dapat membaca piksel gambar.',
                    null
                );
            }
        };

        previewImg.onerror = function () {
            clearSelectedImage();
            showErrorResult('Gambar Rusak', 'Berkas gambar tidak dapat dimuat oleh peramban.', null);
        };
    }

    btnChooseImage.addEventListener('click', function () {
        fileInput.click();
    });
    btnReplaceImage.addEventListener('click', function () {
        fileInput.click();
    });
    btnRemoveImage.addEventListener('click', function () {
        resetAll();
    });
    btnClearResult.addEventListener('click', function () {
        resetAll();
    });
    btnErrorRetry.addEventListener('click', function () {
        if (activeTab === 'camera') {
            startCamera();
        } else {
            resetAll();
        }
    });

    fileInput.addEventListener('change', function () {
        if (fileInput.files && fileInput.files.length > 0) {
            handleImageFiles(fileInput.files);
        }
    });

    ['dragenter', 'dragover'].forEach(function (evtName) {
        dropzone.addEventListener(evtName, function (e) {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.add('border-primary', 'bg-surface-container');
        });
    });

    ['dragleave', 'drop'].forEach(function (evtName) {
        dropzone.addEventListener(evtName, function (e) {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('border-primary', 'bg-surface-container');
        });
    });

    dropzone.addEventListener('drop', function (e) {
        const files = e.dataTransfer ? e.dataTransfer.files : null;
        handleImageFiles(files);
    });

    document.addEventListener('paste', function (e) {
        if (activeTab !== 'image') return;
        const clipboard = e.clipboardData;
        if (!clipboard) return;

        const imageFiles = [];
        if (clipboard.items && clipboard.items.length > 0) {
            for (let i = 0; i < clipboard.items.length; i++) {
                const item = clipboard.items[i];
                if (item.kind === 'file') {
                    const f = item.getAsFile();
                    if (f) imageFiles.push(f);
                }
            }
        } else if (clipboard.files && clipboard.files.length > 0) {
            for (let i = 0; i < clipboard.files.length; i++) {
                imageFiles.push(clipboard.files[i]);
            }
        }

        if (imageFiles.length > 0) {
            e.preventDefault();
            handleImageFiles(imageFiles, 'tempel-clipboard.png');
        }
    });

    btnPasteImage.addEventListener('click', async function () {
        if (!navigator.clipboard || typeof navigator.clipboard.read !== 'function') {
            showErrorResult(
                'Gunakan Pintasan Tempel',
                'Tombol tempel otomatis tidak didukung di peramban ini. Tekan Ctrl+V (atau Cmd+V di Mac) langsung pada halaman ini.',
                null
            );
            return;
        }

        try {
            const items = await navigator.clipboard.read();
            const files = [];
            for (let i = 0; i < items.length; i++) {
                const imgType = items[i].types.find(function (t) {
                    return ALLOWED_MIME.includes(t.toLowerCase());
                });
                if (imgType) {
                    const blob = await items[i].getType(imgType);
                    const ext = imgType.split('/')[1] || 'png';
                    files.push(new File([blob], 'clipboard.' + ext, { type: imgType }));
                }
            }
            if (files.length === 0) {
                showErrorResult('Clipboard Kosong', 'Tidak ada gambar di clipboard. Salin tangkapan layar QR terlebih dahulu lalu tempel.', null);
                return;
            }
            handleImageFiles(files, 'clipboard.png');
        } catch (err) {
            showErrorResult(
                'Izin Clipboard Ditolak',
                'Peramban memblokir pembacaan clipboard via tombol. Tekan Ctrl+V (atau Cmd+V) langsung di halaman ini untuk menempel gambar.',
                null
            );
        }
    });

    resultCopyLink.addEventListener('click', async function () {
        if (!lastVerifyUrl) return;
        try {
            await navigator.clipboard.writeText(lastVerifyUrl);
            resultCopyLabel.textContent = 'Tautan Disalin';
        } catch (err) {
            window.prompt('Salin tautan verifikasi:', lastVerifyUrl);
        }
    });

    function stopCamera() {
        if (cameraTimer) {
            clearTimeout(cameraTimer);
            cameraTimer = null;
        }
        if (cameraStream) {
            cameraStream.getTracks().forEach(function (track) {
                track.stop();
            });
            cameraStream = null;
        }
        cameraVideo.srcObject = null;
        cameraVideo.classList.add('hidden');
        cameraReticle.classList.add('hidden');
        cameraIdleState.classList.remove('hidden');
        btnToggleCameraText.textContent = 'Aktifkan Kamera';
    }

    async function refreshCameraList() {
        if (!navigator.mediaDevices || typeof navigator.mediaDevices.enumerateDevices !== 'function') {
            return;
        }
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            const videoInputs = devices.filter(function (d) { return d.kind === 'videoinput'; });
            const previousVal = cameraSelect.value;
            cameraSelect.innerHTML = '';

            if (videoInputs.length > 1) {
                videoInputs.forEach(function (dev, idx) {
                    const opt = document.createElement('option');
                    opt.value = dev.deviceId;
                    opt.textContent = dev.label || ('Kamera ' + (idx + 1));
                    cameraSelect.appendChild(opt);
                });
                if (previousVal) {
                    cameraSelect.value = previousVal;
                }
                cameraSelectWrap.classList.remove('hidden');
            } else {
                cameraSelectWrap.classList.add('hidden');
            }
        } catch (err) {
            cameraSelectWrap.classList.add('hidden');
        }
    }

    function scheduleCameraFrameScan() {
        if (!cameraStream) return;
        cameraTimer = setTimeout(function () {
            if (!cameraStream || cameraVideo.readyState < 2) {
                scheduleCameraFrameScan();
                return;
            }
            try {
                const vw = cameraVideo.videoWidth;
                const vh = cameraVideo.videoHeight;
                if (vw > 0 && vh > 0) {
                    const decoded = runJsQrOnRegion(cameraVideo, 0, 0, vw, vh, 960);
                    if (decoded) {
                        stopCamera();
                        verifyDecodedPayload(decoded);
                        return;
                    }
                }
            } catch (err) {
                stopCamera();
                showErrorResult('Gagal Membaca Kamera', err.message || 'Kamera tidak dapat diproses.', null);
                return;
            }
            scheduleCameraFrameScan();
        }, CAMERA_SCAN_INTERVAL_MS);
    }

    async function startCamera(deviceId) {
        stopCamera();

        if (!window.isSecureContext || !navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            cameraIdleMessage.textContent = 'Akses kamera memerlukan koneksi HTTPS atau localhost.';
            showErrorResult(
                'Kamera Tidak Tersedia',
                'Peramban hanya mengizinkan akses kamera melalui HTTPS atau localhost. Gunakan tab "Pindai Gambar" sebagai alternatif.',
                null
            );
            return;
        }

        try {
            const videoConstraint = deviceId
                ? { deviceId: { exact: deviceId } }
                : { facingMode: { ideal: 'environment' } };

            cameraStream = await navigator.mediaDevices.getUserMedia({
                video: videoConstraint,
                audio: false
            });
            cameraVideo.srcObject = cameraStream;
            await cameraVideo.play();

            cameraIdleState.classList.add('hidden');
            cameraVideo.classList.remove('hidden');
            cameraReticle.classList.remove('hidden');
            btnToggleCameraText.textContent = 'Hentikan Kamera';
            setResultView('empty', 'Kamera aktif. Arahkan ke kode QR.', 'bg-primary', 'text-primary');
            btnClearResult.classList.remove('hidden');

            await refreshCameraList();
            scheduleCameraFrameScan();
        } catch (err) {
            stopCamera();
            cameraIdleMessage.textContent = 'Izin kamera ditolak atau tidak ada kamera yang terpasang.';
            showErrorResult(
                'Tidak Dapat Membuka Kamera',
                'Pastikan izin kamera diaktifkan pada peramban, atau gunakan tab "Pindai Gambar".',
                null
            );
        }
    }

    btnToggleCamera.addEventListener('click', function () {
        if (cameraStream) {
            stopCamera();
            showEmptyResult();
        } else {
            startCamera(cameraSelect.value || '');
        }
    });

    cameraSelect.addEventListener('change', function () {
        if (cameraStream) {
            startCamera(cameraSelect.value);
        }
    });

    window.addEventListener('pagehide', stopCamera);
})();
</script>

<?php if ($isLoggedIn): ?>
    <?php require_once __DIR__ . '/layouts/footer.php'; ?>
<?php else: ?>
    </main>
    <footer class="bg-surface-container-lowest border-t border-outline/30 py-4 px-4 text-xs text-secondary mt-auto">
        <div class="max-w-5xl mx-auto flex items-center justify-center gap-2 text-center">
            <span class="font-bold text-on-surface">OneSign</span>
            <span class="text-outline" aria-hidden="true">&middot;</span>
            <span>Jurusan Teknik Informatika dan Komputer, Politeknik Negeri Jakarta</span>
        </div>
    </footer>
</body>
</html>
<?php endif; ?>
