<?php
/**
 * OneSign - Layout Header & Global Theme
 * Politeknik Negeri Jakarta - Jurusan TIK
 */

require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../helpers/auth_helper.php';

// Verifikasi sesi pengguna
if (!isAuthenticated()) {
    header('Location: ' . BASE_URL . '/views/auth/login.php');
    exit;
}

$user = getActiveUser();
$roleLabels = [
    'pemohon'        => 'Pemohon Dokumen',
    'penandatangan' => 'Dosen Penandatangan',
    'admin'          => 'Staf Administrasi'
];
$displayRole = $roleLabels[$user['role']] ?? ucfirst($user['role']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') . ' - OneSign' : 'OneSign - Sistem TTE & Dynamic Watermark' ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    
    <style>
        @layer base {
            html, body { margin: 0; padding: 0; }
            body { overscroll-behavior: none; }
            main > :first-child { margin-top: 0 !important; }
            main > :last-child { margin-bottom: 0 !important; }
            button:not(:disabled),
            a[href],
            select:not(:disabled),
            [role="button"]:not([aria-disabled="true"]) {
                cursor: pointer;
            }
            button:disabled,
            select:disabled {
                cursor: not-allowed;
            }
        }
        html {
            scroll-padding-top: 5rem;
        }
        html,
        .onesign-scroll {
            scrollbar-width: auto;
            scrollbar-color: rgb(var(--os-outline)) rgb(var(--os-surface-container-low));
        }
        ::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }
        ::-webkit-scrollbar-track {
            background: rgb(var(--os-surface-container-low));
        }
        ::-webkit-scrollbar-corner {
            background: rgb(var(--os-surface-container-low));
        }
        ::-webkit-scrollbar-thumb {
            background-color: rgb(var(--os-outline));
            border-radius: 9999px;
            border: 2px solid rgb(var(--os-surface-container-low));
        }
        ::-webkit-scrollbar-thumb:hover {
            background-color: rgb(var(--os-secondary));
        }
        ::-webkit-scrollbar-thumb:active {
            background-color: rgb(var(--os-primary));
        }
        .onesign-scroll-dark {
            scrollbar-width: auto;
            scrollbar-color: #64748b #0f172a;
        }
        .onesign-scroll-dark::-webkit-scrollbar {
            width: 11px;
            height: 11px;
        }
        .onesign-scroll-dark::-webkit-scrollbar-track,
        .onesign-scroll-dark::-webkit-scrollbar-corner {
            background: #0f172a;
        }
        .onesign-scroll-dark::-webkit-scrollbar-thumb {
            background-color: #64748b;
            border-radius: 9999px;
            border: 2px solid #0f172a;
        }
        .onesign-scroll-dark::-webkit-scrollbar-thumb:hover {
            background-color: #94a3b8;
        }
        .onesign-scroll-dark::-webkit-scrollbar-thumb:active {
            background-color: #b6c4ff;
        }
    </style>
    
    <?php require __DIR__ . '/tailwind_config.php'; ?>
    <style>
        #app-sidebar { overflow-y: auto; }
        #sidebar-reopen { display: none; }
        @media (min-width: 768px) {
            html.sidebar-collapsed #app-sidebar { display: none; }
            html.sidebar-collapsed #sidebar-reopen { display: inline-flex; }
            html.sidebar-collapsed #app-shell { padding-left: 0; }
            html.sidebar-collapsed #app-header { left: 0; }
        }
        @media (max-width: 767px) {
            html:not(.sidebar-mobile-open) #app-sidebar { display: none; }
            html:not(.sidebar-mobile-open) #sidebar-reopen { display: inline-flex; }
            html.sidebar-mobile-open #sidebar-backdrop { display: block; }
        }
        #sidebar-toggle:focus-visible,
        #sidebar-reopen:focus-visible { outline: 2px solid rgb(var(--os-primary)); outline-offset: 2px; }
        #sidebar-toggle:active,
        #sidebar-reopen:active { transform: scale(0.96); }
    </style>
    <script>
        try {
            if (window.innerWidth >= 768) {
                document.documentElement.classList.toggle('sidebar-collapsed', localStorage.getItem('onesign.sidebarCollapsed') === 'true');
            }
        } catch (error) { /* Sidebar tetap dapat digunakan jika penyimpanan diblokir. */ }
    </script>
</head>
<body class="bg-background font-body-md text-on-surface antialiased selection:bg-primary selection:text-on-primary">

    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <div id="sidebar-backdrop" class="hidden fixed inset-0 bg-slate-950/50 z-[45] md:hidden" aria-hidden="true"></div>

    <div id="app-shell" class="pl-0 md:pl-64 flex flex-col min-h-screen">
        
        <header id="app-header" class="fixed top-0 left-0 md:left-64 right-0 h-16 bg-surface-container-lowest border-b border-outline-variant/20 z-40 px-3 sm:px-space-lg flex items-center justify-between gap-2">
            <!-- Left Header Area -->
            <div class="flex items-center gap-space-md min-w-0">
                <button id="sidebar-reopen" data-sidebar-toggle type="button" aria-controls="app-sidebar" aria-expanded="true"
                        aria-label="Buka sidebar" title="Buka sidebar"
                        class="w-11 h-11 shrink-0 items-center justify-center rounded-lg text-secondary hover:bg-surface-container hover:text-on-surface transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[24px]" aria-hidden="true">left_panel_open</span>
                </button>
            </div>

            <!-- Right: User Session Profile & Actions -->
            <div class="flex items-center gap-2 sm:gap-space-lg shrink-0">

                <!-- Dark / Light Mode Toggle -->
                <button type="button" class="button" id="button" title="Toggle Dark mode" aria-label="Toggle Dark mode">
                    <i class="fas fa-moon" id="icon"></i>
                </button>

                <!-- User Profile -->
                <div class="flex items-center gap-space-sm">
                    <div class="w-8 h-8 rounded-full bg-primary text-on-primary flex items-center justify-center font-label-md text-label-md font-bold shrink-0">
                        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                    </div>
                    <div class="hidden sm:flex flex-col text-left">
                        <span class="font-label-md text-label-md text-on-surface leading-tight font-semibold">
                            <?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="font-body-sm text-body-sm text-secondary leading-tight">
                            <?= $displayRole ?> <?= !empty($user['identifier_number']) ? '• ' . htmlspecialchars($user['identifier_number'], ENT_QUOTES, 'UTF-8') : '' ?>
                        </span>
                    </div>
                </div>

                <div class="h-6 w-px bg-outline-variant/30"></div>

                <form method="POST"
                      action="<?= BASE_URL ?>/actions/auth_action.php?action=logout"
                      onsubmit="return confirm('Apakah Anda yakin ingin keluar dari sistem?')"
                      class="inline-flex">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit"
                            class="w-11 h-11 inline-flex items-center justify-center rounded-lg text-secondary hover:text-error hover:bg-error-container/30 transition-colors cursor-pointer"
                            aria-label="Keluar dari Sistem"
                            title="Keluar dari Sistem">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">logout</span>
                    </button>
                </form>
            </div>
        </header>
        <script>
            (() => {
                const closeBtn = document.getElementById('sidebar-toggle');
                const openBtn = document.getElementById('sidebar-reopen');
                const backdrop = document.getElementById('sidebar-backdrop');
                const isMobile = () => window.innerWidth < 768;

                function syncSidebar() {
                    const expanded = isMobile()
                        ? document.documentElement.classList.contains('sidebar-mobile-open')
                        : !document.documentElement.classList.contains('sidebar-collapsed');
                    if (closeBtn) closeBtn.setAttribute('aria-expanded', String(expanded));
                    if (openBtn) openBtn.setAttribute('aria-expanded', String(expanded));
                }

                [closeBtn, openBtn].forEach((btn) => {
                    if (!btn) return;
                    btn.addEventListener('click', () => {
                        let expanded;
                        if (isMobile()) {
                            expanded = document.documentElement.classList.toggle('sidebar-mobile-open');
                        } else {
                            const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                            try { localStorage.setItem('onesign.sidebarCollapsed', String(collapsed)); } catch (error) {}
                            expanded = !collapsed;
                        }
                        syncSidebar();
                        const nextTarget = expanded ? closeBtn : openBtn;
                        if (nextTarget) nextTarget.focus();
                    });
                });

                function closeMobileDrawer() {
                    if (!isMobile() || !document.documentElement.classList.contains('sidebar-mobile-open')) return;
                    document.documentElement.classList.remove('sidebar-mobile-open');
                    syncSidebar();
                    if (openBtn) openBtn.focus();
                }

                if (backdrop) backdrop.addEventListener('click', closeMobileDrawer);
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') closeMobileDrawer();
                });
                window.addEventListener('resize', () => {
                    if (!isMobile()) {
                        document.documentElement.classList.remove('sidebar-mobile-open');
                    }
                    syncSidebar();
                });
                syncSidebar();
            })();
        </script>

        <!-- Main Content Area -->
        <main class="relative pt-16 min-h-screen bg-background w-full min-w-0 flex-1">
            <div class="flex flex-col w-full min-w-0">
                <div class="px-margin-mobile sm:px-margin py-space-lg max-w-[1600px] w-full mx-auto space-y-space-lg">
