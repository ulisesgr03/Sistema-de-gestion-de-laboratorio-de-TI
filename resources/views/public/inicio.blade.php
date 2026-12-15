@extends('layouts.public')

@section('title', 'Mapa 3D Arquitectónico · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
@php
    $labs = $laboratoriosDetallados ?? $bmLabs ?? [];
    $totales = $totales ?? $bmTotales ?? ['total' => 200, 'disponible' => 88, 'ocupado' => 96, 'mantenimiento' => 16, 'labs' => 10, 'sin_canon' => 4];
    $totalLabs = $totalLabs ?? ($totales['labs'] ?? 10);

    $plantaBajaList = array_values(array_filter($labs, fn($l) => ($l['planta'] ?? 'Planta Baja') === 'Planta Baja'));
    $plantaAltaList = array_values(array_filter($labs, fn($l) => ($l['planta'] ?? '') === 'Planta Alta'));

    $totalPcsEdificio = max(1, (int)($totales['total'] ?? 200));
    $ocupadasEdificio = (int)($totales['ocupado'] ?? 96);
    $libresEdificio   = (int)($totales['disponible'] ?? 88);
    $mantEdificio     = (int)($totales['mantenimiento'] ?? 16);
    $pctOcupacionGlobal = round(($ocupadasEdificio / $totalPcsEdificio) * 100);
    $pctLibresGlobal    = round(($libresEdificio / $totalPcsEdificio) * 100);
    $pctMantGlobal      = max(0, 100 - $pctOcupacionGlobal - $pctLibresGlobal);

    $totalLabsCount = count($labs) ?: (int)($totales['labs'] ?? 10);
    $conCanonCount = count(array_filter($labs, fn($l) => !empty($l['canon'])));
    if ($conCanonCount === 0 && isset($totales['sin_canon'])) {
        $conCanonCount = max(0, $totalLabsCount - (int)$totales['sin_canon']);
    }

    // Extraer 4 sesiones activas o próximas del día para el Bloque 1 de Actividad en Tiempo Real
    $sesionesDia = [];
    $horariosEjemplo = ['09:00 - 11:00', '11:00 - 13:00', '13:00 - 15:00', '15:00 - 17:00'];
    foreach ($labs as $i => $l) {
        $enClaseLab = ($l['en_sesion_docente'] ?? false) || in_array($l['tipo'] ?? '', ['clase', 'taller']) || str_contains(strtolower($l['estado_badge'] ?? ''), 'clase');
        $slotOcupado = collect($l['horarios_horas'] ?? $l['horarios'] ?? [])->first(fn($s) => ($s['estado'] ?? '') !== 'libre');
        if ($enClaseLab || $slotOcupado) {
            $materiaStr = $l['asignatura'] ?? ($slotOcupado['titulo'] ?? $l['nombre_corto'] ?? $l['nombre']);
            $rangoStr   = $slotOcupado['rango'] ?? ($slotOcupado['hora'] ?? $horariosEjemplo[count($sesionesDia) % 4]);
            $docenteStr = $l['docente'] ?? ($slotOcupado['docente'] ?? 'Coordinación de Sistemas');
            $sesionesDia[] = [
                'id'        => $l['id'],
                'codigo'    => $l['codigo'],
                'materia'   => $materiaStr,
                'docente'   => $docenteStr,
                'horario'   => $rangoStr,
                'modalidad' => $enClaseLab ? ($l['estado_badge'] ?? 'En Clase') : 'Próxima',
                'activa'    => $enClaseLab,
            ];
        }
        if (count($sesionesDia) >= 4) {
            break;
        }
    }

    // Laboratorios con equipos en revisión / mantenimiento para el Bloque 2
    $labsConFallas = array_values(array_filter($labs, fn($l) => ((int)($l['mantenimiento'] ?? $l['conteo']['mantenimiento'] ?? 0)) > 0));
@endphp

<style>
    .gl-dir-row {
        transition: all 0.16s ease;
    }
    .gl-dir-row:hover {
        border-color: #A7F3D0;
        background-color: #F2F8F6;
        transform: translateX(2px);
    }
    .gl-dir-row.is-dir-active {
        background-color: #ECFDF5 !important;
        border-color: #10B981 !important;
        box-shadow: 0 2px 8px -2px rgba(13, 74, 62, 0.15);
    }
    html[data-theme="dark"] .gl-dir-row:hover {
        background-color: #1A312A !important;
        border-color: #234239 !important;
    }
    html[data-theme="dark"] .gl-dir-row.is-dir-active {
        background-color: rgba(6, 78, 59, 0.55) !important;
        border-color: rgba(16, 185, 129, 0.55) !important;
    }
</style>

{{-- ── PRESENTACIÓN CLARA: A QUIÉN ESTÁ DIRIGIDO EL SISTEMA ── --}}
<section class="mt-2 sm:mt-3 mb-6 rounded-2xl border border-[#DCEAE5] bg-white p-5 sm:p-6 shadow-xs space-y-5" aria-label="Información del sistema y perfiles de usuario">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-[#DCEAE5]">
        <div class="space-y-1.5">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#ECFDF5] border border-[#A7F3D0] text-[10px] font-extrabold uppercase tracking-wider text-[#047857]">
                Portal Institucional de Laboratorios de TI
            </span>
            <h1 class="text-xl sm:text-2xl font-black text-[#0C3B32] tracking-tight">
                Sistema de Gestión de Laboratorios de Ingeniería en Sistemas
            </h1>
            <p class="text-xs sm:text-sm text-[#526E68] max-w-3xl">
                Consulta en tiempo real la disponibilidad de los 10 laboratorios, sus 200 estaciones de cómputo, horarios semanales y software instalado. Inicia sesión únicamente cuando necesites apartar una PC o solicitar una sala.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @auth
                <a href="{{ Auth::user()->dashboardRoute() }}"
                   class="px-4 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold inline-flex items-center gap-2 transition shadow-xs">
                    <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                    <span>Ir a mi Panel ({{ Auth::user()->primaryRoleLabel() }})</span>
                </a>
            @else
                <a href="{{ route('login', ['motivo' => 'reservar']) }}"
                   class="px-4 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold inline-flex items-center gap-2 transition shadow-xs">
                    <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                    <span>Iniciar Sesión para Reservar</span>
                </a>
            @endauth
            <a href="{{ route('public.salas') }}"
               class="px-4 py-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] text-xs font-extrabold inline-flex items-center gap-2 transition">
                <span>Ver Laboratorios</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="p-4 sm:p-5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] space-y-3">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-lg bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                </span>
                <div>
                    <h2 class="text-sm font-black text-[#0C3B32]">Alumnos</h2>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#047857]">Activación inmediata</span>
                </div>
            </div>
            <ul class="space-y-1.5 text-xs text-[#526E68] leading-relaxed">
                <li class="flex items-start gap-2">
                    <svg class="w-3.5 h-3.5 text-[#047857] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Consulta en tiempo real qué laboratorios y estaciones de cómputo están libres, sus horarios semanales y el software instalado.</span>
                </li>
                <li class="flex items-start gap-2">
                    <svg class="w-3.5 h-3.5 text-[#047857] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Aparta una computadora para prácticas individuales y reporta cualquier falla técnica en equipos o proyectores.</span>
                </li>
                <li class="flex items-start gap-2">
                    <svg class="w-3.5 h-3.5 text-[#047857] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                    <span><strong>Cómo empezar:</strong> regístrate seleccionando el rol <strong>Alumno</strong> con tu correo y matrícula institucional para activar tu cuenta al instante.</span>
                </li>
            </ul>
        </div>

        <div class="p-4 sm:p-5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] space-y-3">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-lg bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7] flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                </span>
                <div>
                    <h2 class="text-sm font-black text-[#0C3B32]">Docentes</h2>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#B45309]">Requiere autorización del Administrador</span>
                </div>
            </div>
            <ul class="space-y-1.5 text-xs text-[#526E68] leading-relaxed">
                <li class="flex items-start gap-2">
                    <svg class="w-3.5 h-3.5 text-[#0284C7] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Solicita laboratorios completos para clases, prácticas o exámenes y gestiona propuestas de horarios fijos semanales.</span>
                </li>
                <li class="flex items-start gap-2">
                    <svg class="w-3.5 h-3.5 text-[#0284C7] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Envía solicitudes de instalación de software especializado para tus asignaturas.</span>
                </li>
                <li class="flex items-start gap-2">
                    <svg class="w-3.5 h-3.5 text-[#B45309] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span><strong>Cómo empezar:</strong> crea tu cuenta seleccionando el rol <strong>Docente</strong>. Una vez enviada, el <strong>Administrador debe autorizar tu solicitud</strong> antes de que tu cuenta quede activa.</span>
                </li>
            </ul>
        </div>
    </div>
</section>

{{-- ── LAYOUT ANCHO DE 3 COLUMNAS EN ESCRITORIOS GRANDES (Grid 12 Columnas en xl:) ── --}}
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6 lg:gap-8 items-start">

    {{-- ===================================================================== --}}
    {{-- 1. COLUMNA IZQUIERDA (xl:col-span-2) — PANEL "LABORATORIOS"           --}}
    {{-- ===================================================================== --}}
    <aside class="order-2 xl:order-1 xl:col-span-2 w-full" aria-label="Directorio por Planta">
        <div class="rounded-2xl border border-[#DCEAE5] bg-white p-6 shadow-xs space-y-6">
            {{-- Encabezado del Directorio --}}
            <div class="pb-3 border-b border-[#DCEAE5] flex items-center justify-between gap-2">
                <h2 class="text-sm font-extrabold text-[#0C3B32] tracking-tight">
                    Laboratorios
                </h2>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-extrabold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]">
                    {{ $totalLabsCount }}
                </span>
            </div>

            {{-- Planta Baja (Lab 1 a Lab 5) --}}
            <div>
                <div class="flex items-center justify-between mb-2.5 px-0.5">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0C3B32]">
                        Planta Baja
                    </span>
                    <span class="text-[10px] font-mono font-bold text-[#047857]">
                        {{ array_sum(array_map(fn($l) => (int)($l['libres'] ?? $l['conteo']['disponible'] ?? 0), $plantaBajaList)) }} equipos disponibles
                    </span>
                </div>
                <div class="space-y-2">
                    @foreach($plantaBajaList as $lab)
                        @php
                            $libresLab = (int)($lab['libres'] ?? $lab['conteo']['disponible'] ?? 0);
                            $totalLab  = max(1, (int)($lab['total'] ?? count($lab['pcs'] ?? []) ?: 20));
                            $pctLab    = min(100, max(0, round(($libresLab / $totalLab) * 100)));
                            $enClase   = ($lab['en_sesion_docente'] ?? false) || in_array($lab['tipo'] ?? '', ['clase', 'taller']) || str_contains(strtolower($lab['estado_badge'] ?? ''), 'clase');
                            $enPract   = str_contains(strtolower($lab['estado_badge'] ?? ''), 'práctica') || str_contains(strtolower($lab['estado_badge'] ?? ''), 'practica');

                            if ($enClase || $enPract) {
                                $dotCol = '#0EA5E9';
                                $pillCls = 'bg-[#E0F2FE] text-[#0369A1] border-[#7DD3FC]';
                                $iconCls = 'bg-[#E0F2FE] text-[#0369A1] border-[#7DD3FC]';
                            } elseif (($lab['estado_general'] ?? '') === 'Mantenimiento') {
                                $dotCol = '#64748B';
                                $pillCls = 'bg-[#DBEAFE] text-[#334155] border-[#64748B]';
                                $iconCls = 'bg-[#E2E8F0] text-[#334155] border-[#94A3B8]';
                            } else {
                                $dotCol = '#10B981';
                                $pillCls = 'bg-[#D1FAE5] text-[#065F46] border-[#6EE7B7]';
                                $iconCls = 'bg-[#CCFBF1] text-[#0F766E] border-[#5EEAD4]';
                            }

                            $labShortLabel = $lab['etiqueta_mapa'] ?? ('LAB ' . $lab['id']);
                        @endphp
                        <button type="button"
                                data-dir-lab-row="{{ $lab['id'] }}"
                                onclick="window.LabTI3D.openLabCard('{{ $lab['id'] }}')"
                                class="gl-dir-row w-full px-3 py-2.5 rounded-xl border border-[#DCEAE5] bg-white shadow-2xs text-left flex items-center justify-between gap-2 cursor-pointer">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-7 h-7 rounded-lg border {{ $iconCls }} flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full shrink-0" style="background: {{ $dotCol }};"></span>
                                        <span class="font-mono text-xs font-extrabold text-[#0C3B32] tracking-tight truncate">{{ $labShortLabel }}</span>
                                    </div>
                                    <div class="w-16 h-1 rounded-full bg-[#E5EFEA] overflow-hidden mt-1">
                                        <div class="h-full rounded-full" style="width: {{ $pctLab }}%; background: {{ $dotCol }};"></div>
                                    </div>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full font-mono text-[10.5px] font-extrabold border shrink-0 {{ $pillCls }}">
                                {{ $libresLab }}/{{ $totalLab }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Planta Alta (Lab 6 a Lab 10) --}}
            <div class="pt-4 border-t border-[#DCEAE5]">
                <div class="flex items-center justify-between mb-2.5 px-0.5">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#0C3B32]">
                        Planta Alta
                    </span>
                    <span class="text-[10px] font-mono font-bold text-[#0F766E]">
                        {{ array_sum(array_map(fn($l) => (int)($l['libres'] ?? $l['conteo']['disponible'] ?? 0), $plantaAltaList)) }} equipos disponibles
                    </span>
                </div>
                <div class="space-y-2">
                    @foreach($plantaAltaList as $lab)
                        @php
                            $libresLab = (int)($lab['libres'] ?? $lab['conteo']['disponible'] ?? 0);
                            $totalLab  = max(1, (int)($lab['total'] ?? count($lab['pcs'] ?? []) ?: 20));
                            $pctLab    = min(100, max(0, round(($libresLab / $totalLab) * 100)));
                            $enClase   = ($lab['en_sesion_docente'] ?? false) || in_array($lab['tipo'] ?? '', ['clase', 'taller']) || str_contains(strtolower($lab['estado_badge'] ?? ''), 'clase');
                            $enPract   = str_contains(strtolower($lab['estado_badge'] ?? ''), 'práctica') || str_contains(strtolower($lab['estado_badge'] ?? ''), 'practica');

                            if ($enClase || $enPract) {
                                $dotCol = '#0EA5E9';
                                $pillCls = 'bg-[#E0F2FE] text-[#0369A1] border-[#7DD3FC]';
                                $iconCls = 'bg-[#E0F2FE] text-[#0369A1] border-[#7DD3FC]';
                            } elseif (($lab['estado_general'] ?? '') === 'Mantenimiento') {
                                $dotCol = '#64748B';
                                $pillCls = 'bg-[#DBEAFE] text-[#334155] border-[#64748B]';
                                $iconCls = 'bg-[#E2E8F0] text-[#334155] border-[#94A3B8]';
                            } else {
                                $dotCol = '#10B981';
                                $pillCls = 'bg-[#D1FAE5] text-[#065F46] border-[#6EE7B7]';
                                $iconCls = 'bg-[#CCFBF1] text-[#0F766E] border-[#5EEAD4]';
                            }

                            $labShortLabel = $lab['etiqueta_mapa'] ?? ('LAB ' . $lab['id']);
                        @endphp
                        <button type="button"
                                data-dir-lab-row="{{ $lab['id'] }}"
                                onclick="window.LabTI3D.openLabCard('{{ $lab['id'] }}')"
                                class="gl-dir-row w-full px-3 py-2.5 rounded-xl border border-[#DCEAE5] bg-white shadow-2xs text-left flex items-center justify-between gap-2 cursor-pointer">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-7 h-7 rounded-lg border {{ $iconCls }} flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="7" rx="1.8"/><rect x="2" y="14" width="20" height="7" rx="1.8"/><line x1="6" y1="6.5" x2="6.01" y2="6.5"/><line x1="6" y1="17.5" x2="6.01" y2="17.5"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full shrink-0" style="background: {{ $dotCol }};"></span>
                                        <span class="font-mono text-xs font-extrabold text-[#0C3B32] tracking-tight truncate">{{ $labShortLabel }}</span>
                                    </div>
                                    <div class="w-16 h-1 rounded-full bg-[#E5EFEA] overflow-hidden mt-1">
                                        <div class="h-full rounded-full" style="width: {{ $pctLab }}%; background: {{ $dotCol }};"></div>
                                    </div>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full font-mono text-[10.5px] font-extrabold border shrink-0 {{ $pillCls }}">
                                {{ $libresLab }}/{{ $totalLab }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Mini Barra de Ocupación Global del Edificio --}}
            <div class="pt-4 border-t border-[#DCEAE5]">
                <div class="p-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA]">
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="font-extrabold text-[#0C3B32]">Ocupación: {{ $pctOcupacionGlobal }}%</span>
                        <span class="font-mono text-[11px] font-bold text-[#526E68]">{{ $ocupadasEdificio }}/{{ $totalPcsEdificio }}</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-[#DCEAE5]/70 overflow-hidden flex"
                         role="progressbar"
                         aria-label="Ocupación total del edificio: {{ $pctOcupacionGlobal }}%">
                        <div class="h-full bg-[#F59E0B]" style="width: {{ $pctOcupacionGlobal }}%;" title="{{ $ocupadasEdificio }} en uso"></div>
                        <div class="h-full bg-[#10B981]" style="width: {{ $pctLibresGlobal }}%;" title="{{ $libresEdificio }} equipos disponibles"></div>
                        <div class="h-full bg-[#F43F5E]" style="width: {{ $pctMantGlobal }}%;" title="{{ $mantEdificio }} equipos no disponibles"></div>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    {{-- ===================================================================== --}}
    {{-- 2. COLUMNA CENTRAL (xl:col-span-7) — PROTAGONISTA (KPIs + MAPA 3D)    --}}
    {{-- ===================================================================== --}}
    <div class="order-1 xl:order-2 xl:col-span-7 w-full space-y-6">
        {{-- 4 Tarjetas KPI Superiores --}}
        <section>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
                {{-- 10 Labs (Neutro / Totales) --}}
                <div class="px-4 py-5 sm:p-5 2xl:p-6 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs flex items-center justify-between gap-2 overflow-hidden">
                    <div class="min-w-0">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider block text-[#526E68] whitespace-nowrap truncate">
                            Salas Activas
                        </span>
                        <span class="text-lg sm:text-2xl xl:text-lg 2xl:text-2xl font-black font-mono leading-none mt-1.5 block text-[#1E293B] whitespace-nowrap">
                            {{ $totalLabs }} Labs
                        </span>
                    </div>
                    <span class="w-10 h-10 2xl:w-11 2xl:h-11 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] text-[#0D4A3E] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                    </span>
                </div>

                {{-- Equipos Disponibles (Verde Menta) --}}
                <a href="{{ route('public.salas') }}"
                   class="p-6 rounded-2xl border border-[#A7F3D0] bg-white text-left transition hover:border-[#047857] shadow-xs flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider block text-[#047857]">Equipos disponibles</span>
                        <span class="text-2xl sm:text-3xl font-black font-mono leading-none mt-1.5 block text-[#047857]" data-total-count="disponible">{{ $totales['disponible'] }}</span>
                    </div>
                    <span class="w-11 h-11 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </span>
                </a>

                {{-- Estaciones Ocupadas / En Uso (Ámbar) --}}
                <a href="{{ route('public.salas') }}"
                   class="p-6 rounded-2xl border border-[#FDE68A] bg-white text-left transition hover:border-[#B45309] shadow-xs flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider block text-[#B45309]">En Uso</span>
                        <span class="text-2xl sm:text-3xl font-black font-mono leading-none mt-1.5 block text-[#B45309]" data-total-count="ocupado">{{ $totales['ocupado'] }}</span>
                    </div>
                    <span class="w-11 h-11 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] text-[#B45309] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg>
                    </span>
                </a>

                {{-- No Disponibles (Rosa-Rojo suave) --}}
                <a href="{{ route('public.salas') }}"
                   class="p-6 rounded-2xl border border-[#FECDD3] bg-white text-left transition hover:border-[#BE123C] shadow-xs flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider block text-[#BE123C]">Revisión</span>
                        <span class="text-2xl sm:text-3xl font-black font-mono leading-none mt-1.5 block text-[#BE123C]" data-total-count="mantenimiento">{{ $totales['mantenimiento'] }}</span>
                    </div>
                    <span class="w-11 h-11 rounded-xl border border-[#FECDD3] bg-[#FFF1F2] text-[#BE123C] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
                    </span>
                </a>
            </div>
        </section>

        {{-- Instrucciones breves de uso del Mapa 3D y Solicitudes --}}
        <div class="rounded-2xl border border-[#DCEAE5] bg-white px-5 py-3.5 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs text-[#526E68]">
            <div class="flex items-start sm:items-center gap-2.5">
                <span class="px-2.5 py-0.5 rounded-full bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] font-extrabold text-[10px] uppercase shrink-0">Cómo usar</span>
                <span><strong>1.</strong> Haz clic en el edificio exterior o elige <strong>Planta Baja / Planta Alta</strong> y presiona cualquier laboratorio para desplegar su ficha e interior 3D. <strong>2.</strong> Haz clic sobre cualquier PC (<strong>01</strong> a <strong>20</strong>) o el cañón para ver su información detallada. <strong>3.</strong> Para <strong>Solicitar laboratorio</strong>, entra a <a href="{{ route('public.salas') }}" class="text-[#0D4A3E] font-extrabold hover:underline">Laboratorios</a> o <a href="{{ url('/horarios') }}" class="text-[#0D4A3E] font-extrabold hover:underline">Horarios</a> e inicia sesión con tu cuenta institucional.</span>
            </div>
        </div>

        {{-- Lienzo Interactivo del Mapa 3D --}}
        @include('partials.estructura-bm-3d', ['labs' => $labs])
    </div>

    {{-- ===================================================================== --}}
    {{-- 3. COLUMNA DERECHA (xl:col-span-3) — PANEL "ACTIVIDAD EN TIEMPO REAL" --}}
    {{-- ===================================================================== --}}
    <aside class="order-3 xl:col-span-3 w-full space-y-6" aria-label="Actividad en Tiempo Real">
        {{-- BLOQUE 1: Clases y Próximas Sesiones --}}
        <div class="rounded-2xl border border-[#DCEAE5] bg-white p-6 shadow-xs">
            <div class="flex items-center justify-between gap-2 pb-3 mb-4 border-b border-[#DCEAE5]">
                <h2 class="text-sm font-extrabold text-[#0C3B32] tracking-tight">
                    Sesiones del Día
                </h2>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#FFFBEB] text-[#B45309] border border-[#FDE68A]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#F59E0B]"></span>
                    En vivo
                </span>
            </div>

            <div class="space-y-2.5">
                @foreach($sesionesDia as $ses)
                    <button type="button"
                            onclick="window.LabTI3D.openLabCard('{{ $ses['id'] }}')"
                            class="w-full p-3 rounded-xl border border-[#99D5C9] border-l-[3px] {{ $ses['activa'] ? 'border-l-[#0EA5E9]' : 'border-l-[#14B8A6]' }} bg-white hover:bg-[#F0FDFA] hover:border-[#14B8A6] shadow-2xs text-left transition cursor-pointer block">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="w-2 h-2 rounded-full shrink-0" style="background: {{ $ses['activa'] ? '#0EA5E9' : '#14B8A6' }};"></span>
                                <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-extrabold bg-[#CCFBF1] border border-[#5EEAD4] text-[#0F766E] shrink-0">
                                    {{ $ses['codigo'] }}
                                </span>
                                <span class="font-mono text-[10px] font-bold text-[#526E68] truncate">
                                    {{ $ses['horario'] }}
                                </span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold border shrink-0 {{ $ses['activa'] ? 'bg-[#E0F2FE] text-[#0369A1] border-[#7DD3FC]' : 'bg-[#D1FAE5] text-[#065F46] border-[#6EE7B7]' }}">
                                {{ $ses['modalidad'] }}
                            </span>
                        </div>
                        <div class="pl-2 border-l-2 {{ $ses['activa'] ? 'border-[#0EA5E9]/45' : 'border-[#14B8A6]/45' }}">
                            <p class="text-xs font-extrabold text-[#0C3B32] truncate">
                                {{ $ses['materia'] }}
                            </p>
                            <p class="text-[10.5px] font-semibold text-[#526E68] truncate mt-0.5">
                                {{ $ses['docente'] }}
                            </p>
                        </div>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- BLOQUE 2: Estado de Equipamiento e Incidencias --}}
        <div class="rounded-2xl border border-[#DCEAE5] bg-white p-6 shadow-xs space-y-4">
            <div class="pb-3 border-b border-[#DCEAE5] flex items-center justify-between gap-2">
                <h2 class="text-sm font-extrabold text-[#0C3B32] tracking-tight">
                    Estado Técnico
                </h2>
                <span class="w-8 h-8 rounded-xl bg-[#F8FBFA] border border-[#DCEAE5] flex items-center justify-center text-[#0D4A3E]">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                </span>
            </div>

            {{-- Resumen de Estaciones en Revisión --}}
            <div class="p-3.5 rounded-xl border border-[#FECDD3] bg-[#FFF1F2]">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-[#BE123C]">
                        <strong class="font-mono text-sm" data-total-count="mantenimiento">{{ $mantEdificio }}</strong> PCs en revisión
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/80 text-[#BE123C] border border-[#FECDD3]">
                        {{ count($labsConFallas) }} salas
                    </span>
                </div>
                @if(count($labsConFallas) > 0)
                    <div class="flex flex-wrap gap-1.5 mt-2.5">
                        @foreach(array_slice($labsConFallas, 0, 5) as $lf)
                            @php
                                $mCount = (int)($lf['mantenimiento'] ?? $lf['conteo']['mantenimiento'] ?? 0);
                            @endphp
                            <button type="button"
                                    onclick="window.LabTI3D.openLabCard('{{ $lf['id'] }}')"
                                    class="px-2 py-0.5 rounded-md bg-white hover:bg-[#FFE4E6] text-[#BE123C] border border-[#FECDD3] font-mono text-[10.5px] font-extrabold transition cursor-pointer">
                                {{ $lf['codigo'] }} ({{ $mCount }})
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Indicador Rápido de Cañones Activos --}}
            <div class="p-3.5 rounded-xl border border-[#BAE6FD] bg-[#F0F9FF] flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-lg bg-white border border-[#BAE6FD] text-[#0284C7] flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <p class="text-xs font-extrabold text-[#0C3B32]">Cañones 4K</p>
                </div>
                <span class="font-mono text-base font-black text-[#0284C7]">
                    {{ $conCanonCount }}/{{ $totalLabsCount }}
                </span>
            </div>
        </div>
    </aside>

</div>
@endsection
