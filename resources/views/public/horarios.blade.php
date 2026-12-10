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
    $labInicialId = is_numeric($labSeleccionado ?? null) ? (int)$labSeleccionado : 1;
    if ($labInicialId < 1 || $labInicialId > 10) {
        $labInicialId = 1;
    }
@endphp

<div class="space-y-7 pb-12">

    {{-- ── ENCABEZADO HERO INSTITUCIONAL CON ILUSTRACIÓN VECTORIAL SVG Y KPIS PASTEL ── --}}
    <div class="gl-hero-banner relative overflow-hidden rounded-2xl p-6 sm:p-8">
        {{-- Ilustración SVG decorativa sutil en la esquina derecha (cuadrícula de calendario y nodos) --}}
        <svg class="pointer-events-none select-none absolute -right-4 -top-6 w-80 h-60 opacity-20 text-[#A7F3D0]" viewBox="0 0 320 220" fill="none" aria-hidden="true">
            <rect x="130" y="28" width="156" height="114" rx="14" stroke="#10B981" stroke-width="2.2" fill="#0D4A3E" fill-opacity="0.35"/>
            <line x1="130" y1="56" x2="286" y2="56" stroke="#A7F3D0" stroke-width="1.8"/>
            <rect x="148" y="70" width="32" height="22" rx="4" fill="#10B981" fill-opacity="0.5"/>
            <rect x="192" y="70" width="32" height="22" rx="4" fill="#A7F3D0" fill-opacity="0.3"/>
            <rect x="236" y="70" width="32" height="22" rx="4" fill="#10B981" fill-opacity="0.5"/>
            <rect x="148" y="102" width="32" height="22" rx="4" fill="#A7F3D0" fill-opacity="0.3"/>
            <rect x="192" y="102" width="32" height="22" rx="4" fill="#10B981" fill-opacity="0.5"/>
            <circle cx="78" cy="70" r="7" fill="#10B981"/>
            <circle cx="96" cy="148" r="6" fill="#A7F3D0"/>
            <path d="M78 70 L130 78 M96 148 L142 132" stroke="#A7F3D0" stroke-width="1.5" stroke-dasharray="4 4"/>
        </svg>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="max-w-2xl space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-[10.5px] font-extrabold uppercase tracking-wider border border-white/25 bg-white/15 text-[#A7F3D0] backdrop-blur-xs">
                        <span class="w-2 h-2 rounded-full bg-[#34D399] animate-pulse"></span>
                        Sincronizado en Tiempo Real con MariaDB
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#A7F3D0]/90">
                        {{ config('app.institution_full', 'Gestión de Laboratorios · Ingeniería en Sistemas') }}
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                    Horarios Semanales Interactivos (Lunes a Sábado · 07:00 a 20:00)
                </h1>
            </div>

            {{-- Indicadores dinámicos del laboratorio activo con contenedores SVG pastel w-11 h-11 --}}
            <div class="flex flex-wrap items-center gap-3.5 shrink-0">
                <div class="gl-hero-kpi px-4 py-3 rounded-xl flex items-center gap-3">
                    <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-[#ECFDF5] text-[#047857] shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </span>
                    <div>
                        <span id="pub-kpi-libres" class="text-2xl font-black font-mono leading-none block text-[#6EE7B7]">55</span>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#A7F3D0] mt-1 block">Bloques Libres</span>
                    </div>
                </div>
                <div class="gl-hero-kpi px-4 py-3 rounded-xl flex items-center gap-3">
                    <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-[#FFFBEB] text-[#B45309] shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <div>
                        <span id="pub-kpi-fijos" class="text-2xl font-black font-mono leading-none block text-[#FDE68A]">10</span>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#FDE68A]/90 mt-1 block">Clases Fijas</span>
                    </div>
                </div>
                <div class="gl-hero-kpi px-4 py-3 rounded-xl flex items-center gap-3">
                    <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-[#F0F9FF] text-[#0284C7] shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    </span>
                    <div>
                        <span id="pub-kpi-eventuales" class="text-2xl font-black font-mono leading-none block text-[#BAE6FD]">0</span>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#BAE6FD]/90 mt-1 block">Reservas Eventuales</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ── INSTRUCCIONES BREVES DE USO Y PETICIÓN DE LABORATORIOS ── --}}
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-4 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs text-[#526E68]">
        <div class="flex items-start sm:items-center gap-2.5">
            <span class="px-2.5 py-0.5 rounded-full bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] font-extrabold text-[10px] uppercase shrink-0">Instrucciones</span>
            <span><strong>1.</strong> Elige un laboratorio (<strong>L-01</strong> a <strong>L-10</strong>) en el selector superior. <strong>2.</strong> Haz clic en cualquier bloque verde disponible para <strong>Solicitar laboratorio</strong> en ese horario (requiere sesión iniciada). <strong>3.</strong> Presiona cualquier bloque ocupado para consultar la materia, docente, grupo y equipos instalados.</span>
        </div>
    </div>

    {{-- ── BARRA DE SELECTOR RÁPIDO DE LOS 10 LABORATORIOS (SIN RECARGAR PÁGINA) ── --}}
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-6 shadow-xs space-y-5">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
            <div>
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0D4A3E] block mb-2">
                    Selector Rápido de Laboratorio (Cambio Instantáneo sin Recargar):
                </span>
                <div class="flex flex-wrap items-center gap-2" id="pub-lab-selector">
                    @foreach($labs as $l)
                        <button type="button"
                                data-lab-btn="{{ $l['id'] }}"
                                onclick="window.PublicScheduleGrid.selectLab({{ $l['id'] }})"
                                class="px-4 py-2 rounded-xl text-xs font-mono font-extrabold border transition-all cursor-pointer flex items-center gap-1.5 {{ (int)$l['id'] === $labInicialId ? 'bg-[#0D4A3E] text-white border-[#0D4A3E] shadow-sm scale-[1.02]' : 'bg-[#F8FBFA] text-[#0C3B32] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:border-[#A7F3D0]' }}">
                            <span>{{ $l['codigo'] }}</span>
                            <span class="text-[10px] font-sans font-bold opacity-85 hidden sm:inline">· {{ Str::limit($l['nombre_corto'], 18) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Código de colores pastel oficial --}}
            <div class="flex flex-wrap items-center gap-3 self-start xl:self-center shrink-0">
                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] text-xs font-extrabold">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></span>
                    Hora Disponible (Clic para solicitar laboratorio)
                </span>
                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309] text-xs font-extrabold">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B]"></span>
                    Clase Fija de Docente (Bloqueada)
                </span>
                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7] text-xs font-extrabold">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0284C7]"></span>
                    Reserva Eventual / Práctica
                </span>
            </div>
        </div>

        {{-- Resumen Técnico del Laboratorio Activo --}}
        <div class="pt-4 border-t border-[#DCEAE5] flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <span id="pub-lab-badge" class="px-3.5 py-1.5 rounded-xl font-mono text-xs font-black bg-[#0D4A3E] text-white">
                    LAB 1 · L-01
                </span>
                <div>
                    <h2 id="pub-lab-title" class="text-base sm:text-lg font-black text-[#0C3B32]">
                        Redes Cisco y Telecomunicaciones
                    </h2>
                    <p id="pub-lab-meta" class="text-xs text-[#526E68] mt-0.5">
                        Planta Baja · 20 Estaciones · Intel Core i7-13700, 32GB DDR5
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <div id="pub-lab-pcs-summary" class="inline-flex flex-wrap items-center gap-2 px-3 py-1.5 rounded-xl bg-[#F8FBFA] border border-[#DCEAE5] text-[11px] font-mono font-extrabold">
                    <span class="inline-flex items-center gap-1 text-[#047857]"><span class="w-2 h-2 rounded-full bg-[#10B981]"></span><span id="pub-lab-cnt-disp">0</span> equipos disponibles</span>
                    <span class="text-[#DCEAE5]">·</span>
                    <span class="inline-flex items-center gap-1 text-[#B45309]"><span class="w-2 h-2 rounded-full bg-[#F59E0B]"></span><span id="pub-lab-cnt-ocup">0</span> ocupados</span>
                    <span class="text-[#DCEAE5]">·</span>
                    <span class="inline-flex items-center gap-1 text-[#BE123C]"><span class="w-2 h-2 rounded-full bg-[#F43F5E]"></span><span id="pub-lab-cnt-mant">0</span> en revisión</span>
                </div>
                <span id="pub-lab-canon" class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]">
                    Cañón 4K Activo
                </span>
                <button type="button"
                        id="pub-btn-ver-20pcs"
                        onclick="window.LabTIPC && window.LabTIPC.abrirMapa(window.PublicScheduleGrid.getActiveLabId())"
                        class="px-4 py-2 rounded-xl bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0D4A3E] border border-[#DCEAE5] text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    <span>Ver Plano de 20 PCs</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ── CUADRÍCULA ESCOLAR MODERNA EN BLOQUES REDONDEADOS (SIN BORDES DE TABLA RÍGIDOS) ── --}}
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-xs overflow-x-auto">
        <div class="min-w-[1160px] space-y-4">

            {{-- Encabezados Superiores en Píldoras / Tarjetas Redondeadas para Lunes a Sábado --}}
            <div class="grid grid-cols-7 gap-3.5 items-stretch">
                <div class="rounded-2xl bg-[#EFF7F4] border border-[#DCEAE5] px-4 py-3.5 flex items-center justify-center gap-2 text-center">
                    <svg class="w-4 h-4 shrink-0 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <div class="text-left">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block leading-none">BLOQUE</span>
                        <span class="text-xs font-black font-mono text-[#0D4A3E] mt-0.5 block leading-none">HORA</span>
                    </div>
                </div>

                @foreach($diasMap as $diaNum => $diaNombre)
                    <div class="rounded-2xl bg-[#0D4A3E] text-white px-3.5 py-3.5 flex items-center justify-between shadow-xs">
                        <div class="min-w-0">
                            <span class="text-[10px] font-extrabold uppercase tracking-widest text-[#A7F3D0] block">DÍA {{ $diaNum }}</span>
                            <span class="text-sm sm:text-base font-black tracking-tight truncate block">{{ $diaNombre }}</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-white/15 text-[#ECFDF5] font-mono text-[11px] font-extrabold shrink-0"
                              data-day-count="{{ $diaNum }}">
                            07–20h
                        </span>
                    </div>
                @endforeach
            </div>

            {{-- Filas generadas dinámicamente por bloque de hora (07:00 a 20:00) con tarjetas uniformes de 136px --}}
            <div id="pub-schedule-grid-body" class="space-y-4"></div>
        </div>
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

    function findEventualReservation(labId, diaNum, hourStr) {
        const slotStart = timeToMinutes(hourStr);
        const slotEnd = slotStart + 60;
        return RESERVAS_EVENTUALES.find(r => {
            if (Number(r.laboratorio_id) !== Number(labId) || Number(r.dia_semana) !== Number(diaNum)) return false;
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

        // Actualizar botones del selector de laboratorio
        document.querySelectorAll('#pub-lab-selector [data-lab-btn]').forEach(btn => {
            const isAct = Number(btn.getAttribute('data-lab-btn')) === Number(activeLabId);
            btn.className = 'px-4 py-2 rounded-xl text-xs font-mono font-extrabold border transition-all cursor-pointer flex items-center gap-1.5 ' +
                (isAct
                    ? 'bg-[#0D4A3E] text-white border-[#0D4A3E] shadow-sm scale-[1.02]'
                    : 'bg-[#F8FBFA] text-[#0C3B32] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:border-[#A7F3D0]');
        });

        // Actualizar cabecera del laboratorio activo
        const badgeEl = document.getElementById('pub-lab-badge');
        const titleEl = document.getElementById('pub-lab-title');
        const metaEl = document.getElementById('pub-lab-meta');
        const canonEl = document.getElementById('pub-lab-canon');
        const hwList = toArrayList(lab.hardware_lista || lab.hardware);
        if (badgeEl) badgeEl.textContent = `${lab.etiqueta || lab.etiqueta_mapa || ('LAB ' + lab.id)} · ${lab.codigo}`;
        if (titleEl) titleEl.textContent = lab.nombre || lab.nombre_corto || lab.corto;
        if (metaEl) metaEl.textContent = `${lab.planta} · ${lab.ubicacion} · ${hwList.slice(0, 2).join(' · ')}`;
        if (canonEl) {
            canonEl.textContent = lab.canon ? (lab.canon_estado || 'Cañón 4K Activo') : 'Sin Cañón Fijo';
            canonEl.className = 'px-3.5 py-1.5 rounded-xl text-xs font-extrabold border ' +
                (lab.canon ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : 'border-[#DCEAE5] bg-[#F8FBFA] text-[#526E68]');
        }

        const dispPcs = Number((lab.conteo && lab.conteo.disponible) ?? lab.libres ?? 0);
        const ocupPcs = Number((lab.conteo && lab.conteo.ocupado) ?? lab.ocupadas ?? 0);
        const mantPcs = Number((lab.conteo && lab.conteo.mantenimiento) ?? lab.mantenimiento ?? 0);

        const cntDispEl = document.getElementById('pub-lab-cnt-disp');
        const cntOcupEl = document.getElementById('pub-lab-cnt-ocup');
        const cntMantEl = document.getElementById('pub-lab-cnt-mant');
        if (cntDispEl) cntDispEl.textContent = dispPcs;
        if (cntOcupEl) cntOcupEl.textContent = ocupPcs;
        if (cntMantEl) cntMantEl.textContent = mantPcs;

        const pcCountsBadgesHtml = `
            <div class="flex items-center justify-between gap-1 px-2 py-1 rounded-lg bg-white/80 border border-black/5 font-mono text-[9.5px] font-extrabold leading-none">
                <span class="inline-flex items-center gap-1 text-[#047857]" title="Equipos disponibles en BD"><span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>${dispPcs} eq. disp.</span>
                <span class="inline-flex items-center gap-1 text-[#B45309]" title="Equipos ocupados en BD"><span class="w-1.5 h-1.5 rounded-full bg-[#F59E0B]"></span>${ocupPcs} ocup</span>
                <span class="inline-flex items-center gap-1 text-[#BE123C]" title="Equipos en revisión en BD"><span class="w-1.5 h-1.5 rounded-full bg-[#F43F5E]"></span>${mantPcs} rev</span>
            </div>
        `;

        const body = document.getElementById('pub-schedule-grid-body');
        if (!body) return;
        body.innerHTML = '';

        let libresCount = 0;
        let fijosCount = 0;
        let eventualesCount = 0;

        const BASE_CARD_CLASSES = 'h-[148px] min-h-[148px] max-h-[148px] p-3.5 rounded-2xl flex flex-col justify-between overflow-hidden transition-all duration-200';

        HORAS.forEach(horaStr => {
            const finStr = nextHourLabel(horaStr);
            const row = document.createElement('div');
            row.className = 'grid grid-cols-7 gap-3.5 items-stretch';

            // 1. Columna izquierda de la hora con altura uniforme e ícono de reloj (w-4 h-4)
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

            // 5 Tarjetas independientes redondeadas (Lunes a Viernes) con conteo real de PCs en BD
            DIAS.forEach(dia => {
                const fijo = findFixedSchedule(activeLabId, dia.num, horaStr);
                const eventual = !fijo ? findEventualReservation(activeLabId, dia.num, horaStr) : null;
                const cell = document.createElement('div');

                if (fijo) {
                    fijosCount++;
                    const docenteLimpio = cleanDocente(fijo.docente_nombre);
                    const rangoTxt = fijo.rango || `${horaStr} - ${finStr}`;
                    // Ámbar suave (#FFFBEB / borde #FDE68A): Clase Fija de Docente
                    cell.className = `${BASE_CARD_CLASSES} bg-[#FFFBEB] border border-[#FDE68A] hover:-translate-y-1 hover:shadow-md hover:border-amber-400 cursor-pointer`;
                    cell.setAttribute('data-tip', `${fijo.materia} · ${docenteLimpio} (${rangoTxt}) · PCs BD: ${dispPcs} disp, ${ocupPcs} ocup, ${mantPcs} rev`);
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
                    cell.onclick = () => {
                        openClassDrawerDetails({
                            ...fijo,
                            docente_nombre: docenteLimpio,
                            dia_nombre: dia.nombre,
                            rango: rangoTxt,
                            tipo: 'fijo'
                        }, lab);
                    };
                } else if (eventual) {
                    eventualesCount++;
                    const docenteLimpio = cleanDocente(eventual.docente_nombre);
                    const rangoTxt = eventual.rango || `${horaStr} - ${finStr}`;
                    // Azul cielo suave (#F0F9FF / borde #BAE6FD): Reservado / Práctica agendada
                    cell.className = `${BASE_CARD_CLASSES} bg-[#F0F9FF] border border-[#BAE6FD] hover:-translate-y-1 hover:shadow-md hover:border-sky-400 cursor-pointer`;
                    cell.setAttribute('data-tip', `Reservado: ${eventual.materia} · ${docenteLimpio} (${rangoTxt}) · PCs BD: ${dispPcs} disp, ${ocupPcs} ocup, ${mantPcs} rev`);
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
                    cell.onclick = () => {
                        openClassDrawerDetails({
                            ...eventual,
                            docente_nombre: docenteLimpio,
                            dia_nombre: dia.nombre,
                            rango: rangoTxt,
                            tipo: 'eventual'
                        }, lab);
                    };
                } else {
                    libresCount++;
                    // Verde menta suave (#ECFDF5 / borde #A7F3D0): Hora Disponible (clicable para reservar)
                    cell.className = `group ${BASE_CARD_CLASSES} bg-[#ECFDF5] border border-[#A7F3D0] hover:bg-[#D1FAE5] hover:-translate-y-1 hover:shadow-md hover:border-emerald-400 cursor-pointer`;
                    cell.setAttribute('data-tip', `Disponible en ${lab.codigo} · ${dia.nombre} ${horaStr} - ${finStr} · PCs BD: ${dispPcs} disp, ${ocupPcs} ocup, ${mantPcs} rev`);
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
                                <span class="group-hover:underline">Solicitar &rarr;</span>
                            </span>
                        </div>
                    `;
                    cell.onclick = () => openReservaModal(lab, dia, horaStr, finStr);
                }

                row.appendChild(cell);
            });

            body.appendChild(row);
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

    function openReservaModal(lab, diaObj, horaIni, horaFin) {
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
        const link = document.getElementById('mpr-login-link');
        const sumLab = document.getElementById('mpr-summary-lab');
        const sumDia = document.getElementById('mpr-summary-dia');
        const sumHora = document.getElementById('mpr-summary-hora');

        const inpLabId = document.getElementById('mpr-input-lab-id');
        const inpDiaNum = document.getElementById('mpr-input-dia-num');
        const inpDiaNom = document.getElementById('mpr-input-dia-nombre');
        const inpHoraIni = document.getElementById('mpr-input-hora-ini');
        const inpHoraFin = document.getElementById('mpr-input-hora-fin');

        if (title) title.textContent = `Reservar ${lab.codigo} · ${diaNombre} (${horaIni} - ${horaFin})`;
        if (sub) sub.textContent = `${lab.nombre || lab.nombre_corto} · ${lab.canon ? 'Cañón 4K Activo' : 'Sin Cañón'}`;
        if (sumLab) sumLab.textContent = `${lab.codigo} · ${lab.nombre_corto || lab.corto || 'Sala TI'}`;
        if (sumDia) sumDia.textContent = diaNombre;
        if (sumHora) sumHora.textContent = `${horaIni} - ${horaFin}`;

        if (inpLabId) inpLabId.value = lab.id;
        if (inpDiaNum) inpDiaNum.value = diaNum;
        if (inpDiaNom) inpDiaNom.value = diaNombre;
        if (inpHoraIni) inpHoraIni.value = horaIni;
        if (inpHoraFin) inpHoraFin.value = horaFin;

        if (link) link.href = loginUrl;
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
        renderGrid,
        openReservaModal,
        closeReservaModal,
        getActiveLabId: () => activeLabId
    };
})();
</script>
@endsection
