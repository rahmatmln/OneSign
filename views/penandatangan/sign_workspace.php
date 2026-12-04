<?php
/**
 * OneSign - Workspace Penandatanganan Dokumen (Dosen)
 * Politeknik Negeri Jakarta - Jurusan TIK
 */

$pageTitle = 'Workspace Penandatanganan Dokumen';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth_helper.php';

requireRole(['penandatangan']);

$user  = getActiveUser();
$docId = (int)($_GET['doc_id'] ?? 0);

if ($docId <= 0) {
    header('Location: ' . BASE_URL . '/views/penandatangan/dashboard.php');
    exit;
}

$pdo = Database::getConnection();

// Mengambil rincian dokumen dan penugasan penandatangan
$stmt = $pdo->prepare("
    SELECT 
        d.id, d.title, d.notes, d.category, d.confidentiality, d.original_filename, 
        d.file_size, d.status AS doc_status, d.created_at,
        u.full_name AS requester_name, u.identifier_number AS requester_nim,
        ds.id AS signer_entry_id, ds.status AS sign_status, ds.page_number, ds.pos_x, ds.pos_y, ds.box_width, ds.box_height
    FROM document_signers ds
    JOIN documents d ON ds.document_id = d.id
    JOIN users u ON d.requester_id = u.id
    WHERE d.id = :doc_id AND ds.signer_id = :signer_id
    LIMIT 1
");
$stmt->execute([
    ':doc_id'    => $docId,
    ':signer_id' => $user['id']
]);
$doc = $stmt->fetch();

if (!$doc) {
    die('Dokumen tidak ditemukan atau Anda tidak ditugaskan sebagai penandatangan berkas ini.');
}

$csrfToken = generateCsrfToken();
$signError = $_SESSION['sign_error'] ?? null;
unset($_SESSION['sign_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workspace TTE - <?= htmlspecialchars($doc['title'], ENT_QUOTES, 'UTF-8') ?></title>
    
    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    <?php require __DIR__ . '/../layouts/tailwind_config.php'; ?>

    <!-- Mozilla PDF.js Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <style>
        #pdf-canvas-container {
            position: relative;
            box-shadow: 0 10px 30px -5px rgba(0, 35, 111, 0.15), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            background-color: #ffffff;
            margin: 0 auto;
        }
    </style>
</head>
<body class="bg-background font-body-md text-on-surface antialiased selection:bg-primary selection:text-on-primary min-h-screen flex flex-col justify-between">

    <!-- Header Workspace (Institutional Modernism) -->
    <header class="bg-surface-container-lowest border-b border-outline-variant/30 sticky top-0 z-40 shadow-sm">
        <div class="w-full min-h-16 py-2 px-3 sm:px-space-lg flex flex-wrap items-center justify-between gap-2">
            
            <!-- Left: Back Button & Document Identity -->
            <div class="flex items-center gap-2 sm:gap-space-md min-w-0 flex-1">
                <a href="<?= BASE_URL ?>/views/penandatangan/dashboard.php" 
                   class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-3 py-1.5 text-label-md font-label-md text-on-surface-variant hover:text-on-surface bg-surface-container hover:bg-surface-container-high rounded-lg transition-colors whitespace-nowrap shrink-0"
                   title="Kembali ke Antrean">
                    <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                    <span class="hidden sm:inline">Kembali</span>
                </a>
                
                <div class="h-6 w-px bg-outline-variant/30 hidden sm:block shrink-0"></div>
                
                <div class="flex flex-col min-w-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="font-headline-sm text-headline-sm font-bold text-on-surface truncate max-w-[190px] sm:max-w-md lg:max-w-lg">
                            <?= htmlspecialchars($doc['title'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <?php if ($doc['sign_status'] === 'menunggu'): ?>
                            <span class="hidden md:inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold whitespace-nowrap shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                Menunggu Pengesahan
                            </span>
                        <?php endif; ?>
                    </div>
                    <span class="font-body-sm text-body-sm text-secondary truncate">
                        Pemohon: <strong class="text-on-surface font-semibold"><?= htmlspecialchars($doc['requester_name'], ENT_QUOTES, 'UTF-8') ?></strong> 
                        (NIM: <span class="font-code-audit-sm"><?= htmlspecialchars($doc['requester_nim'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>) • <?= htmlspecialchars($doc['category'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
            </div>

            <!-- Right: Action Buttons -->
            <div class="flex items-center gap-1.5 sm:gap-space-sm shrink-0 flex-wrap">
                <!-- Dark / Light Mode Toggle -->
                <button type="button" class="button" id="button" title="Toggle Dark mode" aria-label="Toggle Dark mode">
                    <i class="fas fa-moon" id="icon"></i>
                </button>
                <?php if ($doc['sign_status'] === 'menunggu'): ?>
                    <button type="button" id="btn-open-reject" onclick="openRejectModal()" aria-label="Tolak Berkas"
                            class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-3 sm:px-3.5 py-2 text-label-md font-label-md font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg transition-colors whitespace-nowrap">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">rule</span>
                        <span class="hidden sm:inline">Tolak Berkas</span>
                    </button>
                    
                    <button type="button" onclick="openSignatureModal()" 
                            class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-3 sm:px-3.5 py-2 text-label-md font-label-md font-semibold text-on-primary bg-primary hover:bg-primary-container rounded-lg shadow-sm transition-colors whitespace-nowrap">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">draw</span>
                        <span>Gores TTD</span>
                    </button>
                    
                    <button type="button" id="btn-submit-sign" onclick="submitApproval()" disabled
                            class="inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-[40px] px-3 sm:px-4 py-2 text-label-md font-label-md font-bold text-white bg-emerald-700 rounded-lg opacity-50 cursor-not-allowed shadow-sm transition-all whitespace-nowrap">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">verified</span>
                        <span>Sahkan<span class="hidden sm:inline"> Dokumen</span></span>
                    </button>
                <?php else: ?>
                    <span class="inline-flex items-center gap-1.5 min-h-[40px] px-3.5 py-1.5 rounded-lg bg-surface-container text-label-md font-label-md font-semibold text-on-surface border border-outline-variant/30 whitespace-nowrap">
                        <span class="material-symbols-outlined text-[18px] text-emerald-700">task_alt</span>
                        <span>Status: <?= ucfirst($doc['sign_status']) ?></span>
                    </span>
                <?php endif; ?>
            </div>

        </div>
    </header>

    <!-- Main Workspace Area -->
    <main class="w-full px-space-md sm:px-space-lg py-space-md flex-1 flex flex-col">

        <?php if (!empty($signError)): ?>
            <div class="mb-space-md p-3.5 rounded-xl bg-error-container border border-error/30 text-on-error-container text-xs font-medium flex items-center gap-2.5 shadow-xs">
                <span class="material-symbols-outlined text-[18px] shrink-0" aria-hidden="true">error</span>
                <span><?= htmlspecialchars($signError, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($doc['notes'])): ?>
            <div class="bg-surface-container-low border border-outline-variant/30 rounded-xl p-3 mb-space-md flex items-start gap-2.5 text-xs text-on-surface shadow-xs">
                <span class="material-symbols-outlined text-[18px] text-primary shrink-0 mt-0.5">sticky_note_2</span>
                <div class="min-w-0">
                    <span class="font-bold text-primary block">Catatan Pemohon:</span>
                    <p class="text-secondary mt-0.5 whitespace-pre-wrap break-words"><?= htmlspecialchars($doc['notes'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Toolbar Navigasi Halaman & Info Posisi (read-only) -->
        <div class="bg-surface-container-lowest border border-outline-variant/20 rounded-xl p-space-sm mb-space-md flex flex-wrap items-center justify-between gap-3 shadow-sm">
            
            <!-- Page Navigation -->
            <div class="flex items-center gap-space-xs">
                <div class="flex items-center bg-surface-container-low rounded-lg p-0.5 border border-outline-variant/20">
                    <button type="button" id="btn-prev-page" class="min-w-[44px] h-11 sm:min-w-[36px] sm:h-9 inline-flex items-center justify-center rounded hover:bg-surface-container text-on-surface-variant transition-colors" title="Halaman Sebelumnya" aria-label="Halaman Sebelumnya">
                        <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                    </button>
                    <div class="px-3 font-body-sm text-body-sm text-on-surface flex items-center gap-1.5">
                        <span class="text-secondary">Halaman</span>
                        <input type="number" id="input-page-num" min="1" max="1" value="1" class="w-12 h-8 text-center font-bold text-primary bg-surface-container-lowest border border-outline-variant/30 rounded focus:ring-1 focus:ring-primary focus:outline-none font-code-audit text-xs" title="Ketik nomor halaman lalu tekan Enter">
                        <span class="text-secondary">dari</span>
                        <span id="total-pages-num" class="font-bold font-code-audit">1</span>
                    </div>
                    <button type="button" id="btn-next-page" class="min-w-[44px] h-11 sm:min-w-[36px] sm:h-9 inline-flex items-center justify-center rounded hover:bg-surface-container text-on-surface-variant transition-colors" title="Halaman Berikutnya" aria-label="Halaman Berikutnya">
                        <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                    </button>
                </div>
            </div>

            <!-- Info posisi TTD yang ditentukan pemohon -->
            <div class="flex items-center gap-space-md bg-surface-container-low px-3 py-1.5 rounded-lg border border-outline-variant/20 font-code-audit text-code-audit text-secondary">
                <div class="flex items-center gap-1">
                    <span class="text-secondary font-medium">X:</span>
                    <span id="coord-x-val" class="font-bold text-primary">0</span> <span class="text-[10px]">pt</span>
                </div>
                <div class="flex items-center gap-1">
                    <span class="text-secondary font-medium">Y:</span>
                    <span id="coord-y-val" class="font-bold text-primary">0</span> <span class="text-[10px]">pt</span>
                </div>
                <div class="flex items-center gap-1 border-l border-outline-variant/30 pl-2">
                    <span class="text-secondary font-medium">Hal TTD:</span>
                    <span id="target-page-val" class="font-bold text-on-surface"><?= (int)$doc['page_number'] ?></span>
                </div>
            </div>

            <div class="hidden lg:flex items-center gap-1.5 text-secondary font-body-sm text-body-sm">
                <span class="material-symbols-outlined text-[16px] text-primary">lock</span>
                <span>Posisi tanda tangan sudah ditentukan oleh pemohon. Klik <b>Gores TTD</b> lalu <b>Sahkan Dokumen</b>.</span>
            </div>

        </div>

        <!-- Area Kanvas PDF & Overlay Kotak TTD (terkunci) -->
        <div class="flex-1 flex overflow-x-auto py-2 bg-surface-container-low/50 rounded-xl p-2 sm:p-4 border border-outline-variant/10">
            
            <div id="pdf-canvas-container" class="rounded-lg relative mx-auto shrink-0">
                <!-- Kanvas Render Halaman PDF oleh PDF.js -->
                <canvas id="pdf-render-canvas" class="block"></canvas>

                <!-- Kotak Tanda Tangan TERKUNCI (posisi dari pemohon) -->
                <?php if ($doc['sign_status'] === 'menunggu'): ?>
                    <div id="draggable-sig-box" 
                         class="absolute border-2 border-dashed border-[#00236f] bg-transparent rounded-xl p-2.5 flex-col justify-between text-center select-none pointer-events-none"
                         style="display:none; z-index:30;">
                        
                        <!-- State 1: Placeholder Sebelum Gores TTD -->
                        <div id="sig-box-placeholder" class="w-full h-full flex flex-col items-center justify-center pointer-events-none select-none text-center">
                            <span class="material-symbols-outlined text-[#00236f] text-[22px] mb-0.5">draw</span>
                            <span id="sig-ph-title" class="font-headline-sm text-headline-sm font-bold text-[#00236f] block tracking-tight leading-tight transition-all" style="font-size: 11px;">
                                AREA TANDA TANGAN
                            </span>
                            <span id="sig-ph-sub" class="font-body-sm text-body-sm text-[#334155] block mt-0.5 transition-all" style="font-size: 9px;">
                                Tanda tangan di area ini
                            </span>
                        </div>

                        <!-- State 2: Preview Setelah TTD Diterapkan -->
                        <div id="sig-box-preview" class="hidden w-full h-full flex flex-col items-center justify-between pointer-events-none select-none">
                            <div class="flex-1 w-full flex items-center justify-center overflow-hidden min-h-0 py-0.5">
                                <img id="sig-preview-img" src="" alt="Citra TTD" class="max-h-full max-w-full object-contain filter drop-shadow">
                            </div>
                            <div class="w-full border-t border-[#00236f]/30 pt-1 mt-0.5 shrink-0 bg-transparent rounded-b">
                                <span id="sig-signer-name" class="font-bold text-[#00236f] block truncate leading-tight font-label-md transition-all" style="font-size: 10px;">
                                    <?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span id="sig-signer-nip" class="text-[#334155] font-code-audit-sm block truncate leading-tight transition-all mt-0.5" style="font-size: 8px;">
                                    NIP. <?= htmlspecialchars($user['identifier_number'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Bayangan slot QR verifikasi yang otomatis ditempel di samping TTD -->
                    <div id="qr-preview-box"
                         aria-hidden="true"
                         class="absolute border-2 border-dashed border-[#00236f]/70 bg-transparent rounded-lg pointer-events-none select-none flex flex-col items-center justify-center p-1 text-center"
                         style="display:none; z-index:30;">
                        <span class="material-symbols-outlined text-[#00236f] text-[20px] leading-none" aria-hidden="true">qr_code_2</span>
                        <span class="block text-[8px] font-bold text-[#00236f] leading-tight mt-0.5 truncate max-w-full">QR Verifikasi</span>
                    </div>
                <?php endif; ?>

            </div>

        </div>

    </main>

    <!-- Hidden Form untuk Pengiriman Data Persetujuan (posisi diambil dari database di sisi server) -->
    <form id="approval-form" action="<?= BASE_URL ?>/actions/sign_action.php?action=approve" method="POST" class="hidden">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="doc_id" value="<?= $doc['id'] ?>">
        <input type="hidden" name="signature_data" id="form-signature-data" value="">
    </form>

    <!-- Modal Kanvas Gores Tanda Tangan -->
    <div id="modal-canvas" role="dialog" aria-modal="true" aria-labelledby="modalCanvasTitle" class="fixed inset-0 z-[60] bg-slate-950/60 hidden flex items-center justify-center p-4">
        <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full border border-outline-variant/30 shadow-lg p-6 space-y-4">
            
            <div class="flex items-center justify-between border-b border-outline-variant/20 pb-3">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary text-[22px]">draw</span>
                    <div>
                        <h3 id="modalCanvasTitle" class="font-headline-sm text-headline-sm font-bold text-on-surface">Goreskan Tanda Tangan</h3>
                        <p class="font-body-sm text-body-sm text-secondary">Bubuhkan goresan tanda tangan digital Anda menggunakan mouse atau layar sentuh.</p>
                    </div>
                </div>
                <button type="button" onclick="closeSignatureModal()" aria-label="Tutup dialog" class="min-w-[44px] h-11 inline-flex items-center justify-center text-secondary hover:text-on-surface rounded-lg hover:bg-surface-container transition-colors">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <!-- Kanvas Gambar TTD -->
            <div class="border-2 border-outline-variant/40 rounded-xl bg-white">
                <canvas id="signing-pad" width="380" height="180" class="w-full h-[180px] rounded-[10px] bg-white cursor-crosshair touch-none select-none block"></canvas>
            </div>

            <div class="flex items-center justify-between text-xs">
                <button type="button" onclick="clearSignaturePad()" class="min-h-[44px] px-2 font-label-md text-label-md font-semibold text-rose-700 hover:text-rose-900 transition flex items-center gap-1">
                    <span class="material-symbols-outlined text-[16px]">restart_alt</span>
                    <span>Bersihkan Kanvas</span>
                </button>
                <span class="font-code-audit-sm text-code-audit-sm text-secondary">Tinta: Biru Institusi (#1e3a8a)</span>
            </div>

            <div class="pt-3 border-t border-outline-variant/20 flex items-center justify-end gap-2">
                <button type="button" onclick="closeSignatureModal()" class="min-h-[44px] px-4 py-2 text-label-md font-label-md font-semibold text-secondary hover:text-on-surface bg-surface-container hover:bg-surface-container-high rounded-lg transition-colors">
                    Batal
                </button>
                <button type="button" onclick="applySignatureToBox()" class="min-h-[44px] px-4 py-2 text-label-md font-label-md font-bold text-on-primary bg-primary hover:bg-primary-container rounded-lg shadow-sm transition-colors flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px]">check</span>
                    <span>Terapkan ke Dokumen</span>
                </button>
            </div>

        </div>
    </div>

    <!-- Modal Konfirmasi Penolakan Dokumen -->
    <div id="modal-reject" role="dialog" aria-modal="true" aria-labelledby="modalRejectTitle" class="fixed inset-0 z-[60] bg-on-surface/40 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-surface-container-lowest rounded-2xl max-w-md w-full border border-outline-variant/30 shadow-2xl p-6 space-y-4">
            
            <div class="border-b border-outline-variant/20 pb-3 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-rose-700 text-[22px]">rule</span>
                    <div>
                        <h3 id="modalRejectTitle" class="font-headline-sm text-headline-sm font-bold text-rose-900">Konfirmasi Penolakan Dokumen</h3>
                        <p class="font-body-sm text-body-sm text-secondary">Berikan catatan alasan penolakan agar pemohon dapat melakukan perbaikan.</p>
                    </div>
                </div>
                <button type="button" onclick="closeRejectModal()" aria-label="Tutup dialog" class="min-w-[44px] h-11 inline-flex items-center justify-center text-secondary hover:text-on-surface rounded-lg hover:bg-surface-container transition-colors shrink-0">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <form action="<?= BASE_URL ?>/actions/sign_action.php?action=reject" method="POST" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="doc_id" value="<?= $doc['id'] ?>">

                <div>
                    <label for="rejection_note" class="block font-label-md text-label-md text-on-surface font-semibold mb-1.5">
                        Alasan Penolakan <span class="text-rose-600">*</span>
                    </label>
                    <textarea id="rejection_note" name="rejection_note" required rows="4"
                              placeholder="Tuliskan poin perbaikan atau alasan naskah ditolak..."
                              class="w-full px-3.5 py-2.5 font-body-md text-body-md border border-outline-variant/30 rounded-xl bg-surface-container-low text-on-surface focus:outline-none focus:bg-surface-container-lowest focus:ring-1 focus:ring-rose-600 transition"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-outline-variant/20">
                    <button type="button" onclick="closeRejectModal()" class="min-h-[44px] px-4 py-2 text-label-md font-label-md font-semibold text-secondary hover:text-on-surface bg-surface-container hover:bg-surface-container-high rounded-lg transition-colors">
                        Batal
                    </button>
                    <button type="submit" class="min-h-[44px] px-4 py-2 text-label-md font-label-md font-bold text-white bg-rose-700 hover:bg-rose-800 rounded-lg shadow-sm transition-colors flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px]">send</span>
                        <span>Kirim Penolakan</span>
                    </button>
                </div>
            </form>

        </div>
    </div>

    <?php require_once __DIR__ . '/../layouts/qr_preview_helper.php'; ?>
    <script>
        // Konfigurasi Worker PDF.js
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        // Posisi tanda tangan yang ditentukan pemohon (satuan point PDF, dari database)
        const SIG = {
            page: <?= (int)$doc['page_number'] ?>,
            x: <?= (float)$doc['pos_x'] ?>,
            y: <?= (float)$doc['pos_y'] ?>,
            w: <?= (float)$doc['box_width'] ?>,
            h: <?= (float)$doc['box_height'] ?>
        };

        const pdfUrl = '<?= BASE_URL ?>/actions/view_pdf.php?doc_id=<?= $doc['id'] ?>';
        let pdfDoc = null;
        let pageNum = SIG.page;
        let pageRendering = false;
        let pageNumPending = null;
        let scale = 1.35; // Skala render di layar

        const canvas = document.getElementById('pdf-render-canvas');
        const ctx = canvas.getContext('2d');
        const container = document.getElementById('pdf-canvas-container');
        const dragBox = document.getElementById('draggable-sig-box');

        // Render Halaman Spesifik
        function renderPage(num) {
            pageRendering = true;
            pdfDoc.getPage(num).then(function(page) {
                const viewport = page.getViewport({ scale: scale });
                canvas.height = viewport.height;
                canvas.width = viewport.width;

                container.style.width = viewport.width + 'px';
                container.style.height = viewport.height + 'px';

                const renderContext = {
                    canvasContext: ctx,
                    viewport: viewport
                };
                const renderTask = page.render(renderContext);

                renderTask.promise.then(function() {
                    pageRendering = false;
                    if (pageNumPending !== null) {
                        renderPage(pageNumPending);
                        pageNumPending = null;
                    }
                    placeLockedBox();
                });
            });

            const pageInput = document.getElementById('input-page-num');
            if (pageInput) {
                pageInput.value = num;
                if (pdfDoc) pageInput.max = pdfDoc.numPages;
            }
        }

        function queueRenderPage(num) {
            if (pageRendering) {
                pageNumPending = num;
            } else {
                renderPage(num);
            }
        }

        const pageInput = document.getElementById('input-page-num');
        if (pageInput) {
            const handlePageInput = function() {
                let val = parseInt(pageInput.value, 10);
                if (isNaN(val)) return;
                if (val < 1) val = 1;
                if (pdfDoc && val > pdfDoc.numPages) val = pdfDoc.numPages;
                pageInput.value = val;
                if (val !== pageNum) {
                    pageNum = val;
                    queueRenderPage(pageNum);
                }
            };
            pageInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    handlePageInput();
                }
            });
            pageInput.addEventListener('change', handlePageInput);
        }

        document.getElementById('btn-prev-page').addEventListener('click', function() {
            if (!pdfDoc || pageNum <= 1) return;
            pageNum--;
            queueRenderPage(pageNum);
        });

        document.getElementById('btn-next-page').addEventListener('click', function() {
            if (!pdfDoc || pageNum >= pdfDoc.numPages) return;
            pageNum++;
            queueRenderPage(pageNum);
        });

        // Muat Dokumen PDF
        pdfjsLib.getDocument(pdfUrl).promise.then(function(pdfDoc_) {
            pdfDoc = pdfDoc_;
            document.getElementById('total-pages-num').innerText = pdfDoc.numPages;
            if (pageInput) pageInput.max = pdfDoc.numPages;
            if (pageNum > pdfDoc.numPages) pageNum = 1;
            renderPage(pageNum);
        }).catch(function(error) {
            console.error('Gagal merender PDF:', error);
            alert('Gagal memuat dokumen PDF. Pastikan koneksi stabil.');
        });

        function placeLockedBox() {
            const qrBox = document.getElementById('qr-preview-box');
            if (!dragBox) {
                if (qrBox) qrBox.style.display = 'none';
                return;
            }

            // Kotak hanya tampil pada halaman yang ditentukan pemohon
            if (pageNum !== SIG.page) {
                dragBox.style.display = 'none';
                if (qrBox) qrBox.style.display = 'none';
                return;
            }

            dragBox.style.display = 'flex';
            dragBox.style.left   = Math.round(SIG.x * scale) + 'px';
            dragBox.style.top    = Math.round(SIG.y * scale) + 'px';
            dragBox.style.width  = Math.round(SIG.w * scale) + 'px';
            dragBox.style.height = Math.round(SIG.h * scale) + 'px';

            if (qrBox && canvas.width && canvas.height) {
                const pageW = canvas.width / scale;
                const pageH = canvas.height / scale;
                const rect = window.computeOneSignQrRect(SIG.x, SIG.y, SIG.w, SIG.h, pageW, pageH);
                if (rect) {
                    qrBox.style.display = 'flex';
                    qrBox.style.left   = Math.round(rect.left * scale) + 'px';
                    qrBox.style.top    = Math.round(rect.top * scale) + 'px';
                    qrBox.style.width  = Math.round(rect.width * scale) + 'px';
                    qrBox.style.height = Math.round(rect.height * scale) + 'px';
                } else {
                    qrBox.style.display = 'none';
                }
            }

            // Skala ukuran font teks secara proporsional terhadap lebar kotak
            const k = SIG.w / 170;
            const setFont = function(id, px, min) {
                const el = document.getElementById(id);
                if (el) el.style.fontSize = Math.max(min, Math.round(px * k)) + 'px';
            };
            setFont('sig-ph-title', 11, 8);
            setFont('sig-ph-sub', 9, 7);
            setFont('sig-signer-name', 10.5, 9);
            setFont('sig-signer-nip', 8.5, 7);

            document.getElementById('coord-x-val').innerText = Math.round(SIG.x);
            document.getElementById('coord-y-val').innerText = Math.round(SIG.y);
        }

        const pad = document.getElementById('signing-pad');
        const padCtx = pad.getContext('2d');
        const inkCanvas = document.createElement('canvas');
        inkCanvas.width = pad.width;
        inkCanvas.height = pad.height;
        const inkCtx = inkCanvas.getContext('2d');
        const PAD_MIN_DIST_SQ = 1.0;
        let padInitialized = false;
        let padCssWidth = pad.width;
        let padCssHeight = pad.height;
        let activePointerId = null;
        let cachedRect = null;
        let prevPt = null;
        let lastMid = null;
        let movedDuringStroke = false;
        let signatureDrawn = false;

        function configureCtx(target) {
            target.strokeStyle = '#1e3a8a';
            target.fillStyle = '#1e3a8a';
            target.lineWidth = 2.5;
            target.lineCap = 'round';
            target.lineJoin = 'round';
        }

        function initPadSize() {
            if (padInitialized) return;
            const rect = pad.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) return;

            padInitialized = true;
            // Cap DPR at 2 so retina strokes stay sharp without inflating PNG payload past 512 KB.
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            padCssWidth = rect.width;
            padCssHeight = rect.height;
            const pxW = Math.round(padCssWidth * dpr);
            const pxH = Math.round(padCssHeight * dpr);
            pad.width = pxW;
            pad.height = pxH;
            inkCanvas.width = pxW;
            inkCanvas.height = pxH;
            padCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
            inkCtx.setTransform(dpr, 0, 0, dpr, 0, 0);
            configureCtx(padCtx);
            configureCtx(inkCtx);
        }

        function toPadPoint(ev) {
            const rect = cachedRect || pad.getBoundingClientRect();
            return {
                x: (ev.clientX - rect.left) * (padCssWidth / rect.width),
                y: (ev.clientY - rect.top) * (padCssHeight / rect.height)
            };
        }

        function addStrokeSample(ev) {
            const curr = toPadPoint(ev);
            const dx = curr.x - prevPt.x;
            const dy = curr.y - prevPt.y;
            if (dx * dx + dy * dy < PAD_MIN_DIST_SQ) return false;

            movedDuringStroke = true;
            const mid = { x: (prevPt.x + curr.x) / 2, y: (prevPt.y + curr.y) / 2 };

            inkCtx.beginPath();
            inkCtx.moveTo(lastMid.x, lastMid.y);
            inkCtx.quadraticCurveTo(prevPt.x, prevPt.y, mid.x, mid.y);
            inkCtx.stroke();

            lastMid = mid;
            prevPt = curr;
            return true;
        }

        function renderLivePreview() {
            padCtx.clearRect(0, 0, padCssWidth + 2, padCssHeight + 2);
            padCtx.drawImage(inkCanvas, 0, 0, padCssWidth, padCssHeight);
            if (lastMid && prevPt && (lastMid.x !== prevPt.x || lastMid.y !== prevPt.y)) {
                padCtx.beginPath();
                padCtx.moveTo(lastMid.x, lastMid.y);
                padCtx.lineTo(prevPt.x, prevPt.y);
                padCtx.stroke();
            }
        }

        function finishStroke(e) {
            if (activePointerId === null || e.pointerId !== activePointerId) return;
            if (movedDuringStroke) {
                inkCtx.beginPath();
                inkCtx.moveTo(lastMid.x, lastMid.y);
                inkCtx.lineTo(prevPt.x, prevPt.y);
                inkCtx.stroke();
            } else if (lastMid) {
                inkCtx.beginPath();
                inkCtx.arc(lastMid.x, lastMid.y, inkCtx.lineWidth / 2, 0, Math.PI * 2);
                inkCtx.fill();
            }
            activePointerId = null;
            cachedRect = null;
            prevPt = null;
            lastMid = null;
            renderLivePreview();
        }

        pad.addEventListener('pointerdown', function(e) {
            if (e.pointerType === 'mouse' && e.button !== 0) return;
            e.preventDefault();
            initPadSize();
            if (pad.setPointerCapture) {
                try { pad.setPointerCapture(e.pointerId); } catch (_) {}
            }
            activePointerId = e.pointerId;
            cachedRect = pad.getBoundingClientRect();
            const start = toPadPoint(e);
            prevPt = start;
            lastMid = start;
            movedDuringStroke = false;
            signatureDrawn = true;

            padCtx.beginPath();
            padCtx.arc(start.x, start.y, padCtx.lineWidth / 2, 0, Math.PI * 2);
            padCtx.fill();
        });

        pad.addEventListener('pointermove', function(e) {
            if (activePointerId === null || e.pointerId !== activePointerId) return;
            e.preventDefault();
            const coalesced = typeof e.getCoalescedEvents === 'function' ? e.getCoalescedEvents() : null;
            const samples = coalesced && coalesced.length ? coalesced : [e];
            let updated = false;
            for (let i = 0; i < samples.length; i++) {
                if (addStrokeSample(samples[i])) updated = true;
            }
            if (updated) renderLivePreview();
        });

        pad.addEventListener('pointerup', finishStroke);
        pad.addEventListener('pointercancel', finishStroke);

        configureCtx(padCtx);
        configureCtx(inkCtx);

        function clearSignaturePad() {
            inkCtx.clearRect(0, 0, padCssWidth + 2, padCssHeight + 2);
            padCtx.clearRect(0, 0, padCssWidth + 2, padCssHeight + 2);
            activePointerId = null;
            cachedRect = null;
            prevPt = null;
            lastMid = null;
            signatureDrawn = false;
        }

        function openSignatureModal() {
            document.getElementById('modal-canvas').classList.remove('hidden');
            initPadSize();
        }

        function closeSignatureModal() {
            document.getElementById('modal-canvas').classList.add('hidden');
        }

        document.addEventListener('keydown', function(e) {
            if (e.key !== 'Escape') return;
            const canvasModal = document.getElementById('modal-canvas');
            const rejectModal = document.getElementById('modal-reject');
            if (canvasModal && !canvasModal.classList.contains('hidden')) closeSignatureModal();
            if (rejectModal && !rejectModal.classList.contains('hidden')) closeRejectModal();
        });

        function applySignatureToBox() {
            if (!signatureDrawn) {
                alert('Silakan goreskan tanda tangan Anda pada kanvas terlebih dahulu.');
                return;
            }

            const dataUrl = pad.toDataURL('image/png');
            document.getElementById('sig-preview-img').src = dataUrl;
            document.getElementById('sig-box-placeholder').classList.add('hidden');
            document.getElementById('sig-box-preview').classList.remove('hidden');

            document.getElementById('form-signature-data').value = dataUrl;

            // Aktifkan tombol pengesahan dokumen
            const btnSubmit = document.getElementById('btn-submit-sign');
            btnSubmit.disabled = false;
            btnSubmit.classList.remove('opacity-50', 'cursor-not-allowed');

            closeSignatureModal();
        }

        function submitApproval() {
            if (!signatureDrawn) {
                alert('Tanda tangan belum digoreskan.');
                return;
            }
            if (confirm('Konfirmasi: Apakah Anda yakin ingin mengesahkan dokumen ini secara elektronik? Berkas yang telah disahkan akan terkunci secara permanen.')) {
                const btnSubmit = document.getElementById('btn-submit-sign');
                if (btnSubmit) {
                    btnSubmit.disabled = true;
                    btnSubmit.classList.add('opacity-50', 'cursor-not-allowed');
                }
                document.getElementById('approval-form').submit();
            }
        }

        // Modal Penolakan
        function openRejectModal() {
            const modal = document.getElementById('modal-reject');
            if (!modal) return;
            modal.classList.remove('hidden');
            const note = document.getElementById('rejection_note');
            if (note) setTimeout(() => note.focus(), 30);
        }

        function closeRejectModal() {
            document.getElementById('modal-reject').classList.add('hidden');
        }

        document.getElementById('modal-canvas')?.addEventListener('click', function(e) {
            if (e.target === this) closeSignatureModal();
        });
        document.getElementById('modal-reject')?.addEventListener('click', function(e) {
            if (e.target === this) closeRejectModal();
        });
    </script>

</body>
</html>