<script>
    (function () {
        try {
            var saved = localStorage.getItem('gl_theme_mode');
            var mode = (saved === 'dark' || saved === 'light') ? saved : 'light';
            document.documentElement.setAttribute('data-theme', mode);
            document.documentElement.classList.toggle('dark', mode === 'dark');
        } catch (e) {}

        window.applyDesktopViewportMode = function (enabled) {
            var html = document.documentElement;
            html.setAttribute('data-desktop-view', enabled ? '1' : '0');
            var meta = document.querySelector('meta[name="viewport"]');
            if (!meta) {
                meta = document.createElement('meta');
                meta.setAttribute('name', 'viewport');
                document.head.appendChild(meta);
            }
            meta.setAttribute('content', enabled ? 'width=1280, user-scalable=yes' : 'width=device-width, initial-scale=1.0');
            document.querySelectorAll('.js-desktop-view-label').forEach(function (el) {
                el.textContent = enabled ? 'Vista móvil' : 'Vista de escritorio';
            });
            document.querySelectorAll('.js-desktop-view-btn').forEach(function (btn) {
                btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
                btn.classList.toggle('is-desktop-active', !!enabled);
            });
        };

        window.toggleDesktopViewMode = function () {
            var current = document.documentElement.getAttribute('data-desktop-view') === '1';
            var next = !current;
            try {
                localStorage.setItem('sglti_desktop_view', next ? '1' : '0');
            } catch (e) {}
            window.applyDesktopViewportMode(next);
        };

        try {
            if (localStorage.getItem('sglti_desktop_view') === '1') {
                window.applyDesktopViewportMode(true);
            }
        } catch (e) {}

        document.addEventListener('DOMContentLoaded', function () {
            var isDesktopForced = document.documentElement.getAttribute('data-desktop-view') === '1';
            window.applyDesktopViewportMode(isDesktopForced);
        });
    })();
</script>
<style>
    html[data-desktop-view="1"] body {
        min-width: 1280px !important;
        overflow-x: auto;
    }
    .js-desktop-view-btn.is-desktop-active {
        background-color: #0D4A3E !important;
        border-color: #0D4A3E !important;
        color: #FFFFFF !important;
    }
    .js-desktop-view-btn.is-desktop-active svg {
        color: #6EE7B7 !important;
    }
    html[data-theme="dark"] .js-desktop-view-btn:not(.is-desktop-active) {
        background-color: #152923 !important;
        border-color: #234239 !important;
        color: #E8F5F1 !important;
    }
    html[data-theme="dark"] .js-desktop-view-btn:not(.is-desktop-active) svg {
        color: #6EE7B7 !important;
    }
    html[data-theme="dark"] .js-desktop-view-btn.is-desktop-active {
        background-color: #147A64 !important;
        border-color: #10B981 !important;
        color: #FFFFFF !important;
    }
    /* ===================================================================== */
    /* PATRÓN DE PUNTOS SUTIL Y BARRA DE NAVEGACIÓN SUPERIOR (TOP NAVBAR)    */
    /* ===================================================================== */
    body {
        background-color: #F2F8F6;
        background-image: radial-gradient(rgba(13, 74, 62, 0.11) 1px, transparent 1px);
        background-size: 20px 20px;
    }

    /* Barra Superior Fija con leve transparencia y backdrop-blur-md */
    .mn-pill-navbar {
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid #DCEAE5;
        box-shadow: 0 2px 10px -2px rgba(12, 59, 50, 0.05);
    }

    /* Pestañas centrales tipo píldora */
    .mn-pill-link {
        color: #526E68;
        font-weight: 700;
        font-size: 13px;
        padding: 7px 15px;
        border-radius: 9999px;
        border: 1px solid transparent;
        transition: all 0.16s ease;
        white-space: nowrap;
    }

    .mn-pill-link:hover {
        color: #0C3B32;
        background: #F2F8F6;
        border-color: #DCEAE5;
    }

    .mn-pill-link.is-active {
        color: #FFFFFF;
        background: #0D4A3E;
        border-color: #0D4A3E;
        font-weight: 800;
        box-shadow: 0 3px 8px -1px rgba(13, 74, 62, 0.25);
    }

    /* Menús desplegables (Notificaciones, Perfil y Menú Móvil) */
    .gl-dropdown-panel {
        background: #FFFFFF;
        border: 1px solid #DCEAE5;
        box-shadow: 0 14px 32px -8px rgba(12, 59, 50, 0.16), 0 4px 12px -2px rgba(12, 59, 50, 0.06);
    }

    /* Encabezado Hero con Degradado Verde Institucional (#0D4A3E a #146354) */
    .gl-hero-banner {
        background: linear-gradient(135deg, #0D4A3E 0%, #105547 50%, #146354 100%);
        border: 1px solid rgba(167, 243, 208, 0.28);
        box-shadow: 0 12px 28px -8px rgba(13, 74, 62, 0.28);
        color: #FFFFFF;
        position: relative;
        overflow: hidden;
    }
    .gl-hero-banner::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -10%;
        width: 380px;
        height: 380px;
        background: radial-gradient(circle, rgba(110, 231, 183, 0.16) 0%, transparent 70%);
        pointer-events: none;
    }
    .gl-hero-kpi {
        background: rgba(255, 255, 255, 0.11);
        border: 1px solid rgba(255, 255, 255, 0.22);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        transition: transform 0.18s ease, background-color 0.18s ease, border-color 0.18s ease;
    }
    .gl-hero-kpi:hover {
        transform: translateY(-2px);
        background: rgba(255, 255, 255, 0.17);
        border-color: rgba(167, 243, 208, 0.45);
    }

    /* Micro-animaciones y sombras elevadas para tarjetas de laboratorio */
    .sala-card {
        transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.22s ease;
    }
    .sala-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 16px 32px -10px rgba(13, 74, 62, 0.13), 0 6px 14px -4px rgba(13, 74, 62, 0.06);
        border-color: #A7F3D0;
    }

    /* ===================================================================== */
    /* MODO OSCURO GLOBAL (html[data-theme="dark"])                          */
    /* ===================================================================== */
    html[data-theme="dark"] {
        color-scheme: dark;
        --surface: #0B1714;
        --surface-canvas: #0B1714;
        --surface-dim: #152923;
        --surface-bright: #1A312A;
        --surface-container-lowest: #11221D;
        --surface-container-low: #152923;
        --surface-container: #1A312A;
        --surface-container-high: #1F3A32;
        --surface-container-highest: #234239;
        --on-surface: #E8F5F1;
        --on-surface-variant: #9AB8B0;
        --inverse-surface: #E8F5F1;
        --inverse-on-surface: #0B1714;
        --outline: #88AAA0;
        --outline-variant: #234239;
        --surface-tint: #147A64;
        --primary: #147A64;
        --on-primary: #FFFFFF;
        --primary-container: #0F5E4D;
        --on-primary-container: #ECFDF5;
        --secondary: #10B981;
        --secondary-container: #064E3B;
        --on-secondary-container: #A7F3D0;
        --tertiary: #9AB8B0;
        --error: #F43F5E;
        --error-container: #4C0519;
        --background: #0B1714;
        --on-background: #E8F5F1;
        --surface-variant: #1F3A32;
        --text-main: #E8F5F1;
        --text-sub: #9AB8B0;
        --text-muted: #7C9D94;
    }

    html[data-theme="dark"] body,
    html[data-theme="dark"] .bg-surface,
    html[data-theme="dark"] .bg-\[\#F2F8F6\] {
        background-color: #0B1714 !important;
        background-image: radial-gradient(rgba(110, 231, 183, 0.08) 1px, transparent 1px) !important;
        background-size: 20px 20px !important;
        color: #E8F5F1 !important;
    }

    html[data-theme="dark"] .bg-white,
    html[data-theme="dark"] .bg-surface-container-lowest,
    html[data-theme="dark"] .gl-dropdown-panel,
    html[data-theme="dark"] .bm-modal__panel,
    html[data-theme="dark"] .pc-popover {
        background-color: #11221D !important;
        color: #E8F5F1 !important;
    }

    html[data-theme="dark"] .mn-pill-navbar,
    html[data-theme="dark"] .bg-white\/95,
    html[data-theme="dark"] .bg-surface-container-lowest\/95,
    html[data-theme="dark"] .bg-surface-container-lowest\/98,
    html[data-theme="dark"] .bg-surface-container-lowest\/90 {
        background-color: rgba(17, 34, 29, 0.92) !important;
        color: #E8F5F1 !important;
    }

    html[data-theme="dark"] .bg-\[\#F8FBFA\],
    html[data-theme="dark"] .bg-\[\#F8FAFC\],
    html[data-theme="dark"] .bg-surface-container-low {
        background-color: #152923 !important;
    }

    html[data-theme="dark"] .bg-\[\#EFF7F4\],
    html[data-theme="dark"] .bg-\[\#F1F5F9\],
    html[data-theme="dark"] .bg-surface-container {
        background-color: #1A312A !important;
    }

    /* Bordes y divisores en modo oscuro */
    html[data-theme="dark"] .border-\[\#DCEAE5\],
    html[data-theme="dark"] .border-\[\#E2E8F0\],
    html[data-theme="dark"] .border-surface-container-highest,
    html[data-theme="dark"] .border-outline-variant,
    html[data-theme="dark"] .mn-pill-navbar,
    html[data-theme="dark"] .gl-dropdown-panel,
    html[data-theme="dark"] .bm-modal__panel,
    html[data-theme="dark"] .pc-popover {
        border-color: #234239 !important;
    }

    html[data-theme="dark"] .sala-card:hover {
        border-color: rgba(16, 185, 129, 0.55) !important;
        box-shadow: 0 16px 32px -10px rgba(0, 0, 0, 0.5) !important;
    }

    html[data-theme="dark"] .bg-\[\#DCEAE5\] {
        background-color: #234239 !important;
    }

    /* Textos principales y secundarios */
    html[data-theme="dark"] .text-\[\#0C3B32\],
    html[data-theme="dark"] .text-\[\#1E293B\],
    html[data-theme="dark"] .text-on-surface,
    html[data-theme="dark"] .pc-tile__code {
        color: #E8F5F1 !important;
    }

    html[data-theme="dark"] .text-\[\#526E68\],
    html[data-theme="dark"] .text-on-surface-variant,
    html[data-theme="dark"] .text-outline,
    html[data-theme="dark"] .text-tertiary {
        color: #9AB8B0 !important;
    }

    /* Estados Semánticos en Modo Oscuro: Verde Menta */
    html[data-theme="dark"] .bg-\[\#ECFDF5\],
    html[data-theme="dark"] .pc-tile--mini[data-estado="disponible"],
    html[data-theme="dark"] .pc-tile--mini[data-estado="libre"],
    html[data-theme="dark"] .pc-tile--full[data-estado="disponible"],
    html[data-theme="dark"] .pc-tile--full[data-estado="libre"],
    html[data-theme="dark"] .bm-toast--ok {
        background-color: rgba(6, 78, 59, 0.55) !important;
        border-color: rgba(16, 185, 129, 0.45) !important;
        color: #6EE7B7 !important;
    }
    html[data-theme="dark"] .border-\[\#A7F3D0\] {
        border-color: rgba(16, 185, 129, 0.45) !important;
    }
    html[data-theme="dark"] .text-\[\#047857\],
    html[data-theme="dark"] .pc-tile[data-estado="disponible"] .pc-tile__status,
    html[data-theme="dark"] .pc-tile[data-estado="libre"] .pc-tile__status {
        color: #6EE7B7 !important;
    }

    /* Estados Semánticos en Modo Oscuro: Ámbar */
    html[data-theme="dark"] .bg-\[\#FFFBEB\],
    html[data-theme="dark"] .pc-tile--mini[data-estado="ocupado"],
    html[data-theme="dark"] .pc-tile--mini[data-estado="reservado"],
    html[data-theme="dark"] .pc-tile--full[data-estado="ocupado"],
    html[data-theme="dark"] .pc-tile--full[data-estado="reservado"],
    html[data-theme="dark"] .bm-toast--info {
        background-color: rgba(120, 53, 15, 0.52) !important;
        border-color: rgba(245, 158, 11, 0.48) !important;
        color: #FCD34D !important;
    }
    html[data-theme="dark"] .border-\[\#FDE68A\] {
        border-color: rgba(245, 158, 11, 0.48) !important;
    }
    html[data-theme="dark"] .text-\[\#B45309\],
    html[data-theme="dark"] .pc-tile[data-estado="ocupado"] .pc-tile__status,
    html[data-theme="dark"] .pc-tile[data-estado="reservado"] .pc-tile__status {
        color: #FCD34D !important;
    }

    /* Estados Semánticos en Modo Oscuro: Rosa-Rojo */
    html[data-theme="dark"] .bg-\[\#FFF1F2\],
    html[data-theme="dark"] .pc-tile--mini[data-estado="mantenimiento"],
    html[data-theme="dark"] .pc-tile--full[data-estado="mantenimiento"],
    html[data-theme="dark"] .bm-toast--error {
        background-color: rgba(136, 19, 55, 0.52) !important;
        border-color: rgba(244, 63, 94, 0.48) !important;
        color: #FDA4AF !important;
    }
    html[data-theme="dark"] .border-\[\#FECDD3\] {
        border-color: rgba(244, 63, 94, 0.48) !important;
    }
    html[data-theme="dark"] .text-\[\#BE123C\],
    html[data-theme="dark"] .pc-tile[data-estado="mantenimiento"] .pc-tile__status {
        color: #FDA4AF !important;
    }

    /* Estados Semánticos en Modo Oscuro: Azul Cielo */
    html[data-theme="dark"] .bg-\[\#F0F9FF\] {
        background-color: rgba(12, 74, 110, 0.52) !important;
        border-color: rgba(56, 189, 248, 0.45) !important;
        color: #7DD3FC !important;
    }
    html[data-theme="dark"] .border-\[\#BAE6FD\] {
        border-color: rgba(56, 189, 248, 0.45) !important;
    }
    html[data-theme="dark"] .text-\[\#0284C7\] {
        color: #7DD3FC !important;
    }

    /* Acentos Modernos en Modo Oscuro: Índigo / Morado y Rojo Suave */
    html[data-theme="dark"] .bg-\[\#EEF2FF\],
    html[data-theme="dark"] .bg-\[\#F5F3FF\] {
        background-color: rgba(76, 29, 149, 0.42) !important;
        border-color: rgba(167, 139, 250, 0.45) !important;
        color: #DDD6FE !important;
    }
    html[data-theme="dark"] .border-\[\#C7D2FE\],
    html[data-theme="dark"] .border-\[\#DDD6FE\] {
        border-color: rgba(167, 139, 250, 0.45) !important;
    }
    html[data-theme="dark"] .text-\[\#4F46E5\],
    html[data-theme="dark"] .text-\[\#6D28D9\],
    html[data-theme="dark"] .text-\[\#7C3AED\] {
        color: #C4B5FD !important;
    }
    html[data-theme="dark"] .bg-\[\#FEF2F2\] {
        background-color: rgba(127, 29, 29, 0.48) !important;
        border-color: rgba(248, 113, 113, 0.45) !important;
        color: #FCA5A5 !important;
    }
    html[data-theme="dark"] .border-\[\#FECACA\] {
        border-color: rgba(248, 113, 113, 0.45) !important;
    }
    html[data-theme="dark"] .text-\[\#DC2626\] {
        color: #FCA5A5 !important;
    }
    html[data-theme="dark"] .bg-\[\#E5EFEA\] {
        background-color: #234239 !important;
    }

    /* Botones de navegación, filtros y chips en modo oscuro */
    html[data-theme="dark"] .mn-pill-link:not(.is-active) {
        color: #9AB8B0 !important;
    }
    html[data-theme="dark"] .mn-pill-link:not(.is-active):hover {
        background-color: #1A312A !important;
        color: #E8F5F1 !important;
        border-color: #234239 !important;
    }
    html[data-theme="dark"] .mn-pill-link.is-active,
    html[data-theme="dark"] .filtro-btn.active,
    html[data-theme="dark"] .bm-tab.is-active,
    html[data-theme="dark"] .bm-chip.is-active {
        background-color: #147A64 !important;
        border-color: #10B981 !important;
        color: #FFFFFF !important;
    }
    html[data-theme="dark"] .filtro-btn:not(.active),
    html[data-theme="dark"] .bm-tab:not(.is-active),
    html[data-theme="dark"] .bm-sw-chip,
    html[data-theme="dark"] .mn-legend-capsule,
    html[data-theme="dark"] .bm-pill > span {
        background-color: #152923 !important;
        border-color: #234239 !important;
        color: #9AB8B0 !important;
    }

    /* Inputs, selects y textareas en modo oscuro */
    html[data-theme="dark"] input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
    html[data-theme="dark"] select,
    html[data-theme="dark"] textarea {
        background-color: #152923 !important;
        border-color: #234239 !important;
        color: #E8F5F1 !important;
    }

    /* Escenario 3D en modo oscuro */
    html[data-theme="dark"] .bm-3d-stage {
        background: linear-gradient(180deg, #09131C 0%, #102230 45%, #11241E 100%) !important;
    }
    html[data-theme="dark"] .bm-ext-bottom-badge {
        background: rgba(17, 34, 29, 0.94) !important;
        color: #E8F5F1 !important;
        border-color: #10B981 !important;
    }

    /* Visibilidad automática de los íconos Sol / Luna en el botón de tema */
    html[data-theme="dark"] .theme-icon-moon { display: none !important; }
    html[data-theme="dark"] .theme-icon-sun { display: inline-block !important; }
    html:not([data-theme="dark"]) .theme-icon-moon { display: inline-block !important; }
    html:not([data-theme="dark"]) .theme-icon-sun { display: none !important; }
</style>
<script>
    window.syncThemeToggleLabels = function () {
        var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        document.querySelectorAll('.js-theme-toggle-label').forEach(function (el) {
            el.textContent = isDark ? 'Modo claro' : 'Modo oscuro';
        });
        document.querySelectorAll('.js-theme-toggle-btn').forEach(function (btn) {
            btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        });
    };

    window.toggleThemeMode = function () {
        var current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
        var next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        document.documentElement.classList.toggle('dark', next === 'dark');
        try {
            localStorage.setItem('gl_theme_mode', next);
        } catch (e) {}
        window.syncThemeToggleLabels();
        window.dispatchEvent(new CustomEvent('gl:theme-changed', { detail: { mode: next } }));
    };

    window.syncNavDropdownTriggers = function () {
        document.querySelectorAll('[data-nav-dropdown-trigger]').forEach(function (trigger) {
            var ctrlId = trigger.getAttribute('aria-controls');
            if (!ctrlId) return;
            var panel = document.getElementById(ctrlId);
            var isOpen = !!(panel && !panel.classList.contains('hidden'));
            trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            var openIcon = trigger.querySelector('.js-menu-icon-open');
            var closeIcon = trigger.querySelector('.js-menu-icon-close');
            if (openIcon) openIcon.classList.toggle('hidden', isOpen);
            if (closeIcon) closeIcon.classList.toggle('hidden', !isOpen);
        });
    };

    window.closeAllNavDropdowns = function () {
        document.querySelectorAll('[data-nav-dropdown]').forEach(function (el) {
            el.classList.add('hidden');
        });
        window.syncNavDropdownTriggers();
    };

    window.toggleNavDropdown = function (dropdownId, event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        var target = document.getElementById(dropdownId);
        document.querySelectorAll('[data-nav-dropdown]').forEach(function (el) {
            if (el.id !== dropdownId) {
                el.classList.add('hidden');
            }
        });
        if (target) {
            target.classList.toggle('hidden');
        }
        window.syncNavDropdownTriggers();
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.syncThemeToggleLabels();
        window.syncNavDropdownTriggers();
    });

    document.addEventListener('pointerdown', function (e) {
        if (!e.target.closest('[data-nav-dropdown]') && !e.target.closest('[data-nav-dropdown-trigger]')) {
            window.closeAllNavDropdowns();
        }
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('[data-nav-dropdown]') && !e.target.closest('[data-nav-dropdown-trigger]')) {
            window.closeAllNavDropdowns();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            window.closeAllNavDropdowns();
        }
    });
</script>
