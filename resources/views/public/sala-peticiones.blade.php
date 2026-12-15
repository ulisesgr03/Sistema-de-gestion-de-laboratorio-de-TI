@extends('layouts.public')
@section('title', 'Peticiones de Laboratorio · ' . ($sala['etiqueta_mapa'] ?? 'Lab') . ' (' . $sala['codigo'] . ')')

@section('content')
<div class="space-y-6 pb-12">
    {{-- Encabezado y pestañas separadas --}}
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-5 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <a href="{{ route('public.salas.detalle', ['lab' => $sala['codigo']]) }}"
               class="w-10 h-10 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0D4A3E] flex items-center justify-center shrink-0 transition"
               title="Volver al detalle del laboratorio">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M19 12H5"/><path d="m12 19-7-7 7-7"/></svg>
            </a>
            <div class="w-12 h-12 rounded-xl bg-[#0D4A3E] text-white font-mono font-black text-sm flex items-center justify-center shrink-0">
                {{ $sala['codigo'] }}
            </div>
            <div>
                <h1 class="text-xl font-black text-[#0C3B32]">Peticiones de Laboratorio · {{ $sala['etiqueta_mapa'] }} ({{ $sala['codigo'] }})</h1>
                <p class="text-xs text-[#526E68] mt-0.5">
                    Equipos disponibles actualmente: <strong class="text-[#047857] font-mono">{{ $sala['libres'] }}/{{ $sala['total'] }}</strong>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('public.salas.detalle', ['lab' => $sala['codigo']]) }}"
               class="px-4 py-2 rounded-xl bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] text-xs font-extrabold transition">
                Equipos y Descripción
            </a>
            <a href="{{ route('public.salas.peticiones', ['lab' => $sala['codigo']]) }}"
               class="px-4 py-2 rounded-xl bg-[#0D4A3E] text-white text-xs font-extrabold shadow-xs">
                Peticiones de laboratorio
            </a>
            <a href="{{ route('public.salas.reportes', ['lab' => $sala['codigo']]) }}"
               class="px-4 py-2 rounded-xl bg-[#FFF1F2] hover:bg-[#FFE4E6] text-[#BE123C] border border-[#FECDD3] text-xs font-extrabold transition">
                Reportes de fallas
            </a>
        </div>
    </div>

    {{-- Instrucciones claras para solicitar laboratorio --}}
    <div class="rounded-2xl border border-[#A7F3D0] bg-[#ECFDF5] p-5 text-xs text-[#0C3B32] space-y-2">
        <span class="font-extrabold uppercase tracking-wider text-[11px] text-[#047857] block">Cómo solicitar laboratorio</span>
        <p class="leading-relaxed">
            <strong>1.</strong> Revisa los bloques horarios ocupados de <strong>{{ $sala['etiqueta_mapa'] }} ({{ $sala['codigo'] }})</strong> en esta página o en el horario semanal.<br>
            <strong>2.</strong> Si eres <strong>Docente</strong>, inicia sesión para <strong>Solicitar laboratorio</strong> por fecha específica o enviar tu solicitud de horario fijo permanente para aprobación del Administrador.<br>
            <strong>3.</strong> Si eres <strong>Alumno</strong>, inicia sesión para apartar un equipo disponible individual en horario libre.
        </p>
        <div class="pt-2 flex flex-wrap items-center gap-3">
            @auth
                <a href="{{ Auth::user()->dashboardRoute() }}"
                   class="px-4 py-2.5 rounded-xl bg-[#4E9A8B] hover:bg-[#3F8275] text-white font-extrabold text-xs inline-flex items-center gap-2 transition shadow-xs">
                    <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Solicitar laboratorio</span>
                </a>
            @else
                <button type="button"
                        onclick="if (document.getElementById('login-forzoso-pc')) document.getElementById('login-forzoso-pc').textContent = '{{ $sala['codigo'] }}'; if (window.LabTIUI) window.LabTIUI.openModal('modal-login-forzoso');"
                        class="px-4 py-2.5 rounded-xl bg-[#4E9A8B] hover:bg-[#3F8275] text-white font-extrabold text-xs inline-flex items-center gap-2 transition shadow-xs cursor-pointer">
                    <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Solicitar laboratorio</span>
                </button>
                <a href="{{ route('register') }}"
                   class="px-4 py-2.5 rounded-xl bg-white hover:bg-[#F8FBFA] text-[#113831] border border-[#C6E4DC] font-extrabold text-xs inline-flex items-center gap-2 transition">
                    <span>Registrarse</span>
                </a>
            @endauth
            <a href="{{ route('public.horarios', ['laboratorio_id' => $sala['id']]) }}"
               class="px-4 py-2.5 rounded-xl bg-white hover:bg-[#F8FBFA] text-[#0D4A3E] border border-[#DCEAE5] font-extrabold text-xs inline-flex items-center gap-2 transition">
                <span>Abrir horario semanal de {{ $sala['codigo'] }}</span>
            </a>
        </div>
    </div>

    {{-- Horarios ocupados y peticiones confirmadas de este laboratorio --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl border border-[#DCEAE5] bg-white p-5 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-[#0C3B32]">Clases Fijas Aprobadas en {{ $sala['codigo'] }}</h2>
            @if(count($horariosLab) > 0)
                <div class="space-y-2">
                    @foreach($horariosLab as $hf)
                        <div class="p-3 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-extrabold text-[#0C3B32] truncate">{{ $hf['materia'] }}</p>
                                <p class="text-[#B45309] truncate">{{ $hf['docente_nombre'] }} &middot; Grupo {{ $hf['grupo'] }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-white border border-[#FDE68A] font-mono text-[11px] font-extrabold text-[#B45309] shrink-0">
                                {{ $hf['dia_nombre'] }} {{ $hf['rango'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-[#526E68] py-4">No hay clases fijas registradas en este laboratorio.</p>
            @endif
        </div>

        <div class="rounded-2xl border border-[#DCEAE5] bg-white p-5 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-[#0C3B32]">Peticiones de Laboratorio Confirmadas ({{ $sala['codigo'] }})</h2>
            @if(count($reservasLab) > 0)
                <div class="space-y-2">
                    @foreach($reservasLab as $ev)
                        <div class="p-3 rounded-xl border border-[#BAE6FD] bg-[#F0F9FF] flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-extrabold text-[#0C3B32] truncate">{{ $ev['materia'] }}</p>
                                <p class="text-[#0284C7] truncate">{{ $ev['docente_nombre'] }} &middot; {{ $ev['fecha_label'] }}</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-white border border-[#BAE6FD] font-mono text-[11px] font-extrabold text-[#0284C7] shrink-0">
                                {{ $ev['rango'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-[#526E68] py-4">No hay peticiones eventuales registradas actualmente para {{ $sala['codigo'] }}.</p>
            @endif
        </div>
    </div>
</div>
@endsection
