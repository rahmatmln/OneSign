<?php
/**
 * OneSign - Halaman Masuk (Login)
 * Design Stitch: Unified Login Screen (100% Identik)
 * Politeknik Negeri Jakarta - Jurusan TIK
 */

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../helpers/auth_helper.php';

$rawVerifyToken = trim($_GET['verify_token'] ?? '');
$verifyToken = preg_match('/^[a-f0-9]{32}$/', $rawVerifyToken) ? $rawVerifyToken : '';

// Jika sudah masuk, arahkan kembali ke halaman verifikasi QR atau dashboard sesuai peran
if (isAuthenticated()) {
    if ($verifyToken !== '') {
        header('Location: ' . BASE_URL . '/views/verify.php?token=' . $verifyToken);
        exit;
    }
    $role = $_SESSION['user_role'] ?? '';
    switch ($role) {
        case 'pemohon':
            header('Location: ' . BASE_URL . '/views/pemohon/dashboard.php');
            exit;
        case 'penandatangan':
            header('Location: ' . BASE_URL . '/views/penandatangan/dashboard.php');
            exit;
        case 'admin':
            header('Location: ' . BASE_URL . '/views/admin/dashboard.php');
            exit;
    }
}

$errorMessage = $_SESSION['login_error'] ?? null;
unset($_SESSION['login_error']);

$loggedOut = isset($_GET['logged_out']);
$csrfToken = generateCsrfToken();
if (empty($_SESSION['captcha_code'])) {
    $_SESSION['captcha_code'] = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>Masuk - OneSign</title>
    
    <!-- Google Fonts & Material Symbols (Stitch Design System) -->
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    
    <style>
        @layer base {
            html, body { margin: 0; padding: 0; }
            body { overscroll-behavior: none; }
            main > :first-child { margin-top: 0 !important; }
            main > :last-child { margin-bottom: 0 !important; }
        }
        ::-webkit-scrollbar { display: none; }
    </style>
    
    <?php require __DIR__ . '/../layouts/tailwind_config.php'; ?>
</head>
<body class="bg-background font-body-md text-on-surface antialiased selection:bg-primary selection:text-on-primary">
<!-- Dark / Light Mode Toggle (Pojok Kanan Atas) -->
<div class="fixed top-4 right-4 z-50">
    <button type="button" class="button" id="button" title="Toggle Dark mode" aria-label="Toggle Dark mode">
        <i class="fas fa-moon" id="icon"></i>
    </button>
</div>
<main class="min-h-screen w-full flex flex-col items-center justify-center px-space-md py-space-lg gap-space-md">
    
    <!-- Unified Login Card -->
    <div class="w-full max-w-md bg-surface-container-lowest rounded-xl shadow-xl p-space-lg flex flex-col gap-space-md border border-surface-container">
        
        <div class="flex flex-col items-center text-center gap-space-xs">
            <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight font-bold">
                OneSign
            </h1>
            <p class="font-body-md text-body-md text-secondary">
                Masuk ke Akun Anda
            </p>
        </div>

        <?php if ($errorMessage): ?>
            <div class="p-3 bg-error-container text-on-error-container text-xs rounded-lg flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">error</span>
                <span><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>

        <?php if ($loggedOut): ?>
            <div class="p-3 bg-surface-container-low text-primary text-xs rounded-lg flex items-center gap-2 border border-outline-variant/30">
                <span class="material-symbols-outlined text-[18px]">check_circle</span>
                <span>Anda telah berhasil keluar dari sistem.</span>
            </div>
        <?php endif; ?>

        <form class="flex flex-col gap-space-md" id="loginForm" action="<?= BASE_URL ?>/actions/auth_action.php?action=login" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($verifyToken !== ''): ?>
                <input type="hidden" name="verify_token" value="<?= htmlspecialchars($verifyToken, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            
            <div class="flex flex-col gap-1.5">
                <label class="font-label-md text-label-md text-on-surface" for="identifier">Email Institusi / NIP / NIM</label>
                <div class="relative flex items-center">
                    <span class="material-symbols-outlined absolute left-3 text-secondary text-[20px] pointer-events-none">mail</span>
                    <input class="w-full h-11 pl-10 pr-3 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md placeholder:text-outline focus:outline-none focus:bg-surface-container-lowest focus:ring-1 focus:ring-primary shadow-sm transition-all" 
                           id="identifier" 
                           name="email" 
                           placeholder="nama@univ.ac.id atau NIP" 
                           required="" 
                           type="text">
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <div class="flex justify-between items-center">
                    <label class="font-label-md text-label-md text-on-surface" for="password">Kata Sandi</label>
                </div>
                <div class="relative flex items-center">
                    <span class="material-symbols-outlined absolute left-3 text-secondary text-[20px] pointer-events-none">lock</span>
                    <input class="w-full h-11 pl-10 pr-10 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md placeholder:text-outline focus:outline-none focus:bg-surface-container-lowest focus:ring-1 focus:ring-primary shadow-sm transition-all" 
                           id="password" 
                           name="password" 
                           placeholder="Masukkan kata sandi" 
                           required="" 
                           type="password">
                    <button class="absolute right-3 text-secondary hover:text-on-surface flex items-center justify-center p-0.5" 
                            id="togglePassBtn" 
                            onclick="togglePasswordVisibility()" 
                            title="Tampilkan / Sembunyikan Sandi" 
                            type="button">
                        <span class="material-symbols-outlined text-[20px]" id="eyeIcon">visibility</span>
                    </button>
                </div>
            </div>
            <div class="flex flex-col gap-1.5">
                <label class="font-label-md text-label-md text-on-surface" for="captcha">Kode Verifikasi (CAPTCHA)</label>
                <div class="flex items-stretch gap-2">
                    <div class="h-11 px-4 shrink-0 flex items-center justify-center bg-surface-container border border-outline-variant/50 rounded-lg font-code-audit text-base font-bold tracking-[0.2em] text-primary select-none"
                         aria-label="Kode verifikasi CAPTCHA">
                        <?= htmlspecialchars($_SESSION['captcha_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <input class="w-full min-w-0 h-11 px-3 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md placeholder:text-outline uppercase tracking-wider focus:outline-none focus:bg-surface-container-lowest focus:ring-1 focus:ring-primary shadow-sm transition-all"
                           id="captcha"
                           name="captcha"
                           placeholder="Masukkan kode"
                           maxlength="6"
                           autocomplete="off"
                           required
                           type="text">
                </div>
            </div>

            <button class="w-full h-11 mt-1 bg-primary hover:bg-primary-container text-on-primary rounded-lg font-label-md text-label-md shadow-md flex items-center justify-center gap-2 transition-all active:scale-[0.99] cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                    id="submitBtn"
                    type="submit">
                <span class="material-symbols-outlined text-[18px]" id="lockIcon" aria-hidden="true">login</span>
                <span id="btnText">Masuk</span>
            </button>
        </form>

        <div class="pt-4 border-t border-outline-variant/40 flex flex-col items-center gap-2 text-center">
            <p class="font-body-sm text-body-sm text-secondary">Periksa keaslian dokumen tanpa masuk akun?</p>
            <a href="<?= rtrim(BASE_URL, '/') ?>/views/scan.php"
               class="w-full min-h-[44px] px-4 rounded-lg border border-outline bg-surface-container-lowest hover:bg-surface-container-low text-primary font-label-md text-label-md flex items-center justify-center gap-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">qr_code_scanner</span>
                <span>Pindai &amp; Verifikasi QR Dokumen</span>
            </a>
        </div>
    </div>

    <!-- Demo Pills -->
    <div class="w-full max-w-md flex flex-wrap items-center justify-center gap-2 text-xs text-secondary">
        <span class="font-label-sm text-label-sm font-semibold uppercase tracking-wider text-secondary/80">Demo:</span>
        <button type="button" onclick="fillCredentials('rahmat.maulana@stu.pnj.ac.id', 'password123')" 
                class="px-2.5 py-1 bg-surface-container-lowest hover:bg-surface-container-low border border-outline-variant/30 rounded-full font-label-sm text-label-sm text-on-surface hover:text-primary transition shadow-xs flex items-center gap-1"
                title="Isi Akun Mahasiswa (rahmat.maulana@stu.pnj.ac.id / NIM: 2207411000)">
            <span class="material-symbols-outlined text-[14px]">school</span>
            <span>Mahasiswa</span>
        </button>
        <button type="button" onclick="fillCredentials('bagus.wijaya@pnj.ac.id', 'password123')" 
                class="px-2.5 py-1 bg-surface-container-lowest hover:bg-surface-container-low border border-outline-variant/30 rounded-full font-label-sm text-label-sm text-on-surface hover:text-primary transition shadow-xs flex items-center gap-1"
                title="Isi Akun Dosen (bagus.wijaya@pnj.ac.id / NIP: 198502152010121003)">
            <span class="material-symbols-outlined text-[14px]">edit_document</span>
            <span>Dosen</span>
        </button>
        <button type="button" onclick="fillCredentials('rini.maharani@pnj.ac.id', 'password123')" 
                class="px-2.5 py-1 bg-surface-container-lowest hover:bg-surface-container-low border border-outline-variant/30 rounded-full font-label-sm text-label-sm text-on-surface hover:text-primary transition shadow-xs flex items-center gap-1"
                title="Isi Akun Staf Admin (rini.maharani@pnj.ac.id / NIP: 199208102018032001)">
            <span class="material-symbols-outlined text-[14px]">admin_panel_settings</span>
            <span>Admin</span>
        </button>
    </div>

    <script>
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.textContent = 'visibility_off';
            } else {
                passwordInput.type = 'password';
                eyeIcon.textContent = 'visibility';
            }
        }

        function fillCredentials(identifier, password) {
            document.getElementById('identifier').value = identifier;
            document.getElementById('password').value = password;
            const captchaField = document.getElementById('captcha');
            (captchaField || document.getElementById('password')).focus();
        }
    </script>
</main>
</body>
</html>
