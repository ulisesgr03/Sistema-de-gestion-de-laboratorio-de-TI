@extends('layouts.public')
@section('title', 'Reportes de Fallas · ' . ($sala['etiqueta_mapa'] ?? 'Lab') . ' (' . $sala['codigo'] . ')')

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
            <div class="w-12 h-12 rounded-xl bg-[#BE123C] text-white font-mono font-black text-sm flex items-center justify-center shrink-0">
                {{ $sala['codigo'] }}
            </div>
            <div>
                <h1 class="text-xl font-black text-[#0C3B32]">Reportes de Fallas · {{ $sala['etiqueta_mapa'] }} ({{ $sala['codigo'] }})</h1>
                <p class="text-xs text-[#526E68] mt-0.5">
                    Apartado independiente para registrar y consultar incidencias técnicas de {{ $sala['codigo'] }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('public.salas.detalle', ['lab' => $sala['codigo']]) }}"
               class="px-4 py-2 rounded-xl bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] text-xs font-extrabold transition">
                Equipos y Descripción
            </a>
            <a href="{{ route('public.salas.peticiones', ['lab' => $sala['codigo']]) }}"
               class="px-4 py-2 rounded-xl bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] text-xs font-extrabold transition">
                Peticiones de laboratorio
            </a>
            <a href="{{ route('public.salas.reportes', ['lab' => $sala['codigo']]) }}"
               class="px-4 py-2 rounded-xl bg-[#BE123C] text-white text-xs font-extrabold shadow-xs">
                Reportes de fallas
            </a>
        </div>
    </div>

    {{-- Instrucciones breves --}}
    <div class="rounded-2xl border border-[#FECDD3] bg-[#FFF1F2] p-4 text-xs text-[#BE123C] flex items-start gap-2.5">
        <span class="px-2.5 py-0.5 rounded-full bg-white border border-[#FECDD3] font-extrabold text-[10px] uppercase shrink-0">Instrucciones</span>
        <span>Selecciona el número de equipo (<strong>PC-01</strong> a <strong>PC-20</strong>), indica tu matrícula institucional y describe la falla observada para que el Encargado de Laboratorio la atienda.</span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Formulario de reporte de fallas del laboratorio --}}
        <div class="lg:col-span-7 rounded-2xl border border-[#DCEAE5] bg-white p-6 shadow-xs">
            <h2 class="text-sm font-extrabold text-[#0C3B32] pb-3 border-b border-[#DCEAE5]">
                Registrar Nuevo Reporte de Falla en {{ $sala['etiqueta_mapa'] }} ({{ $sala['codigo'] }})
            </h2>
            @auth
            <form method="POST" action="{{ route('public.averia.store') }}" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="sala" value="{{ $sala['codigo'] }}">
                @php $esDocenteRep = Auth::user()->primaryRoleSlug() === 'docente'; @endphp
                <div class="grid grid-cols-1 {{ $esDocenteRep ? '' : 'sm:grid-cols-2' }} gap-4">
                    @if(!$esDocenteRep)
                    <div>
                        <label class="block text-xs font-bold uppercase mb-1 text-[#526E68]">Matrícula / Identificador *</label>
                        <input type="text" name="matricula" required value="{{ Auth::user()->matricula ?? Auth::user()->email }}" placeholder="Ej. 252789"
                               class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                    </div>
                    @endif
                    <div>
                        <label class="block text-xs font-bold uppercase mb-1 text-[#526E68]">Nombre del Reportante *</label>
                        <input type="text" name="nombre" required value="{{ Auth::user()->name }}" placeholder="Nombre completo"
                               class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase mb-1 text-[#526E68]">Equipo (PC-01 a PC-20) *</label>
                        <select name="pc" class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-bold text-[#0D4A3E]">
                            @for($i = 1; $i <= 20; $i++)
                                @php $pcCode = sprintf('PC-%02d', $i); @endphp
                                <option value="{{ $pcCode }}" {{ ($pcSeleccionada ?? 'PC-01') === $pcCode ? 'selected' : '' }}>{{ $pcCode }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase mb-1 text-[#526E68]">Categoría de Falla *</label>
                        <select name="motivo" class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32]">
                            <option value="Hardware">Hardware / No enciende</option>
                            <option value="Periféricos">Periféricos / Monitor / Teclado</option>
                            <option value="Software">Software / Sistema Operativo</option>
                            <option value="Red">Conectividad de Red</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase mb-1 text-[#526E68]">Descripción de la Falla *</label>
                    <textarea name="causa" rows="3" required placeholder="Describe el problema detectado en el equipo..."
                              class="w-full p-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]"></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#BE123C] hover:bg-[#9F1239] text-white text-xs font-extrabold cursor-pointer transition shadow-xs">
                        Enviar Reporte de Falla
                    </button>
                </div>
            </form>
            @else
            <div class="mt-4 p-5 rounded-xl border border-[#C6E4DC] bg-[#EDF7F4] space-y-3">
                <div class="flex items-start gap-3">
                    <span class="w-10 h-10 rounded-xl bg-white border border-[#C6E4DC] text-[#113831] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <div>
                        <p class="text-sm font-extrabold text-[#113831]">Inicia sesión para apartar una estación o solicitar un laboratorio</p>
                        <p class="text-xs text-[#3E635B] mt-1">Para levantar un reporte de falla técnica necesitas autenticarte con tu cuenta institucional.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    <a href="{{ route('login', ['motivo' => 'reservar']) }}" class="px-4 py-2 rounded-xl bg-[#4E9A8B] hover:bg-[#3F8275] text-white text-xs font-extrabold transition">Iniciar sesión</a>
                    <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl bg-white hover:bg-[#F8FBFA] text-[#113831] border border-[#C6E4DC] text-xs font-extrabold transition">Registrarse</a>
                </div>
            </div>
            @endauth
        </div>

        {{-- Listado de reportes activos en este laboratorio --}}
        <div class="lg:col-span-5 rounded-2xl border border-[#DCEAE5] bg-white p-6 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-[#0C3B32] pb-3 border-b border-[#DCEAE5]">
                Fallas en Revisión ({{ $sala['codigo'] }})
            </h2>
            @if($incidenciasLab->count() > 0)
                <div class="space-y-2.5">
                    @foreach($incidenciasLab as $inc)
                        <div class="p-3.5 rounded-xl border border-[#FECDD3] bg-[#FFF1F2] text-xs space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-extrabold text-[#BE123C]">{{ $inc->titulo }}</span>
                                <span class="px-2 py-0.5 rounded bg-white border border-[#FECDD3] font-mono text-[10px] font-bold text-[#BE123C]">
                                    {{ strtoupper(str_replace('_', ' ', $inc->estado)) }}
                                </span>
                            </div>
                            <p class="text-[#526E68] text-[11px] leading-snug">{{ $inc->descripcion }}</p>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-[#526E68] py-4">Actualmente no hay reportes de fallas abiertos registrados en base de datos para {{ $sala['codigo'] }}.</p>
            @endif
        </div>
    </div>
</div>
@endsection
