@extends('layouts.public')
@section('title', 'Laboratorios · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
@php
    $totalPcs      = array_sum(array_column($laboratorios, 'total'));
    $totalLibres   = array_sum(array_column($laboratorios, 'libres'));
    $totalOcup     = array_sum(array_column($laboratorios, 'ocupadas'));
    $totalMant     = array_sum(array_column($laboratorios, 'mantenimiento'));
    $totalConCanon = count(array_filter($laboratorios, fn($l) => !empty($l['canon'])));
@endphp

{{-- ── ENCABEZADO HERO ── --}}
<div class="gl-hero-banner relative overflow-hidden rounded-2xl mb-5 p-6 sm:p-7">
    <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-6">
        <div class="max-w-2xl">
            <div class="flex flex-wrap items-center gap-2.5 mb-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider border border-white/25 bg-white/15 text-[#A7F3D0]">
                    <span class="w-2 h-2 rounded-full bg-[#34D399] animate-pulse"></span>
                    Listado de Laboratorios
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                Laboratorios (L-01 a L-10)
            </h1>
            <p class="text-xs text-[#D1FAE5] mt-1.5 leading-relaxed">
                Selecciona cualquier laboratorio de la lista para abrir su detalle de equipos y acceder por separado a las peticiones de laboratorio o reportes de fallas.
            </p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 shrink-0">
            <div class="gl-hero-kpi px-4 py-3 rounded-xl flex items-center gap-3">
                <div>
                    <p class="text-xl font-black leading-none font-mono text-white">{{ count($laboratorios) }}</p>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider mt-1 text-[#D1FAE5]">Laboratorios</p>
                </div>
            </div>
            <div class="gl-hero-kpi px-4 py-3 rounded-xl flex items-center gap-3">
                <div>
                    <p class="text-xl font-black leading-none font-mono text-[#6EE7B7]" data-total-count="disponible">{{ $totalLibres }}</p>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider mt-1 text-[#A7F3D0]">Equipos disponibles</p>
                </div>
            </div>
            <div class="gl-hero-kpi px-4 py-3 rounded-xl flex items-center gap-3">
                <div>
                    <p class="text-xl font-black leading-none font-mono text-[#FDE68A]" data-total-count="ocupado">{{ $totalOcup }}</p>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider mt-1 text-[#FDE68A]/90">Equipos ocupados</p>
                </div>
            </div>
            <div class="gl-hero-kpi px-4 py-3 rounded-xl flex items-center gap-3">
                <div>
                    <p class="text-xl font-black leading-none font-mono text-[#FDA4AF]" data-total-count="mantenimiento">{{ $totalMant }}</p>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider mt-1 text-[#FDA4AF]/90">En revisión</p>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── INSTRUCCIONES BREVES DE USO ── --}}
<div class="rounded-2xl border border-[#DCEAE5] bg-white p-4 mb-5 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs text-[#526E68]">
    <div class="flex items-start sm:items-center gap-2.5">
        <span class="px-2.5 py-0.5 rounded-full bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] font-extrabold text-[10px] uppercase shrink-0">Instrucciones</span>
        <span><strong>1.</strong> Filtra o busca una sala y presiona un laboratorio para abrir su detalle. <strong>2.</strong> En <strong>Equipos y Descripción</strong> consulta los <strong>equipos disponibles</strong> (PC-01 a PC-20). <strong>3.</strong> Abre la pestaña <strong>Peticiones de laboratorio</strong> y presiona <strong>Solicitar laboratorio</strong> con tu cuenta institucional, o usa <strong>Reportes de fallas</strong> para registrar averías.</span>
    </div>
</div>

{{-- ── BARRA DE FILTRO RÁPIDO ── --}}
<div class="border border-[#DCEAE5] bg-white mb-6 py-3.5 px-4 sm:px-5 rounded-2xl shadow-xs">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-extrabold uppercase tracking-wider mr-1 text-[#0C3B32]">Filtrar:</span>
            <button type="button" onclick="filtrarSalas('todos')" id="btn-todos"
                    class="filtro-btn active text-xs font-bold px-3.5 py-1.5 rounded-full border transition-all cursor-pointer">
                Todos ({{ count($laboratorios) }})
            </button>
            <button type="button" onclick="filtrarSalas('disponible')" id="btn-disponible"
                    class="filtro-btn text-xs font-semibold px-3.5 py-1.5 rounded-full border transition-all cursor-pointer">
                Con equipos disponibles
            </button>
            <button type="button" onclick="filtrarSalas('canon')" id="btn-canon"
                    class="filtro-btn text-xs font-semibold px-3.5 py-1.5 rounded-full border transition-all cursor-pointer">
                Con cañón ({{ $totalConCanon }})
            </button>
            <span id="salas-contador-resultados" class="px-3 py-1 rounded-full bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] font-mono text-[11px] font-extrabold">
                {{ count($laboratorios) }} de {{ count($laboratorios) }} laboratorios
            </span>
        </div>

        <div class="relative w-full lg:w-72">
            <svg class="w-3.5 h-3.5 text-[#526E68] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
            </svg>
            <input type="search"
                   id="input-buscar-salas"
                   oninput="aplicarFiltrosSalas()"
                   placeholder="Buscar Lab 1, L-01, Planta Baja..."
                   autocomplete="off"
                   class="w-full h-9 pl-9 pr-4 rounded-full border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E] focus:bg-white">
        </div>
    </div>
</div>

{{-- ── LISTA LIMPIA DE LOS 10 LABORATORIOS ── --}}
<div class="pb-12">
    <div id="salas-sin-resultados" class="hidden rounded-2xl border border-[#DCEAE5] bg-white p-8 text-center mb-6 shadow-xs flex-col items-center justify-center">
        <p class="text-sm font-extrabold text-[#0C3B32]">No se encontraron laboratorios con ese filtro.</p>
        <button type="button" onclick="limpiarBusquedaSalas(); filtrarSalas('todos');"
                class="mt-3 px-4 py-2 rounded-full bg-[#0D4A3E] text-white text-xs font-extrabold cursor-pointer">
            Mostrar todos
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="grid-salas">
        @foreach($laboratorios as $lab)
            @php
                $enClase = ($lab['en_sesion_docente'] ?? false) || in_array($lab['tipo'] ?? '', ['clase', 'taller']) || str_contains(strtolower($lab['estado_badge'] ?? ''), 'clase');
                $librLab = (int)($lab['libres'] ?? 0);
                $totalLab = max(1, (int)($lab['total'] ?? 20));
                $esDisponible = $librLab > 0 && !$enClase;
                $tieneCanon = !empty($lab['canon']);

                $statusCls = $enClase
                    ? 'bg-[#FFFBEB] text-[#B45309] border-[#FDE68A]'
                    : 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]';
                $dotCol = $enClase ? '#F59E0B' : '#10B981';

                $searchBlob = strtolower(implode(' ', [
                    $lab['codigo'] ?? '',
                    $lab['etiqueta_mapa'] ?? '',
                    $lab['nombre'] ?? '',
                    $lab['planta'] ?? '',
                    $lab['ubicacion'] ?? '',
                ]));
            @endphp

            <a href="{{ route('public.salas.detalle', ['lab' => $lab['codigo']]) }}"
               class="sala-card group p-5 rounded-2xl border border-[#DCEAE5] bg-white flex items-center justify-between gap-4 shadow-xs hover:border-[#0D4A3E] transition-all"
               data-disponible="{{ $esDisponible ? '1' : '0' }}"
               data-canon="{{ $tieneCanon ? '1' : '0' }}"
               data-search="{{ $searchBlob }}">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="w-12 h-12 rounded-xl bg-[#0D4A3E] text-white font-mono font-black text-sm flex items-center justify-center shrink-0 shadow-2xs">
                        {{ $lab['codigo'] }}
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">
                                {{ $lab['etiqueta_mapa'] ?? ('Lab ' . $lab['id']) }}
                                <span class="font-mono text-xs font-bold text-[#526E68]">({{ $lab['codigo'] }})</span>
                            </h2>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full border {{ $statusCls }}">
                                <span class="w-1.5 h-1.5 rounded-full" style="background: {{ $dotCol }};"></span>
                                {{ $enClase ? 'En sesión' : 'Disponible' }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[#526E68] mt-1">
                            <span>{{ $lab['planta'] ?? 'Planta Baja' }}</span>
                            <span>&middot;</span>
                            <span class="font-bold text-[#047857]">Equipos disponibles: <strong class="font-mono">{{ $librLab }}/{{ $totalLab }}</strong></span>
                            @if($tieneCanon)
                                <span>&middot;</span>
                                <span class="text-[#0284C7] font-semibold">Cañón activo</span>
                            @endif
                        </div>
                    </div>
                </div>

                <span class="px-3.5 py-2 rounded-xl bg-[#F8FBFA] group-hover:bg-[#0D4A3E] text-[#0D4A3E] group-hover:text-white border border-[#DCEAE5] text-xs font-extrabold inline-flex items-center gap-1.5 shrink-0 transition-colors">
                    <span>Abrir</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </span>
            </a>
        @endforeach
    </div>
</div>

<style>
.filtro-btn { background: #F8FAFC; color: #526E68; border-color: #DCEAE5; }
.filtro-btn:hover { background: #EFF7F4; color: #0C3B32; border-color: #A7F3D0; }
.filtro-btn.active { background: #0D4A3E; color: #FFFFFF; border-color: #0D4A3E; }
</style>

<script>
window.__filtroSalasActual = 'todos';

function filtrarSalas(tipo) {
    window.__filtroSalasActual = tipo || 'todos';
    document.querySelectorAll('.filtro-btn').forEach(b => b.classList.remove('active'));
    const activeBtn = document.getElementById('btn-' + window.__filtroSalasActual);
    if (activeBtn) activeBtn.classList.add('active');
    aplicarFiltrosSalas();
}

function aplicarFiltrosSalas() {
    const tipo = window.__filtroSalasActual || 'todos';
    const input = document.getElementById('input-buscar-salas');
    const query = (input ? input.value : '').trim().toLowerCase();
    const cards = document.querySelectorAll('.sala-card');
    let visibles = 0;

    cards.forEach(card => {
        let pasaTipo = true;
        if (tipo === 'disponible') pasaTipo = card.dataset.disponible === '1';
        else if (tipo === 'canon') pasaTipo = card.dataset.canon === '1';

        let pasaBusqueda = true;
        if (query.length > 0) {
            const haystack = (card.dataset.search || '') + ' ' + (card.textContent || '').toLowerCase();
            pasaBusqueda = haystack.includes(query);
        }

        const mostrar = pasaTipo && pasaBusqueda;
        card.style.display = mostrar ? '' : 'none';
        if (mostrar) visibles++;
    });

    const counterEl = document.getElementById('salas-contador-resultados');
    if (counterEl) counterEl.textContent = visibles + ' de ' + cards.length + ' laboratorios';

    const emptyEl = document.getElementById('salas-sin-resultados');
    if (emptyEl) {
        emptyEl.classList.toggle('hidden', visibles > 0);
        emptyEl.classList.toggle('flex', visibles === 0);
    }
    return visibles;
}

function limpiarBusquedaSalas() {
    const input = document.getElementById('input-buscar-salas');
    if (input) input.value = '';
    aplicarFiltrosSalas();
}
</script>
@endsection
