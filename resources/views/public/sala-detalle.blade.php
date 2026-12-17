@extends('layouts.public')
@section('title', ($sala['etiqueta_mapa'] ?? 'Laboratorio') . ' (' . $sala['codigo'] . ') · Detalle de Equipos')

@section('content')
@php
    $librLab  = (int)($sala['libres'] ?? 0);
    $ocupLab  = (int)($sala['ocupadas'] ?? 0);
    $mantLab  = (int)($sala['mantenimiento'] ?? 0);
    $totalLab = max(1, (int)($sala['total'] ?? 20));
@endphp

<div class="space-y-6 pb-12">
    {{-- Barra superior de navegación entre lista y apartados separados del laboratorio --}}
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-5 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <a href="{{ route('public.salas') }}"
               class="w-10 h-10 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0D4A3E] flex items-center justify-center shrink-0 transition"
               title="Volver a la lista de laboratorios">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
            </a>
            <div class="w-12 h-12 rounded-xl bg-[#0D4A3E] text-white font-mono font-black text-sm flex items-center justify-center shrink-0">
                {{ $sala['codigo'] }}
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-black text-[#0C3B32]">{{ $sala['etiqueta_mapa'] }} ({{ $sala['codigo'] }})</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $sala['badge_color'] }}">
                        {{ $sala['estado_badge'] }}
                    </span>
                </div>
                <p class="text-xs text-[#526E68] mt-0.5">
                    {{ $sala['planta'] }} &middot; {{ $sala['ubicacion'] }} &middot; {{ $sala['canon_estado'] }}
                </p>
            </div>
        </div>

        {{-- Navegación en páginas independientes: Detalle / Peticiones de laboratorio / Reportes de fallas --}}
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('public.salas.detalle', ['lab' => $sala['codigo']]) }}"
               class="px-4 py-2 rounded-xl bg-[#0D4A3E] text-white text-xs font-extrabold shadow-xs">
                Equipos y Descripción
            </a>
            <a href="{{ route('public.salas.peticiones', ['lab' => $sala['codigo']]) }}"
               class="px-4 py-2 rounded-xl bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] text-xs font-extrabold transition">
                Peticiones de laboratorio
            </a>
            <a href="{{ route('public.salas.reportes', ['lab' => $sala['codigo']]) }}"
               class="px-4 py-2 rounded-xl bg-[#FFF1F2] hover:bg-[#FFE4E6] text-[#BE123C] border border-[#FECDD3] text-xs font-extrabold transition">
                Reportes de fallas
            </a>
        </div>
    </div>

    {{-- Instrucciones breves --}}
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-4 shadow-xs text-xs text-[#526E68] flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <span class="px-2.5 py-0.5 rounded-full bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] font-extrabold text-[10px] uppercase shrink-0">Instrucciones</span>
            <span>Haz clic en cualquier equipo (<strong>PC-01</strong> a <strong>PC-20</strong>) para consultar su estado individual y descripción. Para solicitar este laboratorio o reportar una falla, usa las pestañas superiores independientes.</span>
        </div>
    </div>

    {{-- Contadores y Descripción de los equipos (en lugar de pedir software) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 rounded-2xl border border-[#DCEAE5] bg-white p-5 shadow-xs space-y-4">
            <h2 class="text-sm font-extrabold text-[#0C3B32] uppercase tracking-wider">Estado de Equipos en {{ $sala['codigo'] }}</h2>
            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="p-3 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0]">
                    <span class="font-mono text-xl font-black text-[#047857] block">{{ $librLab }}</span>
                    <span class="text-[10.5px] font-extrabold text-[#047857] block mt-0.5">Equipos disponibles</span>
                </div>
                <div class="p-3 rounded-xl bg-[#FFFBEB] border border-[#FDE68A]">
                    <span class="font-mono text-xl font-black text-[#B45309] block">{{ $ocupLab }}</span>
                    <span class="text-[10.5px] font-extrabold text-[#B45309] block mt-0.5">Equipos ocupados</span>
                </div>
                <div class="p-3 rounded-xl bg-[#FFF1F2] border border-[#FECDD3]">
                    <span class="font-mono text-xl font-black text-[#BE123C] block">{{ $mantLab }}</span>
                    <span class="text-[10.5px] font-extrabold text-[#BE123C] block mt-0.5">En revisión</span>
                </div>
            </div>
            <div class="p-3.5 rounded-xl bg-[#F8FBFA] border border-[#DCEAE5] text-xs space-y-1">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block">Actividad Actual</span>
                <p class="font-bold text-[#0C3B32]">{{ $sala['asignatura'] }}</p>
                <p class="text-[#526E68]">{{ $sala['docente'] }} &middot; Grupo {{ $sala['grupo'] }}</p>
            </div>
        </div>

        <div class="lg:col-span-7 rounded-2xl border border-[#DCEAE5] bg-white p-5 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-[#0C3B32] uppercase tracking-wider">Descripción de los Equipos</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-[#F8FBFA] border border-[#DCEAE5] font-mono text-[11px] font-bold text-[#0D4A3E]">
                    {{ $totalLab }} equipos homologados
                </span>
            </div>
            <p class="text-xs sm:text-sm text-[#0C3B32] leading-relaxed font-semibold">
                {{ $sala['descripcion_equipo'] ?? $sala['hardware'] }}
            </p>
            <div class="pt-2 border-t border-[#DCEAE5]">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block mb-2">Programas instalados en estos equipos</span>
                <div class="flex flex-wrap gap-1.5">
                    @foreach(($sala['software_lista'] ?? []) as $sw)
                        <span class="bm-sw-chip">{{ $sw }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Cuadrícula interactiva de las 20 PCs --}}
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-5 sm:p-6 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#DCEAE5]">
            <h2 class="text-sm font-extrabold text-[#0C3B32]">Distribución de Equipos ({{ $sala['codigo'] }} · PC-01 a PC-20)</h2>
            <span class="text-xs font-bold text-[#047857]">Equipos disponibles: {{ $librLab }} de {{ $totalLab }}</span>
        </div>

        @include('partials.pc-grid', ['lab' => $sala, 'variant' => 'full'])
    </div>
</div>
@endsection
