@extends('layouts.public')

@section('title', 'Horarios Semanales Interactivos · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
@php
    $labs = $laboratorios ?? $bmLabs ?? [];
    $labsSummary = $labsResumen ?? \App\Support\CatalogoLaboratorios::resumenSalasLigero();
    $fijos = $horariosFijos ?? $bmHorariosFijosJs ?? [];
    $eventuales = $reservasEventuales ?? $bmReservasEventualesJs ?? [];
    $horas = $bloquesHora ?? ['07:00','08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00'];
    $diasMap = $diasEscolares ?? [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado'];
    $labInicialId = is_numeric($labSeleccionado ?? null) ? (int)$labSeleccionado : (int)($labsSummary[0]['id'] ?? 1);
    $validLabIds = array_map(fn($l) => (int)$l['id'], $labsSummary);
    if (!in_array($labInicialId, $validLabIds, true)) {
        $labInicialId = (int)($labsSummary[0]['id'] ?? 1);
    }
@endphp

<div class="space-y-5 pb-10">

    {{-- ── ENCABEZADO COMPACTO Y KPIs ── --}}
    <div class="rounded-2xl border border-[#99D5C9] bg-white p-4 sm:p-6 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1 min-w-0">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider border border-[#99F6E4] bg-[#CCFBF1] text-[#0F766E]">
                <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Calendario Semanal en Tiempo Real</span>
            </span>
            <h1 class="text-lg sm:text-2xl font-black tracking-tight text-[#0C3B32] flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-[#CCFBF1] border border-[#5EEAD4] text-[#0F766E] inline-flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </span>
                <span>Horarios de Laboratorios (07:00 a 20:00)</span>
            </h1>
            <p class="text-xs text-[#526E68]">
                Toca cualquier bloque ocupado para ver el detalle completo o una celda disponible para solicitar el laboratorio.
            </p>
        </div>

        <div class="grid grid-cols-3 gap-2 sm:gap-3 shrink-0 font-mono">
            <div class="px-3 py-2 rounded-xl border border-[#6EE7B7] bg-[#D1FAE5] text-center">
                <span id="pub-kpi-libres" class="text-lg sm:text-xl font-black leading-none block text-[#065F46]">0</span>
                <span class="text-[10px] font-sans font-extrabold uppercase text-[#065F46] mt-1 block">Disponibles</span>
            </div>
            <div class="px-3 py-2 rounded-xl border border-[#5EEAD4] bg-[#CCFBF1] text-center">
                <span id="pub-kpi-fijos" class="text-lg sm:text-xl font-black leading-none block text-[#0F766E]">0</span>
                <span class="text-[10px] font-sans font-extrabold uppercase text-[#0F766E] mt-1 block">Fijas</span>
            </div>
            <div class="px-3 py-2 rounded-xl border border-[#7DD3FC] bg-[#E0F2FE] text-center">
                <span id="pub-kpi-eventuales" class="text-lg sm:text-xl font-black leading-none block text-[#0369A1]">0</span>
                <span class="text-[10px] font-sans font-extrabold uppercase text-[#0369A1] mt-1 block">Reservas</span>
            </div>
        </div>
    </div>

    {{-- ── CONTROLES SUPERIORES: SELECTOR DE LABORATORIO + NAVEGACIÓN DE SEMANA ── --}}
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-4 sm:p-5 shadow-xs space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            {{-- Selector de laboratorio (Dropdown compacto en móvil + pills en escritorio) --}}
            <div class="flex items-center gap-2 min-w-0 flex-1">
                <label for="pub-lab-select" class="text-[11px] font-extrabold uppercase tracking-wider text-[#0D4A3E] shrink-0">Lab:</label>
                <select id="pub-lab-select"
                        onchange="window.PublicScheduleGrid.selectLab(this.value)"
                        class="md:hidden w-full h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-extrabold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                    @foreach($labsSummary as $l)
                        <option value="{{ $l['id'] }}" {{ (int)$l['id'] === $labInicialId ? 'selected' : '' }}>
                            {{ $l['codigo'] }} · {{ $l['nombre_corto'] }}
                        </option>
                    @endforeach
                </select>
                <div class="hidden md:flex flex-wrap items-center gap-1.5" id="pub-lab-selector">
                    @foreach($labsSummary as $l)
                        <button type="button"
                                data-lab-btn="{{ $l['id'] }}"
                                onclick="window.PublicScheduleGrid.selectLab({{ $l['id'] }})"
                                class="px-3 py-1.5 rounded-xl text-xs font-mono font-extrabold border transition cursor-pointer {{ (int)$l['id'] === $labInicialId ? 'bg-[#0D4A3E] text-white border-[#0D4A3E]' : 'bg-[#F8FBFA] text-[#0C3B32] border-[#DCEAE5] hover:bg-[#EFF7F4]' }}">
                            {{ $l['codigo'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Controles para cambiar de semana (4 semanas / 1 mes) --}}
            <div class="flex items-center justify-between md:justify-end gap-1.5 shrink-0">
                <button type="button"
                        data-week-prev="1"
                        onclick="window.PublicScheduleGrid.shiftWeek(-1)"
                        aria-label="Semana anterior"
                        class="h-9 px-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] disabled:opacity-45 disabled:cursor-not-allowed text-[#0C3B32] text-xs font-extrabold inline-flex items-center gap-1 cursor-pointer transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
                    <span class="hidden sm:inline">Anterior</span>
                </button>
                <button type="button"
                        onclick="window.PublicScheduleGrid.resetWeek()"
                        id="pub-week-range-label"
                        class="h-9 px-3 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] font-mono text-[11px] sm:text-xs font-extrabold cursor-pointer transition whitespace-nowrap"
                        title="Volver a Semana 1 de 4">
                    Semana 1 de 4
                </button>
                <button type="button"
                        data-week-next="1"
                        onclick="window.PublicScheduleGrid.shiftWeek(1)"
                        aria-label="Semana siguiente"
                        class="h-9 px-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] disabled:opacity-45 disabled:cursor-not-allowed text-[#0C3B32] text-xs font-extrabold inline-flex items-center gap-1 cursor-pointer transition">
                    <span class="hidden sm:inline">Siguiente</span>
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>
        </div>

        {{-- Resumen compacto del laboratorio activo con íconos SVG --}}
        <div class="pt-3 border-t border-[#99D5C9]/60 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 min-w-0">
                <span id="pub-lab-badge" class="px-2.5 py-1 rounded-full font-mono text-[11px] font-black bg-[#CCFBF1] text-[#0F766E] border border-[#5EEAD4] shrink-0">L-01</span>
                <h2 id="pub-lab-title" class="font-black text-[#0C3B32] truncate">Laboratorio</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2 font-mono text-[11px] font-extrabold">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#D1FAE5] text-[#065F46] border border-[#6EE7B7]">
                    <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                    <span><span id="pub-lab-cnt-disp">0</span> disp.</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#E0F2FE] text-[#0369A1] border border-[#7DD3FC]">
                    <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                    <span><span id="pub-lab-cnt-ocup">0</span> ocup.</span>
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#DBEAFE] text-[#334155] border border-[#94A3B8]">
                    <svg class="w-3 h-3 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                    <span><span id="pub-lab-cnt-mant">0</span> rev.</span>
                </span>
                <span id="pub-lab-canon" class="hidden sm:inline-block px-2 py-0.5 rounded-full border border-[#5EEAD4] bg-[#CCFBF1] text-[#0F766E] text-[10px]">Cañón</span>
            </div>
        </div>
    </div>

    {{-- ── CALENDARIO SEMANAL COMPACTO SIN SCROLL HORIZONTAL EN MÓVIL (BLOQUES CONTINUOS · L–V MÓVIL / L–S ESCRITORIO) ── --}}
    <div class="rounded-2xl border border-[#99D5C9] bg-white p-2 sm:p-5 shadow-xs space-y-3">
        <div class="rounded-xl border-2 border-[#99D5C9] overflow-hidden bg-white">
            {{-- Encabezado de columnas --}}
            <div id="pub-schedule-header" class="grid grid-cols-[40px_repeat(5,minmax(0,1fr))] md:grid-cols-[64px_repeat(6,minmax(0,1fr))] bg-[#0D9488] text-white border-b-2 border-[#0F766E]">
                <div class="bg-[#CCFBF1] border-r border-[#99D5C9] py-2 px-0.5 flex items-center justify-center text-center">
                    <span class="text-[9px] sm:text-[10px] font-mono font-extrabold text-[#0F766E]">HORA</span>
                </div>
                @foreach($diasMap as $diaNum => $diaNombre)
                    @php
                        $corto = match ((int)$diaNum) {
                            1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', default => 'Sáb'
                        };
                    @endphp
                    <div class="{{ (int)$diaNum === 6 ? 'hidden md:flex' : 'flex' }} flex-col items-center justify-center py-2 px-0.5 text-center border-r border-white/25 last:border-r-0"
                         data-day-col-header="{{ $diaNum }}">
                        <span class="text-[10px] sm:text-xs font-black leading-none md:hidden">{{ $corto }}</span>
                        <span class="hidden md:block text-xs font-black leading-none">{{ $diaNombre }}</span>
                        <span class="font-mono text-[8.5px] sm:text-[10px] text-[#CCFBF1] mt-0.5 leading-none" data-day-date-label="{{ $diaNum }}">--/--</span>
                    </div>
                @endforeach
            </div>

            {{-- Cuadrícula continua con bloques fusionados y bordes bien marcados --}}
            <div id="pub-schedule-grid-body" class="grid grid-cols-[40px_repeat(5,minmax(0,1fr))] md:grid-cols-[64px_repeat(6,minmax(0,1fr))] bg-white"></div>
        </div>

        {{-- LEYENDA DE COLORES CON ÍCONOS SVG ABAJO DEL CALENDARIO --}}
        <div class="pt-3 mt-1 border-t border-[#99D5C9]/70 flex flex-wrap items-center justify-center gap-x-3.5 gap-y-2 text-[11px] font-bold text-[#334155]">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#D1FAE5] text-[#065F46] border border-[#6EE7B7]">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                <span>Clase Fija / Aprobado</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#E0F2FE] text-[#0369A1] border border-[#7DD3FC]">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <span>Reserva Docente</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#CCFBF1] text-[#0F766E] border border-dashed border-[#14B8A6]">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Pendiente</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#DBEAFE] text-[#334155] border border-[#64748B]">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                <span>Mantenimiento</span>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#ECFDF5] text-[#065F46] border border-[#99D5C9]">
                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Disponible</span>
            </span>
        </div>

        {{-- NAVEGACIÓN MENSUAL (4 SEMANAS) JUSTO DEBAJO DEL CALENDARIO --}}
        <div class="pt-3 border-t border-[#DCEAE5] flex items-center justify-between gap-2">
            <button type="button"
                    data-week-prev="1"
                    onclick="window.PublicScheduleGrid.shiftWeek(-1)"
                    aria-label="Semana anterior"
                    class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] disabled:opacity-45 disabled:cursor-not-allowed text-[#0C3B32] text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition shrink-0">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                <span class="hidden xs:inline sm:inline">Semana anterior</span>
                <span class="sm:hidden">Anterior</span>
            </button>

            <button type="button"
                    onclick="window.PublicScheduleGrid.resetWeek()"
                    class="px-3 py-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] text-center cursor-pointer transition min-w-0"
                    title="Volver a Semana 1 de 4">
                <span id="pub-week-counter-bottom" class="block text-[11px] sm:text-xs font-black leading-tight">Semana 1 de 4</span>
                <span id="pub-week-range-bottom" class="block font-mono text-[10px] font-bold text-[#047857]/85 leading-tight mt-0.5">--/-- – --/--</span>
            </button>

            <button type="button"
                    data-week-next="1"
                    onclick="window.PublicScheduleGrid.shiftWeek(1)"
                    aria-label="Semana siguiente"
                    class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] disabled:opacity-45 disabled:cursor-not-allowed text-[#0C3B32] text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition shrink-0">
                <span class="hidden xs:inline sm:inline">Semana siguiente</span>
                <span class="sm:hidden">Siguiente</span>
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
        </div>
    </div>

    {{-- ── ACCIONES ACCESIBLES DEBAJO DEL CALENDARIO ── --}}
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-4 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button"
                    onclick="window.PublicScheduleGrid.openQuickSolicitar()"
                    class="px-4 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold inline-flex items-center gap-2 cursor-pointer transition shadow-xs">
                <svg class="w-4 h-4 text-[#6EE7B7] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Solicitar Laboratorio</span>
            </button>
        </div>

        <button type="button"
                onclick="window.toggleDesktopViewMode && window.toggleDesktopViewMode()"
                class="js-desktop-view-btn px-4 py-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] text-xs font-extrabold inline-flex items-center justify-center gap-2 cursor-pointer transition">
            <svg class="w-4 h-4 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
            <span class="js-desktop-view-label">Vista de escritorio</span>
        </button>
    </div>

</div>

@auth
{{-- ── MODAL INTERACTIVO AL HACER CLIC EN UN CUADRO DISPONIBLE (PRECARGADO Y SIN RECARGAR PÁGINA) ── --}}
<div id="modal-pub-reserva-bloque" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#0C3B32]/55 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="mpr-title">
    <div class="w-full max-w-lg rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-2xl space-y-5">
        <div class="flex items-start justify-between gap-3 pb-3.5 border-b border-[#DCEAE5]">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] text-[10.5px] font-extrabold uppercase tracking-wider">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/><line x1="12" x2="12" y1="13" y2="19"/><line x1="9" x2="15" y1="16" y2="16"/></svg>
                    <span>Confirmar Reserva de Horario</span>
                </span>
                <h3 id="mpr-title" class="text-lg font-black text-[#0C3B32] mt-1.5 truncate">
                    Reservar L-01 · Lunes (07:00 - 08:00)
                </h3>
                <p id="mpr-subtitle" class="text-xs text-[#526E68] mt-0.5 truncate">
                    LAB 1 · Redes Cisco y Telecomunicaciones
                </p>
            </div>
            <button type="button" onclick="window.PublicScheduleGrid.closeReservaModal()"
                    class="w-8 h-8 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#526E68] flex items-center justify-center cursor-pointer shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>

        {{-- Resumen precargado de Laboratorio, Día y Hora seleccionados --}}
        <div class="grid grid-cols-3 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-[#F2F8F6] border border-[#DCEAE5]">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Laboratorio</span>
                <span id="mpr-summary-lab" class="font-mono font-black text-[#0D4A3E] mt-1 block truncate">L-01</span>
            </div>
            <div class="p-3 rounded-xl bg-[#F2F8F6] border border-[#DCEAE5]">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Día Seleccionado</span>
                <span id="mpr-summary-dia" class="font-extrabold text-[#0C3B32] mt-1 block truncate">Lunes</span>
            </div>
            <div class="p-3 rounded-xl bg-[#F2F8F6] border border-[#DCEAE5]">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Bloque Horario</span>
                <span id="mpr-summary-hora" class="font-mono font-extrabold text-[#047857] mt-1 block truncate">07:00 - 08:00</span>
            </div>
        </div>

        <form id="form-pub-reserva-bloque" method="POST" action="{{ route('public.horarios.reservar') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="laboratorio_id" id="mpr-input-lab-id" value="1">
            <input type="hidden" name="fecha" id="mpr-input-fecha" value="{{ now()->format('Y-m-d') }}">
            <input type="hidden" name="dia_semana" id="mpr-input-dia-num" value="1">
            <input type="hidden" name="dia_nombre" id="mpr-input-dia-nombre" value="Lunes">
            <input type="hidden" name="hora_inicio" id="mpr-input-hora-ini" value="07:00">
            <input type="hidden" name="hora_fin" id="mpr-input-hora-fin" value="08:00">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label for="mpr-input-materia" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Materia o Actividad *</label>
                    <input type="text" name="materia" id="mpr-input-materia" required
                           value="Práctica Libre de Ingeniería"
                           placeholder="Ej. Práctica de Redes / Simulación"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label for="mpr-input-docente" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Docente / Solicitante *</label>
                    <input type="text" name="docente_nombre" id="mpr-input-docente" required
                           value="{{ Auth::user()->name }}"
                           placeholder="Nombre del docente o solicitante"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3.5">
                <div>
                    <label for="mpr-input-grupo" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Grupo *</label>
                    <input type="text" name="grupo" id="mpr-input-grupo" required
                           value="SGLTI-TI-801"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label for="mpr-input-modalidad" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Modalidad *</label>
                    <select name="modalidad" id="mpr-input-modalidad"
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0D4A3E] focus:outline-none focus:border-[#0D4A3E]">
                        <option value="Reservado" selected>Reserva de Laboratorio</option>
                        <option value="Práctica">Práctica Académica</option>
                        <option value="Clase">Sesión Extraordinaria</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2.5 pt-3 border-t border-[#DCEAE5]">
                <a id="mpr-login-link"
                   href="{{ route('login', ['motivo' => 'reservar']) }}"
                   class="text-[11px] font-extrabold text-[#0D4A3E] hover:underline">
                    Acceso con cuenta institucional &rarr;
                </a>
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" onclick="window.PublicScheduleGrid.closeReservaModal()"
                            class="px-4 py-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-xs font-bold text-[#0C3B32] cursor-pointer">
                        Cancelar
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-black shadow-xs transition cursor-pointer inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        <span>Confirmar Reserva</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endauth

<script>
window.PublicScheduleGrid = (function () {
    @guest
    const IS_GUEST = true;
    @else
    const IS_GUEST = false;
    @endguest
    const LABS = @json($labsSummary);
    let HORARIOS_FIJOS = @json($fijos);
    let RESERVAS_EVENTUALES = @json($eventuales);
    window.BM_DATA = Object.assign(window.BM_DATA || {}, {
        horariosFijos: HORARIOS_FIJOS,
        reservasEventuales: RESERVAS_EVENTUALES
    });
    const HORAS = @json($horas);
    const DIAS = [
        { num: 1, nombre: 'Lunes' },
        { num: 2, nombre: 'Martes' },
        { num: 3, nombre: 'Miércoles' },
        { num: 4, nombre: 'Jueves' },
        { num: 5, nombre: 'Viernes' },
        { num: 6, nombre: 'Sábado' }
    ];
    let activeLabId = {{ $labInicialId }};
    let weekOffset = 0;

    function getMondayOfWeek(offset) {
        const now = new Date();
        const day = now.getDay(); // 0=Dom..6=Sab
        const diffToMon = (day === 0 ? -6 : 1 - day) + (offset * 7);
        const mon = new Date(now.getFullYear(), now.getMonth(), now.getDate() + diffToMon);
        mon.setHours(0, 0, 0, 0);
        return mon;
    }

    function formatIsoDate(d) {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const dd = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${dd}`;
    }

    function formatShortDate(d) {
        const dd = String(d.getDate()).padStart(2, '0');
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        return `${dd}/${mm}`;
    }

    function shortLastNameOrSubject(docente, materia) {
        const clean = cleanDocente(docente).replace(/^(Dr\.|Dra\.|Ing\.|Mtro\.|Mtra\.|Lic\.|Prof\.)\s*/i, '').trim();
        const parts = clean.split(/\s+/).filter(Boolean);
        if (parts.length >= 2) return parts[parts.length - 1];
        if (parts.length === 1 && parts[0].length <= 12) return parts[0];
        const m = String(materia || 'Clase').trim();
        return m.length > 10 ? m.slice(0, 10) + '…' : m;
    }

    const MAX_WEEK_OFFSET = 3; // 4 semanas completas (Semana 1 de 4 a Semana 4 de 4)

    function shiftWeek(delta) {
        const next = Math.max(0, Math.min(MAX_WEEK_OFFSET, weekOffset + delta));
        if (next === weekOffset) return;
        weekOffset = next;
        renderGrid();
    }

    function resetWeek() {
        weekOffset = 0;
        renderGrid();
    }

    function openQuickSolicitar() {
        const lab = LABS.find(l => Number(l.id) === Number(activeLabId)) || LABS[0];
        if (!lab) return;
        const today = new Date();
        const isoDay = today.getDay() === 0 ? 1 : today.getDay();
        const targetDia = DIAS.find(d => d.num === Math.min(6, isoDay)) || DIAS[0];
        const nextHour = Math.min(19, Math.max(7, today.getHours() + 1));
        const hIni = String(nextHour).padStart(2, '0') + ':00';
        const hFin = String(nextHour + 1).padStart(2, '0') + ':00';
        openReservaModal(lab, targetDia, hIni, hFin, formatIsoDate(today));
    }

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const cleanDocente = s => String(s ?? '').replace(/^[¿?\uFFFD\s·•\-]+/g, '').replace(/¿+/g, '').trim() || 'Docente Titular';

    function toArrayList(val) {
        if (Array.isArray(val)) return val;
        if (!val) return [];
        return String(val).split(',').map(s => s.trim()).filter(Boolean);
    }

    function timeToMinutes(t) {
        const parts = String(t || '00:00').split(':');
        return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
    }

    function nextHourLabel(hStr) {
        const m = timeToMinutes(hStr) + 60;
        const hh = String(Math.floor(m / 60)).padStart(2, '0');
        const mm = String(m % 60).padStart(2, '0');
        return `${hh}:${mm}`;
    }

    function findFixedSchedule(labId, diaNum, hourStr) {
        const slotStart = timeToMinutes(hourStr);
        const slotEnd = slotStart + 60;
        return HORARIOS_FIJOS.find(h => {
            if (Number(h.laboratorio_id) !== Number(labId) || Number(h.dia_semana) !== Number(diaNum)) return false;
            const hStart = timeToMinutes(h.hora_inicio);
            const hEnd = timeToMinutes(h.hora_fin);
            return hStart < slotEnd && hEnd > slotStart;
        });
    }

    function findEventualReservation(labId, diaNum, hourStr, dateIso = null) {
        const slotStart = timeToMinutes(hourStr);
        const slotEnd = slotStart + 60;
        return RESERVAS_EVENTUALES.find(r => {
            if (Number(r.laboratorio_id) !== Number(labId)) return false;
            if (dateIso && r.fecha) {
                if (String(r.fecha).slice(0, 10) !== dateIso) return false;
            } else if (Number(r.dia_semana) !== Number(diaNum)) {
                return false;
            }
            const rStart = timeToMinutes(r.hora_inicio);
            const rEnd = timeToMinutes(r.hora_fin);
            return rStart < slotEnd && rEnd > slotStart;
        });
    }

    function openClassDrawerDetails(info, labObj) {
        const payload = {
            ...info,
            docente_nombre: cleanDocente(info.docente_nombre || (labObj && labObj.docente) || 'Docente Titular')
        };
        if (window.LabTIUI && typeof window.LabTIUI.openClassDrawer === 'function') {
            window.LabTIUI.openClassDrawer(payload);
            return;
        }
        const drw = document.getElementById('mn-class-drawer');
        if (!drw) return;
        const lab = labObj || LABS.find(l => Number(l.id) === Number(payload.laboratorio_id)) || LABS[0] || {};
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

        if (labBadge) labBadge.textContent = lab.codigo || payload.lab_codigo || 'L-01';
        if (typeBadge) {
            const isEv = payload.tipo === 'eventual';
            typeBadge.textContent = isEv ? (payload.modalidad || 'Reservado') : 'CLASE FIJA';
        }
        if (titleEl) titleEl.textContent = payload.materia || 'Sesión Académica';
        if (labNameEl) labNameEl.textContent = (lab.nombre || lab.nombre_corto || 'Laboratorio') + ' · ' + (lab.ubicacion || 'Campus TI');
        if (docenteEl) docenteEl.textContent = payload.docente_nombre;
        if (horarioEl) horarioEl.textContent = (payload.dia_nombre || 'Lunes') + ' · ' + (payload.rango || `${payload.hora_inicio} - ${payload.hora_fin}`);
        if (grupoEl) grupoEl.textContent = 'Grupo ' + (payload.grupo || 'SGLTI-TI-801') + ' · ' + (payload.modalidad || 'Clase Fija');
        if (canonEl) canonEl.textContent = lab.canon ? (lab.canon_estado || 'Cañón 4K Activo') : 'Sin Cañón Fijo';
        if (swEl) {
            const swArr = toArrayList(lab.software_lista || lab.software);
            swEl.innerHTML = swArr.map(s => `<span class="bm-sw-chip">${esc(s)}</span>`).join('');
        }
        if (hwEl) {
            const hwArr = toArrayList(lab.hardware_lista || lab.hardware);
            hwEl.innerHTML = hwArr.map(h => `<span class="bm-sw-chip">${esc(h)}</span>`).join('');
        }
        if (btnInspect) {
            btnInspect.onclick = () => {
                drw.classList.add('hidden');
                if (window.LabTIPC && window.LabTIPC.abrirMapa) {
                    window.LabTIPC.abrirMapa(lab.id || 1);
                }
            };
        }
        drw.classList.remove('hidden');
    }

    function renderGrid() {
        const lab = LABS.find(l => Number(l.id) === Number(activeLabId)) || LABS[0];
        if (!lab) return;

        const labSelect = document.getElementById('pub-lab-select');
        if (labSelect && String(labSelect.value) !== String(activeLabId)) {
            labSelect.value = String(activeLabId);
        }

        // Actualizar botones del selector de laboratorio
        document.querySelectorAll('#pub-lab-selector [data-lab-btn]').forEach(btn => {
            const isAct = Number(btn.getAttribute('data-lab-btn')) === Number(activeLabId);
            btn.className = 'px-3 py-1.5 rounded-xl text-xs font-mono font-extrabold border transition cursor-pointer ' +
                (isAct
                    ? 'bg-[#0D4A3E] text-white border-[#0D4A3E]'
                    : 'bg-[#F8FBFA] text-[#0C3B32] border-[#DCEAE5] hover:bg-[#EFF7F4]');
        });

        // Calcular fechas de la semana seleccionada (Lunes a Sábado · 4 semanas / 1 mes)
        const monDate = getMondayOfWeek(weekOffset);
        const satDate = new Date(monDate.getFullYear(), monDate.getMonth(), monDate.getDate() + 5);
        const rangeTxt = `${formatShortDate(monDate)} – ${formatShortDate(satDate)}/${monDate.getFullYear()}`;
        const weekNumTxt = `Semana ${weekOffset + 1} de ${MAX_WEEK_OFFSET + 1}`;
        const weekRangeEl = document.getElementById('pub-week-range-label');
        if (weekRangeEl) {
            weekRangeEl.textContent = `${weekNumTxt} · ${rangeTxt}`;
        }
        const weekCounterBottom = document.getElementById('pub-week-counter-bottom');
        const weekRangeBottom = document.getElementById('pub-week-range-bottom');
        if (weekCounterBottom) weekCounterBottom.textContent = weekNumTxt;
        if (weekRangeBottom) weekRangeBottom.textContent = rangeTxt;

        document.querySelectorAll('[data-week-prev]').forEach(btn => {
            btn.disabled = weekOffset <= 0;
        });
        document.querySelectorAll('[data-week-next]').forEach(btn => {
            btn.disabled = weekOffset >= MAX_WEEK_OFFSET;
        });

        const dayDates = {};
        DIAS.forEach(d => {
            const dt = new Date(monDate.getFullYear(), monDate.getMonth(), monDate.getDate() + (d.num - 1));
            dayDates[d.num] = formatIsoDate(dt);
            const lbl = document.querySelector(`[data-day-date-label="${d.num}"]`);
            if (lbl) lbl.textContent = formatShortDate(dt);
        });

        // Actualizar cabecera del laboratorio activo
        const badgeEl = document.getElementById('pub-lab-badge');
        const titleEl = document.getElementById('pub-lab-title');
        const canonEl = document.getElementById('pub-lab-canon');
        if (badgeEl) badgeEl.textContent = lab.codigo || ('L-' + String(lab.id).padStart(2, '0'));
        if (titleEl) titleEl.textContent = lab.nombre || lab.nombre_corto || lab.corto;
        if (canonEl) {
            canonEl.textContent = lab.canon ? 'Cañón Activo' : 'Sin Cañón';
            canonEl.className = 'hidden sm:inline-block px-2 py-0.5 rounded-md text-[10px] font-extrabold border ' +
                (lab.canon ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : 'border-[#DCEAE5] bg-[#F8FBFA] text-[#526E68]');
        }

        const dispPcs = Number((lab.conteo && lab.conteo.disponible) ?? lab.libres ?? 0);
        const ocupPcs = Number((lab.conteo && lab.conteo.ocupado) ?? lab.ocupadas ?? 0);
        const mantPcs = Number((lab.conteo && lab.conteo.mantenimiento) ?? lab.mantenimiento ?? 0);
        const totalPcs = Math.max(1, dispPcs + ocupPcs + mantPcs);
        const labEnMantenimiento = mantPcs >= totalPcs;

        const cntDispEl = document.getElementById('pub-lab-cnt-disp');
        const cntOcupEl = document.getElementById('pub-lab-cnt-ocup');
        const cntMantEl = document.getElementById('pub-lab-cnt-mant');
        if (cntDispEl) cntDispEl.textContent = dispPcs;
        if (cntOcupEl) cntOcupEl.textContent = ocupPcs;
        if (cntMantEl) cntMantEl.textContent = mantPcs;

        const body = document.getElementById('pub-schedule-grid-body');
        if (!body) return;
        body.innerHTML = '';
        body.style.gridTemplateRows = `repeat(${HORAS.length}, minmax(42px, auto))`;

        let libresCount = 0;
        let fijosCount = 0;
        let eventualesCount = 0;

        // Columna 1: horas (07:00 a 20:00)
        HORAS.forEach((horaStr, rowIdx) => {
            const finStr = nextHourLabel(horaStr);
            const timeCell = document.createElement('div');
            timeCell.style.gridColumn = '1';
            timeCell.style.gridRow = String(rowIdx + 1);
            timeCell.className = 'min-h-[44px] sm:min-h-[54px] bg-[#F0FDFA] border-b border-r border-[#99D5C9] flex flex-col items-center justify-center px-0.5 text-center select-none';
            timeCell.innerHTML = `
                <span class="font-mono text-[9.5px] sm:text-[11px] font-black text-[#0F766E] leading-none">${esc(horaStr)}</span>
                <span class="hidden md:block font-mono text-[8.5px] font-bold text-[#526E68] mt-0.5 leading-none">${esc(finStr)}</span>
            `;
            body.appendChild(timeCell);
        });

        // Helper para clasificar cada hora de un día y agrupar bloques consecutivos
        function buildSlotState(dia, horaStr, dateIso) {
            if (labEnMantenimiento) {
                return { kind: 'mantenimiento', key: 'mant-all', data: null };
            }
            const fijo = findFixedSchedule(activeLabId, dia.num, horaStr);
            if (fijo) {
                const k = fijo.id
                    ? `fijo-${fijo.id}`
                    : `fijo-${String(fijo.materia || '').trim()}|${String(fijo.docente_nombre || '').trim()}|${String(fijo.grupo || '').trim()}`;
                return { kind: 'fijo', key: k, data: fijo };
            }
            const eventual = findEventualReservation(activeLabId, dia.num, horaStr, dateIso);
            if (eventual) {
                const est = String(eventual.estado || '').toLowerCase();
                const isPend = est === 'pendiente';
                const k = eventual.id
                    ? `ev-${eventual.id}`
                    : `ev-${est}|${String(eventual.materia || '').trim()}|${String(eventual.docente_nombre || '').trim()}`;
                return { kind: isPend ? 'pendiente' : 'eventual', key: k, data: eventual };
            }
            return { kind: 'libre', key: null, data: null };
        }

        // Columnas 2..7: 5 días en móvil (L-V), 6 días en escritorio (L-S)
        DIAS.forEach(dia => {
            const colIndex = dia.num + 1;
            const dateIso = dayDates[dia.num];
            const hideOnMobile = dia.num === 6 ? 'hidden md:flex' : 'flex';
            const states = HORAS.map(h => buildSlotState(dia, h, dateIso));

            let r = 0;
            while (r < HORAS.length) {
                const st = states[r];

                if (st.kind === 'libre') {
                    libresCount++;
                    const horaStr = HORAS[r];
                    const finStr = nextHourLabel(horaStr);
                    const emptyBtn = document.createElement('button');
                    emptyBtn.type = 'button';
                    emptyBtn.style.gridColumn = String(colIndex);
                    emptyBtn.style.gridRow = String(r + 1);
                    emptyBtn.className = `${hideOnMobile} min-h-[44px] sm:min-h-[54px] w-full h-full bg-[#ECFDF5] hover:bg-[#D1FAE5] border-b border-r border-[#99D5C9] items-center justify-center gap-1 px-0.5 cursor-pointer transition-colors group`;
                    emptyBtn.title = `Disponible · ${lab.codigo} ${dia.nombre} ${horaStr} - ${finStr}`;
                    emptyBtn.setAttribute('aria-label', `Disponible ${dia.nombre} ${horaStr} a ${finStr}, tocar para solicitar laboratorio`);
                    emptyBtn.innerHTML = `
                        <svg class="w-3 h-3 text-[#10B981] group-hover:text-[#065F46] shrink-0 transition-colors" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        <span class="sm:hidden text-[9px] font-bold text-[#065F46]/80 group-hover:text-[#065F46] leading-none">Libre</span>
                        <span class="hidden sm:inline text-[10.5px] font-bold text-[#065F46]/80 group-hover:text-[#065F46] leading-none">Disponible</span>
                    `;
                    emptyBtn.onclick = () => openReservaModal(lab, dia, horaStr, finStr, dateIso);
                    body.appendChild(emptyBtn);
                    r++;
                    continue;
                }

                // Agrupar horas consecutivas del mismo evento en un solo bloque continuo
                let span = 1;
                while (r + span < HORAS.length && states[r + span].kind === st.kind && states[r + span].key === st.key) {
                    span++;
                }

                const startHour = HORAS[r];
                const endHour = nextHourLabel(HORAS[r + span - 1]);
                const rangoContinuo = `${startHour} - ${endHour}`;

                if (st.kind === 'fijo') fijosCount += span;
                if (st.kind === 'eventual' || st.kind === 'pendiente') eventualesCount += span;

                // Contenedor de celda con bordes marcados + bloque sólido continuo adentro
                const slotWrap = document.createElement('div');
                slotWrap.style.gridColumn = String(colIndex);
                slotWrap.style.gridRow = `${r + 1} / span ${span}`;
                slotWrap.className = `${hideOnMobile} p-[3px] sm:p-1 border-b border-r border-[#99D5C9] bg-[#F0FDFA]`;

                const blockBtn = document.createElement('button');
                blockBtn.type = 'button';
                blockBtn.className = 'w-full h-full rounded-lg px-1.5 py-1 sm:px-2 sm:py-1.5 flex flex-col items-start justify-center text-left cursor-pointer transition overflow-hidden';

                if (st.kind === 'mantenimiento') {
                    blockBtn.className += ' bg-[#DBEAFE] hover:bg-[#BFDBFE] text-[#334155] border border-[#64748B] shadow-2xs';
                    blockBtn.title = `Mantenimiento · ${lab.codigo} (${rangoContinuo})`;
                    blockBtn.innerHTML = `
                        <span class="inline-flex items-center gap-1 text-[9.5px] sm:text-[11px] font-black leading-tight truncate w-full">
                            <svg class="w-3 h-3 shrink-0 text-[#475569]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                            <span class="truncate">Revisión</span>
                        </span>
                        <span class="text-[8.5px] sm:text-[10px] font-semibold text-[#475569] truncate w-full mt-0.5">Mantenimiento</span>
                    `;
                    blockBtn.onclick = () => openClassDrawerDetails({
                        materia: 'Laboratorio en Mantenimiento',
                        docente_nombre: 'Encargado de Laboratorio',
                        grupo: 'Mantenimiento',
                        modalidad: 'Mantenimiento',
                        dia_nombre: dia.nombre,
                        rango: rangoContinuo,
                        tipo: 'mantenimiento'
                    }, lab);
                } else if (st.kind === 'fijo') {
                    const fijo = st.data;
                    const docenteLimpio = cleanDocente(fijo.docente_nombre);
                    const shortDoc = shortLastNameOrSubject(docenteLimpio, fijo.materia);
                    blockBtn.className += ' bg-[#10B981] hover:bg-[#059669] text-white shadow-xs';
                    blockBtn.title = `${fijo.materia} · ${docenteLimpio} (${rangoContinuo})`;
                    blockBtn.innerHTML = `
                        <span class="inline-flex items-center gap-1 text-[9.5px] sm:text-[11px] font-black leading-tight truncate w-full">
                            <svg class="w-3 h-3 shrink-0 text-[#D1FAE5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                            <span class="truncate">${esc(shortDoc)}</span>
                        </span>
                        <span class="text-[8.5px] sm:text-[10px] font-semibold text-white/95 leading-tight ${span >= 2 ? 'line-clamp-2' : 'truncate'} w-full mt-0.5">${esc(fijo.materia || 'Clase Fija')}</span>
                        ${span >= 2 ? `<span class="mt-1 px-1.5 py-0.5 rounded bg-black/15 text-[8px] sm:text-[9px] font-extrabold uppercase tracking-tight leading-none">Fija</span>` : ''}
                    `;
                    blockBtn.onclick = () => openClassDrawerDetails({
                        ...fijo,
                        docente_nombre: docenteLimpio,
                        dia_nombre: dia.nombre,
                        rango: rangoContinuo,
                        tipo: 'fijo'
                    }, lab);
                } else if (st.kind === 'pendiente') {
                    const ev = st.data;
                    const docenteLimpio = cleanDocente(ev.docente_nombre);
                    const shortDoc = shortLastNameOrSubject(docenteLimpio, ev.materia);
                    blockBtn.className += ' bg-[#CCFBF1] hover:bg-[#99F6E4] text-[#0F766E] border-2 border-dashed border-[#14B8A6]';
                    blockBtn.title = `Pendiente · ${ev.materia} · ${docenteLimpio} (${rangoContinuo})`;
                    blockBtn.innerHTML = `
                        <span class="inline-flex items-center gap-1 text-[9.5px] sm:text-[11px] font-black leading-tight truncate w-full">
                            <svg class="w-3 h-3 shrink-0 text-[#0D9488]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <span class="truncate">${esc(shortDoc)}</span>
                        </span>
                        <span class="text-[8.5px] sm:text-[10px] font-bold text-[#0F766E]/85 leading-tight ${span >= 2 ? 'line-clamp-2' : 'truncate'} w-full mt-0.5">${esc(ev.materia || 'Solicitud')}</span>
                        <span class="mt-0.5 px-1 py-0.5 rounded bg-[#14B8A6]/15 text-[#0F766E] text-[8px] sm:text-[9px] font-extrabold uppercase tracking-tight leading-none">Pendiente</span>
                    `;
                    blockBtn.onclick = () => openClassDrawerDetails({
                        ...ev,
                        docente_nombre: docenteLimpio,
                        dia_nombre: dia.nombre,
                        rango: rangoContinuo,
                        tipo: 'eventual'
                    }, lab);
                } else {
                    const ev = st.data;
                    const docenteLimpio = cleanDocente(ev.docente_nombre);
                    const shortDoc = shortLastNameOrSubject(docenteLimpio, ev.materia);
                    blockBtn.className += ' bg-[#0EA5E9] hover:bg-[#0284C7] text-white shadow-xs';
                    blockBtn.title = `Reserva · ${ev.materia} · ${docenteLimpio} (${rangoContinuo})`;
                    blockBtn.innerHTML = `
                        <span class="inline-flex items-center gap-1 text-[9.5px] sm:text-[11px] font-black leading-tight truncate w-full">
                            <svg class="w-3 h-3 shrink-0 text-[#E0F2FE]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            <span class="truncate">${esc(shortDoc)}</span>
                        </span>
                        <span class="text-[8.5px] sm:text-[10px] font-semibold text-white/95 leading-tight ${span >= 2 ? 'line-clamp-2' : 'truncate'} w-full mt-0.5">${esc(ev.materia || 'Reserva')}</span>
                        ${span >= 2 ? `<span class="mt-1 px-1.5 py-0.5 rounded bg-black/15 text-[8px] sm:text-[9px] font-extrabold uppercase tracking-tight leading-none">Reserva</span>` : ''}
                    `;
                    blockBtn.onclick = () => openClassDrawerDetails({
                        ...ev,
                        docente_nombre: docenteLimpio,
                        dia_nombre: dia.nombre,
                        rango: rangoContinuo,
                        tipo: 'eventual'
                    }, lab);
                }

                slotWrap.appendChild(blockBtn);
                body.appendChild(slotWrap);
                r += span;
            }
        });

        const kpiLibres = document.getElementById('pub-kpi-libres');
        const kpiFijos = document.getElementById('pub-kpi-fijos');
        const kpiEventuales = document.getElementById('pub-kpi-eventuales');
        if (kpiLibres) kpiLibres.textContent = libresCount;
        if (kpiFijos) kpiFijos.textContent = fijosCount;
        if (kpiEventuales) kpiEventuales.textContent = eventualesCount;
    }

    function selectLab(labId) {
        activeLabId = Number(labId);
        renderGrid();
    }

    function openReservaModal(lab, diaObj, horaIni, horaFin, dateIso = null) {
        const diaNombre = typeof diaObj === 'object' ? diaObj.nombre : String(diaObj || 'Lunes');
        const diaNum = typeof diaObj === 'object' ? diaObj.num : 1;
        const loginUrl = `{{ route('login') }}?motivo=reservar&sala=${encodeURIComponent(lab.codigo)}&dia=${encodeURIComponent(diaNombre)}&hora=${encodeURIComponent(horaIni)}`;

        if (IS_GUEST) {
            if (window.LabTIUI && typeof window.LabTIUI.toast === 'function') {
                window.LabTIUI.toast('Debes iniciar sesión con tu cuenta institucional para reservar un horario.', 'warning');
            }
            const lf = document.getElementById('modal-login-forzoso');
            if (lf && window.LabTIUI && typeof window.LabTIUI.openModal === 'function') {
                const pcEl = document.getElementById('login-forzoso-pc');
                if (pcEl) pcEl.textContent = `${lab.codigo} · ${diaNombre} (${horaIni} - ${horaFin})`;
                const lfLink = document.getElementById('lf-ir-login');
                if (lfLink) lfLink.href = loginUrl;
                window.LabTIUI.openModal('modal-login-forzoso');
                return;
            }
            window.location.href = loginUrl;
            return;
        }

        const modal = document.getElementById('modal-pub-reserva-bloque');
        if (!modal) return;

        const title = document.getElementById('mpr-title');
        const sub = document.getElementById('mpr-subtitle');
        const sumLab = document.getElementById('mpr-summary-lab');
        const sumDia = document.getElementById('mpr-summary-dia');
        const sumHora = document.getElementById('mpr-summary-hora');

        const inpLabId = document.getElementById('mpr-input-lab-id');
        const inpFecha = document.getElementById('mpr-input-fecha');
        const inpDiaNum = document.getElementById('mpr-input-dia-num');
        const inpDiaNom = document.getElementById('mpr-input-dia-nombre');
        const inpHoraIni = document.getElementById('mpr-input-hora-ini');
        const inpHoraFin = document.getElementById('mpr-input-hora-fin');

        if (title) title.textContent = `Reservar ${lab.codigo} · ${diaNombre} (${horaIni} - ${horaFin})`;
        if (sub) sub.textContent = `${lab.nombre || lab.nombre_corto} · ${lab.canon ? 'Cañón 4K Activo' : 'Sin Cañón'}`;
        if (sumLab) sumLab.textContent = `${lab.codigo} · ${lab.nombre_corto || lab.corto || 'Sala TI'}`;
        if (sumDia) sumDia.textContent = dateIso ? `${diaNombre} (${dateIso})` : diaNombre;
        if (sumHora) sumHora.textContent = `${horaIni} - ${horaFin}`;

        if (inpLabId) inpLabId.value = lab.id;
        if (inpFecha && dateIso) inpFecha.value = dateIso;
        if (inpDiaNum) inpDiaNum.value = diaNum;
        if (inpDiaNom) inpDiaNom.value = diaNombre;
        if (inpHoraIni) inpHoraIni.value = horaIni;
        if (inpHoraFin) inpHoraFin.value = horaFin;

        const loginLink = document.getElementById('mpr-login-link');
        if (loginLink) loginLink.href = loginUrl;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeReservaModal() {
        const modal = document.getElementById('modal-pub-reserva-bloque');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function initPubHorarios() {
        renderGrid();

        const formReserva = document.getElementById('form-pub-reserva-bloque');
        if (formReserva && formReserva.dataset.ajaxBound !== '1') {
            formReserva.dataset.ajaxBound = '1';
            formReserva.addEventListener('submit', function (e) {
                e.preventDefault();
                if (IS_GUEST) {
                    window.location.href = `{{ route('login', ['motivo' => 'reservar']) }}`;
                    return;
                }
                const runPubRes = async () => {
                    const fd = new FormData(formReserva);
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || fd.get('_token') || '';
                    const labId = Number(fd.get('laboratorio_id') || activeLabId);
                    const diaNombre = String(fd.get('dia_nombre') || 'Lunes');
                    const horaIni = String(fd.get('hora_inicio') || '07:00');
                    const horaFin = String(fd.get('hora_fin') || nextHourLabel(horaIni));
                    const lab = LABS.find(l => Number(l.id) === labId) || LABS[0] || { id: labId, codigo: `L-0${labId}` };

                    let toastMsg = `Reserva confirmada en ${lab.codigo} · ${diaNombre} (${horaIni} - ${horaFin})`;

                    try {
                        const res = await fetch(formReserva.action, {
                            method: 'POST',
                            body: fd,
                            headers: {
                                'X-CSRF-TOKEN': token,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        if (res.status === 401) {
                            window.location.href = `{{ route('login', ['motivo' => 'reservar']) }}`;
                            return;
                        }
                        const data = await res.json();
                        if (res.ok && data && data.success && data.reserva) {
                            if (data.message) toastMsg = data.message;
                            RESERVAS_EVENTUALES = data.reservasEventuales || [...RESERVAS_EVENTUALES, data.reserva];
                        } else {
                            if (window.LabTIUI && typeof window.LabTIUI.toast === 'function') {
                                window.LabTIUI.toast((data && data.message) || 'No fue posible confirmar la reserva.', 'error');
                            }
                            return;
                        }
                    } catch (err) {
                        if (window.LabTIUI && typeof window.LabTIUI.toast === 'function') {
                            window.LabTIUI.toast('No fue posible completar la reserva. Verifica tu sesión e inténtalo de nuevo.', 'error');
                        }
                        return;
                    }

                    if (window.BM_DATA) {
                        window.BM_DATA.reservasEventuales = RESERVAS_EVENTUALES;
                    }

                    closeReservaModal();
                    renderGrid();

                    if (window.LabTIUI && typeof window.LabTIUI.toast === 'function') {
                        window.LabTIUI.toast(toastMsg, 'ok');
                    }
                };
                if (window.LabTIUI && window.LabTIUI.withSubmitLock) {
                    window.LabTIUI.withSubmitLock(formReserva, runPubRes, 'Confirmando...');
                } else {
                    runPubRes();
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPubHorarios, { once: true });
    } else {
        initPubHorarios();
    }

    return {
        selectLab,
        shiftWeek,
        resetWeek,
        openQuickSolicitar,
        renderGrid,
        openReservaModal,
        closeReservaModal,
        getActiveLabId: () => activeLabId
    };
})();
</script>
@endsection
