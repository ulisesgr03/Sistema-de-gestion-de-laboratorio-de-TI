@extends('layouts.private')

@section('title', 'Dashboard de Docente · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
@php
    $seccion = $seccion ?? 'resumen';
    $labsList = $laboratorios ?? $bmLabs ?? [];
    $misClasesList = $misClases ?? collect();
    $misReservasSalaList = $misReservasSala ?? collect();
    $misSolicitudesList = $misSolicitudes ?? collect();
    $fijos = $horariosFijos ?? $bmHorariosFijosJs ?? [];
    $eventuales = $reservasEventuales ?? $bmReservasEventualesJs ?? [];
    $horas = $bloquesHora ?? ['07:00','08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00'];
    $diasMap = $diasEscolares ?? [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado'];
    $hasFixed = $tieneHorarioFijo ?? $misClasesList->isNotEmpty();
    $resCount = method_exists($misReservasSalaList, 'total') ? $misReservasSalaList->total() : $misReservasSalaList->count();
    $solCount = method_exists($misSolicitudesList, 'total') ? $misSolicitudesList->total() : $misSolicitudesList->count();
    $titulosSeccion = [
        'resumen' => 'Resumen Académico',
        'horarios' => 'Horarios y Reservas de Laboratorio',
        'practicas' => 'Mis Prácticas y Clases Asignadas',
        'software' => 'Software y Requerimientos de Sala',
    ];
@endphp

<div class="space-y-6">
    {{-- ── CABECERA LIMPIA DEL DOCENTE ── --}}
    <div class="p-5 sm:p-6 rounded-2xl border border-[#DCEAE5] flex flex-wrap items-center justify-between gap-4 bg-white shadow-xs">
        <div class="flex items-center gap-4 min-w-0">
            <div class="w-12 h-12 rounded-2xl border border-[#A7F3D0] flex items-center justify-center bg-[#ECFDF5] text-[#0D4A3E] shrink-0">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-lg border border-[#A7F3D0] text-[10px] font-extrabold uppercase bg-[#ECFDF5] text-[#047857]">
                        Docente
                    </span>
                    <span class="text-xs font-mono font-bold text-[#526E68] truncate">{{ $usuario->matricula ?? $usuario->email }}</span>
                </div>
                <h1 class="text-lg sm:text-2xl font-black mt-1 text-[#0C3B32] leading-tight">
                    {{ $titulosSeccion[$seccion] ?? 'Resumen Académico' }}
                </h1>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button"
                    onclick="window.LabTIUI && window.LabTIUI.abrirSolicitudSoftware('', 'Software', window.DocenteCalendario ? window.DocenteCalendario.getActiveLabCode() : 'L-01')"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold inline-flex items-center gap-2 cursor-pointer transition hover:bg-[#EFF7F4] border border-[#DCEAE5] bg-[#F8FBFA] text-[#0C3B32]">
                <svg class="w-4 h-4 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                <span>Solicitar Software (<span id="doc-hdr-lab-code">L-01</span>)</span>
            </button>
            <button type="button"
                    onclick="window.DocenteCalendario && window.DocenteCalendario.openQuickReserveForLab()"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold inline-flex items-center gap-2 cursor-pointer transition hover:bg-[#09352C] bg-[#0D4A3E] text-white shadow-xs">
                <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/><line x1="12" x2="12" y1="13" y2="19"/><line x1="9" x2="15" y1="16" y2="16"/></svg>
                <span>Solicitar laboratorio (<span id="doc-hdr-reserve-lab">L-01</span>)</span>
            </button>
        </div>
    </div>

    @if($seccion === 'resumen')
        {{-- TARJETAS DE ACCESO A CADA MÓDULO DEL DOCENTE --}}
        <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <a href="{{ route('panel.docente.horarios') }}" class="group p-6 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]">
                        10 salas
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Horarios y Reservas</h2>
                    <p class="text-xs text-[#526E68] mt-1">Reservar laboratorios por fecha exacta, solicitar horario fijo y supervisar las 20 estaciones.</p>
                </div>
            </a>

            <a href="{{ route('panel.docente.practicas') }}" class="group p-6 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#FFFBEB] text-[#B45309] border border-[#FDE68A]">
                        {{ $misClasesList->count() }} fijas · {{ $resCount }} reservas
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Prácticas y Clases</h2>
                    <p class="text-xs text-[#526E68] mt-1">Consultar tus clases fijas asignadas, solicitudes pendientes y prácticas agendadas.</p>
                </div>
            </a>

            <a href="{{ route('panel.docente.software') }}" class="group p-6 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#F0F9FF] text-[#0284C7] border border-[#BAE6FD]">
                        {{ $solCount }} requerimientos
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Software y Requerimientos</h2>
                    <p class="text-xs text-[#526E68] mt-1">Solicitar instalación de software, VLAN o hardware pre-sesión y dar seguimiento.</p>
                </div>
            </a>
        </section>

        @if($hasFixed)
            <section class="p-6 rounded-2xl border border-[#A7F3D0] bg-[#ECFDF5]/75 shadow-2xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></span>
                        <h2 class="text-sm sm:text-base font-black text-[#0C3B32]">
                            Tus Horarios Fijos Semanales ({{ $misClasesList->count() }})
                        </h2>
                    </div>
                    <a href="{{ route('panel.docente.practicas') }}" class="text-xs font-extrabold text-[#0D4A3E] hover:underline">Ver agenda completa &rarr;</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($misClasesList as $cl)
                        @php $labCod = sprintf('L-%02d', (int)($cl->laboratorio_id ?? 1)); @endphp
                        <div class="p-4 rounded-xl bg-white border border-[#A7F3D0] shadow-2xs flex flex-col justify-between gap-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-[#0D4A3E] text-white font-mono text-xs font-extrabold">{{ $labCod }}</span>
                                <span class="font-mono text-xs font-extrabold text-[#047857]">{{ $cl->dia_nombre }} · {{ $cl->hora_inicio_corto }} - {{ $cl->hora_fin_corto }}</span>
                            </div>
                            <div>
                                <p class="text-xs font-black text-[#0C3B32] leading-snug">{{ $cl->materia }}</p>
                                <span class="text-[11px] font-mono font-bold text-[#526E68]">Grupo {{ $cl->grupo }} · Clase Fija</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endif

    @if($seccion === 'horarios')
    {{-- ======================================================================= --}}
    {{-- MÓDULO PRINCIPAL: CALENDARIO MENSUAL / SEMANAL INTERACTIVO DE DOCENTES  --}}
    {{-- ======================================================================= --}}
    <section id="mod-docente-calendario" class="rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-xs space-y-6">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-5 pb-5 border-b border-[#DCEAE5]">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-md bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] text-[10px] font-extrabold uppercase tracking-wider">
                        Calendario Académico Interactivo
                    </span>
                    <span id="doc-cal-week-range" class="text-xs font-mono font-bold text-[#0D4A3E]">Semana Actual</span>
                </div>
                <h2 class="text-lg sm:text-xl font-black text-[#0C3B32]">
                    Calendario Mensual y Semanal de Disponibilidad (Lunes a Sábado · 07:00 a 20:00)
                </h2>
                <p class="text-xs text-[#526E68] mt-0.5">
                    Selecciona cualquier laboratorio (L-01 a L-10) y fecha futura en el calendario interactivo. Todos los paneles (horarios, disponibilidad, control de 20 PCs y reserva) se sincronizan al instante.
                </p>
            </div>

            {{-- Controles de Fecha, Navegación de Semana y Selector de Vista (Semanal / Mensual) --}}
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                {{-- Selector de vista: Semanal vs Mensual --}}
                <div class="inline-flex rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] p-1">
                    <button type="button"
                            id="btn-doc-view-week"
                            onclick="window.DocenteCalendario.setViewMode('week')"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-extrabold transition cursor-pointer bg-[#0D4A3E] text-white">
                        Semana (Lun–Sáb)
                    </button>
                    <button type="button"
                            id="btn-doc-view-month"
                            onclick="window.DocenteCalendario.setViewMode('month')"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer text-[#526E68] hover:text-[#0C3B32]">
                        Calendario Mensual
                    </button>
                </div>

                {{-- Selector directo de fecha específica (Bloqueado para fechas pasadas) --}}
                <div class="flex items-center gap-2 bg-[#ECFDF5] border border-[#A7F3D0] rounded-xl px-3 py-1.5 shadow-2xs">
                    <svg class="w-4 h-4 text-[#0D4A3E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                    <label for="doc-cal-date-input" class="text-[10.5px] font-extrabold uppercase text-[#047857]">Elegir Fecha:</label>
                    <input type="date"
                           id="doc-cal-date-input"
                           min="{{ now()->format('Y-m-d') }}"
                           value="{{ now()->format('Y-m-d') }}"
                           onchange="window.DocenteCalendario.setDate(this.value)"
                           class="text-xs font-mono font-extrabold text-[#0D4A3E] bg-transparent focus:outline-none cursor-pointer">
                </div>

                {{-- Botones de navegación temporal (Hoy, +1 Sem, +2 Sem, Ant/Sig con bloqueo de pasado) --}}
                <div class="inline-flex flex-wrap items-center gap-1">
                    <button type="button"
                            id="btn-doc-prev-week"
                            onclick="window.DocenteCalendario.shiftDays(-7)"
                            title="Semana anterior"
                            class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-xs font-extrabold text-[#0C3B32] cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                        &larr; Ant.
                    </button>
                    <button type="button"
                            onclick="window.DocenteCalendario.goToday()"
                            class="h-9 px-3 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] hover:bg-[#D1FAE5] text-xs font-extrabold text-[#047857] cursor-pointer">
                        Hoy
                    </button>
                    <button type="button"
                            onclick="window.DocenteCalendario.jumpWeeks(1)"
                            title="Ir a dentro de 1 semana"
                            class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-xs font-extrabold text-[#0D4A3E] cursor-pointer">
                        +1 Sem.
                    </button>
                    <button type="button"
                            onclick="window.DocenteCalendario.jumpWeeks(2)"
                            title="Ir a dentro de 2 semanas"
                            class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-xs font-extrabold text-[#0D4A3E] cursor-pointer">
                        +2 Sem.
                    </button>
                    <button type="button"
                            onclick="window.DocenteCalendario.shiftDays(7)"
                            title="Semana siguiente"
                            class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-xs font-extrabold text-[#0C3B32] cursor-pointer">
                        Sig. &rarr;
                    </button>
                </div>
            </div>
        </div>

        {{-- Selector Rápido de los 10 Laboratorios (L-01 a L-10) sin recargar la página --}}
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2" id="doc-cal-lab-tabs">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0D4A3E] mr-1">Laboratorio:</span>
                @foreach($labsList as $idx => $l)
                    <button type="button"
                            data-doc-cal-lab="{{ $l['id'] }}"
                            onclick="window.DocenteCalendario.selectLab({{ $l['id'] }})"
                            class="px-3.5 py-2 rounded-xl text-xs font-mono font-extrabold border transition-all cursor-pointer flex items-center gap-1.5 {{ $idx === 0 ? 'bg-[#0D4A3E] text-white border-[#0D4A3E] shadow-xs' : 'bg-[#F8FBFA] text-[#0C3B32] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:border-[#A7F3D0]' }}">
                        <span>{{ $l['codigo'] }}</span>
                        <span class="text-[10px] font-sans font-bold opacity-80 hidden md:inline">· {{ Str::limit($l['nombre_corto'], 15) }}</span>
                    </button>
                @endforeach
            </div>

            {{-- Simbología de Bloques Pastel --}}
            <div class="flex flex-wrap items-center gap-2.5 text-xs font-extrabold">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></span>
                    Disponible (Clic para solicitar laboratorio)
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B]"></span>
                    Horario Fijo Docente (Bloqueado)
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0284C7]"></span>
                    Reserva por Fecha
                </span>
            </div>
        </div>

        {{-- Resumen Reactivo de Laboratorio Seleccionado --}}
        <div class="p-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-2.5">
                <span id="doc-cal-lab-code" class="px-3 py-1 rounded-lg bg-[#0D4A3E] text-white font-mono font-extrabold">L-01</span>
                <strong id="doc-cal-lab-name" class="text-sm font-black text-[#0C3B32]">Lab 1</strong>
                <span id="doc-cal-lab-canon" class="px-2.5 py-0.5 rounded-md border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] font-bold">Cañón 4K Activo</span>
                <span id="doc-cal-lab-pcs-pill" class="px-2.5 py-0.5 rounded-md border border-[#DCEAE5] bg-white font-mono text-[11px] font-extrabold text-[#0C3B32]">
                    <span class="text-[#047857]" id="doc-cal-pcs-disp">0</span> equipos disponibles · <span class="text-[#B45309]" id="doc-cal-pcs-ocup">0</span> ocupados · <span class="text-[#BE123C]" id="doc-cal-pcs-mant">0</span> revisión
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-3 font-mono text-xs">
                <span class="text-[#047857] font-extrabold"><strong id="doc-cal-cnt-free">0</strong> bloques libres (Lun–Sáb)</span>
                <span class="text-[#DCEAE5]">|</span>
                <span class="text-[#B45309] font-extrabold"><strong id="doc-cal-cnt-fixed">0</strong> fijos</span>
                <span class="text-[#DCEAE5]">|</span>
                <span class="text-[#0284C7] font-extrabold"><strong id="doc-cal-cnt-res">0</strong> reservas</span>
                <button type="button"
                        onclick="window.DocenteCalendario.openQuickReserveForLab()"
                        class="px-3 py-1.5 rounded-lg bg-[#0D4A3E] hover:bg-[#09352C] text-white font-sans text-[11px] font-extrabold cursor-pointer transition">
                    Solicitar laboratorio
                </button>
            </div>
        </div>

        {{-- VISTA 1: CUADRÍCULA SEMANAL COMPACTA SIN SCROLL HORIZONTAL (L-V MÓVIL / L-S ESCRITORIO) --}}
        <div id="doc-cal-week-container" class="space-y-2 pb-2">
            {{-- Encabezados de Días con Fecha Exacta --}}
            <div id="doc-cal-week-headers" class="grid grid-cols-[42px_repeat(5,minmax(0,1fr))] md:grid-cols-[68px_repeat(6,minmax(0,1fr))] gap-1 sm:gap-2 items-stretch"></div>

            {{-- Celdas Compactas de Bloques de Hora (07:00 a 20:00) --}}
            <div id="doc-cal-week-body" class="space-y-1 sm:space-y-2"></div>

            {{-- Leyenda de colores abajo del calendario --}}
            <div class="pt-3 mt-2 border-t border-[#DCEAE5] flex flex-wrap items-center justify-center gap-x-3 gap-y-2 text-[11px] font-bold text-[#526E68]">
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B]"></span><span>Clase Fija / Aprobado</span></span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#0284C7]"></span><span>Reserva Docente</span></span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#7C3AED]"></span><span>Pendiente</span></span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#F43F5E]"></span><span>Mantenimiento</span></span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></span><span>Libre</span></span>
            </div>

            {{-- Acciones accesibles debajo del calendario --}}
            <div class="pt-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            onclick="window.DocenteCalendario && window.DocenteCalendario.openQuickReserveForLab()"
                            class="px-4 py-2 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition shadow-xs">
                        <span>+ Solicitar Laboratorio</span>
                    </button>
                    <a href="#doc-control-lab-panel"
                       class="px-4 py-2 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0D4A3E] text-xs font-extrabold inline-flex items-center gap-1.5 transition">
                        <span>Ver disponibilidad de PCs</span>
                    </a>
                </div>
                <button type="button"
                        onclick="window.toggleDesktopViewMode && window.toggleDesktopViewMode()"
                        class="js-desktop-view-btn px-3.5 py-2 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] text-xs font-extrabold inline-flex items-center justify-center gap-1.5 cursor-pointer transition">
                    <svg class="w-3.5 h-3.5 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                    <span class="js-desktop-view-label">Activar vista de escritorio</span>
                </button>
            </div>
        </div>

        {{-- ── CLASE FIJA PERMANENTE: seleccion directa en el horario grande + envio al Administrador ── --}}
        <div id="doc-fijo-panel" class="p-5 sm:p-6 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB]/60 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="text-[10.5px] font-extrabold uppercase tracking-wider block text-[#B45309]">Horario Fijo Permanente</span>
                    <h3 class="text-base font-black text-[#0C3B32]">Solicitar clase fija (requiere aprobación del Administrador)</h3>
                    <p class="text-xs text-[#526E68] mt-0.5">Activa el modo de selección, marca en el horario grande los días y bloques de tu clase y envía la solicitud. Solo se publica en el horario oficial cuando el Administrador la acepta.</p>
                </div>
                <button type="button" id="doc-fijo-toggle" onclick="window.DocenteCalendario.toggleModoFijo()"
                        class="px-4 py-2.5 rounded-xl border border-[#FDE68A] bg-white text-[#B45309] hover:bg-[#FFFBEB] text-xs font-black cursor-pointer transition">
                    Seleccionar bloques para clase fija
                </button>
            </div>

            <form id="doc-fijo-form" class="hidden space-y-4" onsubmit="event.preventDefault(); window.DocenteCalendario.enviarHorarioFijo();">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2.5 py-1 rounded-lg bg-[#0D4A3E] text-white font-mono font-extrabold" id="doc-fijo-lab">L-01</span>
                    <span class="font-bold text-[#0C3B32]"><strong id="doc-fijo-count">0</strong> bloque(s) seleccionado(s)</span>
                    <button type="button" onclick="window.DocenteCalendario.limpiarSeleccionFijo()" class="px-2.5 py-1 rounded-lg border border-[#DCEAE5] bg-white text-[11px] font-bold text-[#526E68] cursor-pointer hover:bg-[#EFF7F4]">Limpiar selección</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                    <div class="lg:col-span-2">
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Materia / Clase *</label>
                        <input type="text" id="doc-fijo-materia" required minlength="2" maxlength="160" placeholder="Ej. Redes de Computadoras"
                               class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] text-xs focus:outline-none focus:border-[#0D4A3E] bg-white text-[#0C3B32]">
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Grupo</label>
                        <input type="text" id="doc-fijo-grupo" maxlength="50" placeholder="SGLTI-TI-801"
                               class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] text-xs focus:outline-none focus:border-[#0D4A3E] bg-white text-[#0C3B32]">
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Alcance *</label>
                        <select id="doc-fijo-alcance" onchange="window.DocenteCalendario.onAlcanceChange(this.value)"
                                class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] text-xs font-bold focus:outline-none focus:border-[#0D4A3E] bg-white text-[#0C3B32]">
                            <option value="cuatrimestre">Por cuatrimestre</option>
                            <option value="dias_elegidos">Por los días que elegí</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Fecha de inicio *</label>
                        <input type="date" id="doc-fijo-inicio" required
                               class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] text-xs focus:outline-none focus:border-[#0D4A3E] bg-white text-[#0C3B32]">
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Fecha de término *</label>
                        <input type="date" id="doc-fijo-fin" required
                               class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] text-xs focus:outline-none focus:border-[#0D4A3E] bg-white text-[#0C3B32]">
                    </div>
                    <div class="sm:col-span-2 flex items-end">
                        <button type="submit" id="doc-fijo-submit"
                                class="w-full h-10 rounded-xl text-xs font-black cursor-pointer transition hover:bg-[#09352C] bg-[#0D4A3E] text-white shadow-xs">
                            Enviar solicitud al Administrador
                        </button>
                    </div>
                </div>
            </form>

            <div id="doc-fijo-pendientes" class="space-y-2"></div>
        </div>
        {{-- VISTA 2: CALENDARIO MENSUAL INTERACTIVO + BLOQUES DEL DÍA SELECCIONADO --}}
        <div id="doc-cal-month-container" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Cuadrícula Mensual (7 cols: Lun a Sáb hábiles, Dom inhábil) --}}
            <div class="lg:col-span-7 p-5 rounded-2xl border border-[#DCEAE5] bg-[#F8FBFA] space-y-4">
                <div class="flex items-center justify-between">
                    <h3 id="doc-month-title" class="text-base font-black text-[#0C3B32] capitalize">Diciembre 2026</h3>
                    <div class="flex items-center gap-1.5">
                        <button type="button" id="btn-doc-prev-month" onclick="window.DocenteCalendario.shiftMonth(-1)" class="px-3 py-1.5 rounded-lg border border-[#DCEAE5] bg-white hover:bg-[#EFF7F4] text-xs font-extrabold cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">&larr; Mes Ant.</button>
                        <button type="button" onclick="window.DocenteCalendario.shiftMonth(1)" class="px-3 py-1.5 rounded-lg border border-[#DCEAE5] bg-white hover:bg-[#EFF7F4] text-xs font-extrabold cursor-pointer">Mes Sig. &rarr;</button>
                    </div>
                </div>
                <div class="grid grid-cols-7 gap-2 text-center text-[11px] font-extrabold uppercase text-[#526E68]">
                    <div class="py-1.5 rounded-lg bg-[#0D4A3E] text-white">Lun</div>
                    <div class="py-1.5 rounded-lg bg-[#0D4A3E] text-white">Mar</div>
                    <div class="py-1.5 rounded-lg bg-[#0D4A3E] text-white">Mié</div>
                    <div class="py-1.5 rounded-lg bg-[#0D4A3E] text-white">Jue</div>
                    <div class="py-1.5 rounded-lg bg-[#0D4A3E] text-white">Vie</div>
                    <div class="py-1.5 rounded-lg bg-[#0D4A3E] text-white">Sáb</div>
                    <div class="py-1.5 rounded-lg bg-[#EFF7F4] text-[#526E68]">Dom</div>
                </div>
                <div id="doc-month-days-grid" class="grid grid-cols-7 gap-2"></div>
            </div>

            {{-- Bloques Horarios del Día Seleccionado en el Mes (5 cols) --}}
            <div class="lg:col-span-5 p-5 rounded-2xl border border-[#DCEAE5] bg-white space-y-4">
                <div class="pb-3 border-b border-[#DCEAE5] flex items-center justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0D4A3E] block">Disponibilidad por Hora</span>
                        <h4 id="doc-month-selected-date-label" class="text-base font-black text-[#0C3B32]">Viernes 27/11/2026</h4>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] font-mono text-xs font-extrabold">
                        07:00 – 20:00
                    </span>
                </div>
                <div id="doc-month-day-slots" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-[520px] overflow-y-auto pr-1"></div>
            </div>
        </div>
    </section>
    @endif

    @if($seccion === 'practicas')
    {{-- ======================================================================= --}}
    {{-- MÓDULO: REGISTRO DE PRÁCTICAS CON RECURSOS ASIGNADOS Y AGENDA DOCENTE   --}}
    {{-- ======================================================================= --}}
    <div id="mod-docente-agenda" class="space-y-6">
        {{-- Registro de Práctica Académica con Docente Responsable y Recursos/Equipos Asignados --}}
        <div class="p-5 sm:p-6 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-4">
            <div class="pb-3 border-b border-[#DCEAE5]">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#047857] block">Control Académico de Prácticas</span>
                <h2 class="text-lg font-black text-[#0C3B32]">Registrar Práctica con Recursos y Equipos Asignados</h2>
            </div>

            <form method="POST" action="{{ route('panel.practicas.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                @csrf
                <div>
                    <label for="prac-lab" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Laboratorio *</label>
                    <select id="prac-lab" name="laboratorio_id" required class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                        @foreach($labsList as $l)
                            <option value="{{ $l['id'] }}">{{ $l['codigo'] }} · {{ $l['nombre_corto'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prac-nombre" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Nombre de la Práctica *</label>
                    <input type="text" id="prac-nombre" name="nombre" required placeholder="Ej. Configuración de VLANs"
                           class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label for="prac-inicio" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Inicio *</label>
                    <input type="datetime-local" id="prac-inicio" name="fecha_inicio" required value="{{ now()->addHour()->format('Y-m-d\TH:00') }}"
                           class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label for="prac-fin" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Término *</label>
                    <input type="datetime-local" id="prac-fin" name="fecha_fin" required value="{{ now()->addHours(3)->format('Y-m-d\TH:00') }}"
                           class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div class="sm:col-span-2">
                    <label for="prac-recursos" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Recursos / Equipos Asignados *</label>
                    <input type="text" id="prac-recursos" name="recursos_asignados" required placeholder="Ej. PC-01 a PC-20, Proyector 4K, Switches Cisco 2960"
                           class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div class="sm:col-span-2 flex items-end justify-end">
                    <button type="submit"
                            class="w-full sm:w-auto px-5 h-10 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold inline-flex items-center justify-center gap-2 cursor-pointer transition shadow-xs">
                        <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                        <span>Registrar Práctica</span>
                    </button>
                </div>
            </form>

            @if(isset($misPracticas) && $misPracticas->isNotEmpty())
                <div class="pt-4 border-t border-[#DCEAE5] space-y-2.5">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#526E68]">Prácticas Registradas ({{ $misPracticas->count() }})</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach($misPracticas as $pr)
                            <div class="p-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-black text-[#0C3B32] truncate">{{ $pr->nombre }}</span>
                                    <span class="px-2 py-0.5 rounded-md bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] font-mono text-[10px] font-extrabold uppercase shrink-0">{{ $pr->estado }}</span>
                                </div>
                                <p class="text-[11px] text-[#526E68]">{{ $pr->descripcion }}</p>
                                <p class="font-mono text-[10.5px] font-bold text-[#0D4A3E]">
                                    Responsable: {{ optional($pr->usuario)->name ?? $usuario->name }} · {{ optional($pr->laboratorio)->nombre ?? ('L-' . sprintf('%02d', $pr->laboratorio_id)) }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
            <div class="p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-4 border-b border-[#DCEAE5]">
                    <div>
                        <span class="text-[10.5px] font-extrabold uppercase tracking-wider block text-[#0D4A3E]">Agenda Docente</span>
                        <h2 class="text-lg font-black text-[#0C3B32]">Mis Reservas por Fecha y Sesiones Programadas</h2>
                    </div>
                    <span id="doc-total-reservas-badge" class="px-3 py-1 rounded-xl border border-[#DCEAE5] font-mono text-xs font-extrabold bg-[#F8FBFA] text-[#0D4A3E]">
                        {{ $misClasesList->count() + (method_exists($misReservasSalaList, 'total') ? $misReservasSalaList->total() : $misReservasSalaList->count()) }} bloques
                    </span>
                </div>

                <div id="doc-mis-reservas-list" class="space-y-3 max-h-96 overflow-y-auto pr-1">
                    @foreach($misReservasSalaList as $res)
                        @php
                            $mod = $res->modalidad ?? 'Práctica';
                            $labCod = sprintf('L-%02d', (int)($res->laboratorio_id ?? 1));
                        @endphp
                        <div class="p-4 rounded-xl border border-[#BAE6FD] flex items-center justify-between gap-3 text-xs bg-[#F0F9FF]">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-lg font-mono font-extrabold bg-[#0D4A3E] text-white">
                                        {{ $labCod }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-lg border border-[#BAE6FD] text-[10px] font-extrabold uppercase bg-white text-[#0284C7]">
                                        {{ $mod }} (Fecha Específica)
                                    </span>
                                    <span class="font-mono font-bold text-[#0284C7]">{{ optional($res->inicio_en)->format('d/m/Y H:i') }} - {{ optional($res->fin_en)->format('H:i') }}</span>
                                </div>
                                <p class="font-extrabold mt-1.5 text-[#0C3B32]">{{ $res->materia }} · Grupo {{ $res->grupo }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg border border-[#A7F3D0] font-mono text-[10px] font-extrabold uppercase bg-[#ECFDF5] text-[#047857] shrink-0">
                                {{ $res->estado }}
                            </span>
                        </div>
                    @endforeach

                    @foreach($misClasesList as $cl)
                        @php
                            $labCod = sprintf('L-%02d', (int)($cl->laboratorio_id ?? 1));
                        @endphp
                        <div class="p-4 rounded-xl border border-[#FDE68A] flex items-center justify-between gap-3 text-xs bg-[#FFFBEB]">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-lg font-mono font-extrabold bg-[#0D4A3E] text-white">
                                        {{ $labCod }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-lg border border-[#FDE68A] text-[10px] font-extrabold uppercase bg-white text-[#B45309]">
                                        Horario Fijo Semanal
                                    </span>
                                    <span class="font-mono font-bold text-[#B45309]">{{ $cl->dia_nombre }} · {{ $cl->hora_inicio_corto }} - {{ $cl->hora_fin_corto }}</span>
                                </div>
                                <p class="font-extrabold mt-1.5 text-[#0C3B32]">{{ $cl->materia }} · Grupo {{ $cl->grupo }}</p>
                            </div>
                            <button type="button"
                                    onclick="window.DocenteCalendario && window.DocenteCalendario.selectLab({{ (int)($cl->laboratorio_id ?? 1) }}, true)"
                                    class="px-3 py-1.5 rounded-lg border border-[#DCEAE5] text-[11px] font-extrabold cursor-pointer transition hover:bg-[#EFF7F4] bg-white text-[#0D4A3E] shrink-0">
                                Seleccionar Sala
                            </button>
                        </div>
                    @endforeach
                </div>

                @if(method_exists($misReservasSalaList, 'hasPages') && $misReservasSalaList->hasPages())
                    <div class="pt-3 border-t border-[#DCEAE5]">
                        {{ $misReservasSalaList->links() }}
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if($seccion === 'software')
    {{-- ======================================================================= --}}
    {{-- MÓDULO: SOFTWARE Y REQUERIMIENTOS TÉCNICOS PRE-SESIÓN                   --}}
    {{-- ======================================================================= --}}
    <div id="mod-docente-solicitudes" class="space-y-6">
            <div class="p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-4">
                <div class="pb-3 border-b border-[#DCEAE5]">
                    <span class="text-[10.5px] font-extrabold uppercase tracking-wider block text-[#0D4A3E]">Soporte a la Docencia</span>
                    <h3 class="text-lg font-black text-[#0C3B32]">
                        Requerimiento Grupal Pre-Sesión (Software / VLAN / Hardware)
                    </h3>
                </div>
                <form id="form-docente-recurso" method="POST" action="{{ route('panel.solicitar-recurso') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Categoría</label>
                            <select name="tipo"
                                    class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] text-xs font-bold focus:outline-none focus:border-[#0D4A3E] bg-[#F8FBFA] text-[#0C3B32]">
                                <option value="Software">Despliegue de Software Grupal</option>
                                <option value="Hardware">Equipamiento / Kits para Grupo</option>
                                <option value="Mesa">Configuración VLAN / Topología Red</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Laboratorio Sincronizado</label>
                            <select name="sala" id="doc-req-sala-select"
                                    onchange="window.DocenteCalendario && window.DocenteCalendario.selectLabByCode(this.value)"
                                    class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] text-xs font-bold focus:outline-none focus:border-[#0D4A3E] bg-[#F8FBFA] text-[#0C3B32]">
                                @foreach($labsList as $l)
                                    <option value="{{ $l['codigo'] }}">{{ $l['codigo'] }} · {{ $l['nombre_corto'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Recurso o Paquete Requerido *</label>
                        <input type="text" name="recurso" required placeholder="Ej. Imagen Docker PostgreSQL 17 + PostGIS en las 20 estaciones"
                               class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] text-xs focus:outline-none focus:border-[#0D4A3E] bg-[#F8FBFA] text-[#0C3B32]">
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Fecha de Práctica y Detalles *</label>
                        <input type="text" name="descripcion" required placeholder="Indica fecha de la práctica, grupo y requerimientos..."
                               class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] text-xs focus:outline-none focus:border-[#0D4A3E] bg-[#F8FBFA] text-[#0C3B32]">
                    </div>
                    <button type="submit"
                            class="w-full py-2.5 rounded-xl text-xs font-black cursor-pointer transition hover:bg-[#09352C] bg-[#0D4A3E] text-white shadow-xs">
                        Enviar Requerimiento al Administrador
                    </button>
                </form>
            </div>

            {{-- Control Reactivo de Laboratorio: las 20 PCs y disponibilidad del laboratorio seleccionado (Lab 1 a Lab 10) --}}
            <div id="doc-control-lab-panel" class="p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-[#DCEAE5]">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-[#0D4A3E]">Control de Laboratorio en Vivo</span>
                            <span id="doc-ctrl-lab-badge" class="px-2 py-0.5 rounded-md bg-[#0D4A3E] text-white font-mono text-[10.5px] font-extrabold">L-01</span>
                        </div>
                        <h3 id="doc-ctrl-lab-title" class="text-base font-black text-[#0C3B32] mt-0.5">
                            Inspección de Estaciones · Redes Cisco y Telecomunicaciones
                        </h3>
                        <p id="doc-ctrl-lab-specs" class="text-[11px] text-[#526E68] mt-0.5">
                            Planta Baja · 20 Estaciones · Haz clic en cualquier PC para ver sus especificaciones completas.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-[#ECFDF5] border border-[#A7F3D0] font-mono text-[11px] font-extrabold text-[#047857]">
                            <strong id="doc-ctrl-cnt-disp">0</strong> Equipos disponibles
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-[#FFFBEB] border border-[#FDE68A] font-mono text-[11px] font-extrabold text-[#B45309]">
                            <strong id="doc-ctrl-cnt-ocup">0</strong> Ocupados
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-[#FFF1F2] border border-[#FECDD3] font-mono text-[11px] font-extrabold text-[#BE123C]">
                            <strong id="doc-ctrl-cnt-mant">0</strong> Revisión
                        </span>
                    </div>
                </div>

                {{-- Chips reactivos de Hardware y Software del laboratorio seleccionado --}}
                <div id="doc-ctrl-sw-chips" class="flex flex-wrap gap-1.5"></div>

                {{-- Cuadrícula reactiva de las 20 estaciones (PC-01 a PC-20) del laboratorio activo con delegación de eventos --}}
                <div id="doc-ctrl-pcs-grid" class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-5 gap-2.5 text-xs"></div>
            </div>
        </div>
    @endif
</div>

{{-- ======================================================================= --}}
{{-- MODAL ÚNICO SINCRONIZADO: SOLICITAR LABORATORIO PARA FECHA Y HORA EXACTA --}}
{{-- ======================================================================= --}}
<div id="modal-docente-reserva-fecha" class="fixed inset-0 z-[90] hidden items-center justify-center p-4 bg-[#0C3B32]/60 backdrop-blur-xs">
    <div class="w-full max-w-lg rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-2xl space-y-5">
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#DCEAE5]">
            <div>
                <span class="px-2.5 py-0.5 rounded-lg bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] text-[10.5px] font-extrabold uppercase tracking-wider">
                    Solicitud Directa por Fecha y Hora
                </span>
                <h3 id="mdrf-title" class="text-lg font-black text-[#0C3B32] mt-1.5">
                    Solicitar laboratorio L-01 · Viernes 27/11/2026
                </h3>
                <p id="mdrf-subtitle" class="text-xs text-[#526E68] mt-0.5">
                    Validado en tiempo real sin choques con horarios fijos ni reservas existentes.
                </p>
            </div>
            <button type="button" onclick="window.DocenteCalendario.closeModal()"
                    class="w-8 h-8 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#526E68] flex items-center justify-center cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>

        <form id="form-docente-reserva-fecha" method="POST" action="{{ route('panel.reservar-sala') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Laboratorio (L-01 a L-10) *</label>
                    <select name="laboratorio_id" id="mdrf-lab-id" required
                            onchange="window.DocenteCalendario && window.DocenteCalendario.onModalLabChange(this.value)"
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                        @foreach($labsList as $l)
                            <option value="{{ $l['id'] }}">{{ $l['codigo'] }} · {{ $l['nombre_corto'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Fecha Específica *</label>
                    <input type="date" name="fecha" id="mdrf-fecha" required min="{{ now()->format('Y-m-d') }}"
                           onchange="window.DocenteCalendario && window.DocenteCalendario.syncModalHours(this.value)"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-extrabold text-[#0D4A3E] focus:outline-none focus:border-[#0D4A3E]">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Hora de Inicio *</label>
                    <select name="hora_inicio" id="mdrf-hora-inicio" required
                            onchange="window.DocenteCalendario && window.DocenteCalendario.refreshModalConflictPreview()"
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-extrabold text-[#0D4A3E] focus:outline-none focus:border-[#0D4A3E]">
                        @foreach($horas as $h)
                            <option value="{{ $h }}">{{ $h }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Hora de Término *</label>
                    <select name="hora_fin" id="mdrf-hora-fin" required
                            onchange="window.DocenteCalendario && window.DocenteCalendario.refreshModalConflictPreview()"
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-extrabold text-[#0D4A3E] focus:outline-none focus:border-[#0D4A3E]">
                        @foreach(['08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00','21:00'] as $hFin)
                            <option value="{{ $hFin }}">{{ $hFin }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Modalidad de Sesión *</label>
                    <select name="modalidad" id="mdrf-modalidad" required
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0D4A3E] focus:outline-none focus:border-[#0D4A3E]">
                        <option value="Práctica" selected>Práctica de Laboratorio</option>
                        <option value="Clase">Clase Extraordinaria (Ocupa 20 PCs)</option>
                        <option value="Examen">Aplicación de Examen (Ocupa 20 PCs)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Grupo Académico *</label>
                    <input type="text" name="grupo" id="mdrf-grupo" required value="SGLTI-TI-801"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Asignatura o Tema de la Práctica *</label>
                <input type="text" name="materia" id="mdrf-materia" required
                       placeholder="Ej. Práctica de Enrutamiento Dinámico OSPF / Deep Learning"
                       class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
            </div>

            <div id="mdrf-conflict-alert" onclick="this.classList.add('hidden')" title="Presiona para ocultar" class="hidden cursor-pointer p-3.5 rounded-xl border border-[#FECDD3] bg-[#FFF1F2] text-[#BE123C] text-xs font-bold"></div>

            <div class="pt-3 border-t border-[#DCEAE5] flex items-center justify-end gap-2.5">
                <button type="button" onclick="window.DocenteCalendario.closeModal()"
                        class="px-4 py-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-xs font-bold text-[#0C3B32] cursor-pointer">
                    Cancelar
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-black cursor-pointer transition shadow-xs">
                    Confirmar Apartado de Sala
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.DocenteCalendario = (function () {
    const LABS = @json($labsResumen ?? \App\Support\CatalogoLaboratorios::resumenSalasLigero());
    let HORARIOS_FIJOS = @json($fijos);
    let RESERVAS_EVENTUALES = @json($eventuales);
    window.BM_DATA = Object.assign(window.BM_DATA || {}, {
        horariosFijos: HORARIOS_FIJOS,
        reservasEventuales: RESERVAS_EVENTUALES
    });
    const HORAS = @json($horas);
    const CURRENT_USER_ID = Number(@json($usuario->id ?? 0));
    let modoFijo = false;
    const fijoSel = new Set();
    let PENDIENTES_FIJOS = @json($misHorariosPendientes ?? []);
    const CURRENT_USER_NAME = String(@json($usuario->name ?? '')).toLowerCase();
    const TODAY_YMD = @json(now()->format('Y-m-d'));
    const SERVER_NOW_MINUTES = Number(@json((int) now()->hour * 60 + (int) now()->minute));
    const DIAS_NOMBRES = { 1: 'Lunes', 2: 'Martes', 3: 'Miércoles', 4: 'Jueves', 5: 'Viernes', 6: 'Sábado', 7: 'Domingo' };
    const MESES_NOMBRES = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    let activeLabId = 1;
    let selectedDateStr = TODAY_YMD;
    let viewMode = 'week'; // 'week' | 'month'

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function parseYmd(ymd) {
        const [y, m, d] = String(ymd).split('-').map(Number);
        return new Date(y, (m || 1) - 1, d || 1, 12, 0, 0);
    }

    function formatYmd(dateObj) {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function formatDmy(dateObj) {
        const d = String(dateObj.getDate()).padStart(2, '0');
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const y = dateObj.getFullYear();
        return `${d}/${m}/${y}`;
    }

    function getIsoDay(dateObj) {
        const day = dateObj.getDay();
        return day === 0 ? 7 : day;
    }

    function getMondayOfWeek(dateObj) {
        const iso = getIsoDay(dateObj);
        const copy = new Date(dateObj.getTime());
        const diff = 1 - iso;
        copy.setDate(copy.getDate() + diff);
        return copy;
    }

    function timeToMinutes(t) {
        const parts = String(t || '00:00').split(':');
        return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
    }

    function nextHourLabel(hStr, addHours = 1) {
        const m = timeToMinutes(hStr) + (60 * addHours);
        const hh = String(Math.floor(m / 60)).padStart(2, '0');
        const mm = String(m % 60).padStart(2, '0');
        return `${hh}:${mm}`;
    }

    function getNowMinutes() {
        const now = new Date();
        const localYmd = formatYmd(now);
        if (localYmd === TODAY_YMD) {
            return now.getHours() * 60 + now.getMinutes();
        }
        return SERVER_NOW_MINUTES;
    }

    function isPastDate(ymdStr) {
        return String(ymdStr) < String(TODAY_YMD);
    }

    function isPastSlot(ymdStr, horaIniStr, horaFinStr = null) {
        if (isPastDate(ymdStr)) return true;
        if (String(ymdStr) === String(TODAY_YMD)) {
            const startMin = timeToMinutes(horaIniStr);
            const endMin = timeToMinutes(horaFinStr || nextHourLabel(horaIniStr, 1));
            const nowMin = getNowMinutes();
            // Bloquea cualquier bloque cuya hora de inicio ya haya comenzado o cuya hora final haya pasado hoy
            return startMin < nowMin || endMin <= nowMin;
        }
        return false;
    }

    function getNextValidSchoolYmd(fromYmd) {
        let d = parseYmd(fromYmd);
        if (isPastDate(formatYmd(d))) {
            d = parseYmd(TODAY_YMD);
        }
        if (getIsoDay(d) === 7) {
            d.setDate(d.getDate() + 1);
        }
        return formatYmd(d);
    }

    function isOwnFixedClass(fijo) {
        if (!fijo) return false;
        if (fijo.user_id && Number(fijo.user_id) === CURRENT_USER_ID) return true;
        const baseName = CURRENT_USER_NAME.split('·')[0].trim();
        return baseName.length > 3 && String(fijo.docente_nombre || '').toLowerCase().includes(baseName);
    }

    function findFixedForDayHour(labId, diaIso, hourStr) {
        const slotStart = timeToMinutes(hourStr);
        const slotEnd = slotStart + 60;
        return HORARIOS_FIJOS.find(h => {
            if (Number(h.laboratorio_id) !== Number(labId) || Number(h.dia_semana) !== Number(diaIso)) return false;
            return timeToMinutes(h.hora_inicio) < slotEnd && timeToMinutes(h.hora_fin) > slotStart;
        });
    }

    function findReservationForDateHour(labId, ymdStr, hourStr) {
        const slotStart = timeToMinutes(hourStr);
        const slotEnd = slotStart + 60;
        return RESERVAS_EVENTUALES.find(r => {
            if (Number(r.laboratorio_id) !== Number(labId)) return false;
            if (String(r.fecha) !== String(ymdStr)) return false;
            return timeToMinutes(r.hora_inicio) < slotEnd && timeToMinutes(r.hora_fin) > slotStart;
        });
    }

    function checkConflictRange(labId, ymdStr, hIniStr, hFinStr) {
        if (isPastDate(ymdStr)) {
            return 'No está permitido solicitar laboratorios en fechas anteriores a hoy.';
        }
        const dObj = parseYmd(ymdStr);
        const diaIso = getIsoDay(dObj);
        if (diaIso === 7) {
            return 'Los laboratorios operan de Lunes a Sábado. Elige una fecha de Lunes a Sábado.';
        }
        const startMin = timeToMinutes(hIniStr);
        const endMin = timeToMinutes(hFinStr);

        if (endMin <= startMin) {
            return 'La hora de término debe ser posterior a la hora de inicio.';
        }

        if (isPastSlot(ymdStr, hIniStr, hFinStr)) {
            return 'No es posible solicitar un bloque horario que ya transcurrió o inició el día de hoy.';
        }

        const fixedConflict = HORARIOS_FIJOS.find(h => {
            if (Number(h.laboratorio_id) !== Number(labId) || Number(h.dia_semana) !== Number(diaIso)) return false;
            return timeToMinutes(h.hora_inicio) < endMin && timeToMinutes(h.hora_fin) > startMin;
        });
        if (fixedConflict) {
            return `Choque con Horario Fijo: "${fixedConflict.materia}" (${fixedConflict.docente_nombre}) de ${fixedConflict.hora_inicio} a ${fixedConflict.hora_fin}.`;
        }

        const resConflict = RESERVAS_EVENTUALES.find(r => {
            if (Number(r.laboratorio_id) !== Number(labId) || String(r.fecha) !== String(ymdStr)) return false;
            return timeToMinutes(r.hora_inicio) < endMin && timeToMinutes(r.hora_fin) > startMin;
        });
        if (resConflict) {
            return `Choque con Reserva existente el ${resConflict.fecha_label}: "${resConflict.materia}" (${resConflict.hora_inicio} - ${resConflict.hora_fin}).`;
        }

        return null;
    }

    function syncNavButtons() {
        const selDate = parseYmd(selectedDateStr);
        const todayDate = parseYmd(TODAY_YMD);
        const curMonday = getMondayOfWeek(selDate);
        const todayMonday = getMondayOfWeek(todayDate);

        const prevWeekBtn = document.getElementById('btn-doc-prev-week');
        if (prevWeekBtn) {
            prevWeekBtn.disabled = formatYmd(curMonday) <= formatYmd(todayMonday);
        }

        const prevMonthBtn = document.getElementById('btn-doc-prev-month');
        if (prevMonthBtn) {
            const isCurrentOrPastMonth = (selDate.getFullYear() < todayDate.getFullYear()) ||
                (selDate.getFullYear() === todayDate.getFullYear() && selDate.getMonth() <= todayDate.getMonth());
            prevMonthBtn.disabled = isCurrentOrPastMonth;
        }
    }

    function syncModalHours(ymdStr) {
        const selIni = document.getElementById('mdrf-hora-inicio');
        const selFin = document.getElementById('mdrf-hora-fin');
        if (!selIni || !selFin) return;
        const isTodaySel = String(ymdStr) === String(TODAY_YMD);
        const nowMin = getNowMinutes();

        let firstValidIni = null;
        Array.from(selIni.options).forEach(opt => {
            const startMin = timeToMinutes(opt.value);
            const past = isPastDate(ymdStr) || (isTodaySel && startMin < nowMin);
            opt.disabled = past;
            if (!past && firstValidIni === null) firstValidIni = opt.value;
        });
        if (selIni.options[selIni.selectedIndex]?.disabled && firstValidIni) {
            selIni.value = firstValidIni;
        }

        const chosenStartMin = timeToMinutes(selIni.value || '07:00');
        let firstValidFin = null;
        Array.from(selFin.options).forEach(opt => {
            const finMin = timeToMinutes(opt.value);
            const invalid = isPastDate(ymdStr) || (isTodaySel && finMin <= nowMin) || (finMin <= chosenStartMin);
            opt.disabled = invalid;
            if (!invalid && firstValidFin === null) firstValidFin = opt.value;
        });
        if (selFin.options[selFin.selectedIndex]?.disabled && firstValidFin) {
            selFin.value = firstValidFin;
        }

        refreshModalConflictPreview();
    }

    function refreshModalConflictPreview() {
        const labSel = document.getElementById('mdrf-lab-id');
        const fechaEl = document.getElementById('mdrf-fecha');
        const hIniEl = document.getElementById('mdrf-hora-inicio');
        const hFinEl = document.getElementById('mdrf-hora-fin');
        const alertEl = document.getElementById('mdrf-conflict-alert');
        if (!labSel || !fechaEl || !hIniEl || !hFinEl) return;

        const lId = Number(labSel.value || activeLabId);
        const ymd = fechaEl.value || selectedDateStr;
        const hI = hIniEl.value || '07:00';
        const hF = hFinEl.value || nextHourLabel(hI, 1);

        const lab = getFullLabData(lId);
        const dObj = parseYmd(ymd);
        const diaNom = DIAS_NOMBRES[getIsoDay(dObj)] || 'Lunes';
        const titleEl = document.getElementById('mdrf-title');
        const subEl = document.getElementById('mdrf-subtitle');
        if (titleEl && lab) titleEl.textContent = `Solicitar laboratorio ${lab.codigo} · ${diaNom} ${formatDmy(dObj)}`;
        if (subEl && lab) subEl.textContent = `${lab.nombre} (${hI} a ${hF})`;

        if (alertEl) {
            const conflict = checkConflictRange(lId, ymd, hI, hF);
            if (conflict) {
                alertEl.textContent = conflict;
                alertEl.classList.remove('hidden');
            } else {
                alertEl.classList.add('hidden');
            }
        }
    }

    function getFullLabData(labId) {
        const bmLabs = (window.BM_DATA && Array.isArray(window.BM_DATA.labs)) ? window.BM_DATA.labs : [];
        const fromBm = bmLabs.find(x => Number(x.id) === Number(labId));
        const fromSummary = LABS.find(x => Number(x.id) === Number(labId)) || LABS[0];
        if (!fromBm) return fromSummary;
        return Object.assign({}, fromSummary || {}, fromBm);
    }

    function renderControlPanel(lab) {
        const fullLab = getFullLabData(lab.id) || lab;
        const badgeEl = document.getElementById('doc-ctrl-lab-badge');
        const titleEl = document.getElementById('doc-ctrl-lab-title');
        const specsEl = document.getElementById('doc-ctrl-lab-specs');
        const cntDispEl = document.getElementById('doc-ctrl-cnt-disp');
        const cntOcupEl = document.getElementById('doc-ctrl-cnt-ocup');
        const cntMantEl = document.getElementById('doc-ctrl-cnt-mant');
        const swWrap = document.getElementById('doc-ctrl-sw-chips');
        const pcsGrid = document.getElementById('doc-ctrl-pcs-grid');

        const pcs = (Array.isArray(fullLab.pcs) && fullLab.pcs.length)
            ? fullLab.pcs
            : Array.from({ length: 20 }, (_, idx) => {
                const n = String(idx + 1).padStart(2, '0');
                return { id: `LAB${fullLab.id}-PC${n}`, numero: n, codigo: `PC-${n}`, estado: 'disponible' };
            });

        let cDisp = 0, cOcup = 0, cMant = 0;
        pcs.forEach(p => {
            if (p.estado === 'mantenimiento') cMant++;
            else if (p.estado === 'ocupado' || p.estado === 'ocupada' || p.estado === 'reservado') cOcup++;
            else cDisp++;
        });

        if (badgeEl) badgeEl.textContent = fullLab.codigo;
        if (titleEl) titleEl.textContent = `Control de Estaciones (${fullLab.codigo}) · ${fullLab.nombre_corto || fullLab.corto || fullLab.nombre}`;

        const hw = fullLab.hw_detallado || fullLab.specs_detalladas || {};
        const hwSummary = [hw.cpu, hw.ram, hw.almacenamiento, hw.gpu].filter(Boolean).slice(0, 3).join(' · ') || (fullLab.hardware_corto || '20 Estaciones Homologadas');
        if (specsEl) {
            specsEl.textContent = `${fullLab.ubicacion || fullLab.planta || 'Campus TI'} · ${hwSummary}`;
        }

        if (cntDispEl) cntDispEl.textContent = cDisp;
        if (cntOcupEl) cntOcupEl.textContent = cOcup;
        if (cntMantEl) cntMantEl.textContent = cMant;

        const topDisp = document.getElementById('doc-cal-pcs-disp');
        const topOcup = document.getElementById('doc-cal-pcs-ocup');
        const topMant = document.getElementById('doc-cal-pcs-mant');
        if (topDisp) topDisp.textContent = cDisp;
        if (topOcup) topOcup.textContent = cOcup;
        if (topMant) topMant.textContent = cMant;

        if (swWrap) {
            const swArr = Array.isArray(fullLab.software_lista) && fullLab.software_lista.length
                ? fullLab.software_lista
                : (Array.isArray(fullLab.software) ? fullLab.software : []);
            swWrap.innerHTML = swArr.map(s => `<span class="bm-sw-chip">${esc(s)}</span>`).join('');
        }

        if (pcsGrid) {
            pcsGrid.innerHTML = pcs.map((pcItem, idxPc) => {
                const st = pcItem.estado || 'disponible';
                const dotCls = st === 'mantenimiento'
                    ? 'bg-[#EF4444]'
                    : ((st === 'ocupado' || st === 'ocupada' || st === 'reservado') ? 'bg-[#F59E0B]' : 'bg-[#10B981]');
                const cardTone = st === 'mantenimiento'
                    ? 'border-[#FECDD3] bg-[#FFF1F2] hover:border-[#F43F5E]'
                    : ((st === 'ocupado' || st === 'ocupada' || st === 'reservado')
                        ? 'border-[#FDE68A] bg-[#FFFBEB] hover:border-[#F59E0B]'
                        : 'border-[#A7F3D0] bg-[#ECFDF5] hover:bg-[#D1FAE5] hover:border-[#10B981]');
                const stLabel = st === 'mantenimiento'
                    ? 'No disponible'
                    : ((st === 'ocupado' || st === 'ocupada' || st === 'reservado') ? 'Ocupada' : 'Disponible');
                return `
                    <button type="button"
                            data-pc-id="${esc(pcItem.id)}"
                            data-estado="${esc(st)}"
                            data-tip="${esc(fullLab.codigo + ' · ' + pcItem.codigo + ' (' + stLabel + ') — Clic para ver especificaciones')}"
                            class="pc-tile p-3 rounded-xl border text-left transition cursor-pointer ${cardTone}">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-extrabold text-[#0D4A3E]">${esc(pcItem.codigo)}</span>
                            <span class="w-2.5 h-2.5 rounded-full ${dotCls}"></span>
                        </div>
                        <span class="text-[10.5px] font-bold block truncate mt-1 text-[#0C3B32]">${esc(stLabel)}</span>
                        <span class="text-[10px] font-mono block text-[#526E68]">Ficha #${idxPc + 1} &rarr;</span>
                    </button>
                `;
            }).join('');
        }
    }

    function renderAll() {
        const lab = getFullLabData(activeLabId);
        if (!lab) return;

        if (isPastDate(selectedDateStr)) {
            selectedDateStr = getNextValidSchoolYmd(TODAY_YMD);
        }

        syncNavButtons();

        // Actualizar selector superior de laboratorio
        document.querySelectorAll('#doc-cal-lab-tabs [data-doc-cal-lab]').forEach(btn => {
            const isAct = Number(btn.getAttribute('data-doc-cal-lab')) === Number(activeLabId);
            btn.className = 'px-3.5 py-2 rounded-xl text-xs font-mono font-extrabold border transition-all cursor-pointer flex items-center gap-1.5 ' +
                (isAct
                    ? 'bg-[#0D4A3E] text-white border-[#0D4A3E] shadow-xs'
                    : 'bg-[#F8FBFA] text-[#0C3B32] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:border-[#A7F3D0]');
        });

        // Sincronizar etiquetas de cabecera, selectores de formularios y panel inferior de Control de Laboratorio
        ['doc-cal-lab-code', 'doc-hdr-lab-code', 'doc-hdr-reserve-lab'].forEach(elId => {
            const el = document.getElementById(elId);
            if (el) el.textContent = lab.codigo;
        });
        const nameEl = document.getElementById('doc-cal-lab-name');
        const canonEl = document.getElementById('doc-cal-lab-canon');
        if (nameEl) nameEl.textContent = lab.nombre || lab.corto;
        if (canonEl) {
            canonEl.textContent = lab.canon ? (lab.canon_estado || 'Cañón 4K Activo') : 'Sin Cañón Fijo';
            canonEl.className = 'px-2.5 py-0.5 rounded-md border font-bold ' +
                (lab.canon ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : 'border-[#DCEAE5] bg-white text-[#526E68]');
        }

        const reqSelect = document.getElementById('doc-req-sala-select');
        if (reqSelect && reqSelect.value !== lab.codigo) {
            reqSelect.value = lab.codigo;
        }
        const mdrfLabSelect = document.getElementById('mdrf-lab-id');
        if (mdrfLabSelect && String(mdrfLabSelect.value) !== String(lab.id)) {
            mdrfLabSelect.value = String(lab.id);
        }

        const dateInput = document.getElementById('doc-cal-date-input');
        if (dateInput && dateInput.value !== selectedDateStr) {
            dateInput.value = selectedDateStr;
        }

        // Actualizar reactivamente el panel inferior de Control de Laboratorio (20 PCs + hardware/software)
        renderControlPanel(lab);

        if (viewMode === 'month') {
            renderMonthView(lab);
        } else {
            renderWeekView(lab);
        }
    }

    function renderWeekView(lab) {
        const selDate = parseYmd(selectedDateStr);
        const monday = getMondayOfWeek(selDate);
        const weekDays = [];
        for (let i = 0; i < 6; i++) {
            const d = new Date(monday.getTime());
            d.setDate(monday.getDate() + i);
            const ymd = formatYmd(d);
            weekDays.push({
                iso: i + 1,
                nombre: DIAS_NOMBRES[i + 1],
                ymd: ymd,
                dmy: formatDmy(d),
                shortDate: `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}`,
                isSelected: ymd === selectedDateStr,
                isPast: isPastDate(ymd)
            });
        }

        const rangeLabel = document.getElementById('doc-cal-week-range');
        if (rangeLabel && weekDays.length === 6) {
            rangeLabel.textContent = `Semana del ${weekDays[0].dmy} al ${weekDays[5].dmy} (Lun–Sáb)`;
        }

        // Renderizar encabezados redondeados de Lunes a Sábado con bloqueo visual de días pasados
        const headersEl = document.getElementById('doc-cal-week-headers');
        if (headersEl) {
            headersEl.innerHTML = `
                <div class="rounded-xl bg-[#EFF7F4] border border-[#DCEAE5] py-2 px-1 flex items-center justify-center text-center">
                    <span class="text-[9px] sm:text-[10px] font-mono font-extrabold text-[#0D4A3E]">HORA</span>
                </div>
            ` + weekDays.map(wd => {
                const hideSat = Number(wd.iso) === 6 ? 'hidden md:flex' : 'flex';
                const shortName = wd.nombre.slice(0, 3);
                if (wd.isPast) {
                    return `
                        <button type="button" disabled
                                class="${hideSat} flex-col items-center justify-center rounded-xl py-2 px-1 text-center bg-slate-200 text-slate-500 border border-slate-300 opacity-65 cursor-not-allowed select-none">
                            <span class="text-[10px] sm:text-xs font-black leading-none md:hidden">${esc(shortName)}</span>
                            <span class="hidden md:block text-xs font-black leading-none">${esc(wd.nombre)}</span>
                            <span class="font-mono text-[9px] sm:text-[10px] mt-0.5 leading-none">${esc(wd.shortDate)}</span>
                        </button>
                    `;
                }
                return `
                    <button type="button"
                            onclick="window.DocenteCalendario.setDate('${wd.ymd}')"
                            class="${hideSat} flex-col items-center justify-center rounded-xl py-2 px-1 text-center transition cursor-pointer ${wd.isSelected ? 'bg-[#0D4A3E] text-white ring-2 ring-[#10B981]' : 'bg-[#0D4A3E]/90 hover:bg-[#0D4A3E] text-white'}">
                        <span class="text-[10px] sm:text-xs font-black leading-none md:hidden">${esc(shortName)}</span>
                        <span class="hidden md:block text-xs font-black leading-none">${esc(wd.nombre)}</span>
                        <span class="font-mono text-[9px] sm:text-[10px] text-[#A7F3D0] mt-0.5 leading-none">${esc(wd.shortDate)}</span>
                    </button>
                `;
            }).join('');
        }

        const bodyEl = document.getElementById('doc-cal-week-body');
        if (!bodyEl) return;
        const frag = document.createDocumentFragment();
        const labFijos = HORARIOS_FIJOS.filter(h => Number(h.laboratorio_id) === Number(activeLabId));
        const labReservas = RESERVAS_EVENTUALES.filter(r => Number(r.laboratorio_id) === Number(activeLabId));

        let cntFree = 0, cntFixed = 0, cntRes = 0;
        const cleanDocente = s => String(s ?? '').replace(/^[¿?\uFFFD\s·•\-]+/g, '').replace(/¿+/g, '').trim() || 'Docente Titular';
        const dispPcs = Number((lab.conteo && lab.conteo.disponible) ?? lab.libres ?? 0);
        const ocupPcs = Number((lab.conteo && lab.conteo.ocupado) ?? lab.ocupadas ?? 0);
        const mantPcs = Number((lab.conteo && lab.conteo.mantenimiento) ?? lab.mantenimiento ?? 0);
        const pcCountsBadgesHtml = `
            <div class="flex items-center justify-between gap-1 px-2 py-1 rounded-lg bg-white/80 border border-black/5 font-mono text-[9.5px] font-extrabold leading-none">
                <span class="inline-flex items-center gap-1 text-[#047857]"><span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>${dispPcs} eq. disp.</span>
                <span class="inline-flex items-center gap-1 text-[#B45309]"><span class="w-1.5 h-1.5 rounded-full bg-[#F59E0B]"></span>${ocupPcs} ocup</span>
                <span class="inline-flex items-center gap-1 text-[#BE123C]"><span class="w-1.5 h-1.5 rounded-full bg-[#F43F5E]"></span>${mantPcs} rev</span>
            </div>
        `;
        const BASE_CARD_CLASSES = 'min-h-[46px] sm:min-h-[60px] p-1 sm:p-2 rounded-xl flex-col items-center justify-center text-center overflow-hidden transition-all duration-150';
        const shortNameDoc = (doc, mat) => {
            const c = cleanDocente(doc).replace(/^(Dr\.|Dra\.|Ing\.|Mtro\.|Mtra\.|Lic\.|Prof\.)\s*/i, '').trim();
            const parts = c.split(/\s+/).filter(Boolean);
            if (parts.length >= 2) return parts[parts.length - 1];
            if (parts.length === 1 && parts[0].length <= 12) return parts[0];
            const m = String(mat || 'Clase').trim();
            return m.length > 10 ? m.slice(0, 10) + '…' : m;
        };

        HORAS.forEach(horaStr => {
            const finStr = nextHourLabel(horaStr, 1);
            const row = document.createElement('div');
            row.className = 'grid grid-cols-[42px_repeat(5,minmax(0,1fr))] md:grid-cols-[68px_repeat(6,minmax(0,1fr))] gap-1 sm:gap-2 items-stretch';

            const timePill = document.createElement('div');
            timePill.className = 'min-h-[46px] sm:min-h-[60px] rounded-xl bg-[#F2F8F6] border border-[#DCEAE5] flex flex-col items-center justify-center px-0.5 text-center';
            timePill.innerHTML = `
                <span class="font-mono text-[10px] sm:text-xs font-black text-[#0D4A3E] leading-none">${esc(horaStr)}</span>
                <span class="hidden sm:block font-mono text-[9px] font-bold text-[#526E68] mt-0.5 leading-none">${esc(finStr)}</span>
            `;
            row.appendChild(timePill);

            weekDays.forEach(wd => {
                const slotStart = timeToMinutes(horaStr);
                const slotEnd = slotStart + 60;
                const fijo = labFijos.find(h => Number(h.dia_semana) === Number(wd.iso) && timeToMinutes(h.hora_inicio) < slotEnd && timeToMinutes(h.hora_fin) > slotStart);
                const reserva = !fijo ? labReservas.find(r => String(r.fecha) === String(wd.ymd) && timeToMinutes(r.hora_inicio) < slotEnd && timeToMinutes(r.hora_fin) > slotStart) : null;
                const pastSlot = isPastSlot(wd.ymd, horaStr, finStr);
                const cell = document.createElement('div');
                const hideSat = Number(wd.iso) === 6 ? 'hidden md:flex' : 'flex';

                if (fijo) {
                    cntFixed++;
                    const esMia = isOwnFixedClass(fijo);
                    const docenteLimpio = cleanDocente(fijo.docente_nombre);
                    const shortTxt = shortNameDoc(docenteLimpio, fijo.materia);
                    cell.className = `${hideSat} ${BASE_CARD_CLASSES} bg-[#FFFBEB] border cursor-pointer ` +
                        (esMia ? 'border-[#0D4A3E] ring-1 ring-[#0D4A3E]/30' : 'border-[#FDE68A] hover:border-amber-400');
                    cell.setAttribute('data-tip', `${esMia ? 'Tu Clase Fija' : 'CLASE FIJA'}: ${fijo.materia} · ${docenteLimpio}`);
                    cell.innerHTML = `
                        <span class="text-[9.5px] sm:text-[11px] font-black text-[#0C3B32] leading-tight truncate w-full">${esc(shortTxt)}</span>
                        <span class="hidden sm:block text-[9.5px] font-bold text-[#B45309] truncate w-full mt-0.5">${esc(fijo.materia)}</span>
                    `;
                    cell.onclick = () => {
                        if (window.LabTIUI && window.LabTIUI.openClassDrawer) {
                            window.LabTIUI.openClassDrawer({ ...fijo, docente_nombre: docenteLimpio, tipo: 'fijo' });
                        }
                    };
                } else if (reserva) {
                    cntRes++;
                    const docenteLimpio = cleanDocente(reserva.docente_nombre);
                    const isPend = String(reserva.estado || '').toLowerCase() === 'pendiente';
                    const shortTxt = isPend ? 'Pendiente' : shortNameDoc(docenteLimpio, reserva.materia);
                    cell.className = isPend
                        ? `${hideSat} ${BASE_CARD_CLASSES} bg-[#F5F3FF] border border-[#DDD6FE] text-[#6D28D9] cursor-pointer`
                        : `${hideSat} ${BASE_CARD_CLASSES} bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7] cursor-pointer`;
                    cell.setAttribute('data-tip', `Reservado el ${wd.dmy}: ${reserva.materia} (${docenteLimpio})`);
                    cell.innerHTML = `
                        <span class="text-[9.5px] sm:text-[11px] font-black leading-tight truncate w-full">${esc(shortTxt)}</span>
                        <span class="hidden sm:block text-[9.5px] font-bold opacity-85 truncate w-full mt-0.5">${esc(reserva.materia)}</span>
                    `;
                    cell.onclick = () => {
                        if (window.LabTIUI && window.LabTIUI.openClassDrawer) {
                            window.LabTIUI.openClassDrawer({ ...reserva, docente_nombre: docenteLimpio, tipo: 'eventual' });
                        }
                    };
                } else if (pastSlot && !modoFijo) {
                    cell.className = `${hideSat} ${BASE_CARD_CLASSES} bg-slate-100 border border-slate-200 text-slate-400 opacity-60 cursor-not-allowed select-none`;
                    cell.setAttribute('aria-disabled', 'true');
                    cell.innerHTML = `<span class="text-[9px] font-bold">—</span>`;
                } else {
                    cntFree++;
                    cell.className = `group ${hideSat} ${BASE_CARD_CLASSES} bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] hover:bg-[#D1FAE5] hover:border-emerald-400 cursor-pointer`;
                    cell.setAttribute('data-tip', `Clic para solicitar laboratorio ${lab.codigo} el ${wd.nombre} ${wd.dmy} a las ${horaStr}`);
                    cell.innerHTML = `<span class="text-[9.5px] sm:text-[11px] font-extrabold leading-none">Libre</span>`;
                    if (modoFijo) {
                        const keyFijo = `${activeLabId}|${wd.iso}|${horaStr}`;
                        const seleccionado = fijoSel.has(keyFijo);
                        if (seleccionado) {
                            cell.classList.add('ring-4', 'ring-[#0D4A3E]', 'bg-[#A7F3D0]');
                        }
                        cell.setAttribute('data-tip', `${seleccionado ? 'Quitar' : 'Agregar'} ${wd.nombre} ${horaStr} a la clase fija`);
                        const lblSel = cell.querySelector('.group-hover\\:underline');
                        if (lblSel) lblSel.textContent = seleccionado ? 'Seleccionado ✓' : 'Elegir';
                        cell.onclick = () => {
                            if (fijoSel.has(keyFijo)) fijoSel.delete(keyFijo); else fijoSel.add(keyFijo);
                            renderAll();
                        };
                    } else {
                        cell.onclick = () => openReservaModal(activeLabId, wd.ymd, horaStr);
                    }
                }

                row.appendChild(cell);
            });

            frag.appendChild(row);
        });
        bodyEl.replaceChildren(frag);

        const elFree = document.getElementById('doc-cal-cnt-free');
        const elFixed = document.getElementById('doc-cal-cnt-fixed');
        const elRes = document.getElementById('doc-cal-cnt-res');
        if (elFree) elFree.textContent = cntFree;
        if (elFixed) elFixed.textContent = cntFixed;
        if (elRes) elRes.textContent = cntRes;
        actualizarPanelFijo();
    }

    function fijoSeleccionActiva() {
        return Array.from(fijoSel).filter(k => k.split('|')[0] === String(activeLabId));
    }

    function labCodeActivo() {
        const lab = LABS.find(l => Number(l.id) === Number(activeLabId));
        return lab ? lab.codigo : 'L-' + String(activeLabId).padStart(2, '0');
    }

    function renderPendientesFijos() {
        const box = document.getElementById('doc-fijo-pendientes');
        if (!box) return;
        const lotes = {};
        (PENDIENTES_FIJOS || []).forEach(p => {
            const k = p.solicitud_lote || ('IND-' + p.id);
            (lotes[k] = lotes[k] || []).push(p);
        });
        const keys = Object.keys(lotes);
        if (!keys.length) { box.innerHTML = ''; return; }
        box.innerHTML = '<p class="text-[11px] font-extrabold uppercase tracking-wider text-[#B45309]">Mis solicitudes pendientes de aprobación</p>' + keys.map(k => {
            const b = lotes[k]; const f = b[0];
            const bloques = b.map(x => `${esc(x.dia_nombre)} ${esc(x.rango)}`).join(' · ');
            return `<div class="p-3 rounded-xl border border-[#FDE68A] bg-white text-xs flex flex-wrap items-center justify-between gap-2">
                <div class="min-w-0"><p class="font-extrabold text-[#0C3B32]">${esc(f.materia)} · ${esc(f.lab_codigo)} · ${esc(f.alcance_label)}</p>
                <p class="font-mono text-[11px] text-[#526E68]">${esc(f.fecha_rango_label)} — ${bloques}</p></div>
                <span class="px-2.5 py-0.5 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] text-[#B45309] text-[10px] font-extrabold uppercase shrink-0">Pendiente</span></div>`;
        }).join('');
    }

    function actualizarPanelFijo() {
        const form = document.getElementById('doc-fijo-form');
        const btn = document.getElementById('doc-fijo-toggle');
        if (form) form.classList.toggle('hidden', !modoFijo);
        if (btn) btn.textContent = modoFijo ? 'Cancelar selección de clase fija' : 'Seleccionar bloques para clase fija';
        const cnt = document.getElementById('doc-fijo-count');
        if (cnt) cnt.textContent = fijoSeleccionActiva().length;
        const lab = document.getElementById('doc-fijo-lab');
        if (lab) lab.textContent = labCodeActivo();
        renderPendientesFijos();
    }

    function toggleModoFijo() {
        modoFijo = !modoFijo;
        if (!modoFijo) fijoSel.clear();
        else {
            if (viewMode && viewMode !== 'week' && typeof setViewMode === 'function') setViewMode('week');
            onAlcanceChange(document.getElementById('doc-fijo-alcance')?.value || 'cuatrimestre');
        }
        renderAll();
    }

    function limpiarSeleccionFijo() {
        Array.from(fijoSel).forEach(k => { if (k.split('|')[0] === String(activeLabId)) fijoSel.delete(k); });
        renderAll();
    }

    function onAlcanceChange(valor) {
        const ini = document.getElementById('doc-fijo-inicio');
        const fin = document.getElementById('doc-fijo-fin');
        if (valor === 'cuatrimestre' && ini && fin && !ini.value && !fin.value) {
            const d0 = new Date(TODAY_YMD + 'T00:00:00');
            const d1 = new Date(d0.getTime() + 16 * 7 * 86400000);
            const fmt = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
            ini.value = fmt(d0);
            fin.value = fmt(d1);
        }
    }

    async function enviarHorarioFijo() {
        const sel = fijoSeleccionActiva();
        if (!sel.length) {
            if (window.LabTIUI) window.LabTIUI.toast('Selecciona al menos un bloque en el horario grande.', 'warning');
            return;
        }
        const bloques = sel.map(k => {
            const parts = k.split('|');
            return { dia_semana: Number(parts[1]), hora_inicio: parts[2], hora_fin: nextHourLabel(parts[2], 1) };
        });
        const payload = {
            laboratorio_id: Number(activeLabId),
            materia: (document.getElementById('doc-fijo-materia').value || '').trim(),
            grupo: (document.getElementById('doc-fijo-grupo').value || '').trim(),
            alcance_periodo: document.getElementById('doc-fijo-alcance').value,
            fecha_inicio: document.getElementById('doc-fijo-inicio').value,
            fecha_fin: document.getElementById('doc-fijo-fin').value,
            bloques: bloques
        };
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const submitBtn = document.getElementById('doc-fijo-submit');
        if (submitBtn) submitBtn.disabled = true;
        try {
            const res = await fetch(@json(route('panel.docente.horarios-fijos.solicitar')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (res.ok && data.success) {
                PENDIENTES_FIJOS = data.misHorariosPendientes || PENDIENTES_FIJOS;
                modoFijo = false;
                fijoSel.clear();
                document.getElementById('doc-fijo-form').reset();
                renderAll();
                if (window.LabTIUI) window.LabTIUI.toast(data.message || 'Solicitud enviada al Administrador.', 'ok');
            } else if (window.LabTIUI) {
                window.LabTIUI.toast((data && data.message) || 'No fue posible enviar la solicitud.', 'error');
            }
        } catch (err) {
            if (window.LabTIUI) window.LabTIUI.toast('Error de red al enviar la solicitud de horario fijo.', 'error');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    }
    function renderMonthView(lab) {
        const selDate = parseYmd(selectedDateStr);
        const year = selDate.getFullYear();
        const month = selDate.getMonth();

        const monthTitle = document.getElementById('doc-month-title');
        if (monthTitle) monthTitle.textContent = `${MESES_NOMBRES[month]} ${year} · ${lab.codigo}`;

        const firstDay = new Date(year, month, 1, 12, 0, 0);
        const lastDay = new Date(year, month + 1, 0, 12, 0, 0);
        const startOffset = getIsoDay(firstDay) - 1;

        const daysGrid = document.getElementById('doc-month-days-grid');
        if (daysGrid) {
            daysGrid.innerHTML = '';
            for (let b = 0; b < startOffset; b++) {
                const empty = document.createElement('div');
                empty.className = 'h-20 rounded-xl bg-white/40 border border-dashed border-[#DCEAE5]';
                daysGrid.appendChild(empty);
            }

            for (let dayNum = 1; dayNum <= lastDay.getDate(); dayNum++) {
                const dObj = new Date(year, month, dayNum, 12, 0, 0);
                const ymd = formatYmd(dObj);
                const iso = getIsoDay(dObj);
                const isSelected = ymd === selectedDateStr;
                const isSunday = iso === 7;
                const pastDay = isPastDate(ymd);

                const fixedCount = HORARIOS_FIJOS.filter(h => Number(h.laboratorio_id) === Number(activeLabId) && Number(h.dia_semana) === iso).length;
                const resCount = RESERVAS_EVENTUALES.filter(r => Number(r.laboratorio_id) === Number(activeLabId) && String(r.fecha) === ymd).length;

                const btn = document.createElement('button');
                btn.type = 'button';

                if (pastDay || isSunday) {
                    btn.disabled = true;
                    btn.className = 'h-20 p-2.5 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 opacity-55 cursor-not-allowed flex flex-col justify-between text-left select-none';
                    btn.setAttribute('data-tip', pastDay ? `Fecha pasada bloqueada (${formatDmy(dObj)})` : `Domingo inhábil (${formatDmy(dObj)})`);
                    btn.innerHTML = `
                        <div class="flex items-center justify-between w-full">
                            <span class="font-mono text-xs font-black ${pastDay ? 'line-through' : ''}">${dayNum}</span>
                            <svg class="w-3 h-3 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </div>
                        <span class="block text-[9.5px] font-bold text-slate-400">${pastDay ? 'Pasado' : 'Inhábil'}</span>
                    `;
                } else {
                    btn.className = 'h-20 p-2.5 rounded-xl border text-left flex flex-col justify-between transition cursor-pointer ' +
                        (isSelected
                            ? 'bg-[#0D4A3E] text-white border-[#0D4A3E] shadow-sm scale-[1.02]'
                            : 'bg-white hover:bg-[#ECFDF5] text-[#0C3B32] border-[#DCEAE5] hover:border-[#A7F3D0]');

                    btn.innerHTML = `
                        <div class="flex items-center justify-between w-full">
                            <span class="font-mono text-xs font-black">${dayNum}</span>
                            <span class="w-2 h-2 rounded-full ${isSelected ? 'bg-[#6EE7B7]' : 'bg-[#10B981]'}"></span>
                        </div>
                        <div class="space-y-0.5 w-full">
                            ${fixedCount > 0 ? `<span class="block text-[9.5px] font-extrabold px-1.5 py-0.5 rounded truncate ${isSelected ? 'bg-white/20 text-[#FDE68A]' : 'bg-[#FFFBEB] text-[#B45309]'}">${fixedCount} fija(s)</span>` : ''}
                            ${resCount > 0 ? `<span class="block text-[9.5px] font-extrabold px-1.5 py-0.5 rounded truncate ${isSelected ? 'bg-white/20 text-[#BAE6FD]' : 'bg-[#F0F9FF] text-[#0284C7]'}">${resCount} res.</span>` : ''}
                            ${(fixedCount === 0 && resCount === 0) ? `<span class="block text-[9.5px] font-bold ${isSelected ? 'text-[#A7F3D0]' : 'text-[#047857]'}">Libre</span>` : ''}
                        </div>
                    `;
                    btn.onclick = () => setDate(ymd);
                }
                daysGrid.appendChild(btn);
            }
        }

        // Renderizar bloques horarios del día seleccionado en el panel derecho de la vista mensual
        const selIso = getIsoDay(selDate);
        const selLabel = document.getElementById('doc-month-selected-date-label');
        if (selLabel) {
            selLabel.textContent = `${DIAS_NOMBRES[selIso]} ${formatDmy(selDate)} · ${lab.codigo}`;
        }

        const slotsWrap = document.getElementById('doc-month-day-slots');
        if (slotsWrap) {
            slotsWrap.innerHTML = '';
            HORAS.forEach(horaStr => {
                const finStr = nextHourLabel(horaStr, 1);
                const fijo = findFixedForDayHour(activeLabId, selIso, horaStr);
                const reserva = !fijo ? findReservationForDateHour(activeLabId, selectedDateStr, horaStr) : null;
                const pastSlot = isPastSlot(selectedDateStr, horaStr, finStr);
                const card = document.createElement('div');

                if (fijo) {
                    const esMia = isOwnFixedClass(fijo);
                    card.className = 'p-3.5 rounded-xl bg-[#FFFBEB] border border-[#FDE68A] flex flex-col justify-between gap-1.5';
                    card.innerHTML = `
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs font-black text-[#B45309]">${esc(horaStr)} - ${esc(finStr)}</span>
                            <span class="px-2 py-0.5 rounded text-[9.5px] font-extrabold uppercase ${esMia ? 'bg-[#0D4A3E] text-white' : 'bg-white text-[#B45309] border border-[#FDE68A]'}">${esMia ? 'Mi Clase Fija' : 'Bloqueado'}</span>
                        </div>
                        <p class="text-xs font-extrabold text-[#0C3B32] truncate">${esc(fijo.materia)}</p>
                        <span class="text-[11px] font-bold text-[#B45309] truncate">${esc(fijo.docente_nombre)}</span>
                    `;
                } else if (reserva) {
                    card.className = 'p-3.5 rounded-xl bg-[#F0F9FF] border border-[#BAE6FD] flex flex-col justify-between gap-1.5';
                    card.innerHTML = `
                        <div class="flex items-center justify-between">
                            <span class="font-mono text-xs font-black text-[#0284C7]">${esc(horaStr)} - ${esc(finStr)}</span>
                            <span class="px-2 py-0.5 rounded text-[9.5px] font-extrabold uppercase bg-white text-[#0284C7] border border-[#BAE6FD]">Reservado</span>
                        </div>
                        <p class="text-xs font-extrabold text-[#0C3B32] truncate">${esc(reserva.materia)}</p>
                        <span class="text-[11px] font-bold text-[#0284C7] truncate">${esc(reserva.docente_nombre)}</span>
                    `;
                } else if (pastSlot) {
                    card.className = 'p-3.5 rounded-xl bg-slate-100 border border-slate-200 text-slate-400 opacity-65 cursor-not-allowed flex items-center justify-between gap-2 select-none';
                    card.innerHTML = `
                        <div>
                            <span class="font-mono text-xs font-black text-slate-400 block">${esc(horaStr)} - ${esc(finStr)}</span>
                            <span class="text-[11px] font-bold text-slate-400">${isPastDate(selectedDateStr) ? 'Fecha pasada' : 'Hora pasada'}</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-500 text-[10.5px] font-extrabold shrink-0">Cerrado</span>
                    `;
                } else {
                    card.className = 'p-3.5 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] hover:bg-[#D1FAE5] flex items-center justify-between gap-2 cursor-pointer transition';
                    card.innerHTML = `
                        <div>
                            <span class="font-mono text-xs font-black text-[#047857] block">${esc(horaStr)} - ${esc(finStr)}</span>
                            <span class="text-[11px] font-bold text-[#0C3B32]">20 Equipos disponibles</span>
                        </div>
                        <span class="px-3 py-1.5 rounded-lg bg-[#0D4A3E] text-white text-[11px] font-extrabold shrink-0">Solicitar laboratorio</span>
                    `;
                    card.onclick = () => openReservaModal(activeLabId, selectedDateStr, horaStr);
                }

                slotsWrap.appendChild(card);
            });
        }
    }

    function setViewMode(mode) {
        viewMode = mode === 'month' ? 'month' : 'week';
        const weekEl = document.getElementById('doc-cal-week-container');
        const monthEl = document.getElementById('doc-cal-month-container');
        const btnWeek = document.getElementById('btn-doc-view-week');
        const btnMonth = document.getElementById('btn-doc-view-month');

        if (weekEl) weekEl.classList.toggle('hidden', viewMode !== 'week');
        if (monthEl) monthEl.classList.toggle('hidden', viewMode !== 'month');
        if (btnWeek) {
            btnWeek.className = 'px-3.5 py-1.5 rounded-lg text-xs transition cursor-pointer ' +
                (viewMode === 'week' ? 'font-extrabold bg-[#0D4A3E] text-white' : 'font-bold text-[#526E68] hover:text-[#0C3B32]');
        }
        if (btnMonth) {
            btnMonth.className = 'px-3.5 py-1.5 rounded-lg text-xs transition cursor-pointer ' +
                (viewMode === 'month' ? 'font-extrabold bg-[#0D4A3E] text-white' : 'font-bold text-[#526E68] hover:text-[#0C3B32]');
        }
        renderAll();
    }

    function selectLab(labId, scrollToCalendar = false) {
        const parsed = Number(labId);
        if (parsed >= 1 && parsed <= 10) {
            activeLabId = parsed;
        }
        renderAll();
        if (scrollToCalendar) {
            const targetEl = document.getElementById('mod-docente-calendario');
            if (targetEl) targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function selectLabByCode(codeStr) {
        const found = LABS.find(l => String(l.codigo).toUpperCase() === String(codeStr).trim().toUpperCase());
        if (found) {
            selectLab(found.id, false);
        }
    }

    function onModalLabChange(labId) {
        selectLab(labId, false);
        refreshModalConflictPreview();
    }

    function getActiveLabCode() {
        const l = getFullLabData(activeLabId);
        return (l && l.codigo) ? l.codigo : 'L-01';
    }

    function openQuickReserveForLab(labId = null) {
        if (labId) {
            activeLabId = Number(labId) || activeLabId;
            renderAll();
        }
        let targetYmd = getNextValidSchoolYmd(selectedDateStr);
        let chosenSlot = HORAS.find(h => !checkConflictRange(activeLabId, targetYmd, h, nextHourLabel(h, 1)));

        // Si en la fecha actual ya no quedan bloques libres hoy, buscar el siguiente día hábil (Lun-Sáb) con espacio
        if (!chosenSlot) {
            const probe = parseYmd(targetYmd);
            for (let step = 1; step <= 14; step++) {
                probe.setDate(probe.getDate() + 1);
                if (getIsoDay(probe) === 7) continue;
                const candYmd = formatYmd(probe);
                const freeHour = HORAS.find(h => !checkConflictRange(activeLabId, candYmd, h, nextHourLabel(h, 1)));
                if (freeHour) {
                    targetYmd = candYmd;
                    chosenSlot = freeHour;
                    selectedDateStr = candYmd;
                    renderAll();
                    break;
                }
            }
        }

        openReservaModal(activeLabId, targetYmd, chosenSlot || '07:00');
    }

    function setDate(ymdStr) {
        if (!ymdStr) return;
        if (isPastDate(ymdStr)) {
            const dateInput = document.getElementById('doc-cal-date-input');
            if (dateInput) dateInput.value = selectedDateStr;
            if (window.LabTIUI) {
                window.LabTIUI.toast('No está permitido seleccionar fechas pasadas. Elige hoy o una fecha futura.', 'error');
            }
            return;
        }
        const dObj = parseYmd(ymdStr);
        if (getIsoDay(dObj) === 7) {
            const dateInput = document.getElementById('doc-cal-date-input');
            if (dateInput) dateInput.value = selectedDateStr;
            if (window.LabTIUI) {
                window.LabTIUI.toast('Los laboratorios operan de Lunes a Sábado. Selecciona un día hábil.', 'warning');
            }
            return;
        }
        selectedDateStr = ymdStr;
        renderAll();
    }

    function shiftDays(delta) {
        const d = parseYmd(selectedDateStr);
        d.setDate(d.getDate() + delta);
        if (getIsoDay(d) === 7) {
            d.setDate(d.getDate() + (delta >= 0 ? 1 : -1));
        }
        const candidateYmd = formatYmd(d);
        selectedDateStr = isPastDate(candidateYmd) ? getNextValidSchoolYmd(TODAY_YMD) : candidateYmd;
        renderAll();
    }

    function jumpWeeks(weeksAhead) {
        const d = parseYmd(TODAY_YMD);
        d.setDate(d.getDate() + (Number(weeksAhead || 1) * 7));
        if (getIsoDay(d) === 7) d.setDate(d.getDate() + 1);
        selectedDateStr = formatYmd(d);
        renderAll();
    }

    function shiftMonth(delta) {
        const d = parseYmd(selectedDateStr);
        d.setMonth(d.getMonth() + delta);
        const candidateYmd = formatYmd(d);
        selectedDateStr = isPastDate(candidateYmd) ? getNextValidSchoolYmd(TODAY_YMD) : getNextValidSchoolYmd(candidateYmd);
        renderAll();
    }

    function goToday() {
        selectedDateStr = getNextValidSchoolYmd(TODAY_YMD);
        renderAll();
    }

    function openReservaModal(labId, ymdStr, horaIni) {
        if (isPastSlot(ymdStr, horaIni, nextHourLabel(horaIni, 1))) {
            if (window.LabTIUI) {
                window.LabTIUI.toast('No se pueden realizar reservas en fechas u horas que ya pasaron.', 'error');
            }
            return;
        }
        const dObj = parseYmd(ymdStr);
        if (getIsoDay(dObj) === 7) {
            if (window.LabTIUI) {
                window.LabTIUI.toast('Los laboratorios operan de Lunes a Sábado. No se permiten reservas en domingo.', 'error');
            }
            return;
        }

        activeLabId = Number(labId) || activeLabId;
        const lab = getFullLabData(activeLabId);
        const diaNom = DIAS_NOMBRES[getIsoDay(dObj)] || 'Lunes';

        const oneHourEnd = nextHourLabel(horaIni, 1);
        const twoHourEnd = nextHourLabel(horaIni, 2);
        const canTwoHours = timeToMinutes(twoHourEnd) <= 21 * 60 && !checkConflictRange(activeLabId, ymdStr, horaIni, twoHourEnd);
        const suggestedEnd = canTwoHours ? twoHourEnd : oneHourEnd;

        document.getElementById('mdrf-lab-id').value = lab.id;
        document.getElementById('mdrf-fecha').value = ymdStr;
        document.getElementById('mdrf-hora-inicio').value = horaIni;
        syncModalHours(ymdStr);
        document.getElementById('mdrf-hora-inicio').value = horaIni;
        document.getElementById('mdrf-hora-fin').value = suggestedEnd;
        document.getElementById('mdrf-title').textContent = `Solicitar laboratorio ${lab.codigo} · ${diaNom} ${formatDmy(dObj)}`;
        document.getElementById('mdrf-subtitle').textContent = `${lab.nombre} (${horaIni} a ${suggestedEnd})`;

        refreshModalConflictPreview();

        const modal = document.getElementById('modal-docente-reserva-fecha');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal() {
        const modal = document.getElementById('modal-docente-reserva-fecha');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function initDocenteView() {
        // Si la URL incluye ?lab=N, sincronizar estado reactivo inicial
        try {
            const qLab = Number(new URLSearchParams(window.location.search).get('lab'));
            if (qLab >= 1 && qLab <= 10) activeLabId = qLab;
        } catch (e) {}

        selectedDateStr = getNextValidSchoolYmd(TODAY_YMD);
        renderAll();

        window.addEventListener('labti:pc-updated', () => {
            const currentLab = getFullLabData(activeLabId);
            if (currentLab) renderControlPanel(currentLab);
        });

        const formReserva = document.getElementById('form-docente-reserva-fecha');
        if (formReserva && formReserva.dataset.ajaxBound !== '1') {
            formReserva.dataset.ajaxBound = '1';
            formReserva.addEventListener('submit', function (e) {
                e.preventDefault();
                const labId = document.getElementById('mdrf-lab-id').value;
                const fecha = document.getElementById('mdrf-fecha').value;
                const hIni = document.getElementById('mdrf-hora-inicio').value;
                const hFin = document.getElementById('mdrf-hora-fin').value;
                const alertEl = document.getElementById('mdrf-conflict-alert');

                const conflictMsg = checkConflictRange(labId, fecha, hIni, hFin);
                if (conflictMsg) {
                    if (alertEl) {
                        alertEl.textContent = conflictMsg;
                        alertEl.classList.remove('hidden');
                    }
                    if (window.LabTIUI) window.LabTIUI.toast(conflictMsg, 'error');
                    return;
                }

                const runReserva = async () => {
                    const fd = new FormData(formReserva);
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || fd.get('_token') || '';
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
                        const data = await res.json();
                        if (res.ok && data.success) {
                            RESERVAS_EVENTUALES = data.reservasEventuales || RESERVAS_EVENTUALES;
                            if (window.BM_DATA) window.BM_DATA.reservasEventuales = RESERVAS_EVENTUALES;
                            activeLabId = Number(labId);
                            selectedDateStr = fecha;
                            closeModal();
                            renderAll();

                            if (data.reserva) {
                                const list = document.getElementById('doc-mis-reservas-list');
                                if (list) {
                                    const card = document.createElement('div');
                                    card.className = 'p-4 rounded-xl border border-[#BAE6FD] flex items-center justify-between gap-3 text-xs bg-[#F0F9FF] bm-reveal';
                                    card.innerHTML = `
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2.5 py-0.5 rounded-lg font-mono font-extrabold bg-[#0D4A3E] text-white">${esc(data.reserva.lab_codigo)}</span>
                                                <span class="px-2.5 py-0.5 rounded-lg border border-[#BAE6FD] text-[10px] font-extrabold uppercase bg-white text-[#0284C7]">${esc(data.reserva.modalidad)} (Fecha Específica)</span>
                                                <span class="font-mono font-bold text-[#0284C7]">${esc(data.reserva.fecha_label)} ${esc(data.reserva.rango)}</span>
                                            </div>
                                            <p class="font-extrabold mt-1.5 text-[#0C3B32]">${esc(data.reserva.materia)} · Grupo ${esc(data.reserva.grupo)}</p>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-lg border border-[#A7F3D0] font-mono text-[10px] font-extrabold uppercase bg-[#ECFDF5] text-[#047857] shrink-0">confirmada</span>
                                    `;
                                    list.prepend(card);
                                }
                            }

                            if (window.LabTIUI) window.LabTIUI.toast(data.message || 'Solicitud de laboratorio confirmada exitosamente.', 'ok');
                        } else {
                            const errMsg = (data && data.message) || 'Conflicto de horario detectado.';
                            if (alertEl) {
                                alertEl.textContent = errMsg;
                                alertEl.classList.remove('hidden');
                            }
                            if (window.LabTIUI) window.LabTIUI.toast(errMsg, 'error');
                        }
                    } catch (err) {
                        if (window.LabTIUI) window.LabTIUI.toast('Error de conexión al procesar la reserva.', 'error');
                    }
                };

                if (window.LabTIUI && window.LabTIUI.withSubmitLock) {
                    window.LabTIUI.withSubmitLock(formReserva, runReserva, 'Confirmando...');
                } else {
                    runReserva();
                }
            });
        }

        const formRec = document.getElementById('form-docente-recurso');
        if (formRec && formRec.dataset.ajaxBound !== '1') {
            formRec.dataset.ajaxBound = '1';
            formRec.addEventListener('submit', function (e) {
                e.preventDefault();
                const runRec = async () => {
                    const fd = new FormData(formRec);
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || fd.get('_token') || '';
                    try {
                        const res = await fetch(formRec.action, {
                            method: 'POST',
                            body: fd,
                            headers: {
                                'X-CSRF-TOKEN': token,
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            formRec.reset();
                            const reqSelect = document.getElementById('doc-req-sala-select');
                            if (reqSelect) reqSelect.value = getActiveLabCode();
                            if (window.LabTIUI) window.LabTIUI.toast(data.message || 'Requerimiento enviado al Administrador.', 'ok');
                        } else if (window.LabTIUI) {
                            window.LabTIUI.toast((data && data.message) || 'No fue posible enviar el requerimiento.', 'error');
                        }
                    } catch (err) {
                        if (window.LabTIUI) window.LabTIUI.toast('Error de red al enviar el requerimiento.', 'error');
                    }
                };

                if (window.LabTIUI && window.LabTIUI.withSubmitLock) {
                    window.LabTIUI.withSubmitLock(formRec, runRec, 'Enviando...');
                } else {
                    runRec();
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDocenteView, { once: true });
    } else {
        initDocenteView();
    }

    return {
        selectLab,
        selectLabByCode,
        onModalLabChange,
        getActiveLabCode,
        openQuickReserveForLab,
        refreshModalConflictPreview,
        setDate,
        shiftDays,
        jumpWeeks,
        shiftMonth,
        goToday,
        setViewMode,
        openReservaModal,
        closeModal,
        syncModalHours,
        toggleModoFijo,
        limpiarSeleccionFijo,
        onAlcanceChange,
        enviarHorarioFijo,
        renderAll
    };
})();
</script>
@endpush
