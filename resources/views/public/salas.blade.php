@extends('layouts.public')
@section('title', 'Laboratorios de Cómputo · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')

@php
    $totalPcs      = array_sum(array_column($laboratorios, 'total'));
    $totalLibres   = array_sum(array_column($laboratorios, 'libres'));
    $totalOcup     = array_sum(array_column($laboratorios, 'ocupadas'));
    $totalMant     = array_sum(array_column($laboratorios, 'mantenimiento'));
    $totalConCanon = count(array_filter($laboratorios, fn($l) => !empty($l['canon'])));
@endphp

{{-- ── ENCABEZADO HERO CON ILUSTRACIÓN VECTORIAL SVG Y KPIS CON ÍCONOS PASTEL ── --}}
<div class="gl-hero-banner relative overflow-hidden rounded-2xl mb-5 p-6 sm:p-7">
    {{-- Ilustración SVG decorativa sutil en la esquina derecha (nodos de red y silueta de servidores) --}}
    <svg class="pointer-events-none select-none absolute -right-4 -top-6 w-80 h-60 opacity-20 text-[#A7F3D0]" viewBox="0 0 320 220" fill="none" aria-hidden="true">
        <defs>
            <pattern id="hero-grid-salas" width="24" height="24" patternUnits="userSpaceOnUse">
                <path d="M 24 0 L 0 0 0 24" fill="none" stroke="#A7F3D0" stroke-width="0.6" stroke-opacity="0.4"/>
            </pattern>
        </defs>
        <rect width="320" height="220" fill="url(#hero-grid-salas)"/>
        <rect x="150" y="34" width="130" height="82" rx="12" stroke="#10B981" stroke-width="2.2" fill="#0D4A3E" fill-opacity="0.35"/>
        <line x1="194" y1="116" x2="236" y2="116" stroke="#A7F3D0" stroke-width="3" stroke-linecap="round"/>
        <line x1="215" y1="116" x2="215" y2="136" stroke="#A7F3D0" stroke-width="2.5"/>
        <rect x="180" y="136" width="70" height="8" rx="4" fill="#10B981" fill-opacity="0.6"/>
        <circle cx="88" cy="56" r="7" fill="#10B981"/>
        <circle cx="52" cy="118" r="5" fill="#A7F3D0"/>
        <circle cx="116" cy="158" r="6" fill="#10B981"/>
        <circle cx="282" cy="176" r="8" fill="#A7F3D0"/>
        <path d="M88 56 L150 68 M52 118 L88 56 M52 118 L116 158 M116 158 L180 140 M250 136 L282 176" stroke="#A7F3D0" stroke-width="1.5" stroke-dasharray="4 4"/>
    </svg>

    <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-6">
        <div class="max-w-2xl">
            <div class="flex flex-wrap items-center gap-2.5 mb-2.5">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider border border-white/25 bg-white/15 text-[#A7F3D0] backdrop-blur-xs">
                    <span class="w-2 h-2 rounded-full bg-[#34D399] animate-pulse"></span>
                    Monitoreo en Tiempo Real
                </span>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#A7F3D0]/90">
                    {{ config('app.institution_full', 'Gestión de Laboratorios · Ingeniería en Sistemas') }}
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                Disponibilidad de Laboratorios
            </h1>
        </div>

        {{-- 5 KPIs generales con contenedores SVG pastel w-11 h-11 --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 shrink-0">
            <div class="gl-hero-kpi px-4 py-3 rounded-xl flex items-center gap-3 min-w-[126px]">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-[#EFF7F4] text-[#0D4A3E] shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                </span>
                <div>
                    <p class="text-xl font-black leading-none font-mono text-white">{{ count($laboratorios) }}</p>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider mt-1 text-[#D1FAE5]">Salas</p>
                </div>
            </div>
            <div class="gl-hero-kpi px-4 py-3 rounded-xl flex items-center gap-3 min-w-[126px]">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-[#ECFDF5] text-[#047857] shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </span>
                <div>
                    <p class="text-xl font-black leading-none font-mono text-[#6EE7B7]" data-total-count="disponible">{{ $totalLibres }}</p>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider mt-1 text-[#A7F3D0]">Disponibles</p>
                </div>
            </div>
            <div class="gl-hero-kpi px-4 py-3 rounded-xl flex items-center gap-3 min-w-[126px]">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-[#FFFBEB] text-[#B45309] shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg>
                </span>
                <div>
                    <p class="text-xl font-black leading-none font-mono text-[#FDE68A]" data-total-count="ocupado">{{ $totalOcup }}</p>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider mt-1 text-[#FDE68A]/90">Ocupadas</p>
                </div>
            </div>
            <div class="gl-hero-kpi px-4 py-3 rounded-xl flex items-center gap-3 min-w-[126px]">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-[#FFF1F2] text-[#BE123C] shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
                </span>
                <div>
                    <p class="text-xl font-black leading-none font-mono text-[#FDA4AF]" data-total-count="mantenimiento">{{ $totalMant }}</p>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider mt-1 text-[#FDA4AF]/90">No disp.</p>
                </div>
            </div>
            <div class="col-span-2 sm:col-span-1 gl-hero-kpi px-4 py-3 rounded-xl flex items-center gap-3 min-w-[136px]">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-[#F0F9FF] text-[#0284C7] shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><path d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                </span>
                <div>
                    <p class="text-xl font-black leading-none font-mono text-[#7DD3FC]">{{ $totalConCanon }}/{{ count($laboratorios) }}</p>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider mt-1 text-[#BAE6FD]">Cañón Activo</p>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── BARRA DE FILTROS, BUSCADOR EN TIEMPO REAL Y SIMBOLOGÍA DE ESTADOS ───────── --}}
<div class="sticky top-[64px] z-20 border border-[#DCEAE5] bg-white/95 backdrop-blur-md mb-6 py-3.5 px-4 sm:px-5 rounded-2xl shadow-xs">
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3.5">
        {{-- Filtros rápidos en píldora con contador visible y feedback táctil --}}
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-extrabold uppercase tracking-wider mr-1 text-[#0C3B32]">Filtrar salas:</span>
            <button type="button" onclick="filtrarSalas('todos', true)" id="btn-todos"
                    class="filtro-btn active text-xs font-bold px-3.5 py-1.5 rounded-full border hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                Todos ({{ count($laboratorios) }})
            </button>
            <button type="button" onclick="filtrarSalas('disponible', true)" id="btn-disponible"
                    class="filtro-btn text-xs font-semibold px-3.5 py-1.5 rounded-full border hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                Con lugares libres
            </button>
            <button type="button" onclick="filtrarSalas('clase', true)" id="btn-clase"
                    class="filtro-btn text-xs font-semibold px-3.5 py-1.5 rounded-full border hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                En sesión activa
            </button>
            <button type="button" onclick="filtrarSalas('canon', true)" id="btn-canon"
                    class="filtro-btn text-xs font-semibold px-3.5 py-1.5 rounded-full border hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                Con cañón ({{ $totalConCanon }})
            </button>
            <span id="salas-contador-resultados" class="px-3 py-1 rounded-full bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] font-mono text-[11px] font-extrabold">
                {{ count($laboratorios) }} de {{ count($laboratorios) }} salas
            </span>
        </div>

        {{-- Buscador en Tiempo Real + Simbología de 3 estados --}}
        <div class="flex flex-wrap items-center justify-between xl:justify-end gap-3 flex-1">
            {{-- Campo de búsqueda rápida en tiempo real --}}
            <div class="relative flex-1 min-w-[240px] sm:max-w-xs">
                <svg class="w-3.5 h-3.5 text-[#526E68] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                </svg>
                <input type="search"
                       id="input-buscar-salas"
                       oninput="aplicarFiltrosSalas()"
                       placeholder="Buscar laboratorio, software o docente..."
                       autocomplete="off"
                       class="w-full h-9 pl-9 pr-7 rounded-full border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-semibold text-[#0C3B32] placeholder-[#526E68]/75 focus:outline-none focus:border-[#0D4A3E] focus:bg-white transition-all">
                <button type="button"
                        id="btn-limpiar-busqueda"
                        onclick="limpiarBusquedaSalas()"
                        title="Limpiar búsqueda"
                        class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-[#DCEAE5]/70 hover:bg-[#DCEAE5] text-[#0C3B32] items-center justify-center text-xs font-bold cursor-pointer">
                    &times;
                </button>
            </div>

            {{-- Simbología de 3 colores --}}
            <div class="flex flex-wrap items-center gap-3.5 text-xs font-semibold text-[#526E68]" aria-label="Simbología de disponibilidad">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68]">Estado:</span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></span>
                    Disponible
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B]"></span>
                    Ocupado
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#F43F5E]"></span>
                    No disponible
                </span>
            </div>
        </div>
    </div>
</div>

{{-- ── CUADRÍCULA DE LOS 10 LABORATORIOS ────────────────────────────────────── --}}
<div class="pb-12">
    {{-- Estado vacío (Empty State) con ilustración SVG w-28 h-28 y botón interactivo --}}
    <div id="salas-sin-resultados" class="hidden rounded-2xl border border-[#DCEAE5] bg-white p-8 text-center mb-6 shadow-xs flex-col items-center justify-center">
        <svg class="w-28 h-28 mx-auto mb-3" viewBox="0 0 120 120" fill="none" aria-hidden="true">
            <circle cx="60" cy="60" r="50" fill="#ECFDF5" stroke="#DCEAE5" stroke-width="2"/>
            <rect x="26" y="34" width="60" height="42" rx="8" fill="#FFFFFF" stroke="#0D4A3E" stroke-width="2.5"/>
            <line x1="42" y1="86" x2="70" y2="86" stroke="#0D4A3E" stroke-width="3" stroke-linecap="round"/>
            <line x1="56" y1="76" x2="56" y2="86" stroke="#0D4A3E" stroke-width="2.5"/>
            <circle cx="78" cy="70" r="16" fill="#A7F3D0" fill-opacity="0.45" stroke="#10B981" stroke-width="2.8"/>
            <line x1="90" y1="82" x2="101" y2="93" stroke="#0D4A3E" stroke-width="3.5" stroke-linecap="round"/>
        </svg>
        <p class="text-base font-extrabold text-[#0C3B32]">No se encontraron laboratorios con ese filtro</p>
        <button type="button"
                onclick="limpiarBusquedaSalas(); filtrarSalas('todos', true);"
                class="mt-3 px-4 py-2 rounded-full bg-[#0D4A3E] text-white text-xs font-extrabold hover:bg-[#09352C] hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer inline-flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
            <span>Limpiar filtros</span>
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6" id="grid-salas">

        @foreach($laboratorios as $idx => $lab)
        @php
            $enClase = ($lab['en_sesion_docente'] ?? false) || in_array($lab['tipo'] ?? '', ['clase', 'taller']) || str_contains(strtolower($lab['estado_badge'] ?? ''), 'clase') || str_contains(strtolower($lab['estado_general'] ?? ''), 'clase');
            $esDisponible = ($lab['libres'] ?? 0) > 0 && !$enClase;
            $tieneCanon   = !empty($lab['canon']);
            $labNumero    = $idx + 1;

            if ($enClase) {
                $badgeBg = '#FFFBEB';
                $badgeBorder = '#FDE68A';
                $badgeText = '#B45309';
                $dotColor = '#F59E0B';
                $iconBoxCls = 'bg-[#FFFBEB] text-[#B45309] border border-[#FDE68A]';
            } elseif ($lab['estado_general'] === 'Mantenimiento') {
                $badgeBg = '#FFF1F2';
                $badgeBorder = '#FECDD3';
                $badgeText = '#BE123C';
                $dotColor = '#F43F5E';
                $iconBoxCls = 'bg-[#FFF1F2] text-[#BE123C] border border-[#FECDD3]';
            } else {
                $badgeBg = '#ECFDF5';
                $badgeBorder = '#A7F3D0';
                $badgeText = '#047857';
                $dotColor = '#10B981';
                $iconBoxCls = 'bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]';
            }

            $totalLab = max(1, (int)($lab['total'] ?? 20));
            $ocupLab  = (int)($lab['ocupadas'] ?? 0);
            $librLab  = (int)($lab['libres'] ?? 0);
            $mantLab  = (int)($lab['mantenimiento'] ?? 0);

            $pctOcup  = round(($ocupLab / $totalLab) * 100, 1);
            $pctLibr  = round(($librLab / $totalLab) * 100, 1);
            $pctMant  = max(0, round(100 - $pctOcup - $pctLibr, 1));

            $searchBlob = strtolower(implode(' ', [
                $lab['codigo'] ?? '',
                $lab['nombre'] ?? '',
                $lab['especialidad'] ?? '',
                $lab['planta'] ?? '',
                $lab['docente'] ?? '',
                $lab['asignatura'] ?? '',
                $lab['titulo_sesion_docente'] ?? '',
                $lab['estado_badge'] ?? '',
                $lab['hardware'] ?? '',
                is_array($lab['software'] ?? null) ? implode(' ', $lab['software']) : ($lab['software'] ?? ''),
            ]));
        @endphp

        <article class="sala-card p-6 rounded-2xl border border-[#DCEAE5] bg-white overflow-hidden flex flex-col justify-between gap-5 shadow-xs hover:shadow-md transition-all duration-200"
                 data-disponible="{{ $esDisponible ? '1' : '0' }}"
                 data-clase="{{ $enClase ? '1' : '0' }}"
                 data-canon="{{ $tieneCanon ? '1' : '0' }}"
                 data-search="{{ $searchBlob }}">

            <div class="space-y-4">
                {{-- 1. Cabecera limpia con contenedor de ícono SVG pastel w-11 h-11 --}}
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div class="flex items-start gap-3.5 min-w-0 flex-1 cursor-pointer" data-open-map="{{ $lab['id'] }}">
                        <span class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 {{ $iconBoxCls }}">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                <span class="text-[11px] font-mono font-extrabold px-2.5 py-0.5 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] text-[#1E293B]">
                                    {{ $lab['codigo'] }}
                                </span>

                                <span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-md border"
                                      style="background: {{ $badgeBg }}; border-color: {{ $badgeBorder }}; color: {{ $badgeText }};">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background: {{ $dotColor }};"></span>
                                    {{ $lab['estado_badge'] ?? $lab['estado_general'] }}
                                </span>

                                @if($tieneCanon)
                                <span data-tip="Cañón 4K Activo · Proyección HDMI e inalámbrica operativa en {{ $lab['codigo'] }}"
                                      class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-0.5 rounded-md border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                    </svg>
                                    Cañón
                                </span>
                                @else
                                <span data-tip="Sin Cañón Fijo en {{ $lab['codigo'] }} · Solicitar proyector móvil"
                                      class="inline-flex items-center gap-1 text-[11px] font-semibold px-2.5 py-0.5 rounded-md border border-[#E2E8F0] bg-[#F8FAFC] text-[#526E68]">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                    </svg>
                                    Sin Cañón
                                </span>
                                @endif
                            </div>

                            <h2 class="text-base sm:text-lg font-extrabold leading-snug truncate text-[#0C3B32]">
                                {{ $lab['nombre'] }}
                            </h2>
                        </div>
                    </div>

                    <div class="flex sm:flex-col items-center sm:items-end justify-between sm:justify-center gap-1.5 shrink-0">
                        <button type="button"
                                data-open-map="{{ $lab['id'] }}"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#BAE6FD] bg-[#F0F9FF] hover:bg-[#E0F2FE] text-[#0284C7] text-xs font-bold hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            <span>Panel 20 PCs</span>
                        </button>
                        <span class="text-[11px] text-[#526E68] font-medium">
                            {{ $lab['planta'] ?? 'Planta Baja' }}
                        </span>
                    </div>
                </div>

                {{-- 2. Barra de progreso horizontal delgada de ocupación --}}
                <div class="px-4 py-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA]">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-2">
                        <div class="flex flex-wrap items-center gap-2 font-mono font-bold text-xs">
                            <span class="text-[#047857]">{{ $librLab }}/{{ $totalLab }} libres</span>
                            <span class="text-[#526E68]/40">&middot;</span>
                            <span class="text-[#B45309]">{{ $ocupLab }} en uso</span>
                        </div>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-[#BAE6FD] bg-[#F0F9FF] text-[#0284C7] font-mono text-[10.5px] font-extrabold">
                            {{ $lab['horas_libres'] ?? 6 }}h libres
                        </span>
                    </div>

                    <div class="w-full h-2 rounded-full bg-[#DCEAE5]/70 overflow-hidden flex" role="progressbar">
                        @if($pctOcup > 0)
                            <div class="h-full bg-[#F59E0B] transition-all duration-300" style="width: {{ $pctOcup }}%;"></div>
                        @endif
                        @if($pctLibr > 0)
                            <div class="h-full bg-[#10B981] transition-all duration-300" style="width: {{ $pctLibr }}%;"></div>
                        @endif
                        @if($pctMant > 0)
                            <div class="h-full bg-[#F43F5E] transition-all duration-300" style="width: {{ $pctMant }}%;"></div>
                        @endif
                    </div>
                </div>

                {{-- 3. Cuadrícula interactiva de las 20 estaciones --}}
                <div class="p-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA]">
                    @include('partials.pc-grid', ['lab' => $lab, 'variant' => 'mini'])
                </div>
            </div>

            {{-- 4. Pie con botones de acción directa y feedback táctil --}}
            <div class="pt-4 border-t border-[#DCEAE5] flex flex-wrap items-center justify-between gap-2 bg-white">
                <div class="flex flex-wrap items-center gap-2 w-full justify-between">
                    @if($enClase)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold border border-[#FDE68A] bg-[#FFFBEB] text-[#B45309] select-none">
                            <svg class="w-3.5 h-3.5 text-[#F59E0B] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                            <span class="truncate max-w-[200px]">{{ $lab['asignatura'] ?? 'En Clase' }}</span>
                        </span>
                    @else
                        <button type="button"
                                onclick="window.abrirReservaContextual('{{ $lab['id'] }}', '{{ $lab['codigo'] }}')"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-extrabold text-white hover:bg-[#09352C] hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer bg-[#0D4A3E] shadow-xs">
                            <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            <span>Reservar</span>
                        </button>
                    @endif

                    <div class="flex items-center gap-2">
                        <a href="{{ route('public.horarios', ['laboratorio_id' => $lab['id']]) }}"
                           class="px-3 py-2 rounded-xl text-xs font-bold border border-[#DCEAE5] hover:bg-[#EFF7F4] hover:-translate-y-0.5 active:scale-95 transition-all duration-150 bg-[#F8FBFA] text-[#0C3B32]">
                            Horarios
                        </a>

                        <button type="button"
                                data-open-map="{{ $lab['id'] }}"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-[#0284C7] border border-[#BAE6FD] bg-[#F0F9FF] hover:bg-[#E0F2FE] hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                            <svg class="w-3.5 h-3.5 text-[#38BDF8]" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M10 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"/>
                            </svg>
                            <span>Drawer</span>
                        </button>
                    </div>
                </div>
            </div>

        </article>
        @endforeach

    </div>
</div>

<style>
.filtro-btn {
    background: #F8FAFC;
    color: #526E68;
    border-color: #DCEAE5;
}
.filtro-btn:hover {
    background: #EFF7F4;
    color: #0C3B32;
    border-color: #A7F3D0;
}
.filtro-btn.active {
    background: #0D4A3E;
    color: #FFFFFF;
    border-color: #0D4A3E;
}
</style>

<script>
window.__filtroSalasActual = 'todos';

function filtrarSalas(tipo, notify = false) {
    window.__filtroSalasActual = tipo || 'todos';
    document.querySelectorAll('.filtro-btn').forEach(b => b.classList.remove('active'));
    const activeBtn = document.getElementById('btn-' + window.__filtroSalasActual);
    if (activeBtn) activeBtn.classList.add('active');
    const count = aplicarFiltrosSalas();
    if (notify && window.MetalNetUI && window.MetalNetUI.toast) {
        const labels = {
            todos: 'Mostrando todos los laboratorios',
            disponible: 'Filtro aplicado: salas con lugares libres',
            clase: 'Filtro aplicado: salas en sesión activa',
            canon: 'Filtro aplicado: salas con cañón 4K activo'
        };
        window.MetalNetUI.toast((labels[window.__filtroSalasActual] || 'Filtro aplicado') + ' (' + count + ' salas).', 'ok', 2400);
    }
}

function aplicarFiltrosSalas() {
    const tipo = window.__filtroSalasActual || 'todos';
    const input = document.getElementById('input-buscar-salas');
    const clearBtn = document.getElementById('btn-limpiar-busqueda');
    const query = (input ? input.value : '').trim().toLowerCase();

    if (clearBtn) {
        clearBtn.classList.toggle('hidden', query.length === 0);
        clearBtn.classList.toggle('inline-flex', query.length > 0);
    }

    const cards = document.querySelectorAll('.sala-card');
    const total = cards.length;
    let visibles = 0;

    cards.forEach(card => {
        let pasaTipo = true;
        if (tipo === 'disponible') {
            pasaTipo = card.dataset.disponible === '1';
        } else if (tipo === 'clase') {
            pasaTipo = card.dataset.clase === '1';
        } else if (tipo === 'canon') {
            pasaTipo = card.dataset.canon === '1';
        }

        let pasaBusqueda = true;
        if (query.length > 0) {
            const haystack = (card.dataset.search || '') + ' ' + (card.textContent || '').toLowerCase();
            pasaBusqueda = haystack.includes(query);
        }

        const mostrar = pasaTipo && pasaBusqueda;
        card.style.display = mostrar ? '' : 'none';
        if (mostrar) {
            card.classList.remove('bm-reveal');
            void card.offsetWidth;
            card.classList.add('bm-reveal');
            visibles++;
        }
    });

    const counterEl = document.getElementById('salas-contador-resultados');
    if (counterEl) {
        counterEl.textContent = visibles + ' de ' + total + ' salas';
    }

    const emptyEl = document.getElementById('salas-sin-resultados');
    if (emptyEl) {
        emptyEl.classList.toggle('hidden', visibles > 0);
        emptyEl.classList.toggle('flex', visibles === 0);
    }
    return visibles;
}

function limpiarBusquedaSalas() {
    const input = document.getElementById('input-buscar-salas');
    if (input) {
        input.value = '';
        input.focus();
    }
    aplicarFiltrosSalas();
}

window.abrirReservaContextual = function(labId, labCodigo) {
    if (!window.BM_DATA.loggedIn) {
        if (window.MetalNetUI && window.MetalNetUI.openModal) {
            const lf = document.getElementById('modal-login-forzoso');
            if (lf) {
                const el = document.getElementById('login-forzoso-pc');
                if (el) el.textContent = labCodigo || ('LAB ' + labId);
                window.MetalNetUI.openModal('modal-login-forzoso');
                return;
            }
        }
        window.location.href = window.BM_DATA.urls.login + '?motivo=reservar&sala=' + encodeURIComponent(labCodigo || labId);
        return;
    }

    const role = window.BM_DATA.userRole || 'alumno';
    if (role === 'docente' || role === 'admin') {
        const rbLabId = document.getElementById('rb-lab-id');
        if (rbLabId) rbLabId.value = labId;
        if (window.MetalNetUI) {
            window.MetalNetUI.openModal('modal-reservar-bloque-libre');
        }
    } else {
        const labs = window.BM_DATA.labs || [];
        const currentLab = labs.find(l => String(l.id) === String(labId) || String(l.codigo) === String(labCodigo));
        if (currentLab && (currentLab.en_sesion_docente || (currentLab.conteo && currentLab.conteo.disponible === 0))) {
            if (window.MetalNetUI && window.MetalNetUI.toast) {
                window.MetalNetUI.toast('Esta sala está ocupada por una sesión docente en curso (' + (currentLab.asignatura || 'Clase') + ' · Prof. ' + (currentLab.docente || 'Docente') + '). No se permiten apartados individuales.', 'warning');
            }
            return;
        }
        if (currentLab && currentLab.pcs) {
            const freePc = currentLab.pcs.find(p => p.estado === 'disponible' || p.estado === 'libre');
            if (freePc && window.MetalNetPC && window.MetalNetPC.abrirFicha) {
                window.MetalNetPC.abrirFicha(freePc.id);
                return;
            }
        }
        if (window.MetalNetPC && window.MetalNetPC.abrirMapa) {
            window.MetalNetPC.abrirMapa(labId);
        }
    }
};
</script>

@endsection
