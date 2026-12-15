@extends('layouts.private')

@section('title', 'Dashboard de Encargado de Laboratorio · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
@php
    $seccion = $seccion ?? 'resumen';
    $labsList = $laboratorios ?? $bmLabs ?? [];
    $incidenciasList = $incidencias ?? collect();
    $mantenimientosList = $mantenimientos ?? collect();
    $softwareList = $softwareCatalogo ?? collect();
    $solicitudesList = $solicitudesOperativas ?? collect();
    $reservasSalasList = $reservasSalasHoy ?? collect();
    $estacionesOcupadasList = $estacionesOcupadasHoy ?? collect();
    $swTotalCount = method_exists($softwareList, 'total') ? $softwareList->total() : $softwareList->count();
    $titulosSeccion = [
        'resumen' => 'Resumen Operativo',
        'incidencias' => 'Incidencias y Mantenimiento',
        'equipos' => 'Laboratorios y Equipos',
        'software' => 'Software y Licencias',
        'reservas' => 'Supervisión de Reservas',
    ];
@endphp

<div class="space-y-6">
    {{-- ======================================================================= --}}
    {{-- CABECERA LIMPIA DEL ENCARGADO DE LABORATORIO                            --}}
    {{-- ======================================================================= --}}
    <div class="p-5 sm:p-6 rounded-2xl border border-[#DCEAE5] flex flex-wrap items-center justify-between gap-4 bg-white shadow-xs">
        <div class="flex items-center gap-4 min-w-0">
            <div class="w-12 h-12 rounded-2xl border border-[#A7F3D0] flex items-center justify-center bg-[#ECFDF5] text-[#0D4A3E] shrink-0">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-lg border border-[#A7F3D0] text-[10px] font-extrabold uppercase bg-[#ECFDF5] text-[#047857]">
                        Encargado de Laboratorio
                    </span>
                    <span class="text-xs font-mono font-bold text-[#526E68] truncate">{{ $usuario->matricula ?? 'SGLTI-ENC-001' }}</span>
                </div>
                <h1 class="text-lg sm:text-2xl font-black mt-1 text-[#0C3B32] leading-tight">
                    {{ $titulosSeccion[$seccion] ?? 'Resumen Operativo' }}
                </h1>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 font-mono w-full lg:w-auto">
            <div class="px-3 py-2.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5]">
                <span id="enc-kpi-disp" class="text-base font-black block leading-none text-[#047857]">{{ $totales['disponible'] ?? 88 }}</span>
                <span class="text-[10px] font-sans font-extrabold uppercase text-[#047857] mt-1 block">Equipos disp.</span>
            </div>
            <div class="px-3 py-2.5 rounded-xl border border-[#FDE68A] bg-[#FFFBEB]">
                <span id="enc-kpi-ocup" class="text-base font-black block leading-none text-[#B45309]">{{ $totales['ocupado'] ?? 96 }}</span>
                <span class="text-[10px] font-sans font-extrabold uppercase text-[#B45309] mt-1 block">En uso</span>
            </div>
            <div class="px-3 py-2.5 rounded-xl border border-[#FECDD3] bg-[#FFF1F2]">
                <span id="enc-kpi-incidencias" class="text-base font-black block leading-none text-[#BE123C]">{{ $incidenciasAbiertasCount ?? 0 }}</span>
                <span class="text-[10px] font-sans font-extrabold uppercase text-[#BE123C] mt-1 block">Incidencias</span>
            </div>
            <div class="px-3 py-2.5 rounded-xl border border-[#BAE6FD] bg-[#F0F9FF]">
                <span id="enc-kpi-software" class="text-base font-black block leading-none text-[#0284C7]">{{ $swTotalCount }}</span>
                <span class="text-[10px] font-sans font-extrabold uppercase text-[#0284C7] mt-1 block">Software</span>
            </div>
        </div>
    </div>

    @if($seccion === 'resumen')
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <a href="{{ route('panel.encargado.incidencias') }}" class="group p-5 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#FFF1F2] border border-[#FECDD3] text-[#BE123C] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#FFF1F2] text-[#BE123C] border border-[#FECDD3]">
                        {{ $incidenciasAbiertasCount ?? 0 }} abiertas
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Incidencias y Mantenimiento</h2>
                    <p class="text-xs text-[#526E68] mt-1">Atender tickets de avería, registrar mantenimientos y restaurar equipos en falla.</p>
                </div>
            </a>

            <a href="{{ route('panel.encargado.equipos') }}" class="group p-5 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]">
                        {{ $totales['labs'] ?? 10 }} labs · 200 PCs
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Laboratorios y Equipos</h2>
                    <p class="text-xs text-[#526E68] mt-1">Control operativo de estaciones, cañones 4K y actualización rápida de estado por PC.</p>
                </div>
            </a>

            <a href="{{ route('panel.encargado.software') }}" class="group p-5 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#F0F9FF] text-[#0284C7] border border-[#BAE6FD]">
                        {{ $solicitudesPendientesCount ?? 0 }} solicitudes
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Software y Licencias</h2>
                    <p class="text-xs text-[#526E68] mt-1">Administrar programas instalados, licencias, hardware de salas y peticiones docentes.</p>
                </div>
            </a>

            <a href="{{ route('panel.encargado.reservas') }}" class="group p-5 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#FFFBEB] text-[#B45309] border border-[#FDE68A]">
                        {{ $totales['ocupado'] ?? 0 }} en uso
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Horarios y Reservas</h2>
                    <p class="text-xs text-[#526E68] mt-1">Supervisar reservas activas del día y liberar estaciones anticipadamente.</p>
                </div>
            </a>
        </section>
    @endif

    @if($seccion === 'incidencias')
    {{-- ======================================================================= --}}
    {{-- MÓDULO 1: CENTRO DE INCIDENCIAS Y HISTORIAL DE MANTENIMIENTO            --}}
    {{-- ======================================================================= --}}
    <section id="mod-enc-incidencias" class="rounded-2xl border border-[#DCEAE5] bg-white p-6 shadow-xs space-y-6">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-5 border-b border-[#DCEAE5]">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-md bg-[#FFF1F2] border border-[#FECDD3] text-[#BE123C] text-[10px] font-extrabold uppercase tracking-wider">
                        Soporte Técnico y Diagnóstico
                    </span>
                </div>
                <h2 class="text-lg sm:text-xl font-black text-[#0C3B32]">
                    Centro de Incidencias y Historial de Mantenimiento
                </h2>
                <form method="GET" action="{{ route('panel.encargado.incidencias') }}" class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                    <input type="text" name="q_inc" value="{{ $qInc ?? '' }}" placeholder="Buscar incidencia por título o detalle..."
                           class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                    <select name="est_inc" class="h-9 px-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] font-bold text-[#0C3B32]">
                        <option value="">Todos los estados</option>
                        <option value="abierta" {{ ($estInc ?? '') === 'abierta' ? 'selected' : '' }}>Abierta</option>
                        <option value="en_revision" {{ ($estInc ?? '') === 'en_revision' ? 'selected' : '' }}>En revisión</option>
                        <option value="resuelta" {{ ($estInc ?? '') === 'resuelta' ? 'selected' : '' }}>Resuelta</option>
                    </select>
                    <button type="submit" class="h-9 px-3.5 rounded-xl bg-[#0D4A3E] text-white font-extrabold cursor-pointer">Filtrar</button>
                </form>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <button type="button"
                        onclick="window.EncargadoApp.openIncidenciaModal()"
                        class="px-5 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-black inline-flex items-center gap-2 cursor-pointer transition shadow-xs">
                    <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Registrar Falla / Mantenimiento Directo</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Columna Izquierda (7 cols): Lista Interactiva de Reportes de Fallas --}}
            <div class="lg:col-span-7 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-sm font-black uppercase tracking-wider text-[#0D4A3E]">
                        Reportes de Fallas e Incidencias Técnicas
                    </h3>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" onclick="window.EncargadoApp.filterIncidencias('all', this)"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#0D4A3E] text-white border-[#0D4A3E]">
                            Todas
                        </button>
                        <button type="button" onclick="window.EncargadoApp.filterIncidencias('abierta', this)"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]">
                            Pendientes
                        </button>
                        <button type="button" onclick="window.EncargadoApp.filterIncidencias('en_revision', this)"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]">
                            En Revisión
                        </button>
                        <button type="button" onclick="window.EncargadoApp.filterIncidencias('resuelta', this)"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]">
                            Resueltas
                        </button>
                    </div>
                </div>

                <div id="enc-incidencias-container" class="space-y-3.5 max-h-[520px] overflow-y-auto pr-1">
                    @forelse($incidenciasList as $inc)
                        @php
                            $labNum = $inc->laboratorio_id ?? 1;
                            $pcCode = $inc->equipo?->estacion?->nombre ?? 'PC-01';
                            if (preg_match('/PC-\d+/i', $inc->titulo ?? '', $mPc)) {
                                $pcCode = strtoupper($mPc[0]);
                            }
                            $pcNum = (int) preg_replace('/\D+/', '', $pcCode) ?: 1;
                            $pcId = sprintf('LAB%d-PC%02d', $labNum, $pcNum);
                            $labCodeTag = sprintf('L-%02d', $labNum);
                            $estInc = $inc->estado ?? 'abierta';
                            $cardCls = match($estInc) {
                                'resuelta'    => 'border-[#DCEAE5] border-l-[#10B981] bg-white',
                                'en_revision' => 'border-[#DCEAE5] border-l-[#F59E0B] bg-white',
                                default       => 'border-[#DCEAE5] border-l-[#EF4444] bg-white',
                            };
                            $iconBoxCls = match($estInc) {
                                'resuelta'    => 'bg-[#ECFDF5] border-[#A7F3D0] text-[#059669]',
                                'en_revision' => 'bg-[#FFFBEB] border-[#FDE68A] text-[#D97706]',
                                default       => 'bg-[#FEF2F2] border-[#FECACA] text-[#DC2626]',
                            };
                            $dotColInc = match($estInc) {
                                'resuelta'    => '#10B981',
                                'en_revision' => '#F59E0B',
                                default       => '#EF4444',
                            };
                            $badgeCls = match($estInc) {
                                'resuelta'    => 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]',
                                'en_revision' => 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]',
                                default       => 'border-[#FECACA] bg-[#FEF2F2] text-[#DC2626]',
                            };
                            $labelEstado = match($estInc) {
                                'resuelta'    => 'Resuelto (PC Disponible)',
                                'en_revision' => 'En Revisión (PC No disp.)',
                                default       => 'Pendiente (PC No disp.)',
                            };
                        @endphp
                        <div id="enc-inc-card-{{ $inc->id }}"
                             data-inc-estado="{{ $estInc }}"
                             class="js-enc-inc-card p-4 sm:p-5 rounded-2xl border border-l-[4px] shadow-2xs hover:shadow-sm space-y-3.5 text-xs transition {{ $cardCls }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <span class="w-10 h-10 rounded-xl border {{ $iconBoxCls }} flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full shrink-0" style="background: {{ $dotColInc }};"></span>
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#EEF2FF] text-[#4F46E5] border border-[#C7D2FE] font-mono text-[10.5px] font-extrabold">{{ $labCodeTag }} · {{ $pcCode }}</span>
                                            <span class="px-2 py-0.5 rounded-full border border-[#DDD6FE] bg-[#F5F3FF] font-mono text-[10px] font-bold text-[#6D28D9]">
                                                Prioridad: {{ strtoupper($inc->prioridad ?? 'ALTA') }}
                                            </span>
                                        </div>
                                        <p class="font-black text-sm text-[#0C3B32] mt-1.5">{{ $inc->titulo }}</p>
                                        <p class="text-xs text-[#526E68] mt-1 pl-2.5 border-l-2 border-[#7C3AED]/30 leading-relaxed">{{ $inc->descripcion }}</p>
                                    </div>
                                </div>
                                <span id="enc-inc-badge-{{ $inc->id }}" class="px-3 py-1 rounded-full border text-[10px] font-extrabold uppercase shrink-0 {{ $badgeCls }}">
                                    {{ $labelEstado }}
                                </span>
                            </div>

                            <div class="pt-3 border-t border-[#DCEAE5]/80 flex flex-wrap items-center justify-between gap-3">
                                <span class="text-[11px] text-[#526E68]">
                                    Reportado por: <strong class="text-[#0C3B32]">{{ $inc->usuario?->name ?? 'Monitoreo Técnico' }}</strong>
                                </span>

                                {{-- Botones Rápidos en 1 Clic para cambiar estado de la incidencia y de la PC --}}
                                <div class="flex flex-wrap items-center gap-2">
                                    <form class="js-ajax-inc-estado" method="POST" action="{{ route('panel.encargado.incidencia-estado') }}">
                                        @csrf
                                        <input type="hidden" name="incidencia_id" value="{{ $inc->id }}">
                                        <input type="hidden" name="estacion_id" value="{{ $pcId }}">
                                        <input type="hidden" name="laboratorio_id" value="{{ $labNum }}">
                                        <input type="hidden" name="estado" value="abierta">
                                        <input type="hidden" name="nota_mantenimiento" value="Incidencia marcada como Pendiente · Estación {{ $pcId }} fuera de servicio">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-xl border border-[#FECDD3] bg-white hover:bg-[#BE123C] text-[#BE123C] hover:text-white text-[11px] font-extrabold cursor-pointer transition">
                                            Pendiente
                                        </button>
                                    </form>

                                    <form class="js-ajax-inc-estado" method="POST" action="{{ route('panel.encargado.incidencia-estado') }}">
                                        @csrf
                                        <input type="hidden" name="incidencia_id" value="{{ $inc->id }}">
                                        <input type="hidden" name="estacion_id" value="{{ $pcId }}">
                                        <input type="hidden" name="laboratorio_id" value="{{ $labNum }}">
                                        <input type="hidden" name="estado" value="en_revision">
                                        <input type="hidden" name="nota_mantenimiento" value="Diagnóstico técnico en curso en estación {{ $pcId }}">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] hover:bg-[#B45309] text-[#B45309] hover:text-white text-[11px] font-extrabold cursor-pointer transition">
                                            En Revisión
                                        </button>
                                    </form>

                                    <form class="js-ajax-inc-estado" method="POST" action="{{ route('panel.encargado.incidencia-estado') }}">
                                        @csrf
                                        <input type="hidden" name="incidencia_id" value="{{ $inc->id }}">
                                        <input type="hidden" name="estacion_id" value="{{ $pcId }}">
                                        <input type="hidden" name="laboratorio_id" value="{{ $labNum }}">
                                        <input type="hidden" name="estado" value="resuelta">
                                        <input type="hidden" name="nota_mantenimiento" value="Falla resuelta y equipo {{ $pcId }} habilitado como Disponible">
                                        <button type="submit"
                                                class="px-3.5 py-1.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-[11px] font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition shadow-2xs">
                                            <svg class="w-3.5 h-3.5 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                            <span>Marcar Resuelto (Habilitar PC)</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 rounded-2xl border border-dashed border-[#DCEAE5] bg-[#F8FBFA] text-center flex flex-col items-center justify-center space-y-2">
                            <svg class="w-28 h-28 mx-auto" viewBox="0 0 120 120" fill="none" aria-hidden="true">
                                <circle cx="60" cy="60" r="48" fill="#ECFDF5" stroke="#DCEAE5" stroke-width="2"/>
                                <path d="M60 24 L92 38 V64 C92 86 78 100 60 106 C42 100 28 86 28 64 V38 L60 24 Z" fill="#FFFFFF" stroke="#0D4A3E" stroke-width="2.5"/>
                                <polyline points="48 64 56 72 74 54" stroke="#10B981" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <p class="text-xs font-extrabold text-[#0C3B32]">Sin reportes de fallas registrados</p>
                            <button type="button"
                                    onclick="window.EncargadoApp && window.EncargadoApp.filterIncidencias('all')"
                                    class="px-3.5 py-1.5 rounded-full bg-[#0D4A3E] text-white text-[11px] font-extrabold hover:bg-[#09352C] hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                                Mostrar todos
                            </button>
                        </div>
                    @endforelse
                </div>

                @if(method_exists($incidenciasList, 'hasPages') && $incidenciasList->hasPages())
                    <div class="pt-2">
                        {{ $incidenciasList->links() }}
                    </div>
                @endif
            </div>

            {{-- Columna Derecha (5 cols): Historial de Mantenimiento Técnico --}}
            <div class="lg:col-span-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-black uppercase tracking-wider text-[#0D4A3E]">
                        Historial de Mantenimiento Registrado
                    </h3>
                    <span class="px-2.5 py-1 rounded-lg bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] font-mono text-[11px] font-extrabold">
                        Trazabilidad Técnica
                    </span>
                </div>

                <div id="enc-mantenimientos-list" class="space-y-3 max-h-[520px] overflow-y-auto pr-1">
                    @forelse($mantenimientosList as $mant)
                        @php
                            $mDone = $mant->estado === 'completado';
                            $mPcName = $mant->equipo?->estacion?->nombre ?? ($mant->equipo?->numero_serie ?? 'PC-01');
                        @endphp
                        <div class="p-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-extrabold text-[#0D4A3E]">{{ $mPcName }} · {{ strtoupper($mant->tipo ?? 'correctivo') }}</span>
                                <span class="px-2.5 py-0.5 rounded-lg border text-[10px] font-extrabold uppercase {{ $mDone ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]' }}">
                                    {{ $mant->estado }}
                                </span>
                            </div>
                            <p class="font-bold text-[#0C3B32] leading-snug">{{ $mant->descripcion }}</p>
                            <div class="flex items-center justify-between text-[11px] text-[#526E68] pt-1 border-t border-[#DCEAE5]">
                                <span>Técnico: <strong class="text-[#0C3B32]">{{ $mant->tecnico?->name ?? 'Ing. Roberto Salazar' }}</strong></span>
                                <span class="font-mono">{{ ($mant->fecha_inicio ?? $mant->fecha) ? \Carbon\Carbon::parse($mant->fecha_inicio ?? $mant->fecha)->format('d/m/Y') : now()->format('d/m/Y') }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#526E68] py-4 text-center">No hay registros de mantenimiento previos.</p>
                    @endforelse
                </div>

                @if(method_exists($mantenimientosList, 'hasPages') && $mantenimientosList->hasPages())
                    <div class="pt-2">
                        {{ $mantenimientosList->links() }}
                    </div>
                @endif
            </div>
        </div>
    </section>
    @endif

    @if($seccion === 'equipos')
    {{-- ======================================================================= --}}
    {{-- MÓDULO 2: CONTROL OPERATIVO DE LABORATORIOS (10 LABS / 200 PCS + CAÑÓN) --}}
    {{-- ======================================================================= --}}
    <section id="mod-enc-control" class="rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-xs space-y-6">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-5 border-b border-[#DCEAE5]">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-md bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] text-[10px] font-extrabold uppercase tracking-wider">
                        Control Operativo en 1 Clic
                    </span>
                    <span class="text-[11px] font-mono font-bold text-[#526E68]">10 Laboratorios · 200 Estaciones · Proyectores 4K</span>
                </div>
                <h2 class="text-lg sm:text-xl font-black text-[#0C3B32]">
                    Control Operativo de Estaciones (PC-01 a PC-20) y Cañón Activo por Laboratorio
                </h2>
                <p class="text-xs text-[#526E68] mt-0.5">
                    Cambia el estado del <strong class="text-[#0D4A3E]">Cañón Activo</strong> de cualquier sala con un clic o selecciona cualquier computadora en la cuadrícula para abrir su ficha técnica y cambiar su estado.
                </p>
            </div>
        </div>

        {{-- Tarjetas Rápidas de los 10 Laboratorios con Botón 1-Clic de Cañón Activo y Modal de Hardware --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @foreach($labsList as $labCard)
                <div id="enc-lab-card-{{ $labCard['id'] }}" class="p-4 rounded-2xl border border-[#DCEAE5] bg-[#F8FBFA] hover:border-[#A7F3D0] transition flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="px-2.5 py-0.5 rounded-lg bg-[#0D4A3E] text-white font-mono text-xs font-extrabold">{{ $labCard['codigo'] }}</span>
                            <span id="enc-canon-badge-{{ $labCard['id'] }}"
                                  class="px-2.5 py-0.5 rounded-lg border text-[10px] font-extrabold {{ $labCard['canon'] ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]' }}">
                                {{ $labCard['canon'] ? 'Cañón Activo' : 'Sin Cañón' }}
                            </span>
                        </div>
                        <p class="text-xs font-extrabold text-[#0C3B32] truncate" title="{{ $labCard['nombre'] }}">{{ $labCard['nombre_corto'] }}</p>
                        <div class="mt-2 flex items-center justify-between font-mono text-[11px] font-bold">
                            <span class="text-[#047857]" title="Equipos disponibles"><strong data-lab-free-count="{{ $labCard['id'] }}">{{ $labCard['conteo']['disponible'] }}</strong> eq.</span>
                            <span class="text-[#B45309]" title="Equipos ocupados"><strong data-lab-busy-count="{{ $labCard['id'] }}">{{ $labCard['conteo']['ocupado'] }}</strong> ocup.</span>
                            <span class="text-[#BE123C]" title="En falla / revisión">{{ $labCard['conteo']['mantenimiento'] }} rev.</span>
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-[#DCEAE5] flex items-center justify-between gap-2">
                        {{-- Toggle 1-Clic del Cañón Activo --}}
                        <form class="js-ajax-canon-toggle flex-1" method="POST" action="{{ route('panel.encargado.canon-estado') }}">
                            @csrf
                            <input type="hidden" name="laboratorio_id" value="{{ $labCard['id'] }}">
                            <input type="hidden" name="canon_activo" value="{{ $labCard['canon'] ? '0' : '1' }}">
                            <input type="hidden" name="canon_estado" value="{{ $labCard['canon'] ? 'mantenimiento' : 'operativo' }}">
                            <button type="submit"
                                    class="w-full px-2.5 py-1.5 rounded-xl border text-[10.5px] font-extrabold cursor-pointer transition {{ $labCard['canon'] ? 'border-[#A7F3D0] bg-white text-[#047857] hover:bg-[#ECFDF5]' : 'border-[#FDE68A] bg-white text-[#B45309] hover:bg-[#FFFBEB]' }}"
                                    title="Cambiar estado del Cañón / Proyector en 1 clic">
                                {{ $labCard['canon'] ? 'Apagar Cañón' : 'Activar Cañón' }}
                            </button>
                        </form>

                        {{-- Botón para editar Especificaciones de Hardware de este Laboratorio --}}
                        <button type="button"
                                onclick="window.EncargadoApp.openHardwareModal({{ $labCard['id'] }})"
                                class="px-2.5 py-1.5 rounded-xl border border-[#DCEAE5] bg-white hover:bg-[#EFF7F4] text-[#0D4A3E] text-[10.5px] font-extrabold cursor-pointer transition"
                                title="Configurar Hardware y Software de {{ $labCard['codigo'] }}">
                            Specs
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Consola Interactiva de 200 Estaciones (Cambio Rápido + Pestañas L-01 a L-10) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start pt-2">
            {{-- Formulario Rápido de Cambio de Estado de Estación --}}
            <form id="form-enc-quick-pc" method="POST" action="{{ route('panel.pc-estado') }}"
                  class="lg:col-span-4 p-5 rounded-2xl border border-[#DCEAE5] space-y-4 bg-[#F8FBFA]">
                @csrf
                <div>
                    <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-[#0D4A3E] block">Acción Directa</span>
                    <h3 class="text-sm font-black text-[#0C3B32] mt-0.5">Cambiar Estado de Estación (PC)</h3>
                    <p class="text-[11px] text-[#526E68] mt-0.5">También puedes hacer clic sobre cualquier estación en el mapa de la derecha.</p>
                </div>

                <div>
                    <label class="block text-[10.5px] font-bold uppercase mb-1 text-[#526E68]">Identificador de Estación *</label>
                    <input type="text" name="estacion_id" id="enc-quick-pc-id" required value="LAB1-PC10"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] text-xs font-mono font-extrabold bg-white text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>

                <div>
                    <label class="block text-[10.5px] font-bold uppercase mb-1 text-[#526E68]">Nuevo Estado Operativo *</label>
                    <select name="estado" id="enc-quick-pc-estado"
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] text-xs font-bold bg-white text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                        <option value="disponible">Disponible (Operativa)</option>
                        <option value="mantenimiento">No disponible (En Mantenimiento / Avería)</option>
                        <option value="ocupado">Ocupado (Sesión Activa)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10.5px] font-bold uppercase mb-1 text-[#526E68]">Nota de Bitácora Técnica</label>
                    <input type="text" name="nota" placeholder="Ej. Limpieza preventiva y validación de red"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] text-xs bg-white text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>

                <button type="submit"
                        class="w-full py-2.5 rounded-xl text-white text-xs font-extrabold cursor-pointer transition hover:bg-[#09352C] bg-[#0D4A3E] shadow-2xs">
                    Aplicar Estado a la Estación
                </button>
            </form>

            {{-- Mapa Interactivo de las 20 Estaciones por Laboratorio --}}
            <div class="lg:col-span-8 space-y-4">
                <div class="flex items-center gap-2 overflow-x-auto pb-1">
                    @foreach($labsList as $i => $labItem)
                        <button type="button"
                                onclick="window.switchEncLabTab('enc-lab-tabs', 'enc-lab-{{ $labItem['id'] }}', this)"
                                class="px-3.5 py-2 rounded-xl border text-xs font-bold flex items-center gap-1.5 shrink-0 cursor-pointer transition {{ $i === 0 ? 'bg-[#0D4A3E] text-white border-[#0D4A3E]' : 'bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:text-[#0C3B32]' }}">
                            <span class="font-mono font-extrabold">{{ $labItem['codigo'] }}</span>
                            <span class="text-[10px] font-mono {{ $i === 0 ? 'text-[#A7F3D0]' : 'text-[#047857]' }}">{{ $labItem['conteo']['disponible'] }}L</span>
                        </button>
                    @endforeach
                </div>

                <div id="enc-lab-tabs">
                    @foreach($labsList as $i => $labItem)
                        <div data-tab-panel="enc-lab-{{ $labItem['id'] }}" class="{{ $i === 0 ? '' : 'hidden' }} space-y-3">
                            <div class="p-4 rounded-xl border border-[#DCEAE5] flex flex-wrap items-center justify-between gap-2 text-xs bg-[#F8FBFA]">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono font-extrabold text-[#0C3B32]">{{ $labItem['codigo'] }} · {{ $labItem['nombre'] }}</span>
                                    <span class="px-2 py-0.5 rounded-md border border-[#DCEAE5] bg-white text-[10.5px] font-bold text-[#526E68]">{{ $labItem['planta'] }}</span>
                                </div>
                                <div class="flex items-center gap-3 font-mono text-[11.5px]">
                                    <span class="text-[#047857] font-extrabold">{{ $labItem['conteo']['disponible'] }} Equipos disponibles</span>
                                    <span class="text-[#B45309] font-extrabold">{{ $labItem['conteo']['ocupado'] }} Ocupados</span>
                                    <span class="text-[#BE123C] font-extrabold">{{ $labItem['conteo']['mantenimiento'] }} No disponibles</span>
                                </div>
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
    </section>
    @endif

    @if($seccion === 'software')
    {{-- ======================================================================= --}}
    {{-- MÓDULO 3: INVENTARIO DE HARDWARE Y SOFTWARE (CRUD COMPLETO)             --}}
    {{-- ======================================================================= --}}
    <section id="mod-enc-inventario" class="rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-xs space-y-6">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-5 border-b border-[#DCEAE5]">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-md bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7] text-[10px] font-extrabold uppercase tracking-wider">
                        Catálogo Técnico y Licenciamiento
                    </span>
                </div>
                <h2 class="text-lg sm:text-xl font-black text-[#0C3B32]">
                    Inventario de Software, Licencias y Especificaciones de Hardware por Laboratorio
                </h2>
                <p class="text-xs text-[#526E68] mt-0.5">
                    Administra los paquetes de software instalados, tipos de licencia y especificaciones técnicas (CPU, RAM, Almacenamiento, Red) de cada laboratorio.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <button type="button"
                        onclick="window.EncargadoApp.openHardwareModal(1)"
                        class="px-4 py-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0D4A3E] text-xs font-extrabold inline-flex items-center gap-2 cursor-pointer transition">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/></svg>
                    <span>Configurar Hardware de Laboratorio</span>
                </button>
                <button type="button"
                        onclick="window.EncargadoApp.openSoftwareModal()"
                        class="px-5 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-black inline-flex items-center gap-2 cursor-pointer transition shadow-xs">
                    <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Registrar Software / Licencia</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
            {{-- Columna Izquierda (8 cols): Tabla CRUD de Software y Licencias --}}
            <div class="lg:col-span-8 space-y-4">
                <h3 class="text-sm font-black uppercase tracking-wider text-[#0D4A3E]">
                    Catálogo de Software y Licencias Instaladas
                </h3>

                <div id="enc-software-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($softwareList as $sw)
                        @php
                            $licTipo = $sw->licencia_tipo ?? ($sw->licencia?->tipo ?? 'Licencia Campus');
                            $labsAsig = $sw->laboratorios_asignados ?? 'L-01, L-02, L-03';
                            $swJson = json_encode([
                                'id' => $sw->id,
                                'nombre' => $sw->nombre,
                                'version' => $sw->version,
                                'fabricante' => $sw->fabricante,
                                'categoria' => $sw->categoria ?? 'Desarrollo e Ingeniería',
                                'licencia_tipo' => $licTipo,
                                'laboratorios_asignados' => $labsAsig,
                                'estado_version' => $sw->estado_version ?? 'Estable · Validada',
                                'descripcion' => $sw->descripcion,
                            ]);
                        @endphp
                        <div id="enc-sw-card-{{ $sw->id }}" class="p-4 rounded-2xl border border-[#DCEAE5] bg-[#F8FBFA] hover:border-[#A7F3D0] transition flex flex-col justify-between gap-3 text-xs">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="text-[10.5px] font-extrabold uppercase text-[#047857]">{{ $sw->categoria ?? 'Software Técnico' }}</span>
                                        <h4 class="text-sm font-black text-[#0C3B32] mt-0.5">{{ $sw->nombre }}</h4>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-lg bg-[#0D4A3E] text-white font-mono text-[10.5px] font-extrabold shrink-0">
                                        {{ $sw->version }}
                                    </span>
                                </div>
                                <p class="text-[11.5px] text-[#526E68] mt-1.5 line-clamp-2">{{ $sw->descripcion }}</p>
                            </div>

                            <div class="pt-2.5 border-t border-[#DCEAE5] space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-1 text-[11px]">
                                    <span class="font-bold text-[#0C3B32]">{{ $licTipo }}</span>
                                    <span class="font-mono font-bold text-[#0D4A3E]">{{ $labsAsig }}</span>
                                </div>
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button"
                                            onclick='window.EncargadoApp.openSoftwareModal({!! $swJson !!})'
                                            class="px-3 py-1 rounded-lg border border-[#DCEAE5] bg-white hover:bg-[#EFF7F4] text-[#0D4A3E] font-extrabold text-[11px] cursor-pointer transition">
                                        Editar
                                    </button>
                                    <button type="button"
                                            onclick="window.EncargadoApp.deleteSoftware({{ $sw->id }})"
                                            class="px-3 py-1 rounded-lg border border-[#FECDD3] bg-[#FFF1F2] hover:bg-[#BE123C] text-[#BE123C] hover:text-white font-extrabold text-[11px] cursor-pointer transition">
                                        Eliminar
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if(method_exists($softwareList, 'hasPages') && $softwareList->hasPages())
                    <div class="pt-2">
                        {{ $softwareList->links() }}
                    </div>
                @endif
            </div>

            {{-- Columna Derecha (4 cols): Bandeja de Solicitudes Operativas de Docentes/Alumnos --}}
            <div class="lg:col-span-4 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-black uppercase tracking-wider text-[#0D4A3E]">
                        Requerimientos de Docentes y Alumnos
                    </h3>
                    <span id="enc-badge-solicitudes" class="px-2.5 py-0.5 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] font-mono text-xs font-extrabold">
                        {{ $solicitudesPendientesCount ?? 0 }}
                    </span>
                </div>

                <div class="space-y-3 max-h-[480px] overflow-y-auto pr-1">
                    @forelse($solicitudesList as $sol)
                        <div id="enc-sol-card-{{ $sol->id }}" class="p-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] space-y-2.5 text-xs">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="font-mono text-[10.5px] font-extrabold text-[#0D4A3E]">#REQ-{{ sprintf('%04d', $sol->id) }} · {{ strtoupper($sol->tipo) }}</span>
                                    <p class="font-bold text-[#0C3B32] mt-1 leading-snug">{{ $sol->descripcion }}</p>
                                    <span class="text-[11px] text-[#526E68] block mt-1">
                                        Solicitante: <strong class="text-[#0C3B32]">{{ $sol->usuario?->name ?? 'Usuario' }}</strong>
                                    </span>
                                </div>
                                <span data-sol-badge="{{ $sol->id }}" class="px-2.5 py-0.5 rounded-lg border text-[10px] font-extrabold uppercase shrink-0 {{ $sol->estado === 'aprobado' ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : ($sol->estado === 'rechazado' ? 'border-[#FECDD3] bg-[#FFF1F2] text-[#BE123C]' : 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]') }}">
                                    {{ $sol->estado }}
                                </span>
                            </div>

                            @if($sol->estado === 'pendiente')
                                <div data-sol-actions="{{ $sol->id }}" class="flex items-center justify-end gap-2 pt-2 border-t border-[#DCEAE5]">
                                    <form class="js-ajax-sol-form" method="POST" action="{{ route('panel.solicitud-resolver') }}">
                                        @csrf
                                        <input type="hidden" name="proceso_id" value="{{ $sol->id }}">
                                        <input type="hidden" name="accion" value="aprobar">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg bg-[#0D4A3E] hover:bg-[#09352C] text-white font-extrabold text-[11px] cursor-pointer transition">
                                            Atender / Aprobar
                                        </button>
                                    </form>
                                    <form class="js-ajax-sol-form" method="POST" action="{{ route('panel.solicitud-resolver') }}">
                                        @csrf
                                        <input type="hidden" name="proceso_id" value="{{ $sol->id }}">
                                        <input type="hidden" name="accion" value="rechazar">
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-lg border border-[#FECDD3] bg-[#FFF1F2] hover:bg-[#BE123C] text-[#BE123C] hover:text-white font-extrabold text-[11px] cursor-pointer transition">
                                            Rechazar
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs text-[#526E68] py-4 text-center">No hay solicitudes pendientes.</p>
                    @endforelse
                </div>

                @if(method_exists($solicitudesList, 'hasPages') && $solicitudesList->hasPages())
                    <div class="pt-2">
                        {{ $solicitudesList->links() }}
                    </div>
                @endif
            </div>
        </div>

        {{-- CONTROL DE LICENCIAS E INSTALACIONES POR EQUIPO / LABORATORIO --}}
        <div class="pt-6 border-t border-[#DCEAE5] grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <div class="p-5 rounded-2xl border border-[#DCEAE5] bg-[#F8FBFA] space-y-4">
                <h3 class="text-sm font-black text-[#0C3B32]">Control de Licencias de Software</h3>
                <form method="POST" action="{{ route('panel.encargado.licencia.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    @csrf
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Software *</label>
                        <select name="software_id" required class="w-full h-9 px-2.5 rounded-xl border border-[#DCEAE5] bg-white font-bold text-[#0C3B32]">
                            @foreach($softwareList as $swOpt)
                                <option value="{{ $swOpt->id }}">{{ $swOpt->nombre }} ({{ $swOpt->version }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Tipo de Licencia *</label>
                        <input type="text" name="tipo" required value="Académica / Volumen" class="w-full h-9 px-3 rounded-xl border border-[#DCEAE5] bg-white font-semibold text-[#0C3B32]">
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Clave de Licencia *</label>
                        <input type="text" name="clave_licencia" required placeholder="SGLTI-LIC-2026" class="w-full h-9 px-3 rounded-xl border border-[#DCEAE5] bg-white font-mono font-bold text-[#0C3B32]">
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Cantidad *</label>
                        <input type="number" name="cantidad_licencias" required min="1" value="200" class="w-full h-9 px-3 rounded-xl border border-[#DCEAE5] bg-white font-mono font-bold text-[#0C3B32]">
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Inicio *</label>
                        <input type="date" name="fecha_inicio" required value="{{ now()->format('Y-m-d') }}" class="w-full h-9 px-3 rounded-xl border border-[#DCEAE5] bg-white font-mono">
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Vencimiento</label>
                        <input type="date" name="fecha_vencimiento" value="{{ now()->addYear()->format('Y-m-d') }}" class="w-full h-9 px-3 rounded-xl border border-[#DCEAE5] bg-white font-mono">
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Estado *</label>
                        <select name="estado" class="w-full h-9 px-2.5 rounded-xl border border-[#DCEAE5] bg-white font-bold text-[#0C3B32]">
                            <option value="activa">Activa</option>
                            <option value="por_vencer">Por vencer</option>
                            <option value="vencida">Vencida</option>
                            <option value="suspendida">Suspendida</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full h-9 px-4 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white font-extrabold cursor-pointer transition">Guardar Licencia</button>
                    </div>
                </form>

                <div class="space-y-2 pt-2 border-t border-[#DCEAE5]">
                    @forelse($licenciasLista ?? [] as $lic)
                        <div class="p-2.5 rounded-xl bg-white border border-[#DCEAE5] flex items-center justify-between gap-2 text-[11px]">
                            <div class="min-w-0">
                                <strong class="text-[#0C3B32] block truncate">{{ optional($lic->software)->nombre ?? 'Software' }}</strong>
                                <span class="font-mono text-[#526E68]">{{ $lic->clave_licencia }} · {{ $lic->cantidad_licencias }} lic.</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-md bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] font-extrabold uppercase text-[10px]">{{ $lic->estado }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-[#526E68] text-center py-2">Sin licencias registradas.</p>
                    @endforelse
                </div>
            </div>

            <div class="p-5 rounded-2xl border border-[#DCEAE5] bg-[#F8FBFA] space-y-4">
                <h3 class="text-sm font-black text-[#0C3B32]">Instalaciones de Software por Laboratorio</h3>
                <form method="POST" action="{{ route('panel.encargado.instalacion.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    @csrf
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Software *</label>
                        <select name="software_id" required class="w-full h-9 px-2.5 rounded-xl border border-[#DCEAE5] bg-white font-bold text-[#0C3B32]">
                            @foreach($softwareList as $swOpt)
                                <option value="{{ $swOpt->id }}">{{ $swOpt->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Laboratorio *</label>
                        <select name="laboratorio_id" required class="w-full h-9 px-2.5 rounded-xl border border-[#DCEAE5] bg-white font-bold text-[#0C3B32]">
                            @foreach($labsList as $lOpt)
                                <option value="{{ $lOpt['id'] }}">{{ $lOpt['codigo'] }} · {{ $lOpt['nombre_corto'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10.5px] font-extrabold uppercase text-[#526E68] mb-1">Estado *</label>
                        <select name="estado" class="w-full h-9 px-2.5 rounded-xl border border-[#DCEAE5] bg-white font-bold text-[#0C3B32]">
                            <option value="instalado">Instalado</option>
                            <option value="actualizado">Actualizado</option>
                            <option value="pendiente">Pendiente</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full h-9 px-4 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white font-extrabold cursor-pointer transition">Registrar Instalación</button>
                    </div>
                </form>

                <div class="space-y-2 pt-2 border-t border-[#DCEAE5] max-h-52 overflow-y-auto">
                    @forelse($instalacionesLista ?? [] as $inst)
                        <div class="p-2.5 rounded-xl bg-white border border-[#DCEAE5] flex items-center justify-between gap-2 text-[11px]">
                            <div class="min-w-0">
                                <strong class="text-[#0C3B32] block truncate">{{ optional($inst->software)->nombre ?? 'Software' }}</strong>
                                <span class="font-mono text-[#526E68]">{{ optional($inst->equipo)->codigo_inventario ?? 'Equipo' }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-md bg-[#F0F9FF] text-[#0284C7] border border-[#BAE6FD] font-extrabold uppercase text-[10px]">{{ $inst->estado }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-[#526E68] text-center py-2">Sin instalaciones individuales registradas aún.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
    @endif

    @if($seccion === 'reservas')
    {{-- ======================================================================= --}}
    {{-- MÓDULO 4: SUPERVISIÓN DE RESERVAS DEL DÍA Y LIBERACIÓN DE ESTACIONES    --}}
    {{-- ======================================================================= --}}
    <section id="mod-enc-reservas" class="rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-xs space-y-6">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-5 border-b border-[#DCEAE5]">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-md bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309] text-[10px] font-extrabold uppercase tracking-wider">
                        Monitoreo de Sesiones Activas
                    </span>
                </div>
                <h2 class="text-lg sm:text-xl font-black text-[#0C3B32]">
                    Supervisión de Reservas del Día (Docentes y Alumnos)
                </h2>
                <form method="GET" action="{{ route('panel.encargado.reservas') }}" class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                    <input type="text" name="q_res" value="{{ $qRes ?? '' }}" placeholder="Buscar reserva por materia o motivo..."
                           class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                    <select name="est_res" class="h-9 px-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] font-bold text-[#0C3B32]">
                        <option value="">Todos los estados</option>
                        <option value="confirmada" {{ ($estRes ?? '') === 'confirmada' ? 'selected' : '' }}>Confirmada</option>
                        <option value="aprobada" {{ ($estRes ?? '') === 'aprobada' ? 'selected' : '' }}>Aprobada</option>
                        <option value="pendiente" {{ ($estRes ?? '') === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                    </select>
                    <button type="submit" class="h-9 px-3.5 rounded-xl bg-[#0D4A3E] text-white font-extrabold cursor-pointer">Filtrar</button>
                </form>
                <p class="text-xs text-[#526E68] mt-0.5">
                    Supervisa las estaciones ocupadas y las reservas de sala programadas. Si un equipo presenta falla técnica durante una práctica, libéralo o márcalo en mantenimiento con un clic.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
            {{-- Columna Izquierda (7 cols): Estaciones Individuales Ocupadas con Liberación Anticipada --}}
            <div class="lg:col-span-7 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-black uppercase tracking-wider text-[#0D4A3E]">
                        Estaciones en Uso Actual (Prácticas de Alumnos)
                    </h3>
                    <span id="enc-occupied-count-badge" class="px-2.5 py-0.5 rounded-lg border border-[#FDE68A] bg-[#FFFBEB] text-[#B45309] font-mono text-xs font-extrabold">
                        {{ method_exists($estacionesOcupadasList, 'total') ? $estacionesOcupadasList->total() : $estacionesOcupadasList->count() }} en uso
                    </span>
                </div>

                <div id="enc-occupied-stations-list" class="space-y-3 max-h-[420px] overflow-y-auto pr-1">
                    @forelse($estacionesOcupadasList as $estOc)
                        @php
                            $labNumOc = $estOc->laboratorio_id ?? 1;
                            $pcNumOc = (int) preg_replace('/\D+/', '', $estOc->nombre ?? '1') ?: 1;
                            $estacionCodeOc = sprintf('LAB%d-PC%02d', $labNumOc, $pcNumOc);
                            $labTagOc = sprintf('L-%02d', $labNumOc);
                            $resAct = isset($estOc->reservasActivas) ? $estOc->reservasActivas?->first() : null;
                            $usrOc = $resAct?->usuario?->name ?? ($estOc->ubicacion ?: 'Sesión Académica Activa');
                        @endphp
                        <div id="enc-oc-row-{{ $estacionCodeOc }}"
                             data-occupied-row="{{ $estacionCodeOc }}"
                             class="p-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-[#0D4A3E] text-white font-mono text-[11px] font-extrabold">{{ $labTagOc }} · {{ $estOc->nombre }}</span>
                                    <span class="font-extrabold text-[#0C3B32]">{{ $estOc->laboratorio?->nombre ?? 'Laboratorio TI' }}</span>
                                </div>
                                <span class="text-[11px] text-[#526E68] block mt-1">
                                    Detalle de sesión: <strong class="text-[#0C3B32]">{{ $usrOc }}</strong>
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                {{-- Botón de Liberación Anticipada en 1 Clic (POST /estaciones/{id}/liberar) --}}
                                <button type="button"
                                        onclick="window.liberarPcAnticipada('{{ $estacionCodeOc }}', this)"
                                        class="px-3.5 py-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] hover:bg-[#047857] text-[#047857] hover:text-white font-extrabold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition shadow-2xs">
                                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                    <span>Liberar PC</span>
                                </button>

                                {{-- Liberar por Falla Técnica (Pasa a Mantenimiento y registra Incidencia) --}}
                                <form class="js-ajax-liberar-estacion" method="POST" action="{{ route('panel.encargado.liberar-reserva') }}">
                                    @csrf
                                    <input type="hidden" name="estacion_id" value="{{ $estacionCodeOc }}">
                                    <input type="hidden" name="motivo" value="falla_tecnica">
                                    <input type="hidden" name="nota" value="Estación liberada por falla técnica durante práctica">
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-xl border border-[#FECDD3] bg-[#FFF1F2] hover:bg-[#BE123C] text-[#BE123C] hover:text-white font-extrabold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition">
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                        <span>Falla Técnica</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#526E68] py-4 text-center">No hay estaciones individuales ocupadas en este momento.</p>
                    @endforelse
                </div>

                @if(method_exists($estacionesOcupadasList, 'hasPages') && $estacionesOcupadasList->hasPages())
                    <div class="pt-2">
                        {{ $estacionesOcupadasList->links() }}
                    </div>
                @endif
            </div>

            {{-- Columna Derecha (5 cols): Reservas de Sala Completas (Docentes) --}}
            <div class="lg:col-span-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-black uppercase tracking-wider text-[#0D4A3E]">
                        Reservas Eventuales de Sala (Docentes)
                    </h3>
                    <span class="px-2.5 py-0.5 rounded-lg border border-[#BAE6FD] bg-[#F0F9FF] text-[#0284C7] font-mono text-xs font-extrabold">
                        {{ method_exists($reservasSalasList, 'total') ? $reservasSalasList->total() : $reservasSalasList->count() }} activas
                    </span>
                </div>

                <div class="space-y-3 max-h-[420px] overflow-y-auto pr-1">
                    @forelse($reservasSalasList as $resSala)
                        <div id="enc-res-sala-{{ $resSala->id }}" class="p-4 rounded-xl border border-[#BAE6FD] bg-[#F0F9FF]/70 space-y-2.5 text-xs">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="px-2.5 py-0.5 rounded-lg bg-[#0D4A3E] text-white font-mono text-[10.5px] font-extrabold">
                                        {{ sprintf('L-%02d', $resSala->laboratorio_id ?? 1) }} · {{ ($resSala->inicio ?? $resSala->fecha) ? \Carbon\Carbon::parse($resSala->inicio ?? $resSala->fecha)->format('d/m/Y') : now()->format('d/m/Y') }}
                                    </span>
                                    <p class="font-extrabold text-[#0C3B32] mt-1.5">{{ $resSala->motivo ?? 'Práctica Académica' }}</p>
                                    <span class="text-[11px] text-[#526E68] block mt-0.5">
                                        Docente: <strong class="text-[#0C3B32]">{{ $resSala->usuario?->name ?? 'Docente' }}</strong>
                                    </span>
                                </div>
                                <span class="font-mono text-[11px] font-extrabold text-[#0284C7]">
                                    {{ $resSala->inicio ? \Carbon\Carbon::parse($resSala->inicio)->format('H:i') : substr((string)$resSala->hora_inicio, 0, 5) }} - {{ $resSala->fin ? \Carbon\Carbon::parse($resSala->fin)->format('H:i') : substr((string)$resSala->hora_fin, 0, 5) }}
                                </span>
                            </div>

                            <div class="flex justify-end pt-2 border-t border-[#BAE6FD]">
                                <form class="js-ajax-liberar-estacion" method="POST" action="{{ route('panel.encargado.liberar-reserva') }}">
                                    @csrf
                                    <input type="hidden" name="reserva_id" value="{{ $resSala->id }}">
                                    <input type="hidden" name="motivo" value="liberacion">
                                    <button type="submit"
                                            class="px-3 py-1 rounded-lg border border-[#FECDD3] bg-white hover:bg-[#BE123C] text-[#BE123C] hover:text-white font-extrabold text-[11px] cursor-pointer transition">
                                        Finalizar / Liberar Sala
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#526E68] py-4 text-center">No hay reservas eventuales de sala registradas para hoy.</p>
                    @endforelse
                </div>

                @if(method_exists($reservasSalasList, 'hasPages') && $reservasSalasList->hasPages())
                    <div class="pt-2">
                        {{ $reservasSalasList->links() }}
                    </div>
                @endif
            </div>
        </div>
    </section>
    @endif
</div>

{{-- ======================================================================= --}}
{{-- MODAL 1: REGISTRAR NUEVA INCIDENCIA / MANTENIMIENTO DIRECTO             --}}
{{-- ======================================================================= --}}
<div id="modal-enc-incidencia" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#0C3B32]/60 backdrop-blur-xs">
    <div class="w-full max-w-lg rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-2xl space-y-5">
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#DCEAE5]">
            <div>
                <span class="px-2.5 py-0.5 rounded-lg bg-[#FFF1F2] border border-[#FECDD3] text-[#BE123C] text-[10.5px] font-extrabold uppercase tracking-wider">
                    Centro de Incidencias y Mantenimiento
                </span>
                <h3 class="text-lg font-black text-[#0C3B32] mt-1.5">
                    Registrar Falla o Mantenimiento de Estación
                </h3>
            </div>
            <button type="button" onclick="window.EncargadoApp.closeIncidenciaModal()"
                    class="w-8 h-8 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#526E68] flex items-center justify-center cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>

        <form id="form-enc-new-incidencia" method="POST" action="{{ route('panel.encargado.incidencia-estado') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Laboratorio *</label>
                    <select name="laboratorio_id" required
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                        @foreach($labsList as $l)
                            <option value="{{ $l['id'] }}">{{ $l['codigo'] }} · {{ $l['nombre_corto'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Estación (ej. LAB1-PC07) *</label>
                    <input type="text" name="estacion_id" required value="LAB1-PC07"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-extrabold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Estado del Reporte *</label>
                    <select name="estado" required
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                        <option value="abierta">Pendiente (PC No disponible)</option>
                        <option value="en_revision">En Revisión (PC No disponible)</option>
                        <option value="resuelta">Resuelto (PC Disponible)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Prioridad *</label>
                    <select name="prioridad"
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                        <option value="alta">Alta</option>
                        <option value="critica">Crítica</option>
                        <option value="media">Media</option>
                        <option value="baja">Baja</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Título de la Falla / Intervención *</label>
                <input type="text" name="titulo" required placeholder="Ej. Falla en tarjeta de red o reemplazo de SSD NVMe"
                       class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
            </div>

            <div>
                <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Diagnóstico y Nota para Historial de Mantenimiento *</label>
                <textarea name="nota_mantenimiento" rows="3" required
                          placeholder="Describe la acción correctiva o preventiva realizada..."
                          class="w-full p-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#DCEAE5]">
                <button type="button" onclick="window.EncargadoApp.closeIncidenciaModal()"
                        class="px-4 py-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#526E68] cursor-pointer">
                    Cancelar
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-black cursor-pointer transition">
                    Guardar y Actualizar Estación
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL 2: CRUD DE SOFTWARE Y LICENCIAS                                   --}}
{{-- ======================================================================= --}}
<div id="modal-enc-software" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#0C3B32]/60 backdrop-blur-xs">
    <div class="w-full max-w-lg rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-2xl space-y-5">
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#DCEAE5]">
            <div>
                <span class="px-2.5 py-0.5 rounded-lg bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7] text-[10.5px] font-extrabold uppercase tracking-wider">
                    Inventario de Software
                </span>
                <h3 id="mes-title" class="text-lg font-black text-[#0C3B32] mt-1.5">
                    Registrar Software y Licencia
                </h3>
            </div>
            <button type="button" onclick="window.EncargadoApp.closeSoftwareModal()"
                    class="w-8 h-8 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#526E68] flex items-center justify-center cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>

        <form id="form-enc-software" method="POST" action="{{ route('panel.encargado.software.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="software_id" id="mes-id" value="">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Nombre del Software *</label>
                    <input type="text" name="nombre" id="mes-nombre" required placeholder="Ej. MATLAB R2026a Campus"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Versión *</label>
                    <input type="text" name="version" id="mes-version" required placeholder="Ej. 2026.1"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Fabricante *</label>
                    <input type="text" name="fabricante" id="mes-fabricante" required placeholder="Ej. MathWorks / Cisco / Autodesk"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Categoría *</label>
                    <input type="text" name="categoria" id="mes-categoria" required value="Desarrollo e Ingeniería"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Tipo de Licencia *</label>
                    <input type="text" name="licencia_tipo" id="mes-licencia" required value="Licencia Académica Campus (200 Seats)"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Laboratorios Asignados *</label>
                    <input type="text" name="laboratorios_asignados" id="mes-labs" required value="L-01, L-02, L-04"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Descripción Técnica</label>
                <textarea name="descripcion" id="mes-descripcion" rows="2"
                          placeholder="Herramientas y módulos incluidos en la imagen..."
                          class="w-full p-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#DCEAE5]">
                <button type="button" onclick="window.EncargadoApp.closeSoftwareModal()"
                        class="px-4 py-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#526E68] cursor-pointer">
                    Cancelar
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-black cursor-pointer transition">
                    Guardar en Catálogo
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL 3: ESPECIFICACIONES DE HARDWARE Y CAÑÓN POR LABORATORIO           --}}
{{-- ======================================================================= --}}
<div id="modal-enc-hardware" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#0C3B32]/60 backdrop-blur-xs">
    <div class="w-full max-w-lg rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-2xl space-y-5">
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#DCEAE5]">
            <div>
                <span class="px-2.5 py-0.5 rounded-lg bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] text-[10.5px] font-extrabold uppercase tracking-wider">
                    Ficha Técnica de Laboratorio
                </span>
                <h3 class="text-lg font-black text-[#0C3B32] mt-1.5">
                    Actualizar Hardware, Software Base y Cañón
                </h3>
            </div>
            <button type="button" onclick="window.EncargadoApp.closeHardwareModal()"
                    class="w-8 h-8 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#526E68] flex items-center justify-center cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>

        <form id="form-enc-hardware" method="POST" action="{{ route('panel.encargado.hardware-lab') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Seleccionar Laboratorio *</label>
                    <select name="laboratorio_id" id="meh-lab-id" required
                            onchange="window.EncargadoApp.populateHardwareModal(this.value)"
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                        @foreach($labsList as $l)
                            <option value="{{ $l['id'] }}">{{ $l['codigo'] }} · {{ $l['nombre_corto'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Cañón Proyector 4K *</label>
                    <select name="canon_activo" id="meh-canon"
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                        <option value="1">Cañón Activo (Operativo)</option>
                        <option value="0">Sin Cañón / En Mantenimiento</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Procesador (CPU) *</label>
                    <input type="text" name="cpu" id="meh-cpu" required
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Memoria RAM *</label>
                    <input type="text" name="ram" id="meh-ram" required
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Almacenamiento *</label>
                    <input type="text" name="almacenamiento" id="meh-almacenamiento" required
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Monitor / Red *</label>
                    <input type="text" name="monitor" id="meh-monitor" required
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Software Instalado en el Laboratorio (separado por comas) *</label>
                <input type="text" name="software_instalado" id="meh-software" required
                       class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-[#DCEAE5]">
                <button type="button" onclick="window.EncargadoApp.closeHardwareModal()"
                        class="px-4 py-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#526E68] cursor-pointer">
                    Cancelar
                </button>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-black cursor-pointer transition">
                    Guardar Especificaciones
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.switchEncLabTab = function (containerId, targetPanel, btn) {
    const container = document.getElementById(containerId);
    if (!container) return;
    container.querySelectorAll('[data-tab-panel]').forEach(p => {
        const isMatch = p.getAttribute('data-tab-panel') === targetPanel;
        p.classList.toggle('hidden', !isMatch);
        if (isMatch) {
            const lazyHolder = p.querySelector('[data-lazy-pc-grid]');
            if (lazyHolder && window.LabTIPC && typeof window.LabTIPC.renderGridInto === 'function') {
                window.LabTIPC.renderGridInto(lazyHolder, lazyHolder.getAttribute('data-lazy-pc-grid'));
            }
        }
    });
    const parent = btn.parentElement;
    if (parent) {
        parent.querySelectorAll('button').forEach(b => {
            b.className = 'px-3.5 py-2 rounded-xl border text-xs font-bold flex items-center gap-1.5 shrink-0 cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:text-[#0C3B32]';
        });
        btn.className = 'px-3.5 py-2 rounded-xl border text-xs font-bold flex items-center gap-1.5 shrink-0 cursor-pointer transition bg-[#0D4A3E] text-white border-[#0D4A3E]';
    }
};

window.EncargadoApp = (function () {
    const LABS = @json($labsResumen ?? \App\Support\CatalogoLaboratorios::resumenSalasLigero());

    function esc(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function updateKpis(totales) {
        if (!totales) return;
        const d = document.getElementById('enc-kpi-disp');
        const o = document.getElementById('enc-kpi-ocup');
        const m = document.getElementById('enc-kpi-mant');
        if (d) d.textContent = totales.disponible;
        if (o) o.textContent = totales.ocupado;
        if (m) m.textContent = totales.mantenimiento;
    }

    function filterIncidencias(filter, btn) {
        document.querySelectorAll('.js-enc-inc-card').forEach(card => {
            const st = card.getAttribute('data-inc-estado');
            card.classList.toggle('hidden', filter !== 'all' && st !== filter);
        });
        if (btn && btn.parentElement) {
            btn.parentElement.querySelectorAll('button').forEach(b => {
                b.className = 'px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]';
            });
            btn.className = 'px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#0D4A3E] text-white border-[#0D4A3E]';
        }
    }

    function openIncidenciaModal() {
        const m = document.getElementById('modal-enc-incidencia');
        if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
    }

    function closeIncidenciaModal() {
        const m = document.getElementById('modal-enc-incidencia');
        if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
    }

    function openSoftwareModal(sw = null) {
        document.getElementById('mes-id').value = sw ? sw.id : '';
        document.getElementById('mes-nombre').value = sw ? sw.nombre : '';
        document.getElementById('mes-version').value = sw ? sw.version : '';
        document.getElementById('mes-fabricante').value = sw ? sw.fabricante : '';
        document.getElementById('mes-categoria').value = sw ? (sw.categoria || 'Desarrollo e Ingeniería') : 'Desarrollo e Ingeniería';
        document.getElementById('mes-licencia').value = sw ? (sw.licencia_tipo || 'Licencia Académica Campus') : 'Licencia Académica Campus (200 Seats)';
        document.getElementById('mes-labs').value = sw ? (sw.laboratorios_asignados || 'L-01, L-02') : 'L-01, L-02, L-03';
        document.getElementById('mes-descripcion').value = sw ? (sw.descripcion || '') : '';
        document.getElementById('mes-title').textContent = sw ? `Editar Software · ${sw.nombre}` : 'Registrar Nuevo Software y Licencia';

        const m = document.getElementById('modal-enc-software');
        if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
    }

    function closeSoftwareModal() {
        const m = document.getElementById('modal-enc-software');
        if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
    }

    async function deleteSoftware(id) {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
            const res = await fetch(`/panel/encargado/software/${id}/eliminar`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (res.ok && data.success) {
                const card = document.getElementById(`enc-sw-card-${id}`);
                if (card) card.remove();
            }
        } catch (err) {
        }
    }

    function populateHardwareModal(labId) {
        const lab = LABS.find(l => Number(l.id) === Number(labId)) || LABS[0];
        if (!lab) return;
        const hw = lab.hw_detallado || lab.hardware || {};
        const swList = Array.isArray(lab.software_lista) ? lab.software_lista : (Array.isArray(lab.software) ? lab.software : []);
        document.getElementById('meh-lab-id').value = lab.id;
        document.getElementById('meh-canon').value = lab.canon ? '1' : '0';
        document.getElementById('meh-cpu').value = hw.cpu || 'Intel Core i7-13700 (16C/24T)';
        document.getElementById('meh-ram').value = hw.ram || '32 GB DDR5 5600MHz';
        document.getElementById('meh-almacenamiento').value = hw.almacenamiento || '1 TB NVMe PCIe 4.0';
        document.getElementById('meh-monitor').value = hw.monitor || '27" IPS QHD 100Hz';
        document.getElementById('meh-software').value = swList.join(', ');
    }

    function openHardwareModal(labId = 1) {
        populateHardwareModal(labId);
        const m = document.getElementById('modal-enc-hardware');
        if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
    }

    function closeHardwareModal() {
        const m = document.getElementById('modal-enc-hardware');
        if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
    }

    function initEncargadoView() {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const lockSubmit = (formEl, fn, lbl = 'Procesando...') => {
            if (window.LabTIUI && window.LabTIUI.withSubmitLock) {
                return window.LabTIUI.withSubmitLock(formEl, fn, lbl);
            }
            return fn();
        };

        // 1. AJAX: Cambiar estado de Incidencia + Actualizar PC + Agregar Historial de Mantenimiento
        document.querySelectorAll('.js-ajax-inc-estado, #form-enc-new-incidencia').forEach(f => {
            if (f.dataset.ajaxBound === '1') return;
            f.dataset.ajaxBound = '1';
            f.addEventListener('submit', function (e) {
                e.preventDefault();
                lockSubmit(f, async () => {
                    const fd = new FormData(f);
                    try {
                        const res = await fetch(f.action, {
                            method: 'POST',
                            body: fd,
                            headers: {
                                'X-CSRF-TOKEN': token || fd.get('_token') || '',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            if (window.LabTIPC && data.estacion_id) {
                                window.LabTIPC.actualizarVisualPc(data.estacion_id, data.estado_pc);
                            }
                            updateKpis(data.totales);

                            const card = document.getElementById(`enc-inc-card-${data.incidencia_id}`);
                            const badge = document.getElementById(`enc-inc-badge-${data.incidencia_id}`);
                            if (card && badge) {
                                card.setAttribute('data-inc-estado', data.estado_incidencia);
                                if (data.estado_incidencia === 'resuelta') {
                                    card.className = 'js-enc-inc-card p-5 rounded-2xl border space-y-3.5 text-xs transition border-[#A7F3D0] bg-[#ECFDF5]/60';
                                    badge.className = 'px-3 py-1 rounded-xl border text-[10.5px] font-extrabold uppercase shrink-0 border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]';
                                    badge.textContent = 'Resuelto (PC Disponible)';
                                } else if (data.estado_incidencia === 'en_revision') {
                                    card.className = 'js-enc-inc-card p-5 rounded-2xl border space-y-3.5 text-xs transition border-[#FDE68A] bg-[#FFFBEB]';
                                    badge.className = 'px-3 py-1 rounded-xl border text-[10.5px] font-extrabold uppercase shrink-0 border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]';
                                    badge.textContent = 'En Revisión (PC No disp.)';
                                } else {
                                    card.className = 'js-enc-inc-card p-5 rounded-2xl border space-y-3.5 text-xs transition border-[#FECDD3] bg-[#FFF1F2]';
                                    badge.className = 'px-3 py-1 rounded-xl border text-[10.5px] font-extrabold uppercase shrink-0 border-[#FECDD3] bg-white text-[#BE123C]';
                                    badge.textContent = 'Pendiente (PC No disp.)';
                                }
                            }

                            if (data.mantenimiento) {
                                const mList = document.getElementById('enc-mantenimientos-list');
                                if (mList) {
                                    const mRow = document.createElement('div');
                                    mRow.className = 'p-4 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5]/60 space-y-2 text-xs bm-reveal';
                                    mRow.innerHTML = `
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-mono font-extrabold text-[#0D4A3E]">${esc(data.estacion_id)} · ${esc(String(data.mantenimiento.tipo).toUpperCase())}</span>
                                            <span class="px-2.5 py-0.5 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] text-[10px] font-extrabold uppercase">${esc(data.mantenimiento.estado)}</span>
                                        </div>
                                        <p class="font-bold text-[#0C3B32] leading-snug">${esc(data.mantenimiento.descripcion)}</p>
                                        <div class="flex items-center justify-between text-[11px] text-[#526E68] pt-1 border-t border-[#DCEAE5]">
                                            <span>Técnico: <strong class="text-[#0C3B32]">${esc(data.mantenimiento.tecnico)}</strong></span>
                                            <span class="font-mono">${esc(data.mantenimiento.fecha)}</span>
                                        </div>
                                    `;
                                    mList.prepend(mRow);
                                }
                            }

                            closeIncidenciaModal();
                        }
                    } catch (err) {
                    }
                }, 'Guardando...');
            });
        });

        // 2. AJAX: Toggle Cañón Activo en 1 Clic
        document.querySelectorAll('.js-ajax-canon-toggle').forEach(f => {
            if (f.dataset.ajaxBound === '1') return;
            f.dataset.ajaxBound = '1';
            f.addEventListener('submit', function (e) {
                e.preventDefault();
                lockSubmit(f, async () => {
                    const fd = new FormData(f);
                    const labId = fd.get('laboratorio_id');
                    try {
                        const res = await fetch(f.action, {
                            method: 'POST',
                            body: fd,
                            headers: {
                                'X-CSRF-TOKEN': token || fd.get('_token') || '',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            const isCanonOn = Boolean(data.canon_activo);
                            const badge = document.getElementById(`enc-canon-badge-${labId}`);
                            if (badge) {
                                badge.textContent = isCanonOn ? 'Cañón Activo' : 'Sin Cañón';
                                badge.className = 'px-2.5 py-0.5 rounded-lg border text-[10px] font-extrabold ' +
                                    (isCanonOn ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]');
                            }
                            f.querySelector('input[name="canon_activo"]').value = isCanonOn ? '0' : '1';
                            f.querySelector('input[name="canon_estado"]').value = isCanonOn ? 'mantenimiento' : 'operativo';
                            const btn = f.querySelector('button[type="submit"]');
                            if (btn) {
                                btn.textContent = isCanonOn ? 'Apagar Cañón' : 'Activar Cañón';
                            }
                        }
                    } catch (err) {
                    }
                }, 'Aplicando...');
            });
        });

        // 3. AJAX: Cambio Rápido de Estado de PC
        const quickPcForm = document.getElementById('form-enc-quick-pc');
        if (quickPcForm && quickPcForm.dataset.ajaxBound !== '1') {
            quickPcForm.dataset.ajaxBound = '1';
            quickPcForm.addEventListener('submit', function (e) {
                e.preventDefault();
                lockSubmit(quickPcForm, async () => {
                    const fd = new FormData(quickPcForm);
                    try {
                        const res = await fetch(quickPcForm.action, {
                            method: 'POST',
                            body: fd,
                            headers: {
                                'X-CSRF-TOKEN': token || fd.get('_token') || '',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            if (window.LabTIPC && data.estacion_id) {
                                window.LabTIPC.actualizarVisualPc(data.estacion_id, data.estado);
                            }
                            updateKpis(data.totales);
                        }
                    } catch (err) {
                    }
                }, 'Aplicando...');
            });
        }

        // 4. AJAX: Guardar Software / Licencia
        const swForm = document.getElementById('form-enc-software');
        if (swForm && swForm.dataset.ajaxBound !== '1') {
            swForm.dataset.ajaxBound = '1';
            swForm.addEventListener('submit', function (e) {
                e.preventDefault();
                lockSubmit(swForm, async () => {
                    const fd = new FormData(swForm);
                    try {
                        const res = await fetch(swForm.action, {
                            method: 'POST',
                            body: fd,
                            headers: {
                                'X-CSRF-TOKEN': token || fd.get('_token') || '',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success && data.software) {
                            const sw = data.software;
                            const existing = document.getElementById(`enc-sw-card-${sw.id}`);
                            const cardHtml = `
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <span class="text-[10.5px] font-extrabold uppercase text-[#047857]">${esc(sw.categoria)}</span>
                                            <h4 class="text-sm font-black text-[#0C3B32] mt-0.5">${esc(sw.nombre)}</h4>
                                        </div>
                                        <span class="px-2.5 py-0.5 rounded-lg bg-[#0D4A3E] text-white font-mono text-[10.5px] font-extrabold shrink-0">${esc(sw.version)}</span>
                                    </div>
                                    <p class="text-[11.5px] text-[#526E68] mt-1.5 line-clamp-2">${esc(sw.descripcion || '')}</p>
                                </div>
                                <div class="pt-2.5 border-t border-[#DCEAE5] space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-1 text-[11px]">
                                        <span class="font-bold text-[#0C3B32]">${esc(sw.licencia_tipo)}</span>
                                        <span class="font-mono font-bold text-[#0D4A3E]">${esc(sw.laboratorios_asignados)}</span>
                                    </div>
                                </div>
                            `;
                            if (existing) {
                                existing.innerHTML = cardHtml;
                            } else {
                                const grid = document.getElementById('enc-software-grid');
                                if (grid) {
                                    const div = document.createElement('div');
                                    div.id = `enc-sw-card-${sw.id}`;
                                    div.className = 'p-4 rounded-2xl border border-[#A7F3D0] bg-[#ECFDF5]/60 flex flex-col justify-between gap-3 text-xs bm-reveal';
                                    div.innerHTML = cardHtml;
                                    grid.prepend(div);
                                }
                            }
                            closeSoftwareModal();
                        }
                    } catch (err) {
                    }
                }, 'Guardando...');
            });
        }

        // 5. AJAX: Guardar Hardware de Laboratorio
        const hwForm = document.getElementById('form-enc-hardware');
        if (hwForm && hwForm.dataset.ajaxBound !== '1') {
            hwForm.dataset.ajaxBound = '1';
            hwForm.addEventListener('submit', function (e) {
                e.preventDefault();
                lockSubmit(hwForm, async () => {
                    const fd = new FormData(hwForm);
                    try {
                        const res = await fetch(hwForm.action, {
                            method: 'POST',
                            body: fd,
                            headers: {
                                'X-CSRF-TOKEN': token || fd.get('_token') || '',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            const lab = LABS.find(l => Number(l.id) === Number(data.laboratorio_id));
                            if (lab) {
                                lab.hardware = data.hardware;
                                lab.software = data.software;
                                lab.canon = Boolean(data.canon_activo);
                            }
                            const badge = document.getElementById(`enc-canon-badge-${data.laboratorio_id}`);
                            if (badge) {
                                badge.textContent = data.canon_activo ? 'Cañón Activo' : 'Sin Cañón';
                                badge.className = 'px-2.5 py-0.5 rounded-lg border text-[10px] font-extrabold ' +
                                    (data.canon_activo ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]');
                            }
                            closeHardwareModal();
                        }
                    } catch (err) {
                    }
                }, 'Guardando...');
            });
        }

        // 6. AJAX: Liberar Estación / Reserva del Día
        document.querySelectorAll('.js-ajax-liberar-estacion').forEach(f => {
            if (f.dataset.ajaxBound === '1') return;
            f.dataset.ajaxBound = '1';
            f.addEventListener('submit', function (e) {
                e.preventDefault();
                lockSubmit(f, async () => {
                    const fd = new FormData(f);
                    try {
                        const res = await fetch(f.action, {
                            method: 'POST',
                            body: fd,
                            headers: {
                                'X-CSRF-TOKEN': token || fd.get('_token') || '',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            if (data.estacion_id) {
                                const row = document.getElementById(`enc-oc-row-${data.estacion_id}`);
                                if (row) row.remove();
                                if (window.LabTIPC) {
                                    window.LabTIPC.actualizarVisualPc(data.estacion_id, data.nuevo_estado_pc);
                                }
                            }
                            if (data.reserva_id) {
                                const sRow = document.getElementById(`enc-res-sala-${data.reserva_id}`);
                                if (sRow) sRow.remove();
                            }
                            updateKpis(data.totales);
                        }
                    } catch (err) {
                    }
                }, 'Liberando...');
            });
        });

        // 7. AJAX: Resolver Solicitudes Operativas (Notificar únicamente al aprobar/confirmar)
        document.querySelectorAll('.js-ajax-sol-form').forEach(f => {
            if (f.dataset.ajaxBound === '1') return;
            f.dataset.ajaxBound = '1';
            f.addEventListener('submit', function (e) {
                e.preventDefault();
                lockSubmit(f, async () => {
                    const fd = new FormData(f);
                    const procId = fd.get('proceso_id');
                    try {
                        const res = await fetch(f.action, {
                            method: 'POST',
                            body: fd,
                            headers: {
                                'X-CSRF-TOKEN': token || fd.get('_token') || '',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            const badge = document.querySelector(`[data-sol-badge="${procId}"]`);
                            const actions = document.querySelector(`[data-sol-actions="${procId}"]`);
                            if (badge) {
                                badge.textContent = data.estado;
                                badge.className = 'px-2.5 py-0.5 rounded-lg border text-[10px] font-extrabold uppercase shrink-0 ' +
                                    (data.estado === 'aprobado' ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : 'border-[#FECDD3] bg-[#FFF1F2] text-[#BE123C]');
                            }
                            if (actions) actions.remove();
                            if (window.LabTIUI && data.estado === 'aprobado') {
                                window.LabTIUI.toast(data.message || 'Solicitud aprobada correctamente.', 'ok');
                            }
                        }
                    } catch (err) {
                    }
                }, 'Procesando...');
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initEncargadoView, { once: true });
    } else {
        initEncargadoView();
    }

    return {
        filterIncidencias,
        openIncidenciaModal,
        closeIncidenciaModal,
        openSoftwareModal,
        closeSoftwareModal,
        deleteSoftware,
        openHardwareModal,
        closeHardwareModal,
        populateHardwareModal
    };
})();
</script>
@endpush
