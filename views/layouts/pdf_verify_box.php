<?php
/**
 * Widget bersama untuk verifikasi keutuhan file PDF (SHA-256, maks. 2 MB).
 * Dipakai oleh views/verify.php dan views/scan.php.
 */
$cfg = $pdfVerifyBox ?? [];
$prefix = preg_replace('/[^a-z0-9_-]/i', '', (string)($cfg['prefix'] ?? 'pdf'));
$headingTag = in_array($cfg['heading_tag'] ?? 'h2', ['h2', 'h3', 'h4'], true) ? $cfg['heading_tag'] : 'h2';
$formAction = (string)($cfg['form_action'] ?? '');
$staticToken = (string)($cfg['token'] ?? '');
$initialResult = is_array($cfg['initial_result'] ?? null) ? $cfg['initial_result'] : null;
$isPrimaryBtn = (($cfg['button_variant'] ?? 'primary') === 'primary');
$isCompact = !empty($cfg['compact']);
$isCollapsible = !empty($cfg['collapsible']);

$btnClass = $isPrimaryBtn
    ? 'w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-lg border border-transparent bg-primary hover:bg-primary-container active:scale-[0.99] text-on-primary disabled:bg-surface-container disabled:border-outline-variant disabled:text-secondary disabled:hover:bg-surface-container disabled:active:scale-100 font-label-md text-label-md transition-colors'
    : 'w-full inline-flex items-center justify-center gap-2 min-h-[44px] px-4 rounded-lg border border-outline bg-surface-container-lowest hover:bg-surface-container active:scale-[0.99] text-on-surface disabled:bg-surface-container disabled:border-outline-variant disabled:text-secondary disabled:hover:bg-surface-container disabled:active:scale-100 font-label-md text-label-md transition-colors';

$resStatus = $initialResult['status'] ?? '';
$resIsMatch = ($resStatus === 'match');
$resBoxClass = $resIsMatch
    ? 'bg-emerald-50 border-emerald-700/40 text-emerald-900'
    : 'bg-error-container border-error/40 text-on-error-container';
$resIcon = $resIsMatch ? 'verified_user' : ($resStatus === 'mismatch' ? 'gpp_bad' : 'error');
$resIconClass = $resIsMatch ? 'text-emerald-800' : 'text-on-error-container';
$resHashClass = $resIsMatch ? 'text-emerald-800 font-semibold' : 'text-on-error-container font-semibold';
?>
<?php if ($isCollapsible): ?>
<details id="<?= $prefix ?>-pdf-disclosure"
         class="group rounded-xl bg-surface-container-low border border-outline/40"<?= $initialResult !== null ? ' open' : '' ?>>
    <summary class="list-none [&::-webkit-details-marker]:hidden min-h-[52px] px-4 py-3.5 rounded-xl group-open:rounded-b-none flex items-center justify-between gap-3 hover:bg-surface-container/70 transition-colors select-none">
        <span class="flex items-start gap-3 min-w-0">
            <span class="material-symbols-outlined text-primary text-[20px] mt-0.5 shrink-0" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">fact_check</span>
            <span class="min-w-0">
                <span id="<?= $prefix ?>-pdf-heading" class="block font-label-md text-label-md text-on-surface font-semibold">
                    Periksa Keutuhan File PDF
                </span>
                <span class="block font-body-sm text-body-sm text-on-surface-variant">
                    Verifikasi SHA-256 dengan salinan resmi
                </span>
            </span>
        </span>
        <span class="material-symbols-outlined text-secondary text-[22px] shrink-0 transition-transform duration-200 group-open:rotate-180" aria-hidden="true">expand_more</span>
    </summary>
    <div class="border-t border-outline/25 px-4 pb-4 pt-3.5 flex flex-col gap-3">
        <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
            Unggah file PDF asli unduhan OneSign (maks. 2 MB) untuk memastikan isi belum diubah dan QR berasal dari dokumen ini. Tidak berlaku untuk hasil cetak lalu pindai ulang.
        </p>
<?php else: ?>
<section aria-labelledby="<?= $prefix ?>-pdf-heading" class="<?= $isCompact ? 'rounded-xl' : 'rounded-lg' ?> bg-surface-container-low border border-outline/40 p-4 flex flex-col gap-3">
    <div class="space-y-1">
        <<?= $headingTag ?> id="<?= $prefix ?>-pdf-heading" class="font-label-sm text-label-sm text-on-surface uppercase tracking-wider">
            Periksa File PDF
        </<?= $headingTag ?>>
        <?php if (!$isCompact): ?>
            <p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
                Unggah file PDF asli unduhan OneSign (maks. 2 MB) untuk memastikan isi belum diubah dan QR berasal dari dokumen ini. Tidak berlaku untuk hasil cetak lalu pindai ulang.
            </p>
        <?php endif; ?>
    </div>
<?php endif; ?>

    <form id="<?= $prefix ?>-pdf-form"
          <?php if ($formAction !== ''): ?>method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data"<?php endif; ?>
          class="flex flex-col gap-3">
        <?php if ($formAction !== ''): ?>
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int)MAX_UPLOAD_SIZE ?>">
        <?php endif; ?>
        <div class="flex items-center gap-3 min-w-0">
            <input id="<?= $prefix ?>-pdf-input"
                   name="pdf_file"
                   type="file"
                   accept="application/pdf,.pdf"
                   class="peer sr-only">
            <label for="<?= $prefix ?>-pdf-input"
                   class="inline-flex items-center justify-center min-h-[44px] px-3.5 rounded-lg border border-outline bg-surface-container-lowest hover:bg-surface-container active:scale-[0.99] text-on-surface font-label-md text-label-md shrink-0 transition-colors peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
                Pilih File
            </label>
            <span id="<?= $prefix ?>-pdf-filename" class="font-body-sm text-body-sm text-on-surface-variant truncate">
                Belum ada file dipilih (maks. 2 MB)
            </span>
        </div>
        <button type="submit" id="<?= $prefix ?>-pdf-btn" disabled class="<?= $btnClass ?>">
            <span class="material-symbols-outlined text-[18px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">fact_check</span>
            <span id="<?= $prefix ?>-pdf-btn-text">Periksa File PDF</span>
        </button>
    </form>

    <div id="<?= $prefix ?>-pdf-empty"
         class="<?= $initialResult !== null ? 'hidden ' : '' ?>rounded-lg border border-outline/30 bg-surface-container-lowest px-3.5 py-2.5 text-body-sm text-on-surface-variant">
        Belum ada file PDF diperiksa. Pilih file PDF lalu klik Periksa File PDF.
    </div>

    <div id="<?= $prefix ?>-pdf-loading"
         aria-live="polite"
         class="hidden rounded-lg border border-outline/40 bg-surface-container-lowest px-3.5 py-3 flex items-center gap-2.5 text-on-surface">
        <span class="material-symbols-outlined text-[20px] text-primary shrink-0" aria-hidden="true">hourglass_top</span>
        <span class="font-body-sm text-body-sm">Memeriksa sidik jari file PDF...</span>
    </div>

    <div id="<?= $prefix ?>-pdf-result"
         aria-live="polite"
         class="<?= $initialResult === null ? 'hidden ' : '' ?>rounded-lg border p-3.5 flex items-start gap-2.5 <?= $resBoxClass ?>">
        <span id="<?= $prefix ?>-pdf-result-icon" class="material-symbols-outlined text-[20px] mt-0.5 shrink-0 <?= $resIconClass ?>" style="font-variation-settings: 'FILL' 1;" aria-hidden="true"><?= $resIcon ?></span>
        <div class="min-w-0 space-y-1">
            <p id="<?= $prefix ?>-pdf-result-title" class="font-label-md text-label-md font-bold">
                <?= htmlspecialchars($initialResult['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </p>
            <p id="<?= $prefix ?>-pdf-result-message" class="font-body-sm text-body-sm leading-relaxed break-words">
                <?= htmlspecialchars($initialResult['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </p>
            <p id="<?= $prefix ?>-pdf-result-hash"
               class="<?= empty($initialResult['uploaded_hash']) ? 'hidden ' : '' ?>font-code-audit text-code-audit font-mono break-all <?= $resHashClass ?>">
                <?= !empty($initialResult['uploaded_hash']) ? 'SHA-256: ' . htmlspecialchars($initialResult['uploaded_hash'], ENT_QUOTES, 'UTF-8') . '...' : '' ?>
            </p>
        </div>
    </div>
<?php if ($isCollapsible): ?>
    </div>
</details>
<?php else: ?>
</section>
<?php endif; ?>

<script>
window.OneSignPdfVerify = window.OneSignPdfVerify || {
    init: function (opts) {
        'use strict';

        const p = opts.prefix;
        const maxBytes = opts.maxBytes;
        const getToken = opts.getToken;

        const form = document.getElementById(p + '-pdf-form');
        const input = document.getElementById(p + '-pdf-input');
        const filenameEl = document.getElementById(p + '-pdf-filename');
        const btn = document.getElementById(p + '-pdf-btn');
        const btnText = document.getElementById(p + '-pdf-btn-text');
        const emptyBox = document.getElementById(p + '-pdf-empty');
        const loadingBox = document.getElementById(p + '-pdf-loading');
        const resultBox = document.getElementById(p + '-pdf-result');
        const resultIcon = document.getElementById(p + '-pdf-result-icon');
        const resultTitle = document.getElementById(p + '-pdf-result-title');
        const resultMessage = document.getElementById(p + '-pdf-result-message');
        const resultHash = document.getElementById(p + '-pdf-result-hash');

        if (!form || !input) {
            return { reset: function () {} };
        }

        let isSubmitting = false;

        function hasValidPdfFile() {
            const file = input.files && input.files[0];
            return Boolean(file && /\.pdf$/i.test(file.name));
        }

        function syncButtonState() {
            btn.disabled = isSubmitting || !hasValidPdfFile();
        }

        function updateFilenameDisplay() {
            if (!filenameEl) return;
            const file = input.files && input.files[0];
            if (file) {
                filenameEl.textContent = file.name;
                filenameEl.className = 'font-body-sm text-body-sm text-on-surface font-medium truncate';
            } else {
                filenameEl.textContent = 'Belum ada file dipilih (maks. 2 MB)';
                filenameEl.className = 'font-body-sm text-body-sm text-on-surface-variant truncate';
            }
        }

        input.addEventListener('change', function () {
            updateFilenameDisplay();
            syncButtonState();

            const file = input.files && input.files[0];
            if (file && !/\.pdf$/i.test(file.name)) {
                showResult({
                    status: 'error',
                    title: 'Format File Tidak Didukung',
                    message: 'Hanya file berekstensi .pdf yang dapat diperiksa.'
                });
                return;
            }
            emptyBox.classList.remove('hidden');
            loadingBox.classList.add('hidden');
            resultBox.classList.add('hidden');
        });

        function showResult(check) {
            const isMatch = check.status === 'match';
            resultBox.className = 'rounded-lg border p-3.5 flex items-start gap-2.5 ' + (isMatch
                ? 'bg-emerald-50 border-emerald-700/40 text-emerald-900'
                : 'bg-error-container border-error/40 text-on-error-container');
            resultIcon.className = 'material-symbols-outlined text-[20px] mt-0.5 shrink-0 ' + (isMatch ? 'text-emerald-800' : 'text-on-error-container');
            resultIcon.textContent = isMatch ? 'verified_user' : (check.status === 'mismatch' ? 'gpp_bad' : 'error');
            resultTitle.textContent = check.title || 'Hasil Pemeriksaan';
            resultMessage.textContent = check.message || '';

            if (check.uploaded_hash) {
                resultHash.className = 'font-code-audit text-code-audit font-mono break-all font-semibold ' + (isMatch ? 'text-emerald-800' : 'text-on-error-container');
                resultHash.textContent = 'SHA-256: ' + check.uploaded_hash + '...';
                resultHash.classList.remove('hidden');
            } else {
                resultHash.textContent = '';
                resultHash.classList.add('hidden');
            }

            emptyBox.classList.add('hidden');
            loadingBox.classList.add('hidden');
            resultBox.classList.remove('hidden');
        }

        function reset() {
            isSubmitting = false;
            form.reset();
            updateFilenameDisplay();
            syncButtonState();
            btnText.textContent = 'Periksa File PDF';
            emptyBox.classList.remove('hidden');
            loadingBox.classList.add('hidden');
            resultBox.classList.add('hidden');
            resultHash.textContent = '';
            resultHash.classList.add('hidden');
        }

        updateFilenameDisplay();
        syncButtonState();

        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            const token = String(getToken() || '').trim();
            if (!token) {
                showResult({
                    status: 'error',
                    title: 'Token Verifikasi Kosong',
                    message: 'Pindai QR dokumen terlebih dahulu sebelum memeriksa file PDF.'
                });
                return;
            }

            const file = input.files && input.files[0];
            if (!file) {
                showResult({
                    status: 'error',
                    title: 'File PDF Belum Dipilih',
                    message: 'Pilih satu file PDF terlebih dahulu untuk memeriksa keutuhan dokumen.'
                });
                return;
            }
            if (!/\.pdf$/i.test(file.name)) {
                showResult({
                    status: 'error',
                    title: 'Format File Tidak Didukung',
                    message: 'Hanya file berekstensi .pdf yang dapat diperiksa.'
                });
                return;
            }
            if (file.size > maxBytes) {
                showResult({
                    status: 'error',
                    title: 'Ukuran File Melebihi Batas',
                    message: 'Ukuran file PDF melebihi batas maksimal 2 MB. Pilih file PDF yang ukurannya 2 MB atau lebih kecil.'
                });
                return;
            }

            isSubmitting = true;
            syncButtonState();
            btnText.textContent = 'Memeriksa...';
            emptyBox.classList.add('hidden');
            resultBox.classList.add('hidden');
            loadingBox.classList.remove('hidden');

            try {
                const body = new FormData();
                body.append('token', token);
                body.append('pdf_file', file);

                const res = await fetch('verify.php?token=' + encodeURIComponent(token) + '&format=json', {
                    method: 'POST',
                    body: body,
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) {
                    throw new Error('Server verifikasi merespons status ' + res.status + '.');
                }
                const data = await res.json();
                if (!data.valid || !data.pdf_check) {
                    throw new Error(data.message || 'Gagal memverifikasi file PDF.');
                }
                showResult(data.pdf_check);
            } catch (err) {
                showResult({
                    status: 'error',
                    title: 'Gagal Memeriksa File',
                    message: err && err.message ? err.message : 'Terjadi gangguan jaringan saat memeriksa file.'
                });
            } finally {
                isSubmitting = false;
                syncButtonState();
                btnText.textContent = 'Periksa File PDF';
                loadingBox.classList.add('hidden');
            }
        });

        return { reset: reset };
    }
};
<?php if ($staticToken !== ''): ?>
window.OneSignPdfVerify.init({
    prefix: <?= json_encode($prefix) ?>,
    maxBytes: <?= (int)MAX_UPLOAD_SIZE ?>,
    getToken: function () { return <?= json_encode($staticToken) ?>; }
});
<?php endif; ?>
</script>
