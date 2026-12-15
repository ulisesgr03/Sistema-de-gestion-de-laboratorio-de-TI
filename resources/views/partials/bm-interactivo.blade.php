{{--
    Capa interactiva global · Sistema de Gestión de Laboratorio de TI · Laboratorios de Ingeniería en Sistemas.
    - Tarjeta flotante (hover) y ficha técnica interactiva (modal) de cada computadora (PC-01 a PC-20).
    - Apartar computadora / Reportar fallo en equipo / Cambiar estado o Reparar avería (Admin/Encargado).
    - Modal interactivo de Solicitud de Software / Actualización / Hardware al Administrador.
    - Modal "Mapa de laboratorios" con detalles técnicos completos de cada sala.
--}}
@php
    if (request()->attributes->get('__bm_interactivo_rendered')) {
        return;
    }
    request()->attributes->set('__bm_interactivo_rendered', true);
    $isPrivateDashboard = (bool) ($isPrivateShell ?? false);
    $bmLabsList = $bmLabs ?? [];
    $userRoleSlug = Auth::check() ? Auth::user()->primaryRoleSlug() : null;
    $isStaff = in_array($userRoleSlug, ['admin', 'encargado'], true);
@endphp
<style>
    @keyframes bmPulse { 0%,100% { box-shadow: 0 0 0 0 rgba(22,163,74,.35); } 70% { box-shadow: 0 0 0 5px rgba(22,163,74,0); } }
    @keyframes bmPop { from { opacity: 0; transform: translateY(6px) scale(.98); } to { opacity: 1; transform: none; } }
    @keyframes bmReveal { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
    @keyframes bmHighlight { 0%,100% { box-shadow: 0 0 0 0 rgba(47,102,79,0); } 50% { box-shadow: 0 0 0 5px rgba(47,102,79,.35); } }

    .bm-reveal { animation: bmReveal .22s ease both; }

    /* ---------- Cuadrícula de estaciones de cómputo (PC-01 a PC-20) ---------- */
    .pc-grid--full { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; }
    @media (min-width: 640px) { .pc-grid--full { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    @media (min-width: 768px) { .pc-grid--full { grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .85rem; } }

    .pc-grid--mini { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .55rem; }
    @media (min-width: 520px) { .pc-grid--mini { grid-template-columns: repeat(10, minmax(0, 1fr)); gap: .55rem; } }

    .pc-tile {
        font-family: inherit;
        cursor: pointer;
        position: relative;
        transition: transform .2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow .2s cubic-bezier(0.22, 1, 0.36, 1), background-color .16s ease, border-color .16s ease, opacity .2s ease;
    }
    .pc-tile:focus-visible { outline: 2px solid #0D4A3E; outline-offset: 2px; }

    /* Tarjeta completa en modal de sala */
    .pc-tile--full {
        width: 100%;
        padding: .65rem .6rem;
        border-radius: .75rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: .35rem;
        background: #FFFFFF;
        border: 1.5px solid #DCEAE5;
        color: #0C3B32;
        text-align: left;
    }
    .pc-tile--full:hover, .pc-tile--full.is-active {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px -6px rgba(12, 59, 50, .12);
    }
    .pc-tile__top { width: 100%; display: flex; align-items: center; justify-content: space-between; pointer-events: none; }
    .pc-tile__code { font: 800 11px/1 'JetBrains Mono', ui-monospace, monospace; letter-spacing: -.01em; color: #0C3B32; }
    .pc-tile__led { width: 9px; height: 9px; border-radius: 999px; background: #10B981; }
    .pc-tile__status {
        width: 100%;
        padding-top: .3rem;
        border-top: 1px solid #DCEAE5;
        font-size: 10px;
        font-weight: 700;
        text-align: center;
        color: #526E68;
        pointer-events: none;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* 3 COLORES DE ESTADO EN TARJETA COMPLETA: VERDE MENTA / ÁMBAR / ROSA-ROJO */
    .pc-tile--full[data-estado="disponible"],
    .pc-tile--full[data-estado="libre"] {
        background: #ECFDF5;
        border-color: #A7F3D0;
    }
    .pc-tile--full[data-estado="disponible"]:hover,
    .pc-tile--full[data-estado="libre"]:hover {
        background: #D1FAE5;
        border-color: #10B981;
    }
    .pc-tile[data-estado="disponible"] .pc-tile__led,
    .pc-tile[data-estado="libre"] .pc-tile__led { background: #10B981; animation: bmPulse 2s infinite; }
    .pc-tile[data-estado="disponible"] .pc-tile__status,
    .pc-tile[data-estado="libre"] .pc-tile__status { color: #047857; }

    .pc-tile--full[data-estado="ocupado"],
    .pc-tile--full[data-estado="reservado"] {
        background: #FFFBEB;
        border-color: #FDE68A;
    }
    .pc-tile--full[data-estado="ocupado"]:hover,
    .pc-tile--full[data-estado="reservado"]:hover {
        background: #FFFBEB;
        border-color: #F59E0B;
    }
    .pc-tile[data-estado="ocupado"] .pc-tile__led,
    .pc-tile[data-estado="reservado"] .pc-tile__led { background: #F59E0B; }
    .pc-tile[data-estado="ocupado"] .pc-tile__status,
    .pc-tile[data-estado="reservado"] .pc-tile__status { color: #B45309; }

    .pc-tile--full[data-estado="mantenimiento"] {
        background: #FFF1F2;
        border-color: #FECDD3;
    }
    .pc-tile--full[data-estado="mantenimiento"]:hover {
        background: #FFE4E6;
        border-color: #F43F5E;
    }
    .pc-tile[data-estado="mantenimiento"] .pc-tile__led { background: #F43F5E; }
    .pc-tile[data-estado="mantenimiento"] .pc-tile__status { color: #BE123C; }

    /* Estados en tarjeta mini (usada en tarjetas de /salas y selectores) */
    .pc-tile--mini {
        height: 3.6rem;
        padding: .35rem .25rem;
        border-radius: .65rem;
        border: 1.5px solid #DCEAE5;
        background: #FFFFFF;
        color: #0C3B32;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: .25rem;
    }
    .pc-tile__num {
        font: 800 11px/1 'JetBrains Mono', ui-monospace, monospace;
        letter-spacing: -0.02em;
        pointer-events: none;
    }
    .pc-tile--mini:hover {
        transform: translateY(-3px) scale(1.03);
        z-index: 2;
        box-shadow: 0 10px 20px -5px rgba(12, 59, 50, .16);
    }
    /* VERDE MENTA: Disponible */
    .pc-tile--mini[data-estado="disponible"],
    .pc-tile--mini[data-estado="libre"] {
        background: #ECFDF5;
        color: #047857;
        border-color: #A7F3D0;
    }
    .pc-tile--mini[data-estado="disponible"]:hover,
    .pc-tile--mini[data-estado="libre"]:hover {
        background: #D1FAE5;
        border-color: #10B981;
        box-shadow: 0 10px 20px -5px rgba(16, 185, 129, 0.32);
    }
    /* ÁMBAR: Ocupado */
    .pc-tile--mini[data-estado="ocupado"],
    .pc-tile--mini[data-estado="reservado"] {
        background: #FFFBEB;
        color: #B45309;
        border-color: #FDE68A;
    }
    .pc-tile--mini[data-estado="ocupado"]:hover,
    .pc-tile--mini[data-estado="reservado"]:hover {
        background: #FEF3C7;
        border-color: #F59E0B;
        box-shadow: 0 10px 20px -5px rgba(245, 158, 11, 0.32);
    }
    /* ROSA-ROJO SUAVE: No disponible */
    .pc-tile--mini[data-estado="mantenimiento"] {
        background: #FFF1F2;
        color: #BE123C;
        border-color: #FECDD3;
    }
    .pc-tile--mini[data-estado="mantenimiento"]:hover {
        background: #FFE4E6;
        border-color: #F43F5E;
        box-shadow: 0 10px 20px -5px rgba(244, 63, 94, 0.32);
    }

    .pc-tile.is-dimmed { opacity: .25; transform: scale(.96); pointer-events: none; }
    .pc-tile.is-highlight { animation: bmHighlight 1s ease 3; border-color: #0D4A3E; }
    .pc-tile.is-picked { outline: 2.5px solid #0D4A3E; outline-offset: 2px; background: #ECFDF5 !important; }

    /* ---------- Controles reutilizables (Tema Menta y Verde Institucional) ---------- */
    .bm-tab {
        display: inline-flex; align-items: center; gap: .5rem; padding: .5rem .9rem;
        border-radius: 9999px; font-weight: 700; font-size: .78rem;
        background: #F8FBFA; color: #526E68; border: 1px solid #DCEAE5;
        cursor: pointer; transition: all .16s; white-space: nowrap;
    }
    .bm-tab:hover { background: #EFF7F4; color: #0C3B32; border-color: #A7F3D0; }
    .bm-tab.is-active { background: #0D4A3E; color: #FFFFFF; border-color: #0D4A3E; }

    .bm-chip {
        display: inline-flex; align-items: center; gap: .375rem; padding: .3rem .75rem;
        border-radius: 9999px; font-size: .75rem; font-weight: 600; color: #526E68;
        border: 1px solid transparent; background: transparent; cursor: pointer; transition: all .15s; white-space: nowrap;
    }
    .bm-chip:hover { background: #EFF7F4; color: #0C3B32; }
    .bm-chip.is-active { background: #0D4A3E; border-color: #0D4A3E; color: #FFFFFF; font-weight: 700; }

    .bm-dot { width: .55rem; height: .55rem; border-radius: 999px; display: inline-block; flex-shrink: 0; }
    .bm-pill { position: relative; display: inline-flex; cursor: pointer; }
    .bm-pill input { position: absolute; opacity: 0; pointer-events: none; }
    .bm-pill > span {
        display: inline-flex; align-items: center; gap: .35rem; padding: .45rem .75rem;
        border-radius: 9999px; border: 1px solid #DCEAE5; background: #FFFFFF;
        font-size: .75rem; font-weight: 600; color: #526E68; transition: all .15s;
    }
    .bm-pill:hover > span { border-color: #0D4A3E; color: #0C3B32; }
    .bm-pill input:checked + span { border-color: #0D4A3E; background: #0D4A3E; color: #FFFFFF; }
    .bm-pill--danger input:checked + span { border-color: #FECDD3; background: #FFF1F2; color: #BE123C; }

    .bm-sw-chip {
        display: inline-flex; align-items: center; padding: .22rem .55rem;
        border-radius: .45rem; background: #F8FAFC; border: 1px solid #E2E8F0;
        font-size: 10.5px; font-weight: 600; color: #1E293B;
    }

    /* ---------- Tarjeta flotante de PC (Popover) ---------- */
    .pc-popover {
        position: fixed; z-index: 9990; width: 20rem;
        background: #FFFFFF; border: 1px solid #DCEAE5; border-radius: 1rem;
        padding: .95rem; box-shadow: 0 16px 36px -8px rgba(12, 59, 50, .14);
        opacity: 0; transform: translateY(4px) scale(.98);
        transition: opacity .14s ease, transform .14s ease; pointer-events: none;
        color: #0C3B32;
    }
    .pc-popover.is-open { opacity: 1; transform: none; pointer-events: auto; }
    .pc-popover[hidden] { display: none; }

    /* ---------- Jerarquía Estricta de Capas Visuales (Modales y Paneles) ---------- */
    .bm-modal { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 1rem; }
    .bm-modal[hidden] { display: none; }
    #modal-mapa-labs { z-index: 40 !important; }
    #mn-class-drawer { z-index: 50 !important; }
    #pc-detail-modal { z-index: 9999 !important; }
    .bm-modal--top { z-index: 10010 !important; }
    .bm-modal__backdrop { position: absolute; inset: 0; background: rgba(12, 59, 50, .45); backdrop-filter: blur(4px); }
    .bm-modal__panel {
        position: relative; width: 100%; max-height: calc(100vh - 2rem); overflow-y: auto;
        background: #FFFFFF; border: 1.5px solid #DCEAE5; border-radius: 1rem;
        box-shadow: 0 24px 48px -16px rgba(12, 59, 50, .18); animation: bmPop .2s ease both;
        color: #0C3B32;
    }

    /* ---------- Tooltip Oscuro Minimalista y Sistema de Notificaciones Toast ---------- */
    #bm-tooltip {
        position: fixed; z-index: 10030 !important; max-width: 19rem; padding: .5rem .8rem;
        border-radius: .65rem; background: #0C3B32; color: #F8FBFA; border: 1px solid rgba(16, 185, 129, .45);
        box-shadow: 0 12px 28px -6px rgba(12, 59, 50, .38);
        font-size: 11px; font-weight: 700; line-height: 1.4; pointer-events: none;
        opacity: 0; transform: translateY(4px) scale(.98); transition: opacity .14s ease, transform .14s ease;
    }
    #bm-tooltip.is-open { opacity: 1; transform: none; }
    #bm-toasts {
        position: fixed; z-index: 10020 !important; right: 1.25rem; bottom: 1.25rem;
        display: flex; flex-direction: column; gap: .6rem; max-width: 24rem; width: calc(100vw - 2.5rem);
        pointer-events: none;
    }
    .bm-toast {
        pointer-events: auto;
        display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: .85rem 1rem;
        border-radius: .9rem; font-size: 12px; font-weight: 700;
        box-shadow: 0 16px 32px -10px rgba(12, 59, 50, .18); animation: bmPop .22s cubic-bezier(0.22, 1, 0.36, 1) both; border: 1.5px solid;
    }
    .bm-toast--ok, .bm-toast--success { background: #ECFDF5; color: #047857; border-color: #10B981; }
    .bm-toast--error { background: #FFF1F2; color: #BE123C; border-color: #F43F5E; }
    .bm-toast--info, .bm-toast--warning { background: #FFFBEB; color: #B45309; border-color: #F59E0B; }
</style>

{{-- Tarjeta flotante rápida (hover) --}}
<div id="pc-popover" class="pc-popover" role="dialog" aria-label="Vista rápida de estación" hidden>
    <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-surface-container-highest">
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <span class="text-sm font-extrabold font-mono text-on-surface" data-pop="codigo">PC-01</span>
                <span data-pop="badge" class="px-2 py-0.5 rounded text-[10px] font-bold">Disponible</span>
            </div>
            <span class="text-[11px] text-on-surface-variant block mt-0.5 truncate" data-pop="lab"></span>
        </div>
        <span class="text-[10px] font-mono font-bold text-tertiary shrink-0" data-pop="inv"></span>
    </div>
    <div class="mt-2.5 flex items-center gap-1.5 text-[11px] text-on-surface-variant">
        <svg class="w-3.5 h-3.5 text-primary shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <span data-pop="detalle" class="truncate"></span>
    </div>
    <div class="mt-2.5">
        <div class="text-[10px] font-bold uppercase tracking-wider text-tertiary mb-1">Descripción del equipo</div>
        <p class="text-[11px] text-on-surface leading-snug line-clamp-3" data-pop="descripcion"></p>
    </div>
    <div class="mt-3 grid grid-cols-2 gap-2">
        <button type="button" data-pc-action="reservar" class="inline-flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-[11px] font-bold transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
            <span data-pop="reservar-label">Apartar PC</span>
        </button>
        <button type="button" data-pc-action="incidencia" class="inline-flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-lg bg-error-container hover:bg-error hover:text-on-error border border-error/30 text-on-error-container text-[11px] font-bold transition-colors">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
            <span>Reportar fallo</span>
        </button>
    </div>
    <button type="button" data-pc-action="ficha" class="mt-2.5 w-full inline-flex items-center justify-center gap-1 text-[11px] font-bold text-primary hover:underline">
        Ver detalle del equipo
        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
    </button>
</div>

{{-- Modal Compacto y Centrado: Ficha Técnica Interactiva de Estación (PC-01 a PC-20) — Nivel Raíz Body z-[9999] --}}
<div id="pc-detail-modal" class="bm-modal z-[9999]" role="dialog" aria-modal="true" aria-labelledby="modal-pc-codigo" hidden>
    <div class="bm-modal__backdrop" data-close-modal></div>
    <div class="bm-modal__panel sm:max-w-xl">
        {{-- Cabecera limpia sin datos duplicados ni dirección IP --}}
        <div class="bg-surface-container-low px-5 py-3.5 border-b border-surface-container-highest flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-10 rounded-xl bg-surface-container-lowest border border-surface-container-highest flex items-center justify-center p-1.5 shrink-0">
                    <img id="modal-pc-img" src="{{ asset('images/equipos/pc-libre.svg') }}" alt="Estación de Cómputo" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-base font-extrabold font-mono text-on-surface" id="modal-pc-codigo">L-01 · PC-01</h3>
                        <span id="modal-pc-badge" class="px-2 py-0.5 rounded-md text-[11px] font-bold">Disponible</span>
                        <span id="modal-pc-inv" class="px-2 py-0.5 rounded bg-surface-container-lowest border border-surface-container-highest font-mono text-[10.5px] text-tertiary">SGLTI-INV-01-001</span>
                    </div>
                    <span class="text-[11px] text-on-surface-variant block truncate mt-0.5" id="modal-pc-lab"></span>
                </div>
            </div>
            <button type="button" data-close-modal aria-label="Cerrar" class="w-8 h-8 rounded-lg bg-surface-container-lowest hover:bg-surface-container border border-surface-container-highest text-on-surface-variant hover:text-on-surface flex items-center justify-center transition-colors shrink-0 cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>

        <div class="px-5 py-4 space-y-3.5">
            {{-- Actividad / Disponibilidad de este equipo --}}
            <div class="p-3 bg-surface-container-low rounded-xl border border-surface-container-highest flex items-center gap-2.5 text-xs">
                <svg class="w-4 h-4 text-primary shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span class="text-on-surface font-semibold" id="modal-pc-detalle"></span>
            </div>

            {{-- Descripción del equipo (sin textos repetidos ni opción de pedir software) --}}
            <div class="rounded-xl border border-surface-container-highest bg-surface-container-low overflow-hidden">
                <div class="px-3.5 py-2 bg-surface-container border-b border-surface-container-highest flex items-center justify-between">
                    <span class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-on-surface">
                        <svg class="w-3.5 h-3.5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/></svg>
                        Descripción del Equipo
                    </span>
                </div>
                <div class="p-3.5 text-xs text-on-surface leading-relaxed font-medium" id="modal-pc-descripcion-equipo"></div>
            </div>

            {{-- Programas disponibles en el equipo --}}
            <div class="rounded-xl border border-surface-container-highest bg-surface-container-low overflow-hidden">
                <div class="px-3.5 py-2 bg-surface-container border-b border-surface-container-highest flex items-center justify-between">
                    <span class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-on-surface">
                        <svg class="w-3.5 h-3.5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="4 17 10 11 4 5"/><line x1="12" x2="20" y1="19" y2="19"/></svg>
                        Programas Instalados
                    </span>
                    <span class="text-[10.5px] font-mono text-tertiary" id="modal-pc-sw-count"></span>
                </div>
                <div class="p-3 flex flex-wrap gap-1.5" id="modal-pc-software"></div>
            </div>

            {{-- Disponibilidad Semanal de la PC (Permite elegir el día y horario a consultar o apartar) --}}
            <div class="rounded-xl border border-surface-container-highest bg-surface-container-low overflow-hidden">
                <div class="px-3.5 py-2 bg-surface-container border-b border-surface-container-highest flex items-center justify-between gap-2">
                    <span class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-on-surface">
                        <svg class="w-3.5 h-3.5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                        Disponibilidad Semanal (Elige el día)
                    </span>
                    <span class="text-[10px] font-mono font-bold text-tertiary" id="modal-pc-week-range">Cargando...</span>
                </div>
                <div class="p-3 space-y-2.5">
                    <div id="modal-pc-week-days" class="grid grid-cols-6 gap-1 text-center"></div>
                    <div id="modal-pc-day-slots" class="flex flex-wrap gap-1.5 text-[10.5px]"></div>
                </div>
            </div>

            <div id="modal-pc-feedback" class="hidden p-3 rounded-xl text-xs font-semibold"></div>

            {{-- Consola rápida de Cambio de Estado / Reparación de Avería y Liberación Anticipada (exclusivo Admin y Encargado) --}}
            @if($isStaff)
            <form method="POST" action="{{ route('panel.pc-estado') }}" id="form-staff-pc-estado" class="p-3.5 rounded-xl bg-surface-container-low border border-primary/40 space-y-2.5">
                @csrf
                <input type="hidden" name="estacion_id" id="staff-pc-id" value="">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-primary flex items-center gap-1.5">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                        Control Técnico ({{ strtoupper($userRoleSlug) }}) · Cambiar Estado / Liberar PC
                    </span>
                    <button type="button"
                            id="btn-staff-liberar-pc"
                            onclick="window.liberarPcAnticipada && window.liberarPcAnticipada(document.getElementById('staff-pc-id').value, this)"
                            class="px-3 py-1.5 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] hover:bg-[#047857] text-[#047857] hover:text-white text-[11px] font-extrabold inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <span>Liberar PC</span>
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <select name="estado" id="staff-pc-select-estado" class="h-9 px-2.5 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs font-bold text-on-surface">
                        <option value="disponible">Disponible (Libre)</option>
                        <option value="ocupado">Ocupado (En Uso)</option>
                        <option value="mantenimiento">No Disponible (En Reparación)</option>
                    </select>
                    <input type="text" name="nota" placeholder="Bitácora técnica (ej. Cambio de SSD NVMe)" class="sm:col-span-2 h-9 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs text-on-surface">
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary text-xs font-bold transition-colors cursor-pointer">
                        Aplicar cambio de estado
                    </button>
                </div>
            </form>
            @endif
        </div>

        {{-- Botones de acción contextual --}}
        <div class="bg-surface-container-low px-6 py-4 border-t border-surface-container-highest flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5">
            <div class="flex flex-col sm:flex-row gap-2">
                <button type="button" id="btn-reservar-equipo" data-pc-action="reservar" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-container text-on-primary text-xs font-bold transition-colors disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                    <span id="btn-reservar-label">Apartar esta computadora</span>
                </button>
                <button type="button" id="btn-reportar-incidencia" data-pc-action="incidencia" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-error-container hover:bg-error hover:text-on-error border border-error/30 text-on-error-container text-xs font-bold transition-colors cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
                    <span>Reportar fallo en este equipo</span>
                </button>
            </div>
            <button type="button" id="btn-cancelar-reserva" data-pc-action="cancelar" class="hidden px-4 py-2.5 bg-surface-container hover:bg-surface-container-high border border-surface-container-highest text-on-surface rounded-xl text-xs font-semibold transition-colors">
                Liberar mi reserva
            </button>
        </div>
    </div>
</div>

{{-- Sub-modal: Apartar esta computadora (solo usuarios autenticados) --}}
@auth
<div id="modal-reserva-rapida" class="bm-modal bm-modal--top" role="dialog" aria-modal="true" aria-labelledby="reserva-titulo" hidden>
    <div class="bm-modal__backdrop" data-close-modal></div>
    <div class="bm-modal__panel sm:max-w-md p-6">
        <div class="flex items-center justify-between pb-3 border-b border-surface-container-highest">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg>
                <h4 class="text-base font-bold text-on-surface" id="reserva-titulo">Apartar Estación · <span id="reserva-pc-nombre" class="font-mono text-primary">PC-01</span></h4>
            </div>
            <button type="button" data-close-modal aria-label="Cerrar" class="text-tertiary hover:text-on-surface">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>
        <form id="form-reserva-rapida" method="POST" action="{{ route('panel.reservar-pc') }}" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="estacion_id" id="reserva-estacion-id" value="">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="reserva-fecha" class="block text-xs font-bold text-tertiary uppercase mb-1">Día de reserva *</label>
                    <input type="date" name="fecha" id="reserva-fecha" required min="{{ now()->format('Y-m-d') }}" @if($userRoleSlug === 'alumno') max="{{ now()->addWeeks(4)->format('Y-m-d') }}" @endif value="{{ now()->format('Y-m-d') }}" class="w-full h-10 px-3 bg-surface-container-lowest rounded-lg border border-outline-variant text-xs text-on-surface font-mono focus:outline-none focus:border-primary">
                </div>
                <div>
                    <label for="reserva-hora-inicio" class="block text-xs font-bold text-tertiary uppercase mb-1">Hora de inicio *</label>
                    <select name="hora_inicio" id="reserva-hora-inicio" required class="w-full h-10 px-3 bg-surface-container-lowest rounded-lg border border-outline-variant text-xs text-on-surface font-mono focus:outline-none focus:border-primary">
                        @foreach(['07:00','08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00'] as $hOpt)
                            <option value="{{ $hOpt }}">{{ $hOpt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @if($userRoleSlug === 'alumno' && !empty(Auth::user()->matricula))
            <div>
                <label for="reserva-matricula" class="block text-xs font-bold text-tertiary uppercase mb-1">Matrícula Institucional</label>
                <input type="text" id="reserva-matricula" readonly value="{{ Auth::user()->matricula }}" class="w-full h-10 px-3 bg-surface-container rounded-lg border border-outline-variant text-xs text-on-surface-variant font-mono cursor-not-allowed focus:outline-none">
            </div>
            @endif
            <div>
                <span class="block text-xs font-bold text-tertiary uppercase mb-1.5">Duración de práctica libre</span>
                <div class="flex flex-wrap gap-2">
                    <label class="bm-pill"><input type="radio" name="duracion" value="1"><span>1 hora</span></label>
                    <label class="bm-pill"><input type="radio" name="duracion" value="2" checked><span>2 horas</span></label>
                    <label class="bm-pill"><input type="radio" name="duracion" value="3"><span>3 horas</span></label>
                </div>
            </div>
            <div>
                <label for="reserva-actividad" class="block text-xs font-bold text-tertiary uppercase mb-1">Actividad a realizar</label>
                <input type="text" name="actividad" id="reserva-actividad" required value="Práctica libre de ingeniería" class="w-full h-10 px-3 bg-surface-container-lowest rounded-lg border border-outline-variant text-xs text-on-surface focus:outline-none focus:border-primary">
            </div>
            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" data-close-modal class="px-4 py-2 bg-surface-container hover:bg-surface-container-high rounded-lg text-xs font-semibold text-on-surface">Cancelar</button>
                <button type="submit" class="px-5 py-2 bg-primary hover:bg-primary-container text-on-primary rounded-lg text-xs font-bold cursor-pointer">Confirmar apartado</button>
            </div>
        </form>
    </div>
</div>
@endauth

{{-- Sub-modal: Aviso de inicio de sesión requerido --}}
<div id="modal-login-forzoso" class="bm-modal bm-modal--top" role="dialog" aria-modal="true" aria-labelledby="login-forzoso-titulo" hidden>
    <div class="bm-modal__backdrop" data-close-modal></div>
    <div class="bm-modal__panel sm:max-w-md p-6">
        <div class="flex items-center justify-between pb-3 border-b border-surface-container-highest">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-primary text-on-primary flex items-center justify-center">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </span>
                <div>
                    <h4 class="text-base font-extrabold text-on-surface" id="login-forzoso-titulo">Inicia sesión para continuar</h4>
                    <span class="text-[11px] text-on-surface-variant block">Recurso: <strong id="login-forzoso-pc" class="font-mono text-primary">PC-01</strong></span>
                </div>
            </div>
            <button type="button" data-close-modal aria-label="Cerrar" class="text-tertiary hover:text-on-surface">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>
        <div class="mt-4 space-y-4 text-xs text-on-surface-variant">
            <p class="leading-relaxed text-on-surface font-semibold">
                Inicia sesión para apartar una estación o solicitar un laboratorio.
            </p>
            <p class="leading-relaxed">
                Accede con tu cuenta institucional o crea una cuenta nueva para reservar equipos, solicitar salas o reportar incidencias técnicas.
            </p>
            <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                <button type="button" data-close-modal class="px-3.5 py-2 bg-surface-container hover:bg-surface-container-high rounded-lg text-xs font-semibold text-on-surface cursor-pointer">Cerrar</button>
                <a href="{{ route('register') }}" class="px-4 py-2 bg-[#EDF7F4] hover:bg-[#DCF0EA] text-[#113831] border border-[#C6E4DC] rounded-lg text-xs font-bold transition">Registrarse</a>
                <a href="{{ route('login') }}" id="lf-ir-login" class="px-5 py-2 bg-primary hover:bg-primary-container text-on-primary rounded-lg text-xs font-bold transition">Iniciar sesión</a>
            </div>
        </div>
    </div>
</div>

{{-- Sub-modal: Reportar fallo en este equipo (solo usuarios autenticados) --}}
@auth
<div id="modal-incidencia-rapida" class="bm-modal bm-modal--top" role="dialog" aria-modal="true" aria-labelledby="incidencia-titulo" hidden>
    <div class="bm-modal__backdrop" data-close-modal></div>
    <div class="bm-modal__panel sm:max-w-md p-6">
        <div class="flex items-center justify-between pb-3 border-b border-surface-container-highest">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-error" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
                <h4 class="text-base font-bold text-on-surface" id="incidencia-titulo">Reportar Fallo · <span id="incidencia-pc-nombre" class="font-mono text-error">PC-01</span></h4>
            </div>
            <button type="button" data-close-modal aria-label="Cerrar" class="text-tertiary hover:text-on-surface">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>
        <form id="form-incidencia-rapida" method="POST" action="{{ route('public.averia.store') }}" class="mt-4 space-y-3">
            @csrf
            <input type="hidden" name="sala" id="inc-sala-input" value="L-01">
            <input type="hidden" name="pc" id="inc-pc-input" value="PC-01">
            <div class="grid {{ $userRoleSlug === 'docente' ? 'grid-cols-1' : 'grid-cols-2' }} gap-2.5">
                @if($userRoleSlug !== 'docente')
                <div>
                    <label for="inc-matricula" class="block text-[11px] font-bold text-tertiary uppercase mb-1">1. Matrícula / Clave *</label>
                    <input type="text" name="matricula" id="inc-matricula" required value="{{ Auth::check() ? (Auth::user()->matricula ?? Auth::user()->email) : '' }}" placeholder="Ej. 252789" class="w-full h-9 px-2.5 bg-surface-container-lowest rounded-lg border border-outline-variant text-xs font-mono text-on-surface focus:outline-none focus:border-primary">
                </div>
                @endif
                <div>
                    <label for="inc-nombre" class="block text-[11px] font-bold text-tertiary uppercase mb-1">{{ $userRoleSlug === 'docente' ? '1.' : '2.' }} Nombre *</label>
                    <input type="text" name="nombre" id="inc-nombre" required value="{{ Auth::check() ? Auth::user()->name : '' }}" placeholder="Nombre completo" class="w-full h-9 px-2.5 bg-surface-container-lowest rounded-lg border border-outline-variant text-xs text-on-surface focus:outline-none focus:border-primary">
                </div>
            </div>
            <div>
                <span class="block text-[11px] font-bold text-tertiary uppercase mb-1">3. Categoría de Fallo *</span>
                <div class="grid grid-cols-2 gap-1.5">
                    <label class="bm-pill bm-pill--danger"><input type="radio" name="motivo" value="Periféricos" checked><span class="w-full">Periféricos</span></label>
                    <label class="bm-pill bm-pill--danger"><input type="radio" name="motivo" value="Red"><span class="w-full">Red / VLAN</span></label>
                    <label class="bm-pill bm-pill--danger"><input type="radio" name="motivo" value="Software"><span class="w-full">Software / Licencia</span></label>
                    <label class="bm-pill bm-pill--danger"><input type="radio" name="motivo" value="Hardware"><span class="w-full">Hardware / Energía</span></label>
                </div>
            </div>
            <div>
                <label for="incidencia-descripcion" class="block text-[11px] font-bold text-tertiary uppercase mb-1">4. Descripción Técnica *</label>
                <textarea name="causa" id="incidencia-descripcion" rows="2" required placeholder="Describe el síntoma detectado en la estación..." class="w-full p-2.5 bg-surface-container-lowest rounded-lg border border-outline-variant text-xs text-on-surface focus:outline-none focus:border-primary"></textarea>
            </div>
            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" data-close-modal class="px-3.5 py-2 bg-surface-container hover:bg-surface-container-high rounded-lg text-xs font-semibold text-on-surface">Cancelar</button>
                <button type="submit" class="px-4 py-2 bg-error hover:bg-[#93000a] text-on-error rounded-lg text-xs font-bold cursor-pointer">Enviar Reporte</button>
            </div>
        </form>
    </div>
</div>
@endauth

{{-- Modal Global: Solicitar Instalación de Software (EXCLUSIVO Rol Docente) --}}
@if($userRoleSlug === 'docente')
<div id="modal-solicitar-software" class="bm-modal bm-modal--top" role="dialog" aria-modal="true" aria-labelledby="solicitud-sw-titulo" hidden>
    <div class="bm-modal__backdrop" data-close-modal></div>
    <div class="bm-modal__panel sm:max-w-lg p-6">
        <div class="flex items-center justify-between pb-3 border-b border-surface-container-highest">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-primary flex items-center justify-center text-on-primary">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" x2="12" y1="22.08" y2="12"/></svg>
                </div>
                <div>
                    <h4 class="text-base font-extrabold text-on-surface" id="solicitud-sw-titulo">Solicitar Instalación de Software (Docente)</h4>
                    <span class="text-[11px] text-on-surface-variant block">Solicitud exclusiva para Docentes · Se enviará para revisión y aprobación</span>
                </div>
            </div>
            <button type="button" data-close-modal aria-label="Cerrar" class="text-tertiary hover:text-on-surface">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>

        <form id="form-solicitar-software" method="POST" action="{{ route('panel.solicitar-recurso') }}" class="mt-4 space-y-3.5">
            @csrf
            <input type="hidden" name="tipo" id="sol-sw-tipo" value="Software">
            <div>
                <label class="block text-[11px] font-bold uppercase text-tertiary mb-1">Laboratorio Destino *</label>
                <select name="sala" id="sol-sw-sala" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs font-bold text-on-surface">
                    @foreach($bmLabsList as $labOpt)
                        <option value="{{ $labOpt['codigo'] }}">{{ $labOpt['nombre'] ?? ($labOpt['etiqueta'] . ' (' . $labOpt['codigo'] . ')') }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase text-tertiary mb-1">Software o Paquete Académico Requerido *</label>
                <input type="text" name="recurso" id="sol-sw-recurso" required placeholder="Ej. PyTorch 2.6 + CUDA 12.6" class="w-full h-10 px-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs text-on-surface focus:outline-none focus:border-primary">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase text-tertiary mb-1">Justificación Académica / Versión / Módulos *</label>
                <textarea name="descripcion" id="sol-sw-desc" rows="3" required placeholder="Indica la asignatura, versión requerida y detalles de instalación..." class="w-full p-3 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs text-on-surface focus:outline-none focus:border-primary"></textarea>
            </div>
            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" data-close-modal class="px-4 py-2 bg-surface-container hover:bg-surface-container-high rounded-lg text-xs font-semibold text-on-surface">Cancelar</button>
                <button type="submit" class="px-5 py-2 bg-primary hover:bg-primary-container text-on-primary rounded-lg text-xs font-bold cursor-pointer">Enviar Solicitud</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Modal: Mapa Maestro y Detalle Técnico de Laboratorios (200 PCs) — Capa Inferior z-40 --}}
<div id="modal-mapa-labs" class="bm-modal z-40" role="dialog" aria-modal="true" aria-labelledby="mapa-labs-titulo" hidden>
    <div class="bm-modal__backdrop" data-close-modal></div>
    <div class="bm-modal__panel sm:max-w-5xl" data-pc-scope>
        <div class="sticky top-0 z-10 bg-surface-container-lowest px-5 sm:px-6 pt-4 pb-3 border-b border-surface-container-highest">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"/><line x1="9" x2="9" y1="3" y2="18"/><line x1="15" x2="15" y1="6" y2="21"/></svg>
                    <h3 class="text-lg font-extrabold text-on-surface" id="mapa-labs-titulo">Detalle de Equipos por Laboratorio (200 Equipos)</h3>
                </div>
                <div class="flex items-center gap-2">
                    <div class="hidden md:flex items-center gap-1 bg-surface-container-low px-2 py-1 rounded-xl border border-surface-container-highest">
                        <button type="button" class="bm-chip is-active" data-pc-filter="todos">Todos</button>
                        <button type="button" class="bm-chip" data-pc-filter="disponible"><span class="bm-dot bg-[#16a34a]"></span>Equipos disponibles</button>
                        <button type="button" class="bm-chip" data-pc-filter="ocupado"><span class="bm-dot bg-[#eab308]"></span>Ocupados</button>
                        <button type="button" class="bm-chip" data-pc-filter="mantenimiento"><span class="bm-dot bg-[#dc2626]"></span>No disponibles</button>
                    </div>
                    <button type="button" data-close-modal aria-label="Cerrar" class="w-8 h-8 rounded-lg bg-surface-container hover:bg-surface-container-high border border-surface-container-highest text-on-surface-variant hover:text-on-surface flex items-center justify-center transition-colors">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
                    </button>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2 overflow-x-auto pb-1" data-tabs="mapa-modal">
                @foreach($bmLabsList as $i => $labMapa)
                    <button type="button" class="bm-tab {{ $i === 0 ? 'is-active' : '' }}" data-tab="{{ $labMapa['id'] }}">
                        <span class="font-mono font-extrabold">{{ $labMapa['etiqueta'] ?? ('Lab ' . $labMapa['id']) }}</span>
                        <span class="hidden lg:inline font-semibold opacity-90">({{ $labMapa['codigo'] }})</span>
                    </button>
                @endforeach
            </div>
        </div>
        <div class="p-5 sm:p-6" data-tab-group="mapa-modal" id="mapa-modal-panels">
            @foreach($bmLabsList as $i => $labMapa)
                <div data-tab-panel="{{ $labMapa['id'] }}" data-lazy-lab="{{ $labMapa['id'] }}" class="{{ $i === 0 ? '' : 'hidden' }}"></div>
            @endforeach
        </div>
    </div>
</div>

<div id="bm-tooltip" role="tooltip"></div>
<div id="bm-toasts" aria-live="polite"></div>

{{-- Panel Deslizable (Drawer) de Detalles de Clase, Horario, Descripción de Equipos y Cañón --}}
<div id="mn-class-drawer" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="drawer-class-title">
    <div class="absolute inset-0 bg-[#0C3B32]/40 backdrop-blur-xs transition-opacity" onclick="window.LabTIUI.closeClassDrawer()"></div>
    <aside class="absolute top-0 right-0 bottom-0 w-full max-w-md bg-white border-l border-[#DCEAE5] shadow-2xl flex flex-col justify-between overflow-y-auto p-6 sm:p-7 bm-reveal">
        <div class="space-y-5">
            <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#DCEAE5]">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-1.5">
                        <span id="drw-lab-badge" class="px-2.5 py-0.5 rounded-lg font-mono text-xs font-extrabold bg-[#0D4A3E] text-white">L-01</span>
                        <span id="drw-type-badge" class="px-2.5 py-0.5 rounded-lg text-xs font-extrabold border border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]">Clase Fija</span>
                    </div>
                    <h3 id="drawer-class-title" class="text-lg font-black text-[#0C3B32] leading-snug">Conmutación y Redes LAN</h3>
                    <p id="drw-lab-name" class="text-xs font-semibold text-[#526E68] mt-0.5">Lab 1 (L-01)</p>
                </div>
                <button type="button" onclick="window.LabTIUI.closeClassDrawer()" class="w-9 h-9 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#526E68] hover:text-[#0C3B32] flex items-center justify-center cursor-pointer shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
                </button>
            </div>

            <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="p-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA]">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Docente Responsable</span>
                    <span id="drw-docente" class="font-extrabold text-[#0C3B32] mt-1 block">Dr. Fernando Morales</span>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA]">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Día y Horario</span>
                    <span id="drw-horario" class="font-mono font-extrabold text-[#0D4A3E] mt-1 block">Lunes · 07:00 - 09:00</span>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA]">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Grupo / Modalidad</span>
                    <span id="drw-grupo" class="font-mono font-bold text-[#0C3B32] mt-1 block">SGLTI-RED-401</span>
                </div>
                <div class="p-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA]">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Estado del Cañón</span>
                    <span id="drw-canon" class="font-extrabold text-[#047857] mt-1 block">Cañón 4K Activo</span>
                </div>
            </div>

            <div class="p-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] space-y-2">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0D4A3E] block">Descripción de los Equipos</span>
                <div id="drw-hardware" class="text-xs text-[#0C3B32] leading-relaxed font-medium"></div>
            </div>

            <div class="p-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] space-y-2">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0D4A3E] block">Programas Instalados</span>
                <div id="drw-software" class="flex flex-wrap gap-1.5"></div>
            </div>
        </div>

        <div class="pt-4 mt-6 border-t border-[#DCEAE5] flex items-center justify-between gap-2.5">
            <button type="button" id="drw-btn-inspect" class="flex-1 py-2.5 px-4 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold cursor-pointer transition inline-flex items-center justify-center gap-2">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg>
                <span>Ver Estado de las 20 PCs</span>
            </button>
            <button type="button" onclick="window.LabTIUI.closeClassDrawer()" class="py-2.5 px-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] text-xs font-bold cursor-pointer transition">
                Cerrar
            </button>
        </div>
    </aside>
</div>

@unless($isPrivateDashboard)
{{-- Modal Compacto y Centrado: Ficha Técnica del Proyector / Cañón 3D --}}
<div id="projector-detail-modal" class="bm-modal" role="dialog" aria-modal="true" aria-labelledby="proj-modal-title" hidden>
    <div class="bm-modal__backdrop" data-close-modal></div>
    <div class="bm-modal__panel sm:max-w-md overflow-hidden">
        <div class="px-6 pt-5 pb-4 border-b border-[#DCEAE5] bg-[#F8FBFA] flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div id="proj-modal-icon-box" class="w-11 h-11 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M2 8a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8z"/><path d="m18 10 4-2v8l-4-2"/><circle cx="8" cy="12" r="2"/></svg>
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span id="proj-modal-lab-badge" class="px-2 py-0.5 rounded-md font-mono text-[11px] font-extrabold bg-[#0D4A3E] text-white">LAB 1 · L-01</span>
                        <span id="proj-modal-status-badge" class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]">Activo</span>
                    </div>
                    <h3 id="proj-modal-title" class="text-base font-black text-[#0C3B32] truncate mt-1">Proyector / Cañón Multimedia</h3>
                </div>
            </div>
            <button type="button" data-close-modal aria-label="Cerrar" class="w-8 h-8 rounded-lg bg-white hover:bg-[#EFF7F4] border border-[#DCEAE5] text-[#526E68] hover:text-[#0C3B32] flex items-center justify-center transition-colors cursor-pointer shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>

        <div class="p-6 space-y-4">
            <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-[#F8FBFA] border border-[#DCEAE5]">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Modelo / Lente</span>
                    <span id="proj-modal-model" class="font-extrabold text-[#0C3B32] block mt-0.5">Epson PowerLite L530U</span>
                </div>
                <div class="p-3 rounded-xl bg-[#F8FBFA] border border-[#DCEAE5]">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Resolución / Brillo</span>
                    <span id="proj-modal-res" class="font-extrabold text-[#0C3B32] block mt-0.5">4K WUXGA · 5,200 lm</span>
                </div>
                <div class="p-3 rounded-xl bg-[#F8FBFA] border border-[#DCEAE5]">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Horas de Uso</span>
                    <span id="proj-modal-hours" class="font-mono font-extrabold text-[#0D4A3E] block mt-0.5">1,240 h / 20,000 h</span>
                </div>
                <div class="p-3 rounded-xl bg-[#F8FBFA] border border-[#DCEAE5]">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Conectividad</span>
                    <span id="proj-modal-conn" class="font-extrabold text-[#0C3B32] block mt-0.5">HDMI 2.0 · HDBaseT · Red</span>
                </div>
            </div>

            <div class="p-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] flex items-center justify-between gap-3 text-xs">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Reportes e Incidencias</span>
                    <span id="proj-modal-reports" class="font-bold text-[#0C3B32] block mt-0.5">0 reportes activos · Calibración óptica al día</span>
                </div>
                <span id="proj-modal-lamp-pill" class="px-2.5 py-1 rounded-lg font-mono text-[11px] font-extrabold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] shrink-0">
                    Láser 94%
                </span>
            </div>

            <div class="pt-2 flex items-center justify-between gap-2.5">
                <button type="button" id="proj-modal-btn-report" class="flex-1 py-2.5 px-4 rounded-xl border border-[#FECDD3] bg-[#FFF1F2] hover:bg-[#FFE4E6] text-[#BE123C] text-xs font-extrabold inline-flex items-center justify-center gap-1.5 cursor-pointer transition">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <span>Reportar Falla de Cañón</span>
                </button>
                <button type="button" data-close-modal class="py-2.5 px-5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold cursor-pointer transition">
                    Cerrar
                </button>
            </div>
        </div>
    </div>
</div>
@endunless

<script>
    (function () {
        const prevBm = window.BM_DATA || {};
        const srvFijos = @json($bmHorariosFijosJs ?? null);
        const srvEv = @json($bmReservasEventualesJs ?? null);
        window.BM_DATA = Object.assign(prevBm, {
            loggedIn: @json(Auth::check()),
            userId: @json(Auth::id()),
            userName: @json(Auth::user()->name ?? null),
            userRole: @json($userRoleSlug),
            userMatricula: @json(Auth::user()->matricula ?? Auth::user()->email ?? null),
            labs: @json($bmLabsJs ?? []),
            software: @json($bmSoftwareJs ?? []),
            horariosFijos: Array.isArray(srvFijos) ? srvFijos : (Array.isArray(prevBm.horariosFijos) ? prevBm.horariosFijos : []),
            reservasEventuales: Array.isArray(srvEv) ? srvEv : (Array.isArray(prevBm.reservasEventuales) ? prevBm.reservasEventuales : []),
            bloquesHora: @json($bmBloquesHoraJs ?? []),
            diasEscolares: @json($bmDiasEscolaresJs ?? []),
            assets: {
                pcLibre: @json(asset('images/equipos/pc-libre.svg')),
                pcOcupada: @json(asset('images/equipos/pc-ocupada.svg')),
                pcNoDisponible: @json(asset('images/equipos/pc-no-disponible.svg')),
            },
            urls: {
                login: @json(url('/login')),
                averia: @json(url('/reportar-averia')),
                software: @json(url('/software')),
                salas: @json(url('/salas')),
                horarios: @json(url('/horarios')),
                pcDetalle: @json(url('/api/pc-detalle')),
                pcDisponibilidadSemanal: @json(url('/api/pc-disponibilidad-semanal')),
                proyectorDetalle: @json(url('/api/proyector-detalle')),
            }
        });
    })();

    window.LabTIUI = (function () {
        const stack = [];
        const SPINNER_SVG = '<svg class="w-3.5 h-3.5 animate-spin shrink-0 inline-block mr-1.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>';

        function ensureRootBodyLayers() {
            if (!document.body) return;
            // Garantizar orden estricto en la raíz de <body>:
            // panel de laboratorio (z-40) -> drawer (z-50) -> popover (z-[9990]) -> ficha PC (z-[9999]) -> submodales (z-[10010]) -> toasts/tooltip
            const orderedRootIds = [
                'modal-mapa-labs',
                'mn-class-drawer',
                'projector-detail-modal',
                'pc-popover',
                'pc-detail-modal',
                'modal-reserva-rapida',
                'modal-login-forzoso',
                'modal-incidencia-rapida',
                'modal-solicitar-software',
                'bm-toasts',
                'bm-tooltip'
            ];
            orderedRootIds.forEach(layerId => {
                const el = document.getElementById(layerId);
                if (el && el.parentElement !== document.body) {
                    document.body.appendChild(el);
                } else if (el && layerId === 'pc-detail-modal') {
                    // Asegurar que #pc-detail-modal quede en DOM después de #modal-mapa-labs en <body>
                    const mapa = document.getElementById('modal-mapa-labs');
                    if (mapa && (el.compareDocumentPosition(mapa) & Node.DOCUMENT_POSITION_FOLLOWING)) {
                        document.body.appendChild(el);
                    }
                }
            });
            // Re-posicionar submodales y toasts después de #pc-detail-modal si se movió
            ['modal-reserva-rapida', 'modal-login-forzoso', 'modal-incidencia-rapida', 'modal-solicitar-software', 'bm-toasts', 'bm-tooltip'].forEach(topId => {
                const topEl = document.getElementById(topId);
                const pcModal = document.getElementById('pc-detail-modal');
                if (topEl && pcModal && (topEl.compareDocumentPosition(pcModal) & Node.DOCUMENT_POSITION_FOLLOWING)) {
                    document.body.appendChild(topEl);
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', ensureRootBodyLayers, { once: true });
        } else {
            ensureRootBodyLayers();
        }

        function openModal(id) {
            ensureRootBodyLayers();
            const m = document.getElementById(id);
            if (!m) return;
            m.hidden = false;
            if (!stack.includes(id)) stack.push(id);
            document.documentElement.style.overflow = 'hidden';
        }

        function closeModal(id) {
            const m = document.getElementById(id);
            if (!m) return;
            m.hidden = true;
            const i = stack.indexOf(id);
            if (i > -1) stack.splice(i, 1);
            if (!stack.length) document.documentElement.style.overflow = '';
        }

        async function withSubmitLock(formEl, asyncTask, loadingLabel = 'Procesando...') {
            if (!formEl) return;
            if (formEl.dataset.submitting === '1') {
                return;
            }
            formEl.dataset.submitting = '1';
            const submitBtn = formEl.querySelector('button[type="submit"], input[type="submit"]');
            let prevHtml = null;
            let prevVal = null;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-70', 'cursor-not-allowed');
                if (submitBtn.tagName === 'BUTTON') {
                    prevHtml = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<span class="inline-flex items-center justify-center">' + SPINNER_SVG + '<span>' + loadingLabel + '</span></span>';
                } else {
                    prevVal = submitBtn.value;
                    submitBtn.value = loadingLabel;
                }
            }
            try {
                return await asyncTask();
            } finally {
                delete formEl.dataset.submitting;
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-70', 'cursor-not-allowed');
                    if (submitBtn.tagName === 'BUTTON' && prevHtml !== null) {
                        submitBtn.innerHTML = prevHtml;
                    } else if (prevVal !== null) {
                        submitBtn.value = prevVal;
                    }
                }
            }
        }

        function closeTop() {
            if (stack.length) { closeModal(stack[stack.length - 1]); return true; }
            return false;
        }

        function toggle(targetId) {
            const el = document.getElementById(targetId);
            if (!el) return;
            const show = el.classList.contains('hidden');
            el.classList.toggle('hidden', !show);
            if (show) { el.classList.remove('bm-reveal'); void el.offsetWidth; el.classList.add('bm-reveal'); }
            document.querySelectorAll('[data-toggle="' + targetId + '"]').forEach(b => {
                b.setAttribute('aria-expanded', show ? 'true' : 'false');
                const lbl = b.querySelector('[data-toggle-label]');
                if (lbl && lbl.dataset.open && lbl.dataset.closed) lbl.textContent = show ? lbl.dataset.open : lbl.dataset.closed;
            });
        }

        function activateTab(group, key) {
            document.querySelectorAll('[data-tabs="' + group + '"] [data-tab]').forEach(b => b.classList.toggle('is-active', b.dataset.tab == key));
            document.querySelectorAll('[data-tab-group="' + group + '"] > [data-tab-panel]').forEach(p => {
                const on = p.dataset.tabPanel == key;
                p.classList.toggle('hidden', !on);
                if (on) { p.classList.remove('bm-reveal'); void p.offsetWidth; p.classList.add('bm-reveal'); }
            });
            document.dispatchEvent(new CustomEvent('bm:tab', { detail: { group, key } }));
        }

        function toast(html, tone = 'ok', ms = 3600) {
            const wrap = document.getElementById('bm-toasts');
            if (!wrap) return;
            while (wrap.children.length >= 3) {
                wrap.firstElementChild.remove();
            }
            const t = document.createElement('div');
            t.className = 'bm-toast bm-toast--' + tone + ' cursor-pointer';
            t.title = 'Presiona para quitar esta notificación';
            let iconSvg = '<svg class="w-4 h-4 shrink-0 text-[#10B981]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';
            if (tone === 'error') {
                iconSvg = '<svg class="w-4 h-4 shrink-0 text-[#BE123C]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
            } else if (tone === 'info' || tone === 'warning') {
                iconSvg = '<svg class="w-4 h-4 shrink-0 text-[#D97706]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
            }
            t.innerHTML =
                '<div class="flex items-center gap-2.5 min-w-0">' +
                    iconSvg +
                    '<span class="leading-snug">' + html + '</span>' +
                '</div>' +
                '<button type="button" aria-label="Cerrar notificación" class="w-5 h-5 rounded-md flex items-center justify-center opacity-70 hover:opacity-100 cursor-pointer shrink-0">' +
                    '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>' +
                '</button>';
            t.addEventListener('click', (ev) => {
                ev.stopPropagation();
                t.remove();
            });
            wrap.appendChild(t);
            setTimeout(() => {
                if (!t.isConnected) return;
                t.style.transition = 'opacity .22s, transform .22s';
                t.style.opacity = '0';
                t.style.transform = 'translateY(6px)';
                setTimeout(() => t.remove(), 230);
            }, ms);
        }
        window.alert = (msg) => toast(String(msg || ''), 'info');

        function abrirSolicitudSoftware(nombreSw = '', tipo = 'Software', sala = 'L-01') {
            if (!window.BM_DATA.loggedIn) {
                const url = window.BM_DATA.urls.login + '?motivo=solicitar_software' + (nombreSw ? '&software=' + encodeURIComponent(nombreSw) : '');
                window.location.href = url;
                return;
            }
            if (window.BM_DATA.userRole !== 'docente') {
                toast('Acceso restringido: Únicamente los usuarios con rol Docente pueden solicitar instalación de software.', 'error');
                return;
            }
            const inputRec = document.getElementById('sol-sw-recurso');
            const selectTipo = document.getElementById('sol-sw-tipo');
            const selectSala = document.getElementById('sol-sw-sala');
            if (inputRec && nombreSw) inputRec.value = nombreSw;
            if (selectTipo) selectTipo.value = 'Software';
            if (selectSala && sala) selectSala.value = sala;
            openModal('modal-solicitar-software');
        }

        const tip = () => document.getElementById('bm-tooltip');
        function showTip(el) {
            const t = tip(); if (!t) return;
            t.textContent = el.dataset.tip;
            t.style.left = '0px'; t.style.top = '0px';
            t.classList.add('is-open');
            const r = el.getBoundingClientRect();
            const w = t.offsetWidth, h = t.offsetHeight;
            let left = Math.min(Math.max(8, r.left + r.width / 2 - w / 2), window.innerWidth - w - 8);
            let top = r.top - h - 8;
            if (top < 8) top = r.bottom + 8;
            t.style.left = left + 'px'; t.style.top = top + 'px';
        }
        function hideTip() { const t = tip(); if (t) t.classList.remove('is-open'); }

        document.addEventListener('mouseover', e => { const el = e.target.closest('[data-tip]'); if (el) showTip(el); });
        document.addEventListener('mouseout', e => { const el = e.target.closest('[data-tip]'); if (el && !el.contains(e.relatedTarget)) hideTip(); });
        window.addEventListener('scroll', hideTip, { passive: true });

        document.addEventListener('click', e => {
            const tg = e.target.closest('[data-toggle]');
            if (tg) { e.preventDefault(); toggle(tg.dataset.toggle, tg); return; }

            const tab = e.target.closest('[data-tabs] [data-tab]');
            if (tab) { activateTab(tab.closest('[data-tabs]').dataset.tabs, tab.dataset.tab); return; }

            const close = e.target.closest('[data-close-modal]');
            if (close) { const m = close.closest('.bm-modal'); if (m) closeModal(m.id); return; }

            const solBtn = e.target.closest('[data-open-solicitud-software]');
            if (solBtn) {
                e.preventDefault();
                abrirSolicitudSoftware(solBtn.dataset.software || '', solBtn.dataset.tipo || 'Software', solBtn.dataset.sala || 'L-01');
                return;
            }
        });

        function openClassDrawer(info) {
            const drw = document.getElementById('mn-class-drawer');
            if (!drw || !info) return;
            const labs = window.BM_DATA.labs || [];
            const lab = labs.find(l => String(l.id) === String(info.laboratorio_id) || l.codigo === info.lab_codigo) || labs[0] || {};
            const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const cleanDoc = s => String(s ?? '').replace(/^[¿?\uFFFD\s·•\-]+/g, '').replace(/¿+/g, '').trim() || 'Docente Titular';

            const labBadge = document.getElementById('drw-lab-badge');
            const typeBadge = document.getElementById('drw-type-badge');
            const titleEl = document.getElementById('drawer-class-title');
            const labNameEl = document.getElementById('drw-lab-name');
            const docenteEl = document.getElementById('drw-docente');
            const horarioEl = document.getElementById('drw-horario');
            const grupoEl = document.getElementById('drw-grupo');
            const canonEl = document.getElementById('drw-canon');
            const swEl = document.getElementById('drw-software');
            const hwEl = document.getElementById('drw-hardware');
            const btnInspect = document.getElementById('drw-btn-inspect');

            if (labBadge) labBadge.textContent = lab.codigo || info.lab_codigo || 'L-01';
            if (typeBadge) {
                const isEventual = info.tipo === 'eventual' || info.es_eventual;
                typeBadge.textContent = isEventual ? (info.modalidad || 'Reserva Eventual') : 'CLASE FIJA';
                typeBadge.className = isEventual
                    ? 'px-2.5 py-0.5 rounded-lg text-xs font-extrabold border border-[#BAE6FD] bg-[#F0F9FF] text-[#0284C7]'
                    : 'px-2.5 py-0.5 rounded-lg text-xs font-extrabold border border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]';
            }
            if (titleEl) titleEl.textContent = info.materia || 'Sesión Académica';
            if (labNameEl) labNameEl.textContent = (lab.nombre || info.lab_codigo || 'Laboratorio') + ' · ' + (lab.ubicacion || 'Campus TI');
            if (docenteEl) docenteEl.textContent = cleanDoc(info.docente_nombre || lab.docente || 'Docente Titular');
            if (horarioEl) horarioEl.textContent = (info.dia_nombre || info.fecha_label || 'Lunes') + ' · ' + (info.rango || (info.hora_inicio + ' - ' + info.hora_fin));
            if (grupoEl) grupoEl.textContent = 'Grupo ' + (info.grupo || 'SGLTI-TI-801') + ' · ' + (info.modalidad || 'Clase');
            if (canonEl) {
                canonEl.textContent = lab.canon ? (lab.canon_estado || 'Cañón 4K Activo') : 'Sin Cañón Fijo';
                canonEl.className = 'font-extrabold mt-1 block ' + (lab.canon ? 'text-[#047857]' : 'text-[#526E68]');
            }
            if (swEl) {
                const swArr = Array.isArray(lab.software_lista)
                    ? lab.software_lista
                    : (Array.isArray(lab.software) ? lab.software : String(lab.software || '').split(',').map(s => s.trim()).filter(Boolean));
                swEl.innerHTML = swArr.map(s => '<span class="bm-sw-chip">' + esc(s) + '</span>').join('');
            }
            if (hwEl) {
                hwEl.textContent = lab.descripcion_equipo || (Array.isArray(lab.hardware_lista) ? lab.hardware_lista.join(' · ') : String(lab.hardware || 'Estación institucional homologada.'));
            }
            if (btnInspect) {
                btnInspect.onclick = () => {
                    closeClassDrawer();
                    if (window.LabTIPC && window.LabTIPC.abrirMapa) {
                        window.LabTIPC.abrirMapa(lab.id || info.laboratorio_id || 1);
                    }
                };
            }

            drw.classList.remove('hidden');
        }

        function closeClassDrawer() {
            const drw = document.getElementById('mn-class-drawer');
            if (drw) drw.classList.add('hidden');
        }

        // Protección global contra doble clic en formularios tradicionales (login, register, logout, etc.)
        document.addEventListener('submit', e => {
            const form = e.target;
            if (!(form instanceof HTMLFormElement) || e.defaultPrevented) return;
            if (form.dataset.ajaxBound === '1') return;
            if (form.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
            const btn = form.querySelector('button[type="submit"], input[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.classList.add('opacity-70', 'cursor-not-allowed');
                if (btn.tagName === 'BUTTON' && !btn.dataset.keepText) {
                    btn.innerHTML = '<span class="inline-flex items-center justify-center">' + SPINNER_SVG + '<span>Procesando...</span></span>';
                }
            }
        });

        return { openModal, closeModal, closeTop, toggle, activateTab, toast, abrirSolicitudSoftware, openClassDrawer, closeClassDrawer, withSubmitLock, ensureRootBodyLayers };
    })();

    function toggleElement(elementId, iconId = null) {
        const el = document.getElementById(elementId);
        if (!el) return;
        el.classList.toggle('hidden');
        if (iconId) { const ic = document.getElementById(iconId); if (ic) ic.classList.toggle('rotate-180'); }
    }

    window.LabTIPC = (function () {
        const LABS = (window.BM_DATA && window.BM_DATA.labs) || [];
        function getLabs() {
            return (window.BM_DATA && Array.isArray(window.BM_DATA.labs) && window.BM_DATA.labs.length)
                ? window.BM_DATA.labs
                : LABS;
        }
        const PCS = {};
        let pcsHydratedCount = 0;

        function normalizePcId(rawId, fallbackLabId = null) {
            const str = String(rawId ?? '').trim().toUpperCase();
            if (!str) return '';
            const mLabPc = str.match(/^(?:LAB|L)-?0*(\d+)[:\-_\s]+PC-?0*(\d+)$/i);
            if (mLabPc) {
                return 'LAB' + parseInt(mLabPc[1], 10) + '-PC' + String(parseInt(mLabPc[2], 10)).padStart(2, '0');
            }
            if (fallbackLabId) {
                const mPcOnly = str.match(/^PC-?0*(\d+)$/i);
                if (mPcOnly) {
                    return 'LAB' + parseInt(fallbackLabId, 10) + '-PC' + String(parseInt(mPcOnly[1], 10)).padStart(2, '0');
                }
            }
            return str;
        }

        function ensurePcsMap() {
            const currentLabs = (window.BM_DATA && Array.isArray(window.BM_DATA.labs) && window.BM_DATA.labs.length)
                ? window.BM_DATA.labs
                : LABS;
            if (pcsHydratedCount === currentLabs.length && Object.keys(PCS).length >= 200) {
                return PCS;
            }
            pcsHydratedCount = currentLabs.length;
            currentLabs.forEach(l => {
                const labHwList = Array.isArray(l.hardware_lista) && l.hardware_lista.length
                    ? l.hardware_lista
                    : (Array.isArray(l.hardware) ? l.hardware : String(l.hardware || '').split(',').map(s => s.trim()).filter(Boolean));
                const labSwList = Array.isArray(l.software_lista) && l.software_lista.length
                    ? l.software_lista
                    : (Array.isArray(l.software) ? l.software : String(l.software || '').split(',').map(s => s.trim()).filter(Boolean));
                l.hardware = labHwList;
                l.software = labSwList;
                l.hw_detallado = l.hw_detallado || l.specs_detalladas || {
                    cpu: labHwList[0] || 'Intel Core i7-13700 (16 núcleos / 24 hilos)',
                    ram: labHwList[1] || '32 GB DDR5 Dual Channel',
                    gpu: 'Gráficos Integrados / Aceleración por Hardware',
                    almacenamiento: labHwList[2] || '1 TB SSD NVMe PCIe 4.0',
                    monitor: labHwList[3] || 'Monitor 24" IPS Full HD',
                    perifericos: 'Teclado Mecánico y Mouse Óptico Institucional',
                    os: 'Dual Boot: Ubuntu 24.04 LTS / Windows 11 Pro'
                };

                const pcsArr = Array.isArray(l.pcs) && l.pcs.length ? l.pcs : Array.from({ length: 20 }, (_, idx) => {
                    const n = String(idx + 1).padStart(2, '0');
                    return { id: 'LAB' + l.id + '-PC' + n, numero: n, codigo: 'PC-' + n, estado: 'disponible' };
                });
                l.pcs = pcsArr;

                pcsArr.forEach(p => {
                    const pcNumInt = parseInt(p.numero, 10) || parseInt(String(p.codigo || '').replace(/\D+/g, ''), 10) || 1;
                    const numPad = String(pcNumInt).padStart(2, '0');
                    p.id = normalizePcId(p.id || ('LAB' + l.id + '-PC' + numPad), l.id);
                    p.numero = p.numero || numPad;
                    p.codigo = p.codigo || ('PC-' + numPad);
                    p.inventario = p.inventario || ('SGLTI-INV-' + String(l.id).padStart(2, '0') + '-' + String(pcNumInt).padStart(3, '0'));
                    p.lab = l;
                    p.original = p.estado;
                    p.detalle = p.detalle || (p.estado === 'disponible'
                        ? 'Disponible para reserva inmediata'
                        : (p.estado === 'mantenimiento' ? 'No disponible temporalmente · En diagnóstico técnico' : 'En sesión activa'));
                    p.hw = p.hw || l.hw_detallado;
                    p.descripcion_equipo = p.descripcion_equipo || l.descripcion_equipo || '';
                    p.sw_versiones = (p.sw_versiones && p.sw_versiones.length) ? p.sw_versiones : labSwList;
                    PCS[p.id] = p;
                });
            });
            return PCS;
        }

        function getPc(id, fallbackLabId = null) {
            ensurePcsMap();
            const norm = normalizePcId(id, fallbackLabId);
            return PCS[norm] || PCS[id];
        }

        const LABEL = {
            disponible: 'Disponible',
            ocupado: 'Ocupado',
            mantenimiento: 'No disponible',
            reservado: 'Ocupado (Apartado)',
        };
        /* 3 COLORES SEMÁNTICOS PASTEL: VERDE MENTA / ÁMBAR / ROSA-ROJO */
        const BADGE = {
            disponible: 'bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]',
            ocupado: 'bg-[#FFFBEB] text-[#B45309] border border-[#FDE68A]',
            mantenimiento: 'bg-[#FFF1F2] text-[#BE123C] border border-[#FECDD3]',
            reservado: 'bg-[#FFFBEB] text-[#B45309] border border-dashed border-[#F59E0B]',
        };
        let actual = null;
        let hideTimer = null, showTimer = null;
        const canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const $ = id => document.getElementById(id);

        function getImgForState(st) {
            if (st === 'disponible') return window.BM_DATA.assets.pcLibre;
            if (st === 'mantenimiento') return window.BM_DATA.assets.pcNoDisponible;
            return window.BM_DATA.assets.pcOcupada;
        }

        function buildEquipmentDescription(p) {
            if (p.descripcion_equipo) return p.descripcion_equipo;
            if (p.lab && p.lab.descripcion_equipo) return p.lab.descripcion_equipo;
            const hw = p.hw || (p.lab && p.lab.hw_detallado) || {};
            const labHw = (p.lab && p.lab.hardware) || [];
            return 'Estación equipada con procesador ' + (hw.cpu || labHw[0] || 'Intel Core i7') +
                ', memoria ' + (hw.ram || labHw[1] || '32 GB RAM') +
                ', almacenamiento ' + (hw.almacenamiento || labHw[2] || '1 TB SSD NVMe') +
                ' y ' + (hw.monitor || labHw[3] || 'Monitor 24" IPS FHD') + '.';
        }

        function llenarPopover(p) {
            const pop = $('pc-popover');
            if (!pop) return;
            pop.querySelector('[data-pop="codigo"]').textContent = p.lab.codigo + ' · ' + p.codigo;
            pop.querySelector('[data-pop="lab"]').textContent = p.lab.nombre;
            const invEl = pop.querySelector('[data-pop="inv"]');
            if (invEl) invEl.textContent = p.inventario || '';
            pop.querySelector('[data-pop="detalle"]').textContent = p.detalle;
            const b = pop.querySelector('[data-pop="badge"]');
            b.textContent = LABEL[p.estado] || 'Disponible';
            b.className = 'px-2 py-0.5 rounded text-[10px] font-bold ' + (BADGE[p.estado] || BADGE.disponible);
            const descEl = pop.querySelector('[data-pop="descripcion"]');
            if (descEl) descEl.textContent = buildEquipmentDescription(p);
            const btn = pop.querySelector('[data-pc-action="reservar"]');
            const isDocente = (window.BM_DATA && window.BM_DATA.userRole === 'docente');
            btn.disabled = !isDocente && p.estado !== 'disponible';
            pop.querySelector('[data-pop="reservar-label"]').textContent = isDocente ? 'Solicitar laboratorio' : (p.estado === 'disponible' ? 'Apartar PC' : LABEL[p.estado]);
        }

        function mostrarPopover(tile) {
            const p = getPc(tile.dataset.pcId); if (!p) return;
            actual = p;
            const pop = $('pc-popover'); if (!pop) return;
            llenarPopover(p);
            pop.hidden = false;
            pop.style.visibility = 'hidden';
            const r = tile.getBoundingClientRect();
            const w = pop.offsetWidth, h = pop.offsetHeight;
            let left = r.right + 10, top;
            if (left + w > window.innerWidth - 8) left = r.left - w - 10;
            if (left < 8) {
                left = Math.min(Math.max(8, r.left + r.width / 2 - w / 2), window.innerWidth - w - 8);
                top = r.bottom + 8;
                if (top + h > window.innerHeight - 8) top = r.top - h - 8;
            } else {
                top = r.top + r.height / 2 - h / 2;
            }
            top = Math.min(Math.max(8, top), window.innerHeight - h - 8);
            pop.style.left = left + 'px';
            pop.style.top = top + 'px';
            pop.style.visibility = '';
            requestAnimationFrame(() => pop.classList.add('is-open'));
            document.querySelectorAll('.pc-tile.is-active').forEach(t => t.classList.remove('is-active'));
            tile.classList.add('is-active');
        }

        function ocultarPopover(inmediato = false) {
            clearTimeout(showTimer);
            const go = () => {
                const pop = $('pc-popover'); if (!pop) return;
                pop.classList.remove('is-open');
                setTimeout(() => { if (!pop.classList.contains('is-open')) pop.hidden = true; }, 150);
                document.querySelectorAll('.pc-tile.is-active').forEach(t => t.classList.remove('is-active'));
            };
            clearTimeout(hideTimer);
            if (inmediato) go(); else hideTimer = setTimeout(go, 180);
        }

        const pcDetailCache = new Map();
        const proyectorDetailCache = new Map();

        async function fetchPcDetalle(pcId) {
            const normId = normalizePcId(pcId);
            if (pcDetailCache.has(normId)) {
                return pcDetailCache.get(normId);
            }
            const baseEndpoint = (window.BM_DATA && window.BM_DATA.urls && window.BM_DATA.urls.pcDetalle) || '/api/pc-detalle';
            const res = await fetch(baseEndpoint + '/' + encodeURIComponent(normId), {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            if (data && data.success && data.pc) {
                pcDetailCache.set(normId, data);
                const pRef = getPc(normId);
                if (pRef) {
                    pRef.hw = data.pc.hw || pRef.hw || {};
                    pRef.descripcion_equipo = data.pc.descripcion_equipo || pRef.descripcion_equipo || '';
                    pRef.sw_versiones = (Array.isArray(data.pc.software) && data.pc.software.length) ? data.pc.software : pRef.sw_versiones;
                    pRef.inventario = data.pc.inventario || pRef.inventario;
                    pRef.detalle = data.pc.detalle || pRef.detalle;
                }
            }
            return data;
        }

        async function fetchProyectorDetalle(labId) {
            const key = String(labId);
            if (proyectorDetailCache.has(key)) {
                return proyectorDetailCache.get(key);
            }
            const baseProjUrl = (window.BM_DATA && window.BM_DATA.urls && window.BM_DATA.urls.proyectorDetalle) || '/api/proyector-detalle';
            const res = await fetch(baseProjUrl + '/' + encodeURIComponent(key), {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            if (data && data.success && data.proyector) {
                proyectorDetailCache.set(key, data.proyector);
                return data.proyector;
            }
            return null;
        }

        function renderPcHwSwInModal(p) {
            const descBox = $('modal-pc-descripcion-equipo');
            if (descBox) {
                descBox.textContent = buildEquipmentDescription(p);
            }
            const swList = (p.sw_versiones && p.sw_versiones.length) ? p.sw_versiones : ((p.lab && p.lab.software) || []);
            if ($('modal-pc-software')) {
                $('modal-pc-software').innerHTML = swList.map(s => '<span class="bm-sw-chip">' + esc(s) + '</span>').join('');
            }
            if ($('modal-pc-sw-count')) {
                $('modal-pc-sw-count').textContent = swList.length + ' programas';
            }
        }

        async function abrirFicha(id, fallbackLabId = null) {
            let p = (id ? getPc(id, fallbackLabId) : null) || actual;
            if (!p && id) {
                const normId = normalizePcId(id, fallbackLabId);
                const m = normId.match(/^LAB(\d+)-PC(\d+)$/i);
                const inferredLabId = m ? parseInt(m[1], 10) : (parseInt(fallbackLabId, 10) || 1);
                const inferredNum = m ? String(parseInt(m[2], 10)).padStart(2, '0') : '01';
                const labRef = getLabs().find(l => Number(l.id) === inferredLabId) || {
                    id: inferredLabId,
                    codigo: 'L-' + String(inferredLabId).padStart(2, '0'),
                    nombre: 'Laboratorio ' + inferredLabId,
                    ubicacion: 'Edificio de Laboratorios de TI',
                    hardware: [],
                    software: []
                };
                p = {
                    id: normId,
                    numero: inferredNum,
                    codigo: 'PC-' + inferredNum,
                    inventario: 'SGLTI-INV-' + String(inferredLabId).padStart(2, '0') + '-' + String(parseInt(inferredNum, 10)).padStart(3, '0'),
                    estado: 'disponible',
                    detalle: 'Cargando información de estación...',
                    lab: labRef,
                    hw: labRef.hw_detallado || {},
                    sw_versiones: labRef.software || []
                };
                PCS[p.id] = p;
            }
            if (!p) return;
            actual = p;
            ocultarPopover(true);

            $('modal-pc-codigo').textContent = p.lab.codigo + ' · ' + p.codigo;
            $('modal-pc-lab').textContent = p.lab.nombre + ' · ' + p.lab.ubicacion;
            if ($('modal-pc-inv')) $('modal-pc-inv').textContent = p.inventario || ('SGLTI-INV-' + p.id);
            $('modal-pc-detalle').textContent = p.detalle;

            const imgEl = $('modal-pc-img');
            if (imgEl) imgEl.src = getImgForState(p.estado);

            const badge = $('modal-pc-badge');
            badge.textContent = LABEL[p.estado] || 'Disponible';
            badge.className = 'px-2.5 py-0.5 rounded-md text-xs font-bold ' + (BADGE[p.estado] || BADGE.disponible);

            const staffIdInput = $('staff-pc-id');
            const staffSelect = $('staff-pc-select-estado');
            if (staffIdInput) staffIdInput.value = p.id;
            if (staffSelect) staffSelect.value = p.estado === 'reservado' ? 'ocupado' : p.estado;

            const btn = $('btn-reservar-equipo');
            const isDocente = (window.BM_DATA && window.BM_DATA.userRole === 'docente');
            if (isDocente) {
                btn.disabled = false;
                $('btn-reservar-label').textContent = 'Solicitar laboratorio';
            } else {
                btn.disabled = p.estado !== 'disponible';
                $('btn-reservar-label').textContent = p.estado === 'disponible' ? 'Apartar esta computadora' : (p.estado === 'ocupado' ? 'Equipo ocupado' : 'Equipo no disponible');
            }

            renderPcHwSwInModal(p);
            LabTIUI.openModal('pc-detail-modal');
            loadPcWeeklyAvailability(p.id);

            try {
                await fetchPcDetalle(p.id);
                if (actual && actual.id === p.id) {
                    if ($('modal-pc-inv')) $('modal-pc-inv').textContent = p.inventario || ('SGLTI-INV-' + p.id);
                    $('modal-pc-detalle').textContent = p.detalle;
                    renderPcHwSwInModal(p);
                }
            } catch (e) {}
        }

        let selectedPcDate = null;
        let selectedPcHour = null;

        async function loadPcWeeklyAvailability(pcId) {
            const daysEl = $('modal-pc-week-days');
            const slotsEl = $('modal-pc-day-slots');
            const rangeEl = $('modal-pc-week-range');
            if (!daysEl || !slotsEl) return;
            daysEl.innerHTML = '<span class="col-span-6 text-[11px] text-tertiary py-1">Consultando disponibilidad semanal...</span>';
            slotsEl.innerHTML = '';

            try {
                const base = (window.BM_DATA && window.BM_DATA.urls && window.BM_DATA.urls.pcDisponibilidadSemanal) || '/api/pc-disponibilidad-semanal';
                const res = await fetch(base + '/' + encodeURIComponent(pcId), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                if (!res.ok || !data || !data.success || !Array.isArray(data.dias)) {
                    daysEl.innerHTML = '<span class="col-span-6 text-[11px] text-tertiary">No se pudo cargar la disponibilidad semanal.</span>';
                    return;
                }
                if (rangeEl) rangeEl.textContent = data.semana_inicio + ' a ' + data.semana_fin;

                const defaultDay = data.dias.find(d => d.es_hoy && !d.es_pasado) || data.dias.find(d => !d.es_pasado) || data.dias[0];
                selectedPcDate = defaultDay ? defaultDay.fecha : null;
                selectedPcHour = null;

                const renderDaySlots = (dayObj) => {
                    selectedPcDate = dayObj.fecha;
                    daysEl.querySelectorAll('[data-pc-week-day]').forEach(btn => {
                        const isSel = btn.getAttribute('data-pc-week-day') === dayObj.fecha;
                        btn.className = 'py-1.5 px-1 rounded-lg border text-[10px] font-bold transition cursor-pointer flex flex-col items-center ' +
                            (isSel
                                ? 'bg-[#0D4A3E] text-white border-[#0D4A3E]'
                                : (dayObj.es_pasado ? 'bg-slate-100 text-slate-400 border-slate-200' : 'bg-white text-[#0C3B32] border-[#DCEAE5] hover:border-[#0D4A3E]'));
                    });
                    if (dayObj.en_mantenimiento) {
                        slotsEl.innerHTML = '<span class="px-2.5 py-1 rounded-lg bg-[#FFF1F2] border border-[#FECDD3] text-[#BE123C] font-bold">Equipo bloqueado por mantenimiento o incidencia crítica.</span>';
                        return;
                    }
                    slotsEl.innerHTML = (dayObj.slots || []).map(sl => {
                        if (sl.estado === 'libre') {
                            return `<button type="button" data-pick-pc-slot="${esc(sl.hora_inicio)}" class="px-2 py-1 rounded-lg bg-[#ECFDF5] hover:bg-[#0D4A3E] hover:text-white border border-[#A7F3D0] text-[#047857] font-mono font-bold transition cursor-pointer" title="${esc(sl.motivo)}">${esc(sl.hora_inicio)}</button>`;
                        }
                        if (sl.estado === 'ocupado') {
                            return `<span class="px-2 py-1 rounded-lg bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309] font-mono font-bold opacity-85" title="${esc(sl.motivo)}">${esc(sl.hora_inicio)}</span>`;
                        }
                        return `<span class="px-2 py-1 rounded-lg bg-slate-100 border border-slate-200 text-slate-400 font-mono" title="${esc(sl.motivo)}">${esc(sl.hora_inicio)}</span>`;
                    }).join('');

                    slotsEl.querySelectorAll('[data-pick-pc-slot]').forEach(sbtn => {
                        sbtn.addEventListener('click', () => {
                            selectedPcHour = sbtn.getAttribute('data-pick-pc-slot');
                            abrirReserva(selectedPcDate, selectedPcHour);
                        });
                    });
                };

                daysEl.innerHTML = '';
                data.dias.forEach(d => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.setAttribute('data-pc-week-day', d.fecha);
                    btn.innerHTML = `<span>${esc(d.dia_corto)}</span><span class="font-mono text-[9px] opacity-80">${esc(d.fecha_corta)}</span>`;
                    btn.onclick = () => renderDaySlots(d);
                    daysEl.appendChild(btn);
                });
                if (defaultDay) renderDaySlots(defaultDay);
            } catch (e) {
                daysEl.innerHTML = '<span class="col-span-6 text-[11px] text-tertiary">Disponibilidad semanal no disponible.</span>';
            }
        }

        function abrirReserva(presetFecha = null, presetHora = null) {
            if (!actual) return;
            ocultarPopover(true);
            // Si es Docente en su Dashboard, unificar la reserva hacia el flujo único reactivo de reserva de sala por fecha
            if (window.BM_DATA && window.BM_DATA.userRole === 'docente' && window.DocenteCalendario && typeof window.DocenteCalendario.openQuickReserveForLab === 'function') {
                LabTIUI.closeModal('pc-detail-modal');
                window.DocenteCalendario.openQuickReserveForLab(actual.lab.id);
                return;
            }
            if (actual.estado === 'mantenimiento') return;
            if (!window.BM_DATA.loggedIn) {
                $('login-forzoso-pc').textContent = actual.lab.codigo + ' · ' + actual.codigo;
                const link = $('lf-ir-login');
                if (link) link.href = window.BM_DATA.urls.login + '?motivo=reservar&pc=' + encodeURIComponent(actual.id);
                LabTIUI.openModal('modal-login-forzoso');
                return;
            }
            if ($('reserva-pc-nombre')) $('reserva-pc-nombre').textContent = actual.lab.codigo + ' · ' + actual.codigo;
            const estInput = $('reserva-estacion-id');
            if (estInput) estInput.value = actual.id;
            const fechaInput = $('reserva-fecha');
            if (fechaInput && (presetFecha || selectedPcDate)) {
                fechaInput.value = presetFecha || selectedPcDate;
            }
            const horaInput = $('reserva-hora-inicio');
            if (horaInput && (presetHora || selectedPcHour)) {
                horaInput.value = presetHora || selectedPcHour;
            }
            LabTIUI.openModal('modal-reserva-rapida');
        }

        function abrirIncidencia() {
            if (!actual) return;
            ocultarPopover(true);
            if (!window.BM_DATA.loggedIn) {
                $('login-forzoso-pc').textContent = actual.lab.codigo + ' · ' + actual.codigo;
                const link = $('lf-ir-login');
                if (link) link.href = window.BM_DATA.urls.login + '?motivo=reservar&pc=' + encodeURIComponent(actual.id);
                LabTIUI.openModal('modal-login-forzoso');
                return;
            }
            if ($('incidencia-pc-nombre')) $('incidencia-pc-nombre').textContent = actual.lab.codigo + ' · ' + actual.codigo;
            if ($('inc-sala-input')) $('inc-sala-input').value = actual.lab.codigo;
            if ($('inc-pc-input')) $('inc-pc-input').value = actual.codigo;
            LabTIUI.openModal('modal-incidencia-rapida');
        }

        function filtrar(scope, estado) {
            scope.querySelectorAll('[data-pc-filter]').forEach(b => b.classList.toggle('is-active', b.dataset.pcFilter === estado));
            scope.querySelectorAll('.pc-tile').forEach(t => {
                const e = t.dataset.estado === 'reservado' ? 'ocupado' : t.dataset.estado;
                t.classList.toggle('is-dimmed', estado !== 'todos' && e !== estado);
            });
        }

        function renderLazyLabPanel(labId) {
            const panel = document.querySelector('#mapa-modal-panels [data-lazy-lab="' + labId + '"]');
            if (!panel || panel.dataset.rendered === '1') return;
            ensurePcsMap();
            const l = getLabs().find(x => String(x.id) === String(labId));
            if (!l) return;
            panel.dataset.rendered = '1';

            const swChips = (l.software || []).map(sw => '<span class="bm-sw-chip">' + esc(sw) + '</span>').join('');
            const descEquipo = l.descripcion_equipo || ((l.hardware || []).join(' · '));
            const pcsHtml = (l.pcs || []).map(pc => {
                const imgSrc = getImgForState(pc.estado);
                const stUi = LABEL[pc.estado] || 'Ocupado';
                return '<button type="button" class="pc-tile pc-tile--full" data-pc-id="' + esc(pc.id) + '" data-estado="' + esc(pc.estado) + '" aria-label="' + esc(pc.codigo + ' · ' + stUi + ' · ' + l.codigo) + '">' +
                    '<span class="pc-tile__top"><span class="pc-tile__code">' + esc(pc.codigo) + '</span><span class="pc-tile__led"></span></span>' +
                    '<img src="' + esc(imgSrc) + '" alt="' + esc(pc.codigo) + '" loading="lazy" decoding="async" class="w-14 h-11 object-contain pointer-events-none select-none pc-tile__img">' +
                    '<span class="pc-tile__status">' + esc(stUi) + '</span>' +
                '</button>';
            }).join('');

            panel.innerHTML =
                '<div class="space-y-4">' +
                    '<div class="p-4 bg-surface-container-low rounded-xl border border-surface-container-highest flex flex-col lg:flex-row lg:items-center justify-between gap-3">' +
                        '<div class="flex items-center gap-3.5 min-w-0">' +
                            '<div class="w-12 h-12 rounded-xl bg-primary text-on-primary flex items-center justify-center font-extrabold text-sm shrink-0 font-mono">' + esc(l.codigo) + '</div>' +
                            '<div class="min-w-0">' +
                                '<div class="flex flex-wrap items-center gap-2">' +
                                    '<h3 class="text-base font-bold text-on-surface truncate">' + esc(l.nombre) + '</h3>' +
                                    '<span class="px-2.5 py-0.5 text-[11px] rounded-md font-bold ' + esc(l.badge_color || 'bg-[#FFFBEB] text-[#B45309] border border-[#EAB308]/60') + '">' + esc(l.badge) + '</span>' +
                                '</div>' +
                                '<div class="text-xs text-on-surface-variant flex flex-wrap items-center gap-x-3 gap-y-1 mt-1">' +
                                    '<span>' + esc(l.ubicacion) + ' (' + esc(l.planta) + ')</span>' +
                                    '<span class="text-outline-variant">·</span>' +
                                    '<span>Docente: <strong class="text-on-surface">' + esc(l.docente) + '</strong> (' + esc(l.asignatura) + ' · ' + esc(l.grupo) + ')</span>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="mn-legend-capsule shrink-0">' +
                            '<span class="mn-legend-item"><span class="mn-legend-dot mn-legend-dot--free"></span><span>Equipos disponibles (<strong class="font-mono text-status-available">' + (l.conteo ? l.conteo.disponible : 0) + '</strong>)</span></span>' +
                            '<span class="mn-legend-item"><span class="mn-legend-dot mn-legend-dot--busy"></span><span>Ocupados (<strong class="font-mono text-status-occupied">' + (l.conteo ? l.conteo.ocupado : 0) + '</strong>)</span></span>' +
                            '<span class="mn-legend-item"><span class="mn-legend-dot mn-legend-dot--down"></span><span>No disponibles (<strong class="font-mono text-status-unavailable">' + (l.conteo ? l.conteo.mantenimiento : 0) + '</strong>)</span></span>' +
                        '</div>' +
                    '</div>' +
                    '<div class="p-4 bg-surface-container-low border border-surface-container-highest rounded-xl text-xs grid grid-cols-1 md:grid-cols-3 gap-4">' +
                        '<div>' +
                            '<span class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-tertiary mb-1.5">Sesión Actual</span>' +
                            '<p class="font-bold text-on-surface">' + esc(l.asignatura) + '</p>' +
                            '<p class="text-on-surface-variant mt-0.5">' + esc(l.docente) + ' · Grupo ' + esc(l.grupo) + '</p>' +
                            '<p class="font-mono text-[11px] text-primary font-semibold mt-1">Próximo cambio: ' + esc(l.proximo_cambio || '11:00 h') + '</p>' +
                        '</div>' +
                        '<div class="md:col-span-2">' +
                            '<span class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-tertiary mb-1.5">Descripción de los Equipos</span>' +
                            '<p class="text-on-surface font-semibold leading-relaxed">' + esc(descEquipo) + '</p>' +
                            '<div class="flex flex-wrap gap-1.5 mt-2">' + swChips + '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="relative bg-surface-container-lowest border border-surface-container-highest rounded-2xl p-4 sm:p-6">' +
                        '<div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-5 border-b border-surface-container-highest text-xs font-bold text-on-surface-variant">' +
                            '<div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-surface-container-low border border-surface-container-highest text-on-surface"><span>Estrado Docente y Pizarrón (' + esc(l.canon_estado) + ')</span></div>' +
                            '<span class="font-mono text-[11px] font-bold text-primary">' + esc(l.nombre) + ' · 20 equipos</span>' +
                        '</div>' +
                        '<div class="pc-grid pc-grid--full" data-lab-grid="' + esc(l.id) + '">' + pcsHtml + '</div>' +
                    '</div>' +
                '</div>';
        }

        document.addEventListener('bm:tab', e => {
            if (e.detail && e.detail.group === 'mapa-modal') {
                renderLazyLabPanel(e.detail.key);
            }
        });

        function abrirMapa(lab, pcId = null, filtro = 'todos') {
            const labsArr = getLabs();
            let l = labsArr.find(x => x.id == lab || x.codigo === lab);
            if (!l && lab !== null && lab !== undefined && !isNaN(parseInt(lab, 10))) {
                const idx = parseInt(lab, 10);
                if (labsArr[idx]) l = labsArr[idx];
            }
            if (!l) l = labsArr[0];
            if (!l) return;
            renderLazyLabPanel(l.id);
            LabTIUI.activateTab('mapa-modal', l.id);
            const modal = $('modal-mapa-labs');
            filtrar(modal.querySelector('[data-pc-scope]') || modal, filtro);
            LabTIUI.openModal('modal-mapa-labs');
            if (pcId) {
                setTimeout(() => {
                    const t = modal.querySelector('[data-pc-id="' + pcId + '"]');
                    if (t) { t.scrollIntoView({ block: 'center', behavior: 'smooth' }); t.classList.add('is-highlight'); setTimeout(() => t.classList.remove('is-highlight'), 3200); }
                }, 80);
            }
        }

        document.addEventListener('click', e => {
            const f = e.target.closest('[data-pc-filter]');
            if (f) { filtrar(f.closest('[data-pc-scope]') || document, f.dataset.pcFilter); return; }

            const m = e.target.closest('[data-open-map]');
            if (m) { e.preventDefault(); abrirMapa(m.dataset.openMap, m.dataset.pc || null, m.dataset.filter || 'todos'); return; }

            const a = e.target.closest('[data-pc-action]');
            if (a) {
                const act = a.dataset.pcAction;
                if (act === 'reservar') abrirReserva();
                else if (act === 'incidencia') abrirIncidencia();
                else if (act === 'ficha') abrirFicha(actual && actual.id);
                return;
            }

            const tile = e.target.closest('[data-pc-id], [data-open-pc]');
            if (tile && !tile.classList.contains('bm-3d-desk-unit')) {
                const targetPcId = tile.dataset.pcId || tile.dataset.openPc;
                if (!targetPcId) return;
                const picker = tile.closest('[data-pc-picker]');
                const p = getPc(targetPcId);
                if (picker) {
                    picker.querySelectorAll('.pc-tile.is-picked').forEach(t => t.classList.remove('is-picked'));
                    tile.classList.add('is-picked');
                    document.dispatchEvent(new CustomEvent('bm:pc-pick', { detail: { pc: p, lab: p ? p.lab : null } }));
                    return;
                }
                e.preventDefault();
                abrirFicha(targetPcId);
            }
        });

        if (canHover) {
            document.addEventListener('mouseover', e => {
                const tile = e.target.closest('.pc-tile[data-pc-id]');
                if (tile && !tile.closest('[data-pc-picker]')) {
                    clearTimeout(hideTimer); clearTimeout(showTimer);
                    showTimer = setTimeout(() => mostrarPopover(tile), 90);
                    return;
                }
                if (e.target.closest('#pc-popover')) clearTimeout(hideTimer);
            });
            document.addEventListener('mouseout', e => {
                const from = e.target.closest('.pc-tile[data-pc-id], #pc-popover');
                if (!from) return;
                const to = e.relatedTarget;
                if (to && (to.closest && (to.closest('#pc-popover') || to.closest('.pc-tile[data-pc-id]') === from))) return;
                clearTimeout(showTimer);
                ocultarPopover();
            });
            window.addEventListener('scroll', () => ocultarPopover(true), { passive: true });
        }

        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') { ocultarPopover(true); LabTIUI.closeTop(); }
        });

        function actualizarVisualPc(pcId, nuevoEstado) {
            const p = getPc(pcId);
            if (p) {
                p.estado = nuevoEstado;
            }
            document.querySelectorAll('.pc-tile[data-pc-id="' + pcId + '"]').forEach(tile => {
                tile.dataset.estado = nuevoEstado;
                tile.setAttribute('data-estado', nuevoEstado);
                const stText = tile.querySelector('.pc-tile__status');
                if (stText) stText.textContent = LABEL[nuevoEstado] || nuevoEstado;
                const img = tile.querySelector('.pc-tile__img');
                if (img) img.src = getImgForState(nuevoEstado);
                const led = tile.querySelector('.pc-tile__led');
                if (led) {
                    led.style.background = nuevoEstado === 'disponible' ? '#94ECBE' : (nuevoEstado === 'mantenimiento' ? '#EF4444' : '#F59E0B');
                }
            });
            document.querySelectorAll('.bm-3d-desk-unit[data-pc-id="' + pcId + '"] .bm-3d-monitor').forEach(mon => {
                mon.className = 'bm-3d-monitor is-' + nuevoEstado;
            });
            window.dispatchEvent(new CustomEvent('labti:pc-updated', { detail: { pcId, estado: nuevoEstado } }));
        }

        function getCsrfToken(formData = null) {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                (formData && formData.get('_token')) || '';
        }

        // Interceptar form-staff-pc-estado con AJAX reactivo, bloqueo anti-doble clic y toast
        const staffForm = $('form-staff-pc-estado');
        if (staffForm) {
            staffForm.dataset.ajaxBound = '1';
            staffForm.addEventListener('submit', function (e) {
                e.preventDefault();
                LabTIUI.withSubmitLock(this, async () => {
                    const formData = new FormData(this);
                    const pcId = formData.get('estacion_id');
                    const nuevoEstado = formData.get('estado');
                    try {
                        const res = await fetch(this.action, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-CSRF-TOKEN': getCsrfToken(formData),
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data && data.success) {
                            actualizarVisualPc(data.estacion_id || pcId, data.estado || nuevoEstado);
                            LabTIUI.closeModal('pc-detail-modal');
                        }
                    } catch (err) {
                    }
                }, 'Aplicando...');
            });
        }

        // Interceptar form-incidencia-rapida con AJAX reactivo y bloqueo anti-doble clic
        const incForm = $('form-incidencia-rapida');
        if (incForm) {
            incForm.dataset.ajaxBound = '1';
            incForm.addEventListener('submit', function (e) {
                e.preventDefault();
                LabTIUI.withSubmitLock(this, async () => {
                    const formData = new FormData(this);
                    const salaCode = formData.get('sala') || 'L-01';
                    const pcCode = formData.get('pc') || 'PC-01';
                    const labFound = LABS.find(l => l.codigo === salaCode);
                    const pcIdTarget = (labFound ? ('LAB' + labFound.id) : 'LAB1') + '-' + pcCode.replace('-', '');
                    try {
                        const res = await fetch(this.action, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-CSRF-TOKEN': getCsrfToken(formData),
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.status === 401) {
                            LabTIUI.closeModal('modal-incidencia-rapida');
                            LabTIUI.openModal('modal-login-forzoso');
                            LabTIUI.toast((data && data.message) || 'Debes iniciar sesión para reportar una falla.', 'error');
                        } else if (res.ok && data && data.success) {
                            actualizarVisualPc(pcIdTarget, 'mantenimiento');
                            LabTIUI.closeModal('modal-incidencia-rapida');
                            LabTIUI.closeModal('pc-detail-modal');
                            LabTIUI.toast(data.message || 'Fallo reportado exitosamente.', 'ok');
                        } else {
                            LabTIUI.toast((data && data.message) || 'No fue posible registrar el reporte.', 'error');
                        }
                    } catch (err) {
                        LabTIUI.toast('No fue posible enviar el reporte técnico.', 'error');
                    }
                }, 'Enviando...');
            });
        }

        // Interceptar form-reserva-rapida con AJAX reactivo, bloqueo anti-doble clic y toast
        const resForm = $('form-reserva-rapida');
        if (resForm) {
            resForm.dataset.ajaxBound = '1';
            resForm.addEventListener('submit', function (e) {
                e.preventDefault();
                LabTIUI.withSubmitLock(this, async () => {
                    const formData = new FormData(this);
                    const pcId = formData.get('estacion_id');
                    const pObj = getPc(pcId);
                    if (pObj && pObj.lab && !formData.get('laboratorio_id')) {
                        formData.append('laboratorio_id', pObj.lab.id);
                    }
                    try {
                        const res = await fetch(this.action, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-CSRF-TOKEN': getCsrfToken(formData),
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.status === 401) {
                            LabTIUI.closeModal('modal-reserva-rapida');
                            LabTIUI.openModal('modal-login-forzoso');
                            LabTIUI.toast((data && data.message) || 'Debes iniciar sesión para realizar una reserva.', 'error');
                        } else if (res.ok && data && data.success) {
                            actualizarVisualPc(data.estacion_id || pcId, 'ocupado');
                            LabTIUI.closeModal('modal-reserva-rapida');
                            LabTIUI.closeModal('pc-detail-modal');
                            LabTIUI.toast(data.message || 'Estación apartada exitosamente.', 'ok');
                        } else {
                            LabTIUI.toast((data && data.message) || 'No fue posible apartar la estación.', 'error');
                        }
                    } catch (err) {
                        LabTIUI.toast('No fue posible procesar la reserva de la estación.', 'error');
                    }
                }, 'Apartando...');
            });
        }

        // Interceptar form-solicitar-software con AJAX reactivo, bloqueo anti-doble clic y toast
        const solSwForm = $('form-solicitar-software');
        if (solSwForm) {
            solSwForm.dataset.ajaxBound = '1';
            solSwForm.addEventListener('submit', function (e) {
                e.preventDefault();
                LabTIUI.withSubmitLock(this, async () => {
                    const formData = new FormData(this);
                    try {
                        const res = await fetch(this.action, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-CSRF-TOKEN': getCsrfToken(formData),
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data && data.success) {
                            this.reset();
                            LabTIUI.closeModal('modal-solicitar-software');
                            LabTIUI.toast(data.message || 'Solicitud enviada correctamente.', 'ok');
                        } else {
                            LabTIUI.toast((data && data.message) || 'No fue posible enviar la solicitud.', 'error');
                        }
                    } catch (err) {
                        LabTIUI.toast('Error al enviar la solicitud de recurso.', 'error');
                    }
                }, 'Enviando...');
            });
        }

        // Liberación Anticipada de PC (Admin y Encargado) vía POST /estaciones/{id}/liberar
        window.liberarPcAnticipada = async function (estacionId, btnEl = null) {
            if (!estacionId) return;
            const token = getCsrfToken();
            if (btnEl) btnEl.disabled = true;
            try {
                const res = await fetch('/estaciones/' + encodeURIComponent(estacionId) + '/liberar', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ estacion_id: estacionId })
                });
                const data = await res.json();
                if (res.ok && data && data.success) {
                    const uiPcId = data.estacion_id || estacionId;
                    actualizarVisualPc(uiPcId, 'disponible');

                    // Actualizar contadores KPI en vivo (Encargado / Admin / Global)
                    if (data.totales) {
                        ['enc-kpi-disp', 'adm-kpi-disp'].forEach(id => {
                            const el = document.getElementById(id);
                            if (el && data.totales.disponible !== undefined) el.textContent = data.totales.disponible;
                        });
                        ['enc-kpi-ocup', 'adm-kpi-ocup'].forEach(id => {
                            const el = document.getElementById(id);
                            if (el && data.totales.ocupado !== undefined) el.textContent = data.totales.ocupado;
                        });
                    }
                    if (data.laboratorio_id && data.libres_lab !== undefined) {
                        document.querySelectorAll('[data-lab-free-count="' + data.laboratorio_id + '"]').forEach(el => {
                            el.textContent = data.libres_lab;
                        });
                        document.querySelectorAll('[data-lab-busy-count="' + data.laboratorio_id + '"]').forEach(el => {
                            if (data.ocupadas_lab !== undefined) el.textContent = data.ocupadas_lab;
                        });
                    }

                    // Remover o actualizar fila en listas de estaciones ocupadas
                    ['enc-oc-row-' + uiPcId, 'adm-oc-row-' + uiPcId].forEach(rowId => {
                        const r = document.getElementById(rowId);
                        if (r) r.remove();
                    });
                    if (btnEl) {
                        const rowCard = btnEl.closest('[data-occupied-row]');
                        if (rowCard) rowCard.remove();
                    }

                    // Actualizar contadores de filas ocupadas mostradas
                    ['enc-occupied-count-badge', 'adm-occupied-count-badge'].forEach(bId => {
                        const badge = document.getElementById(bId);
                        if (badge) {
                            const listId = bId.startsWith('enc') ? 'enc-occupied-stations-list' : 'adm-occupied-stations-list';
                            const listEl = document.getElementById(listId);
                            const remaining = listEl ? listEl.querySelectorAll('[data-occupied-row]').length : 0;
                            badge.textContent = remaining + ' en uso';
                        }
                    });

                    LabTIUI.closeModal('pc-detail-modal');
                }
            } catch (err) {
            } finally {
                if (btnEl) btnEl.disabled = false;
            }
        };

        function renderGridInto(containerEl, labId) {
            if (!containerEl || containerEl.dataset.rendered === '1') return;
            ensurePcsMap();
            const l = getLabs().find(x => String(x.id) === String(labId) || x.codigo === labId);
            if (!l) return;
            containerEl.dataset.rendered = '1';
            const pcsHtml = (l.pcs || []).map(pc => {
                const imgSrc = getImgForState(pc.estado);
                const stUi = LABEL[pc.estado] || 'Ocupado';
                return '<button type="button" class="pc-tile pc-tile--full" data-pc-id="' + esc(pc.id) + '" data-estado="' + esc(pc.estado) + '" aria-label="' + esc(pc.codigo + ' · ' + stUi + ' · ' + l.codigo) + '">' +
                    '<span class="pc-tile__top"><span class="pc-tile__code">' + esc(pc.codigo) + '</span><span class="pc-tile__led"></span></span>' +
                    '<img src="' + esc(imgSrc) + '" alt="' + esc(pc.codigo) + '" loading="lazy" decoding="async" class="w-14 h-11 object-contain pointer-events-none select-none pc-tile__img">' +
                    '<span class="pc-tile__status">' + esc(stUi) + '</span>' +
                '</button>';
            }).join('');
            containerEl.innerHTML = '<div class="pc-grid pc-grid--full" data-lab-grid="' + esc(l.id) + '">' + pcsHtml + '</div>';
        }

        async function abrirFichaProyector(labIdentifier) {
            const labsArr = getLabs();
            const l = labsArr.find(x => String(x.id) === String(labIdentifier) || x.codigo === labIdentifier || x.etiqueta === labIdentifier) || labsArr[0];
            if (!l) return;

            function paintProjectorModal(info) {
                const hasCanon = Boolean(info.activo);
                if ($('proj-modal-lab-badge')) {
                    $('proj-modal-lab-badge').textContent = (info.lab_etiqueta || l.etiqueta || ('LAB ' + l.id)) + ' · ' + (info.lab_codigo || l.codigo || 'L-01');
                }
                if ($('proj-modal-title')) {
                    $('proj-modal-title').textContent = 'Proyector / Cañón · ' + (info.lab_corto || l.corto || l.nombre || l.codigo);
                }

                const stBadge = $('proj-modal-status-badge');
                const iconBox = $('proj-modal-icon-box');
                if (stBadge) {
                    stBadge.textContent = info.estado_label || (hasCanon ? 'Activo · En línea' : 'Inactivo · Fuera de línea');
                    stBadge.className = hasCanon
                        ? 'px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]'
                        : 'px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-[#FFF1F2] text-[#BE123C] border border-[#FECDD3]';
                }
                if (iconBox) {
                    iconBox.className = hasCanon
                        ? 'w-11 h-11 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] flex items-center justify-center shrink-0'
                        : 'w-11 h-11 rounded-xl bg-[#FFF1F2] border border-[#FECDD3] text-[#BE123C] flex items-center justify-center shrink-0';
                }

                if ($('proj-modal-model')) $('proj-modal-model').textContent = info.modelo || 'Cargando modelo...';
                if ($('proj-modal-res')) $('proj-modal-res').textContent = info.resolucion || 'Consultando...';
                if ($('proj-modal-hours')) {
                    $('proj-modal-hours').textContent = info.horas_uso !== undefined
                        ? (Number(info.horas_uso).toLocaleString('es-MX') + ' h / ' + Number(info.horas_max || 20000).toLocaleString('es-MX') + ' h')
                        : 'Consultando...';
                }
                if ($('proj-modal-conn')) $('proj-modal-conn').textContent = info.conectividad || ('VLAN ' + (l.red || '192.168.10.0/24'));
                if ($('proj-modal-reports')) $('proj-modal-reports').textContent = info.reportes_texto || 'Consultando reportes en BD...';

                const lampPill = $('proj-modal-lamp-pill');
                if (lampPill) {
                    const pct = info.vida_pct ?? (hasCanon ? 92 : 35);
                    lampPill.textContent = hasCanon ? ('Láser ' + pct + '%') : ('Lámpara ' + pct + '%');
                    lampPill.className = hasCanon
                        ? 'px-2.5 py-1 rounded-lg font-mono text-[11px] font-extrabold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] shrink-0'
                        : 'px-2.5 py-1 rounded-lg font-mono text-[11px] font-extrabold bg-[#FFF1F2] text-[#BE123C] border border-[#FECDD3] shrink-0';
                }
            }

            paintProjectorModal({
                activo: Boolean(l.canon),
                lab_etiqueta: l.etiqueta,
                lab_codigo: l.codigo,
                lab_corto: l.corto || l.nombre,
                modelo: 'Consultando ficha...',
                resolucion: 'Consultando...',
                conectividad: 'VLAN ' + (l.red || '192.168.10.0/24'),
                reportes_texto: 'Consultando reportes en base de datos...',
                vida_pct: l.canon ? 94 : 38
            });

            const btnReport = $('proj-modal-btn-report');
            if (btnReport) {
                btnReport.onclick = () => {
                    LabTIUI.closeModal('projector-detail-modal');
                    if (!window.BM_DATA.loggedIn) {
                        if ($('login-forzoso-pc')) $('login-forzoso-pc').textContent = l.codigo + ' · CAÑÓN-4K';
                        const link = $('lf-ir-login');
                        if (link) link.href = window.BM_DATA.urls.login + '?motivo=reservar';
                        LabTIUI.openModal('modal-login-forzoso');
                        return;
                    }
                    if ($('incidencia-pc-nombre')) $('incidencia-pc-nombre').textContent = l.codigo + ' · CAÑÓN-4K';
                    if ($('inc-sala-input')) $('inc-sala-input').value = l.codigo;
                    if ($('inc-pc-input')) $('inc-pc-input').value = 'CAÑÓN-01';
                    LabTIUI.openModal('modal-incidencia-rapida');
                };
            }

            LabTIUI.openModal('projector-detail-modal');

            try {
                const projData = await fetchProyectorDetalle(l.id);
                if (projData) {
                    paintProjectorModal(projData);
                }
            } catch (err) {
                const hasCanon = Boolean(l.canon);
                const labNum = parseInt(l.id, 10) || 1;
                paintProjectorModal({
                    activo: hasCanon,
                    modelo: hasCanon ? 'Epson PowerLite L530U Laser' : 'Epson PowerLite U50 WUXGA',
                    resolucion: hasCanon ? '4K WUXGA (1920×1200) · 5,200 lm' : 'WUXGA (1920×1200) · 4,200 lm',
                    horas_uso: hasCanon ? (820 + labNum * 115) : (4150 + labNum * 85),
                    horas_max: hasCanon ? 20000 : 10000,
                    vida_pct: hasCanon ? Math.max(74, 98 - labNum * 2) : Math.max(18, 42 - labNum * 2),
                    conectividad: hasCanon ? ('HDMI 2.0 · HDBaseT · VLAN ' + (l.red || '192.168.10.0/24')) : ('HDMI 1.4 · Red en espera (' + l.codigo + ')'),
                    reportes_texto: hasCanon ? '0 reportes activos · Lente y filtro calibrados' : '1 reporte registrado · En revisión preventiva'
                });
            }
        }

        return { abrirFicha, abrirFichaProyector, abrirMapa, renderGridInto, filtrar, LABS, get PCS() { return ensurePcsMap(); }, LABEL, actualizarVisualPc, fetchPcDetalle, fetchProyectorDetalle };
    })();

@unless($isPrivateDashboard)
    // Navegación Instantánea con Prefetch en Memoria (exclusiva del portal público)
    window.LabTINav = (function () {
        const cache = new Map();
        const TTL = 20000;
        let navController = null;

        function isNavigableLink(a) {
            if (!a || !a.href) return false;
            if (a.target || a.hasAttribute('download') || a.hasAttribute('data-no-instant')) return false;
            if (a.getAttribute('href') && a.getAttribute('href').startsWith('#')) return false;
            if (document.querySelector('meta[name="shell-type"][content="private_dashboard"]')) return false;
            try {
                const u = new URL(a.href, window.location.origin);
                if (u.origin !== window.location.origin) return false;
                if (u.pathname === '/logout' || u.pathname === '/login' || u.pathname === '/register' || u.pathname.startsWith('/panel')) return false;
                if (u.pathname === window.location.pathname && u.search === window.location.search && u.hash) return false;
                return true;
            } catch (e) {
                return false;
            }
        }

        function prefetch(url) {
            const entry = cache.get(url);
            if (entry && (Date.now() - entry.ts < TTL)) return entry.promise;
            const promise = fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'X-LabTI-Prefetch': '1' }
            }).then(r => {
                if (!r.ok || r.redirected) {
                    cache.delete(url);
                    return null;
                }
                return r.text();
            }).catch(() => {
                cache.delete(url);
                return null;
            });
            cache.set(url, { ts: Date.now(), promise });
            return promise;
        }

        async function navigateTo(url, push = true) {
            if (navController) navController.abort();
            navController = new AbortController();

            try {
                let html = null;
                const cached = cache.get(url);
                if (cached && (Date.now() - cached.ts < TTL)) {
                    html = await cached.promise;
                }
                if (!html) {
                    const res = await fetch(url, {
                        method: 'GET',
                        credentials: 'same-origin',
                        signal: navController.signal
                    });
                    if (!res.ok || res.redirected) {
                        window.location.href = res.url || url;
                        return;
                    }
                    html = await res.text();
                }

                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newMain = doc.querySelector('main');
                const newHeader = doc.querySelector('header');
                const curMain = document.querySelector('main');
                const curHeader = document.querySelector('header');

                if (!newMain || !curMain || !doc.getElementById('pc-popover')) {
                    window.location.href = url;
                    return;
                }

                // Detener y limpiar el motor 3D WebGL antes de cambiar de vista para no consumir CPU/GPU en segundo plano
                if (window.LabTI3D && typeof window.LabTI3D.destroy === 'function') {
                    window.LabTI3D.destroy();
                }

                while (window.LabTIUI && window.LabTIUI.closeTop && window.LabTIUI.closeTop()) {}
                document.title = doc.title || document.title;

                if (newHeader && curHeader) {
                    curHeader.replaceWith(newHeader);
                    if (typeof window.syncThemeToggleLabels === 'function') window.syncThemeToggleLabels();
                    if (typeof window.applyDesktopViewportMode === 'function') {
                        window.applyDesktopViewportMode(document.documentElement.getAttribute('data-desktop-view') === '1');
                    }
                    if (typeof window.syncNavDropdownTriggers === 'function') window.syncNavDropdownTriggers();
                }
                curMain.replaceWith(newMain);

                // Ejecutar scripts inline de la nueva vista
                newMain.querySelectorAll('script').forEach(oldScript => {
                    const s = document.createElement('script');
                    Array.from(oldScript.attributes).forEach(attr => s.setAttribute(attr.name, attr.value));
                    s.textContent = oldScript.textContent;
                    oldScript.replaceWith(s);
                });

                if (push) {
                    window.history.pushState({ labti: true }, '', url);
                    window.scrollTo({ top: 0, behavior: 'instant' });
                }
            } catch (err) {
                if (err && err.name === 'AbortError') return;
                window.location.href = url;
            }
        }

        document.addEventListener('mouseover', (e) => {
            const a = e.target.closest('a[href]');
            if (isNavigableLink(a)) prefetch(a.href);
        }, { passive: true });

        document.addEventListener('click', (e) => {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            const a = e.target.closest('a[href]');
            if (!isNavigableLink(a)) return;
            e.preventDefault();
            navigateTo(a.href, true);
        });

        window.addEventListener('popstate', () => {
            navigateTo(window.location.href, false);
        });

        window.addEventListener('labti:pc-updated', () => cache.clear());

        return { prefetch, navigateTo, clearCache: () => cache.clear() };
    })();
@endunless
</script>
