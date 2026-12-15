@extends('layouts.private')

@section('title', 'Dashboard de Alumno · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
@php
    $seccion = $seccion ?? 'resumen';
    $labsList = $laboratorios ?? $bmLabs ?? [];
    $misReservasList = $misReservas ?? collect();
    $misSolicitudesList = $misSolicitudes ?? collect();
    $misIncidenciasList = $misIncidencias ?? collect();
    $solTotal = method_exists($misSolicitudesList, 'total') ? $misSolicitudesList->total() : $misSolicitudesList->count();
    $incTotal = method_exists($misIncidenciasList, 'total') ? $misIncidenciasList->total() : $misIncidenciasList->count();
    $fijos = $fijos ?? $horariosFijos ?? [];
    $eventuales = $eventuales ?? $reservasEventuales ?? [];
    $horas = $horas ?? $bloquesHora ?? ['07:00', '08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00'];
    $fijosList = $fijosList ?? $fijos;
    $eventualesList = $eventualesList ?? $eventuales;
    $titulosSeccion = [
        'resumen' => 'Resumen del Alumno',
        'equipos' => 'Apartar Computadora',
        'practicas' => 'Mis Prácticas y Reportes',
    ];
@endphp

<div class="space-y-6">
    {{-- ── CABECERA LIMPIA DEL ALUMNO ── --}}
    <div class="p-5 sm:p-6 rounded-2xl border border-[#DCEAE5] flex flex-wrap items-center justify-between gap-4 bg-white shadow-xs">
        <div class="flex items-center gap-4 min-w-0">
            <div class="w-12 h-12 rounded-2xl border border-[#A7F3D0] flex items-center justify-center bg-[#ECFDF5] text-[#0D4A3E] shrink-0">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-lg border border-[#A7F3D0] text-[10px] font-extrabold uppercase bg-[#ECFDF5] text-[#047857]">
                        Alumno
                    </span>
                    <span class="text-xs font-mono font-bold text-[#526E68] truncate">{{ $usuario->matricula ?? $usuario->email }}</span>
                </div>
                <h1 class="text-lg sm:text-2xl font-black mt-1 text-[#0C3B32] leading-tight">
                    {{ $titulosSeccion[$seccion] ?? 'Resumen del Alumno' }}
                </h1>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button"
                    onclick="window.LabTIUI && window.LabTIUI.openModal('modal-incidencia-rapida')"
                    class="px-4 py-2 rounded-xl border border-[#FECDD3] text-xs font-extrabold inline-flex items-center gap-2 cursor-pointer transition hover:bg-[#FFE4E6] bg-[#FFF1F2] text-[#BE123C]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
                <span>Reportar Falla en PC</span>
            </button>
        </div>
    </div>

    @if($seccion === 'resumen')
        {{-- TARJETAS DE ACCESO RÁPIDO (SIN DUPLICAR HORARIOS PÚBLICOS) --}}
        <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <a href="{{ route('panel.alumno.equipos') }}" class="group p-6 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]">
                        {{ $totales['disponible'] ?? 88 }} disponibles
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Apartar Computadora</h2>
                    <p class="text-xs text-[#526E68] mt-1">Selecciona un laboratorio (L-01 a L-10) y reserva una estación disponible para tu práctica libre.</p>
                </div>
            </a>

            <a href="{{ route('panel.alumno.practicas') }}" class="group p-6 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#FFFBEB] text-[#B45309] border border-[#FDE68A]">
                        {{ $solTotal }} solicitudes · {{ $incTotal }} fallas
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Mis Prácticas y Reportes</h2>
                    <p class="text-xs text-[#526E68] mt-1">Consulta el estado de tus equipos apartados, préstamos activos y reportes de avería.</p>
                </div>
            </a>

            <a href="{{ url('/') }}" class="group p-6 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#F0F9FF] text-[#0284C7] border border-[#BAE6FD]">
                        Mapa 3D
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Portal de Laboratorios</h2>
                    <p class="text-xs text-[#526E68] mt-1">Explora el Mapa 3D, las salas disponibles y el software instalado en cada laboratorio.</p>
                </div>
            </a>
        </section>
    @endif

    @if($seccion === 'equipos')
    {{-- ======================================================================= --}}
    {{-- MÓDULO: APARTAR COMPUTADORA INDIVIDUAL                                  --}}
    {{-- ======================================================================= --}}
    <div id="mod-alumno-mapa" class="space-y-6">
        <div class="p-6 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#DCEAE5]">
                    <div>
                        <span class="text-[10.5px] font-extrabold uppercase tracking-wider block text-[#0D4A3E]">Selección Visual Interactiva</span>
                        <h2 class="text-lg font-black text-[#0C3B32]">Apartar Computadora (PC-01 a PC-20)</h2>
                    </div>
                    <div class="mn-legend-capsule">
                        <span class="mn-legend-item">
                            <span class="mn-legend-dot mn-legend-dot--free"></span>
                            Equipos disponibles
                        </span>
                        <span class="mn-legend-item">
                            <span class="mn-legend-dot mn-legend-dot--busy"></span>
                            Ocupados
                        </span>
                        <span class="mn-legend-item">
                            <span class="mn-legend-dot mn-legend-dot--down"></span>
                            No disponibles
                        </span>
                    </div>
                </div>

                {{-- Pestañas de los 10 Laboratorios --}}
                <div class="flex items-center gap-2 overflow-x-auto pb-2">
                    @foreach($labsList as $i => $labItem)
                        <button type="button"
                                onclick="window.switchAluTab('alu-lab-{{ $labItem['id'] }}', this); if (window.AlumnoCalendar) window.AlumnoCalendar.selectLab({{ $labItem['id'] }});"
                                class="alu-tab-btn px-3.5 py-2 rounded-xl border text-xs font-bold flex items-center gap-1.5 shrink-0 cursor-pointer transition {{ $i === 0 ? 'bg-[#0D4A3E] text-white border-[#0D4A3E]' : 'bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:text-[#0C3B32]' }}">
                            <span class="font-mono font-extrabold">{{ $labItem['codigo'] }}</span>
                            <span class="text-[10px] font-mono {{ $i === 0 ? 'text-[#A7F3D0]' : 'text-[#047857]' }}" title="Equipos disponibles">{{ $labItem['conteo']['disponible'] }} eq.</span>
                        </button>
                    @endforeach
                </div>

                {{-- Calendario Visual de Disponibilidad para Alumnos (Tope estricto de 1 mes / 4 semanas) --}}
                <div class="rounded-2xl border border-[#DCEAE5] bg-[#F8FBFA] p-3.5 sm:p-5 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div>
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#047857] block">Calendario de Disponibilidad · Máximo 1 Mes (4 Semanas)</span>
                            <h3 class="text-sm sm:text-base font-black text-[#0C3B32]">Selecciona fecha y hora para apartar tu PC</h3>
                        </div>
                        <div id="alu-cal-selected-pill" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-[#A7F3D0] text-xs font-extrabold text-[#047857]">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            <span id="alu-cal-selected-label">Toca un horario disponible</span>
                        </div>
                    </div>

                    <div class="rounded-xl border border-[#DCEAE5] overflow-hidden bg-white">
                        <div class="grid grid-cols-[40px_repeat(5,minmax(0,1fr))] md:grid-cols-[64px_repeat(6,minmax(0,1fr))] bg-[#0D4A3E] text-white border-b border-[#09352C]">
                            <div class="bg-[#EFF7F4] border-r border-[#DCEAE5] py-2 px-0.5 flex items-center justify-center text-center">
                                <span class="text-[9px] sm:text-[10px] font-mono font-extrabold text-[#0D4A3E]">HORA</span>
                            </div>
                            @foreach([1 => ['Lun', 'Lunes'], 2 => ['Mar', 'Martes'], 3 => ['Mié', 'Miércoles'], 4 => ['Jue', 'Jueves'], 5 => ['Vie', 'Viernes'], 6 => ['Sáb', 'Sábado']] as $dNum => $dNames)
                                <div class="{{ $dNum === 6 ? 'hidden md:flex' : 'flex' }} flex-col items-center justify-center py-2 px-0.5 text-center border-r border-white/15 last:border-r-0">
                                    <span class="text-[10px] sm:text-xs font-black leading-none md:hidden">{{ $dNames[0] }}</span>
                                    <span class="hidden md:block text-xs font-black leading-none">{{ $dNames[1] }}</span>
                                    <span class="font-mono text-[8.5px] sm:text-[10px] text-[#A7F3D0] mt-0.5 leading-none" data-alu-day-date="{{ $dNum }}">--/--</span>
                                </div>
                            @endforeach
                        </div>
                        <div id="alu-cal-grid-body" class="grid grid-cols-[40px_repeat(5,minmax(0,1fr))] md:grid-cols-[64px_repeat(6,minmax(0,1fr))] bg-white"></div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div class="flex items-center justify-between w-full sm:w-auto gap-2">
                            <button type="button"
                                    id="alu-week-prev"
                                    onclick="window.AlumnoCalendar && window.AlumnoCalendar.shiftWeek(-1)"
                                    aria-label="Semana anterior"
                                    class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-white hover:bg-[#EFF7F4] disabled:opacity-45 disabled:cursor-not-allowed text-[#0C3B32] text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
                                <span class="hidden sm:inline">Semana anterior</span>
                                <span class="sm:hidden">Anterior</span>
                            </button>
                            <button type="button"
                                    onclick="window.AlumnoCalendar && window.AlumnoCalendar.resetWeek()"
                                    class="px-3 py-1 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] text-center cursor-pointer transition">
                                <span id="alu-week-counter" class="block text-[11px] font-black leading-tight">Semana 1 de 4</span>
                                <span id="alu-week-range" class="block font-mono text-[10px] font-bold text-[#047857]/85 leading-tight">--/-- – --/--</span>
                            </button>
                            <button type="button"
                                    id="alu-week-next"
                                    onclick="window.AlumnoCalendar && window.AlumnoCalendar.shiftWeek(1)"
                                    aria-label="Semana siguiente"
                                    class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-white hover:bg-[#EFF7F4] disabled:opacity-45 disabled:cursor-not-allowed text-[#0C3B32] text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition">
                                <span class="hidden sm:inline">Semana siguiente</span>
                                <span class="sm:hidden">Siguiente</span>
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6"/></svg>
                            </button>
                        </div>

                        <button type="button"
                                id="alu-cal-book-btn"
                                onclick="window.AlumnoCalendar && window.AlumnoCalendar.bookSelectedSlot()"
                                class="w-full sm:w-auto h-9 px-4 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold inline-flex items-center justify-center gap-2 cursor-pointer transition shadow-xs">
                            <svg class="w-4 h-4 text-[#6EE7B7] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                            <span>Apartar PC en horario elegido</span>
                        </button>
                    </div>
                </div>

                {{-- Planos de Estaciones por Sala --}}
                <div id="alumno-lab-tabs">
                    @foreach($labsList as $i => $labItem)
                        <div data-tab-panel="alu-lab-{{ $labItem['id'] }}" class="{{ $i === 0 ? '' : 'hidden' }} space-y-4">
                            <div class="p-4 rounded-xl border border-[#DCEAE5] flex flex-wrap items-center justify-between gap-3 text-xs bg-[#F8FBFA]">
                                <div>
                                    <strong class="text-[#0C3B32] text-sm">{{ $labItem['nombre'] }}</strong>
                                    <span class="block text-[11px] text-[#526E68] mt-0.5">{{ $labItem['ubicacion'] }} · {{ $labItem['hardware_corto'] }}</span>
                                </div>
                                <span class="px-3 py-1 rounded-lg border border-[#A7F3D0] font-mono text-[11px] font-extrabold bg-[#ECFDF5] text-[#047857]">
                                    Clic en cualquier PC verde para apartarla en 2 clics
                                </span>
                            </div>

                            <div class="p-5 rounded-2xl border border-[#DCEAE5] bg-white">
                                @if($i === 0)
                                    @include('partials.pc-grid', ['lab' => $labItem, 'variant' => 'full'])
                                @else
                                    <div data-lazy-pc-grid="{{ $labItem['id'] }}"></div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @if($seccion === 'practicas')
    {{-- ======================================================================= --}}
    {{-- MÓDULO: MIS PRÁCTICAS, SOLICITUDES Y REPORTES DE FALLA                  --}}
    {{-- ======================================================================= --}}
    <div id="mod-alumno-estado" class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

            {{-- Estado en Tiempo Real de Mis Solicitudes y Reservas --}}
            <div class="p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#DCEAE5]">
                    <h3 class="text-base font-black text-[#0C3B32]">Estado de Mis Solicitudes y Apartados</h3>
                    <span id="alu-sol-count" class="px-3 py-1 rounded-xl border border-[#A7F3D0] font-mono text-xs font-extrabold bg-[#ECFDF5] text-[#047857]">
                        {{ method_exists($misSolicitudesList, 'total') ? $misSolicitudesList->total() : $misSolicitudesList->count() }} activas
                    </span>
                </div>
                <div id="alu-solicitudes-list" class="space-y-3 max-h-72 overflow-y-auto pr-1">
                    @forelse($misSolicitudesList as $sol)
                        @php
                            $est = strtolower($sol->estado ?? 'pendiente');
                            $isOk = ($est === 'aprobado' || $est === 'completado');
                            $isRej = ($est === 'rechazado');
                            $badgeClass = $isOk
                                ? 'bg-[#D1FAE5] text-[#065F46] border-[#6EE7B7]'
                                : ($isRej
                                    ? 'bg-[#DBEAFE] text-[#334155] border-[#64748B]'
                                    : 'bg-[#CCFBF1] text-[#0F766E] border-[#5EEAD4]');
                            $leftAccent = $isOk ? 'border-l-[#10B981]' : ($isRej ? 'border-l-[#64748B]' : 'border-l-[#14B8A6]');
                            $dotColor = $isOk ? '#10B981' : ($isRej ? '#64748B' : '#14B8A6');
                        @endphp
                        <div class="p-3.5 rounded-xl border border-[#99D5C9] border-l-[4px] {{ $leftAccent }} flex items-start justify-between gap-3 text-xs bg-white shadow-2xs">
                            <div class="min-w-0 flex items-start gap-2.5">
                                <span class="w-2 h-2 rounded-full mt-1.5 shrink-0" style="background: {{ $dotColor }};"></span>
                                <div class="min-w-0">
                                    <span class="px-2 py-0.5 rounded-full bg-[#CCFBF1] text-[#0F766E] border border-[#5EEAD4] font-mono text-[10px] font-extrabold inline-block">#PROC-{{ sprintf('%04d', $sol->id) }}</span>
                                    <p class="font-bold text-[#0C3B32] mt-1 pl-2 border-l-2 border-[#14B8A6]/40 leading-snug">{{ $sol->descripcion }}</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-extrabold uppercase shrink-0 {{ $badgeClass }}">
                                {{ $sol->estado }}
                            </span>
                        </div>
                    @empty
                        <div class="p-6 rounded-xl border border-dashed border-[#DCEAE5] bg-[#F8FBFA] text-center flex flex-col items-center justify-center space-y-2">
                            <svg class="w-28 h-28 mx-auto" viewBox="0 0 120 120" fill="none" aria-hidden="true">
                                <circle cx="60" cy="60" r="48" fill="#ECFDF5" stroke="#DCEAE5" stroke-width="2"/>
                                <rect x="28" y="34" width="64" height="44" rx="8" fill="#FFFFFF" stroke="#0D4A3E" stroke-width="2.5"/>
                                <polyline points="48 56 56 64 74 48" stroke="#10B981" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
                                <line x1="44" y1="88" x2="76" y2="88" stroke="#0D4A3E" stroke-width="3" stroke-linecap="round"/>
                            </svg>
                            <p class="text-xs font-extrabold text-[#0C3B32]">Sin solicitudes pendientes</p>
                        </div>
                    @endforelse
                </div>
                @if(method_exists($misSolicitudesList, 'hasPages') && $misSolicitudesList->hasPages())
                    <div class="pt-2 border-t border-[#DCEAE5]">
                        {{ $misSolicitudesList->links() }}
                    </div>
                @endif
            </div>

            {{-- Reportes de Falla Levantados --}}
            <div class="p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-3.5">
                <h3 class="text-base font-black text-[#BE123C] pb-3 border-b border-[#DCEAE5]">Reportes de Falla en Seguimiento</h3>
                <div class="space-y-2.5 max-h-52 overflow-y-auto pr-1">
                    @forelse($misIncidenciasList as $inc)
                        <div class="p-3.5 rounded-xl border border-[#99D5C9] border-l-[4px] border-l-[#64748B] flex items-center justify-between gap-3 text-xs bg-white shadow-2xs">
                            <div class="min-w-0 flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-[#DBEAFE] border border-[#94A3B8] text-[#334155] flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <span class="px-2 py-0.5 rounded-full bg-[#CCFBF1] text-[#0F766E] border border-[#5EEAD4] font-mono text-[10px] font-extrabold inline-block">L-{{ sprintf('%02d', $inc->laboratorio_id ?? 1) }}</span>
                                    <p class="font-bold truncate text-[#0C3B32] mt-1">{{ $inc->titulo }}</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full border border-[#64748B] text-[10px] font-extrabold uppercase bg-[#DBEAFE] text-[#334155] shrink-0">
                                {{ $inc->estado }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-[#526E68]">Sin reportes de falla pendientes.</p>
                    @endforelse
                </div>
                @if(method_exists($misIncidenciasList, 'hasPages') && $misIncidenciasList->hasPages())
                    <div class="pt-2 border-t border-[#DCEAE5]">
                        {{ $misIncidenciasList->links() }}
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
window.switchAluTab = function(panelKey, btnEl) {
    const container = document.getElementById('alumno-lab-tabs');
    if (!container) return;
    container.querySelectorAll('[data-tab-panel]').forEach(p => {
        const isMatch = p.getAttribute('data-tab-panel') === panelKey;
        p.classList.toggle('hidden', !isMatch);
        if (isMatch) {
            const lazyHolder = p.querySelector('[data-lazy-pc-grid]');
            if (lazyHolder && window.LabTIPC && typeof window.LabTIPC.renderGridInto === 'function') {
                window.LabTIPC.renderGridInto(lazyHolder, lazyHolder.getAttribute('data-lazy-pc-grid'));
            }
        }
    });
    if (btnEl && btnEl.parentElement) {
        btnEl.parentElement.querySelectorAll('button').forEach(b => {
            const isTarget = (b === btnEl);
            b.className = 'alu-tab-btn px-3.5 py-2 rounded-xl border text-xs font-bold flex items-center gap-1.5 shrink-0 cursor-pointer transition ' +
                (isTarget ? 'bg-[#0D4A3E] text-white border-[#0D4A3E]' : 'bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:text-[#0C3B32]');
        });
    }
};

window.AlumnoHorariosGrid = (function () {
    const LABS = @json($labsResumen ?? \App\Support\CatalogoLaboratorios::resumenSalasLigero());
    const HORARIOS_FIJOS = @json($fijos);
    const RESERVAS_EVENTUALES = @json($eventuales);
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
    let activeLabId = 1;

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function timeToMinutes(t) {
        const parts = String(t || '00:00').split(':');
        return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
    }

    function nextHourLabel(hStr) {
        const m = timeToMinutes(hStr) + 60;
        return `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`;
    }

    function findFixed(labId, diaNum, hourStr) {
        const s = timeToMinutes(hourStr), e = s + 60;
        return HORARIOS_FIJOS.find(h => Number(h.laboratorio_id) === Number(labId) && Number(h.dia_semana) === Number(diaNum) && timeToMinutes(h.hora_inicio) < e && timeToMinutes(h.hora_fin) > s);
    }

    function findEventual(labId, diaNum, hourStr) {
        const s = timeToMinutes(hourStr), e = s + 60;
        return RESERVAS_EVENTUALES.find(r => Number(r.laboratorio_id) === Number(labId) && Number(r.dia_semana) === Number(diaNum) && timeToMinutes(r.hora_inicio) < e && timeToMinutes(r.hora_fin) > s);
    }

    function renderGrid() {
        const lab = LABS.find(l => Number(l.id) === Number(activeLabId)) || LABS[0];
        if (!lab) return;

        document.querySelectorAll('#alu-sched-lab-tabs [data-alu-sched-lab]').forEach(btn => {
            const isAct = Number(btn.getAttribute('data-alu-sched-lab')) === Number(activeLabId);
            btn.className = 'px-3.5 py-2 rounded-xl text-xs font-mono font-extrabold border transition-all cursor-pointer flex items-center gap-1.5 ' +
                (isAct
                    ? 'bg-[#0D4A3E] text-white border-[#0D4A3E] shadow-xs'
                    : 'bg-[#F8FBFA] text-[#0C3B32] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:border-[#A7F3D0]');
        });

        const body = document.getElementById('alu-schedule-grid-body');
        if (!body) return;
        const frag = document.createDocumentFragment();
        const labFijos = HORARIOS_FIJOS.filter(h => Number(h.laboratorio_id) === Number(activeLabId));
        const labEventuales = RESERVAS_EVENTUALES.filter(r => Number(r.laboratorio_id) === Number(activeLabId));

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
        const BASE_CARD_CLASSES = 'h-[148px] min-h-[148px] max-h-[148px] p-3.5 rounded-2xl flex flex-col justify-between overflow-hidden transition-all duration-200';

        HORAS.forEach(horaStr => {
            const finStr = nextHourLabel(horaStr);
            const row = document.createElement('div');
            row.className = 'grid grid-cols-7 gap-3.5 items-stretch';

            const timePill = document.createElement('div');
            timePill.className = `${BASE_CARD_CLASSES} bg-[#F2F8F6] border border-[#DCEAE5] text-center shadow-2xs`;
            timePill.innerHTML = `
                <div class="flex items-center justify-center gap-1.5 text-[#0D4A3E]">
                    <svg class="w-4 h-4 shrink-0 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] truncate">HORARIO</span>
                </div>
                <div class="flex flex-col items-center justify-center">
                    <span class="font-mono text-base font-black text-[#0D4A3E] leading-none">${esc(horaStr)}</span>
                    <span class="font-mono text-[11px] font-bold text-[#526E68] mt-1">a ${esc(finStr)}</span>
                </div>
                <span class="px-2 py-0.5 rounded-md bg-white/80 border border-[#DCEAE5] font-mono text-[10px] font-extrabold text-[#0D4A3E] mx-auto">
                    60 min
                </span>
            `;
            row.appendChild(timePill);

            DIAS.forEach(dia => {
                const s = timeToMinutes(horaStr), e = s + 60;
                const fijo = labFijos.find(h => Number(h.dia_semana) === Number(dia.num) && timeToMinutes(h.hora_inicio) < e && timeToMinutes(h.hora_fin) > s);
                const eventual = !fijo ? labEventuales.find(r => Number(r.dia_semana) === Number(dia.num) && timeToMinutes(r.hora_inicio) < e && timeToMinutes(r.hora_fin) > s) : null;
                const cell = document.createElement('div');

                if (fijo) {
                    const docenteLimpio = cleanDocente(fijo.docente_nombre);
                    const rangoTxt = fijo.rango || `${horaStr} - ${finStr}`;
                    cell.className = `${BASE_CARD_CLASSES} bg-[#FFFBEB] border border-[#FDE68A] hover:-translate-y-1 hover:shadow-md hover:border-amber-400 cursor-pointer`;
                    cell.innerHTML = `
                        <div class="flex items-center justify-between gap-1.5 min-w-0">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/85 border border-[#FDE68A] text-[#B45309] text-[10px] font-extrabold uppercase shrink-0">
                                <svg class="w-3.5 h-3.5 shrink-0 text-[#B45309]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <span>CLASE FIJA</span>
                            </span>
                            <span class="font-mono text-[10px] font-bold text-[#B45309] truncate">${esc(rangoTxt)}</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-[#0C3B32] truncate" title="${esc(fijo.materia)}">${esc(fijo.materia)}</p>
                        </div>
                        ${pcCountsBadgesHtml}
                        <div class="pt-1.5 border-t border-[#FDE68A]/80 flex items-center justify-between gap-1.5 text-[11px] min-w-0">
                            <div class="flex items-center gap-1 text-[#B45309] min-w-0 flex-1">
                                <svg class="w-3.5 h-3.5 shrink-0 text-[#B45309]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                <span class="font-bold text-[#B45309] truncate block" title="${esc(docenteLimpio)}">${esc(docenteLimpio)}</span>
                            </div>
                            <span class="font-mono text-[10px] font-extrabold px-1.5 py-0.5 rounded bg-white/75 text-[#B45309] shrink-0">${esc(fijo.grupo)}</span>
                        </div>
                    `;
                    cell.onclick = () => window.LabTIUI && window.LabTIUI.openClassDrawer && window.LabTIUI.openClassDrawer({ ...fijo, docente_nombre: docenteLimpio, tipo: 'fijo' });
                } else if (eventual) {
                    const docenteLimpio = cleanDocente(eventual.docente_nombre);
                    const rangoTxt = eventual.rango || `${horaStr} - ${finStr}`;
                    cell.className = `${BASE_CARD_CLASSES} bg-[#F0F9FF] border border-[#BAE6FD] hover:-translate-y-1 hover:shadow-md hover:border-sky-400 cursor-pointer`;
                    cell.innerHTML = `
                        <div class="flex items-center justify-between gap-1.5 min-w-0">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/85 border border-[#BAE6FD] text-[#0284C7] text-[10px] font-extrabold uppercase shrink-0">
                                <svg class="w-3.5 h-3.5 shrink-0 text-[#0284C7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                                <span>${esc(eventual.modalidad || 'Reservado')}</span>
                            </span>
                            <span class="font-mono text-[10px] font-bold text-[#0284C7] truncate">${esc(rangoTxt)}</span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-[#0C3B32] truncate" title="${esc(eventual.materia)}">${esc(eventual.materia)}</p>
                        </div>
                        ${pcCountsBadgesHtml}
                        <div class="pt-1.5 border-t border-[#BAE6FD]/80 flex items-center justify-between gap-1.5 text-[11px] min-w-0">
                            <div class="flex items-center gap-1 text-[#0284C7] min-w-0 flex-1">
                                <svg class="w-3.5 h-3.5 shrink-0 text-[#0284C7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                <span class="font-bold text-[#0284C7] truncate block" title="${esc(docenteLimpio)}">${esc(docenteLimpio)}</span>
                            </div>
                            <span class="font-mono text-[10px] font-extrabold px-1.5 py-0.5 rounded bg-white/75 text-[#0284C7] shrink-0">${esc(eventual.grupo)}</span>
                        </div>
                    `;
                    cell.onclick = () => window.LabTIUI && window.LabTIUI.openClassDrawer && window.LabTIUI.openClassDrawer({ ...eventual, docente_nombre: docenteLimpio, tipo: 'eventual' });
                } else {
                    cell.className = `group ${BASE_CARD_CLASSES} bg-[#ECFDF5] border border-[#A7F3D0] hover:bg-[#D1FAE5] hover:-translate-y-1 hover:shadow-md hover:border-emerald-400 cursor-pointer`;
                    cell.innerHTML = `
                        <div class="flex items-center justify-between gap-1.5 min-w-0">
                            <span class="inline-flex items-center gap-1.5 text-[10.5px] font-extrabold text-[#047857] shrink-0">
                                <span class="w-2 h-2 rounded-full bg-[#10B981]"></span>
                                <span>Disponible</span>
                            </span>
                            <span class="font-mono text-[10px] font-bold text-[#047857]/85 truncate">${esc(horaStr)}-${esc(finStr)}</span>
                        </div>
                        ${pcCountsBadgesHtml}
                        <div class="pt-1.5 border-t border-[#A7F3D0]/80 flex items-center justify-between gap-1.5 min-w-0">
                            <span class="font-mono text-[10px] font-bold text-[#047857] truncate">${esc(lab.codigo)} · ${dispPcs} equipos disp.</span>
                            <span class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#0D4A3E] group-hover:text-[#047857] shrink-0">
                                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/><line x1="12" x2="12" y1="13" y2="19"/><line x1="9" x2="15" y1="16" y2="16"/></svg>
                                <span class="group-hover:underline">Reservar &rarr;</span>
                            </span>
                        </div>
                    `;
                    cell.onclick = () => {
                        const bmLab = (window.BM_DATA && Array.isArray(window.BM_DATA.labs)) ? window.BM_DATA.labs.find(x => Number(x.id) === Number(lab.id)) : null;
                        const freePc = ((bmLab && bmLab.pcs) || lab.pcs || []).find(p => p.estado === 'disponible' || p.estado === 'libre');
                        if (freePc && window.LabTIPC && window.LabTIPC.abrirFicha) {
                            window.LabTIPC.abrirFicha(freePc.id);
                        } else if (window.LabTIPC && window.LabTIPC.abrirMapa) {
                            window.LabTIPC.abrirMapa(lab.id);
                        }
                    };
                }
                row.appendChild(cell);
            });
            frag.appendChild(row);
        });
        body.replaceChildren(frag);
    }

    function selectLab(labId) {
        activeLabId = Number(labId);
        renderGrid();
    }

    function initAlumnoView() {
        renderGrid();
        const formRec = document.getElementById('form-alumno-recurso');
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
                            if (data.proceso) {
                                const list = document.getElementById('alu-solicitudes-list');
                                if (list) {
                                    const card = document.createElement('div');
                                    card.className = 'p-3.5 rounded-xl border border-[#FDE68A] flex items-start justify-between gap-3 text-xs bg-[#FFFBEB] bm-reveal';
                                    card.innerHTML = `
                                        <div class="min-w-0">
                                            <span class="font-mono text-[10.5px] font-extrabold text-[#0D4A3E]">${esc(data.proceso.folio)}</span>
                                            <p class="font-bold text-[#0C3B32] mt-0.5 leading-snug">${esc(data.proceso.descripcion)}</p>
                                        </div>
                                        <span class="px-2.5 py-0.5 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] text-[#B45309] text-[10px] font-extrabold uppercase shrink-0">pendiente</span>
                                    `;
                                    list.prepend(card);
                                }
                            }
                            if (window.LabTIUI) window.LabTIUI.toast(data.message, 'ok');
                        } else if (window.LabTIUI) {
                            window.LabTIUI.toast((data && data.message) || 'No fue posible registrar la solicitud.', 'error');
                        }
                    } catch (err) {
                        if (window.LabTIUI) window.LabTIUI.toast('Error de conexión al enviar la solicitud.', 'error');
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
        document.addEventListener('DOMContentLoaded', initAlumnoView, { once: true });
    } else {
        initAlumnoView();
    }

    return { selectLab, renderGrid };
})();

window.AlumnoCalendar = (function () {
    const LABS = @json($labsList);
    const HORARIOS_FIJOS = @json($fijosList ?? []);
    const RESERVAS_EVENTUALES = @json($eventualesList ?? []);
    const HORAS = ['07:00','08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00'];
    const DIAS = [
        { num: 1, nombre: 'Lunes' },
        { num: 2, nombre: 'Martes' },
        { num: 3, nombre: 'Miércoles' },
        { num: 4, nombre: 'Jueves' },
        { num: 5, nombre: 'Viernes' },
        { num: 6, nombre: 'Sábado' }
    ];
    const MAX_WEEK_OFFSET = 3; // Tope estricto de 4 semanas (1 mes)
    let activeLabId = (LABS[0] && LABS[0].id) ? Number(LABS[0].id) : 1;
    let weekOffset = 0;
    let selectedSlot = null; // { fecha, hora, diaNombre }

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function todayYmd() {
        const d = new Date();
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }

    function maxAllowedYmd() {
        const d = new Date();
        d.setHours(0, 0, 0, 0);
        d.setDate(d.getDate() + 28);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }

    function getMonday(offset) {
        const now = new Date();
        const day = now.getDay();
        const diffToMon = (day === 0 ? -6 : 1 - day) + (offset * 7);
        const mon = new Date(now.getFullYear(), now.getMonth(), now.getDate() + diffToMon);
        mon.setHours(0, 0, 0, 0);
        return mon;
    }

    function fmtIso(d) {
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }

    function fmtShort(d) {
        return `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}`;
    }

    function toMin(hhmm) {
        const p = String(hhmm || '00:00').split(':');
        return (parseInt(p[0], 10) || 0) * 60 + (parseInt(p[1], 10) || 0);
    }

    function nextHour(hhmm) {
        const h = Math.min(20, (parseInt(String(hhmm).split(':')[0], 10) || 7) + 1);
        return String(h).padStart(2, '0') + ':00';
    }

    function syncModalDateInputs() {
        if (!selectedSlot) return;
        const fInput = document.getElementById('reserva-fecha');
        const hInput = document.getElementById('reserva-hora-inicio');
        if (fInput) fInput.value = selectedSlot.fecha;
        if (hInput) hInput.value = selectedSlot.hora;
    }

    function updateSelectedLabel() {
        const el = document.getElementById('alu-cal-selected-label');
        if (!el) return;
        if (!selectedSlot) {
            el.textContent = 'Toca un horario disponible';
            return;
        }
        const p = selectedSlot.fecha.split('-');
        el.textContent = `${selectedSlot.diaNombre} ${p[2]}/${p[1]}/${p[0]} · ${selectedSlot.hora}`;
    }

    function render() {
        const body = document.getElementById('alu-cal-grid-body');
        if (!body) return;

        const mon = getMonday(weekOffset);
        const sat = new Date(mon.getFullYear(), mon.getMonth(), mon.getDate() + 5);
        const minYmd = todayYmd();
        const maxYmd = maxAllowedYmd();

        const counterEl = document.getElementById('alu-week-counter');
        const rangeEl = document.getElementById('alu-week-range');
        if (counterEl) counterEl.textContent = `Semana ${weekOffset + 1} de ${MAX_WEEK_OFFSET + 1}`;
        if (rangeEl) rangeEl.textContent = `${fmtShort(mon)} – ${fmtShort(sat)}/${mon.getFullYear()}`;

        const prevBtn = document.getElementById('alu-week-prev');
        const nextBtn = document.getElementById('alu-week-next');
        if (prevBtn) prevBtn.disabled = weekOffset <= 0;
        if (nextBtn) nextBtn.disabled = weekOffset >= MAX_WEEK_OFFSET;

        const dayDates = {};
        DIAS.forEach(d => {
            const dt = new Date(mon.getFullYear(), mon.getMonth(), mon.getDate() + (d.num - 1));
            dayDates[d.num] = fmtIso(dt);
            const lbl = document.querySelector(`[data-alu-day-date="${d.num}"]`);
            if (lbl) lbl.textContent = fmtShort(dt);
        });

        const labFijos = HORARIOS_FIJOS.filter(h => Number(h.laboratorio_id) === Number(activeLabId));
        const labRes = RESERVAS_EVENTUALES.filter(r => Number(r.laboratorio_id) === Number(activeLabId));

        body.innerHTML = '';
        body.style.gridTemplateRows = `repeat(${HORAS.length}, minmax(36px, auto))`;

        HORAS.forEach((hStr, rIdx) => {
            const tc = document.createElement('div');
            tc.style.gridColumn = '1';
            tc.style.gridRow = String(rIdx + 1);
            tc.className = 'min-h-[36px] sm:min-h-[42px] bg-[#F8FBFA] border-b border-r border-[#DCEAE5] flex items-center justify-center px-0.5 text-center select-none';
            tc.innerHTML = `<span class="font-mono text-[9.5px] sm:text-[10.5px] font-black text-[#0D4A3E]">${esc(hStr)}</span>`;
            body.appendChild(tc);
        });

        DIAS.forEach(dia => {
            const colIdx = dia.num + 1;
            const dateIso = dayDates[dia.num];
            const hideSat = dia.num === 6 ? 'hidden md:flex' : 'flex';
            const outOfRange = dateIso < minYmd || dateIso > maxYmd;

            const states = HORAS.map(hStr => {
                if (outOfRange) return { kind: 'bloqueado', key: 'out' };
                const tMin = toMin(hStr);
                const fijo = labFijos.find(h => {
                    if (Number(h.dia_semana) !== Number(dia.num)) return false;
                    if (h.fecha_inicio && dateIso < String(h.fecha_inicio).slice(0, 10)) return false;
                    if (h.fecha_fin && dateIso > String(h.fecha_fin).slice(0, 10)) return false;
                    return tMin >= toMin(h.hora_inicio) && tMin < toMin(h.hora_fin);
                });
                if (fijo) {
                    return { kind: 'fijo', key: `f-${fijo.id || fijo.materia}`, data: fijo };
                }
                const ev = labRes.find(r => {
                    if (r.fecha) {
                        if (String(r.fecha).slice(0, 10) !== dateIso) return false;
                    } else if (Number(r.dia_semana) !== Number(dia.num)) {
                        return false;
                    }
                    return tMin >= toMin(r.hora_inicio) && tMin < toMin(r.hora_fin);
                });
                if (ev) {
                    return { kind: 'eventual', key: `e-${ev.id || ev.materia}`, data: ev };
                }
                return { kind: 'libre', key: null };
            });

            let r = 0;
            while (r < HORAS.length) {
                const st = states[r];
                if (st.kind === 'bloqueado') {
                    const cell = document.createElement('div');
                    cell.style.gridColumn = String(colIdx);
                    cell.style.gridRow = String(r + 1);
                    cell.className = `${hideSat} min-h-[36px] sm:min-h-[42px] bg-[#F8FAFC] border-b border-r border-[#E6F0EC] cursor-not-allowed`;
                    body.appendChild(cell);
                    r++;
                    continue;
                }
                if (st.kind === 'libre') {
                    const hStr = HORAS[r];
                    const isSel = selectedSlot && selectedSlot.fecha === dateIso && selectedSlot.hora === hStr;
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.style.gridColumn = String(colIdx);
                    btn.style.gridRow = String(r + 1);
                    btn.className = `${hideSat} min-h-[38px] sm:min-h-[44px] w-full h-full border-b border-r border-[#99D5C9] items-center justify-center gap-1 px-0.5 cursor-pointer transition-colors ${isSel ? 'bg-[#0D9488] text-white ring-inset ring-2 ring-[#065F46]' : 'bg-[#ECFDF5] hover:bg-[#D1FAE5]'}`;
                    btn.title = `Disponible · ${dia.nombre} ${dateIso} ${hStr} - ${nextHour(hStr)}`;
                    if (isSel) {
                        btn.innerHTML = `<svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg><span class="hidden sm:inline text-[10px] font-extrabold text-white">Elegido</span>`;
                    } else {
                        btn.innerHTML = `<svg class="w-3 h-3 text-[#10B981] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg><span class="sm:hidden text-[9px] font-bold text-[#065F46]/80">Libre</span><span class="hidden sm:inline text-[10px] font-bold text-[#065F46]/80">Disponible</span>`;
                    }
                    btn.onclick = () => {
                        selectedSlot = { fecha: dateIso, hora: hStr, diaNombre: dia.nombre };
                        syncModalDateInputs();
                        updateSelectedLabel();
                        render();
                    };
                    body.appendChild(btn);
                    r++;
                    continue;
                }

                let span = 1;
                while (r + span < HORAS.length && states[r + span].kind === st.kind && states[r + span].key === st.key) {
                    span++;
                }

                const wrap = document.createElement('div');
                wrap.style.gridColumn = String(colIdx);
                wrap.style.gridRow = `${r + 1} / span ${span}`;
                wrap.className = `${hideSat} p-[2px] border-b border-r border-[#E6F0EC] bg-white`;
                const pill = document.createElement('div');
                pill.className = st.kind === 'fijo'
                    ? 'w-full h-full rounded-md px-1 py-0.5 bg-[#059669] text-white flex flex-col justify-center overflow-hidden'
                    : 'w-full h-full rounded-md px-1 py-0.5 bg-[#0284C7] text-white flex flex-col justify-center overflow-hidden';
                pill.innerHTML = `<span class="text-[9px] sm:text-[10px] font-extrabold truncate">${esc((st.data && st.data.materia) || 'Ocupado')}</span>`;
                wrap.appendChild(pill);
                body.appendChild(wrap);
                r += span;
            }
        });
    }

    function selectLab(labId) {
        activeLabId = Number(labId) || 1;
        render();
    }

    function shiftWeek(delta) {
        const next = Math.max(0, Math.min(MAX_WEEK_OFFSET, weekOffset + Number(delta || 0)));
        if (next === weekOffset) return;
        weekOffset = next;
        render();
    }

    function resetWeek() {
        weekOffset = 0;
        render();
    }

    function bookSelectedSlot() {
        if (!selectedSlot) {
            if (window.LabTIUI) window.LabTIUI.toast('Selecciona primero un horario disponible en el calendario.', 'warning');
            return;
        }
        syncModalDateInputs();
        const bmLab = (window.BM_DATA && Array.isArray(window.BM_DATA.labs))
            ? window.BM_DATA.labs.find(x => Number(x.id) === Number(activeLabId))
            : LABS.find(x => Number(x.id) === Number(activeLabId));
        const freePc = ((bmLab && bmLab.pcs) || []).find(p => p.estado === 'disponible' || p.estado === 'libre');
        if (freePc && window.LabTIPC && typeof window.LabTIPC.abrirReserva === 'function') {
            window.LabTIPC.abrirReserva(freePc.id);
            setTimeout(syncModalDateInputs, 40);
        } else if (freePc && window.LabTIPC && typeof window.LabTIPC.abrirFicha === 'function') {
            window.LabTIPC.abrirFicha(freePc.id);
        } else if (window.LabTIUI) {
            window.LabTIUI.toast('Selecciona una PC verde del plano inferior para confirmar tu horario.', 'ok');
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', render, { once: true });
    } else {
        render();
    }

    return { selectLab, shiftWeek, resetWeek, bookSelectedSlot, render };
})();
</script>
@endpush
