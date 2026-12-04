<!-- Font Awesome (Toggle Dark/Light Mode Icons) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<script>
    (function () {
        try {
            if (localStorage.getItem('onesign_theme') === 'dark') {
                document.documentElement.classList.add('dark-mode');
            }
        } catch (e) {}
    })();
</script>

<style>
    :root {
        --primary-color: #ffffff;
        --secondary-color: #212121;
        color-scheme: light;

        --os-background: 248 249 255;
        --os-surface: 248 249 255;
        --os-outline-variant: 197 197 211;
        --os-on-primary-container: 144 168 255;
        --os-primary-fixed: 220 225 255;
        --os-surface-bright: 248 249 255;
        --os-secondary-container: 218 226 253;
        --os-surface-container-lowest: 255 255 255;
        --os-surface-container-low: 239 244 255;
        --os-primary: 0 35 111;
        --os-on-tertiary-container: 86 179 249;
        --os-on-surface-variant: 68 70 81;
        --os-on-secondary-fixed-variant: 63 70 92;
        --os-surface-container: 229 238 255;
        --os-surface-tint: 64 89 170;
        --os-on-secondary: 255 255 255;
        --os-on-primary-fixed: 0 22 78;
        --os-inverse-on-surface: 234 241 255;
        --os-tertiary-fixed: 204 229 255;
        --os-surface-container-highest: 211 228 254;
        --os-error: 186 26 26;
        --os-inverse-primary: 182 196 255;
        --os-error-container: 255 218 214;
        --os-inverse-surface: 33 49 69;
        --os-outline: 117 118 130;
        --os-surface-dim: 203 219 245;
        --os-primary-fixed-dim: 182 196 255;
        --os-tertiary-container: 0 68 105;
        --os-surface-container-high: 220 233 255;
        --os-surface-variant: 211 228 254;
        --os-secondary-fixed-dim: 190 198 224;
        --os-on-secondary-container: 92 100 122;
        --os-on-surface: 11 28 48;
        --os-on-tertiary: 255 255 255;
        --os-on-tertiary-fixed: 0 29 49;
        --os-on-error: 255 255 255;
        --os-tertiary-fixed-dim: 147 204 255;
        --os-primary-container: 30 58 138;
        --os-secondary-fixed: 218 226 253;
        --os-on-background: 11 28 48;
        --os-on-tertiary-fixed-variant: 0 75 115;
        --os-tertiary: 0 45 72;
        --os-on-primary: 255 255 255;
        --os-on-primary-fixed-variant: 38 65 145;
        --os-secondary: 86 94 116;
        --os-on-error-container: 147 0 10;
        --os-on-secondary-fixed: 19 27 46;
    }

    .dark-mode {
        --primary-color: #212121;
        --secondary-color: #ffffff;
        color-scheme: dark;

        --os-background: 33 33 33;
        --os-surface: 33 33 33;
        --os-outline-variant: 74 78 90;
        --os-on-primary-container: 10 18 40;
        --os-primary-fixed: 44 62 112;
        --os-surface-bright: 50 50 50;
        --os-secondary-container: 54 60 76;
        --os-surface-container-lowest: 43 43 43;
        --os-surface-container-low: 52 52 52;
        --os-primary: 155 182 255;
        --os-on-tertiary-container: 147 204 255;
        --os-on-surface-variant: 209 213 219;
        --os-on-secondary-fixed-variant: 209 213 219;
        --os-surface-container: 62 62 62;
        --os-surface-tint: 126 161 255;
        --os-on-secondary: 18 20 26;
        --os-on-primary-fixed: 224 231 255;
        --os-inverse-on-surface: 234 241 255;
        --os-tertiary-fixed: 24 58 92;
        --os-surface-container-highest: 82 82 82;
        --os-error: 248 113 113;
        --os-inverse-primary: 0 35 111;
        --os-error-container: 92 25 32;
        --os-inverse-surface: 18 22 31;
        --os-outline: 148 156 172;
        --os-surface-dim: 24 24 24;
        --os-primary-fixed-dim: 62 84 148;
        --os-tertiary-container: 0 68 105;
        --os-surface-container-high: 72 72 72;
        --os-surface-variant: 66 66 66;
        --os-secondary-fixed-dim: 75 85 99;
        --os-on-secondary-container: 218 226 253;
        --os-on-surface: 243 244 246;
        --os-on-tertiary: 10 24 40;
        --os-on-tertiary-fixed: 186 225 255;
        --os-on-error: 30 10 10;
        --os-tertiary-fixed-dim: 56 112 168;
        --os-primary-container: 155 182 255;
        --os-secondary-fixed: 54 60 76;
        --os-on-background: 243 244 246;
        --os-on-tertiary-fixed-variant: 186 225 255;
        --os-tertiary: 125 190 255;
        --os-on-primary: 10 18 40;
        --os-on-primary-fixed-variant: 199 210 254;
        --os-secondary: 168 176 192;
        --os-on-error-container: 254 205 211;
        --os-on-secondary-fixed: 243 244 246;
    }

    body {
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    .button {
        min-height: 44px;
        min-width: 44px;
        padding: 0 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background-color: transparent;
        color: rgb(var(--os-secondary));
        border-radius: 12px;
        border: none;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .button:hover {
        background-color: rgb(var(--os-surface-container));
        color: rgb(var(--os-on-surface));
    }

    .button:focus-visible {
        outline: 2px solid rgb(var(--os-primary));
        outline-offset: 2px;
    }

    @media (prefers-reduced-motion: reduce) {
        body,
        .button {
            transition: none;
        }
    }

    .theme-switching,
    .theme-switching * {
        transition: none !important;
    }

    select.appearance-none {
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        appearance: none !important;
        background-image: none !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    select.appearance-none::-ms-expand {
        display: none;
    }
    select.appearance-none::picker-icon {
        display: none;
    }

    #icon {
        font-size: 16px;
        line-height: 1;
    }

    /* Penyesuaian warna badge & alert statis saat mode gelap aktif */
    .dark-mode .bg-emerald-50,
    .dark-mode .bg-emerald-100 {
        background-color: rgba(16, 185, 129, 0.16) !important;
    }
    .dark-mode .border-emerald-200,
    .dark-mode .border-emerald-700\/40 {
        border-color: rgba(52, 211, 153, 0.35) !important;
    }
    .dark-mode .text-emerald-950,
    .dark-mode .text-emerald-900,
    .dark-mode .text-emerald-800,
    .dark-mode .text-emerald-700 {
        color: #6ee7b7 !important;
    }

    .dark-mode .bg-amber-50,
    .dark-mode .bg-amber-100 {
        background-color: rgba(245, 158, 11, 0.16) !important;
    }
    .dark-mode .border-amber-200,
    .dark-mode .border-amber-300\/60 {
        border-color: rgba(251, 191, 36, 0.35) !important;
    }
    .dark-mode .text-amber-950,
    .dark-mode .text-amber-800,
    .dark-mode .text-amber-700 {
        color: #fcd34d !important;
    }

    .dark-mode .bg-rose-50,
    .dark-mode .bg-rose-50\/70,
    .dark-mode .bg-rose-100,
    .dark-mode .bg-red-50,
    .dark-mode .bg-red-100 {
        background-color: rgba(244, 63, 94, 0.16) !important;
    }
    .dark-mode .border-rose-200,
    .dark-mode .border-rose-200\/80,
    .dark-mode .border-red-200 {
        border-color: rgba(251, 113, 133, 0.35) !important;
    }
    .dark-mode .text-rose-950,
    .dark-mode .text-rose-900,
    .dark-mode .text-rose-700,
    .dark-mode .text-red-900,
    .dark-mode .text-red-800 {
        color: #fda4af !important;
    }

    .dark-mode .bg-blue-50,
    .dark-mode .bg-blue-100 {
        background-color: rgba(59, 130, 246, 0.16) !important;
    }
    .dark-mode .border-blue-200 {
        border-color: rgba(96, 165, 250, 0.35) !important;
    }
    .dark-mode .text-blue-950,
    .dark-mode .text-blue-900 {
        color: #93c5fd !important;
    }

    .dark-mode .bg-purple-50,
    .dark-mode .bg-purple-100 {
        background-color: rgba(168, 85, 247, 0.16) !important;
    }
    .dark-mode .border-purple-200 {
        border-color: rgba(192, 132, 252, 0.35) !important;
    }
    .dark-mode .text-purple-950,
    .dark-mode .text-purple-900 {
        color: #d8b4fe !important;
    }

    .dark-mode .bg-cyan-100 {
        background-color: rgba(6, 182, 212, 0.16) !important;
    }
    .dark-mode .text-cyan-950 {
        color: #67e8f9 !important;
    }
</style>

<script src="https://cdn.tailwindcss.com"></script>
<script id="tailwind-config">
    tailwind.config = {
        darkMode: "class",
        theme: {
            extend: {
                "colors": {
                    "background": "rgb(var(--os-background) / <alpha-value>)",
                    "surface": "rgb(var(--os-surface) / <alpha-value>)",
                    "outline-variant": "rgb(var(--os-outline-variant) / <alpha-value>)",
                    "on-primary-container": "rgb(var(--os-on-primary-container) / <alpha-value>)",
                    "primary-fixed": "rgb(var(--os-primary-fixed) / <alpha-value>)",
                    "surface-bright": "rgb(var(--os-surface-bright) / <alpha-value>)",
                    "secondary-container": "rgb(var(--os-secondary-container) / <alpha-value>)",
                    "surface-container-lowest": "rgb(var(--os-surface-container-lowest) / <alpha-value>)",
                    "surface-container-low": "rgb(var(--os-surface-container-low) / <alpha-value>)",
                    "primary": "rgb(var(--os-primary) / <alpha-value>)",
                    "on-tertiary-container": "rgb(var(--os-on-tertiary-container) / <alpha-value>)",
                    "on-surface-variant": "rgb(var(--os-on-surface-variant) / <alpha-value>)",
                    "on-secondary-fixed-variant": "rgb(var(--os-on-secondary-fixed-variant) / <alpha-value>)",
                    "surface-container": "rgb(var(--os-surface-container) / <alpha-value>)",
                    "surface-tint": "rgb(var(--os-surface-tint) / <alpha-value>)",
                    "on-secondary": "rgb(var(--os-on-secondary) / <alpha-value>)",
                    "on-primary-fixed": "rgb(var(--os-on-primary-fixed) / <alpha-value>)",
                    "inverse-on-surface": "rgb(var(--os-inverse-on-surface) / <alpha-value>)",
                    "tertiary-fixed": "rgb(var(--os-tertiary-fixed) / <alpha-value>)",
                    "surface-container-highest": "rgb(var(--os-surface-container-highest) / <alpha-value>)",
                    "error": "rgb(var(--os-error) / <alpha-value>)",
                    "inverse-primary": "rgb(var(--os-inverse-primary) / <alpha-value>)",
                    "error-container": "rgb(var(--os-error-container) / <alpha-value>)",
                    "inverse-surface": "rgb(var(--os-inverse-surface) / <alpha-value>)",
                    "outline": "rgb(var(--os-outline) / <alpha-value>)",
                    "surface-dim": "rgb(var(--os-surface-dim) / <alpha-value>)",
                    "primary-fixed-dim": "rgb(var(--os-primary-fixed-dim) / <alpha-value>)",
                    "tertiary-container": "rgb(var(--os-tertiary-container) / <alpha-value>)",
                    "surface-container-high": "rgb(var(--os-surface-container-high) / <alpha-value>)",
                    "surface-variant": "rgb(var(--os-surface-variant) / <alpha-value>)",
                    "secondary-fixed-dim": "rgb(var(--os-secondary-fixed-dim) / <alpha-value>)",
                    "on-secondary-container": "rgb(var(--os-on-secondary-container) / <alpha-value>)",
                    "on-surface": "rgb(var(--os-on-surface) / <alpha-value>)",
                    "on-tertiary": "rgb(var(--os-on-tertiary) / <alpha-value>)",
                    "on-tertiary-fixed": "rgb(var(--os-on-tertiary-fixed) / <alpha-value>)",
                    "on-error": "rgb(var(--os-on-error) / <alpha-value>)",
                    "tertiary-fixed-dim": "rgb(var(--os-tertiary-fixed-dim) / <alpha-value>)",
                    "primary-container": "rgb(var(--os-primary-container) / <alpha-value>)",
                    "secondary-fixed": "rgb(var(--os-secondary-fixed) / <alpha-value>)",
                    "on-background": "rgb(var(--os-on-background) / <alpha-value>)",
                    "on-tertiary-fixed-variant": "rgb(var(--os-on-tertiary-fixed-variant) / <alpha-value>)",
                    "tertiary": "rgb(var(--os-tertiary) / <alpha-value>)",
                    "on-primary": "rgb(var(--os-on-primary) / <alpha-value>)",
                    "on-primary-fixed-variant": "rgb(var(--os-on-primary-fixed-variant) / <alpha-value>)",
                    "secondary": "rgb(var(--os-secondary) / <alpha-value>)",
                    "on-error-container": "rgb(var(--os-on-error-container) / <alpha-value>)",
                    "on-secondary-fixed": "rgb(var(--os-on-secondary-fixed) / <alpha-value>)"
                },
                "borderRadius": {
                    "DEFAULT": "0.25rem",
                    "lg": "0.5rem",
                    "xl": "0.75rem",
                    "2xl": "1rem",
                    "full": "9999px"
                },
                "spacing": {
                    "gutter": "1.5rem",
                    "margin": "2rem",
                    "space-xs": "0.25rem",
                    "space-sm": "0.5rem",
                    "space-md": "1rem",
                    "space-lg": "1.5rem",
                    "margin-mobile": "1rem",
                    "gutter-sm": "1rem",
                    "space-xl": "2rem"
                },
                "fontFamily": {
                    "sans": ["Plus Jakarta Sans", "sans-serif"],
                    "headline-md": ["Plus Jakarta Sans"],
                    "body-md": ["Plus Jakarta Sans"],
                    "label-md": ["Plus Jakarta Sans"],
                    "body-lg": ["Plus Jakarta Sans"],
                    "code-audit-sm": ["JetBrains Mono"],
                    "display-lg": ["Plus Jakarta Sans"],
                    "body-sm": ["Plus Jakarta Sans"],
                    "code-audit": ["JetBrains Mono"],
                    "headline-lg": ["Plus Jakarta Sans"],
                    "headline-sm": ["Plus Jakarta Sans"],
                    "label-sm": ["Plus Jakarta Sans"]
                },
                "fontSize": {
                    "headline-md": ["20px", {"lineHeight": "28px", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                    "body-md": ["14px", {"lineHeight": "20px", "fontWeight": "400"}],
                    "label-md": ["13px", {"lineHeight": "18px", "fontWeight": "600"}],
                    "body-lg": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                    "code-audit-sm": ["10px", {"lineHeight": "14px", "fontWeight": "400"}],
                    "display-lg": ["32px", {"lineHeight": "40px", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                    "body-sm": ["12px", {"lineHeight": "16px", "fontWeight": "400"}],
                    "code-audit": ["12px", {"lineHeight": "16px", "letterSpacing": "-0.01em", "fontWeight": "500"}],
                    "headline-lg": ["24px", {"lineHeight": "32px", "letterSpacing": "-0.015em", "fontWeight": "600"}],
                    "headline-sm": ["16px", {"lineHeight": "24px", "letterSpacing": "-0.005em", "fontWeight": "600"}],
                    "label-sm": ["11px", {"lineHeight": "16px", "letterSpacing": "0.02em", "fontWeight": "600"}]
                }
            }
        }
    };
</script>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const root = document.documentElement;
        const button = document.getElementById("button");
        const icon = document.getElementById("icon");

        let isDark = false;
        try {
            isDark = localStorage.getItem("onesign_theme") === "dark";
        } catch (e) {}

        if (isDark) {
            root.classList.add("dark-mode");
            if (icon) icon.className = "fas fa-sun";
        } else {
            root.classList.remove("dark-mode");
            if (icon) icon.className = "fas fa-moon";
        }

        if (button && icon) {
            button.onclick = function () {
                root.classList.add("theme-switching");
                root.classList.toggle("dark-mode");
                const activeDark = root.classList.contains("dark-mode");
                icon.className = activeDark ? "fas fa-sun" : "fas fa-moon";
                try {
                    localStorage.setItem("onesign_theme", activeDark ? "dark" : "light");
                } catch (e) {}
                void root.offsetHeight;
                requestAnimationFrame(function () {
                    root.classList.remove("theme-switching");
                });
            };
        }
    });
</script>
