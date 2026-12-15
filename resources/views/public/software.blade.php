@extends('layouts.public')

@section('title', 'Catálogo de Software e Instrumental · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
@php
    $catalogoList = $catalogo ?? [];
    $categoriasList = $categorias ?? [];
@endphp

{{-- ── ENCABEZADO HERO CON ILUSTRACIÓN VECTORIAL SVG ── --}}
<div class="gl-hero-banner relative overflow-hidden rounded-2xl mb-6 p-6 sm:p-7">
    {{-- Ilustración SVG decorativa sutil en la esquina derecha (capas de código y nodos tecnológicos) --}}
    <svg class="pointer-events-none select-none absolute -right-4 -top-6 w-80 h-56 opacity-20 text-[#A7F3D0]" viewBox="0 0 320 200" fill="none" aria-hidden="true">
        <rect x="130" y="26" width="152" height="96" rx="12" stroke="#10B981" stroke-width="2.2" fill="#0D4A3E" fill-opacity="0.35"/>
        <circle cx="148" cy="42" r="4" fill="#10B981"/>
        <circle cx="162" cy="42" r="4" fill="#A7F3D0"/>
        <circle cx="176" cy="42" r="4" fill="#DCEAE5"/>
        <path d="M168 72 L154 84 L168 96 M212 72 L226 84 L212 96 M196 66 L184 102" stroke="#A7F3D0" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
        <circle cx="72" cy="52" r="6" fill="#10B981"/>
        <circle cx="94" cy="136" r="7" fill="#A7F3D0"/>
        <path d="M72 52 L130 62 M94 136 L142 122" stroke="#A7F3D0" stroke-width="1.5" stroke-dasharray="4 4"/>
    </svg>

    <div class="relative z-10 flex flex-wrap items-center justify-between gap-5">
        <div class="max-w-2xl">
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider border border-white/25 bg-white/15 text-[#A7F3D0] backdrop-blur-xs">
                    <span class="w-2 h-2 rounded-full bg-[#34D399]"></span>
                    Homologación de Entornos Técnicos
                </span>
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#A7F3D0]/90">
                    {{ config('app.institution_full', 'Gestión de Laboratorios · Ingeniería en Sistemas') }}
                </span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                Catálogo de Software Licenciado y Open Source
            </h1>
        </div>

        <button type="button"
                onclick="window.SoftwareCatalogo.abrirModalSolicitud('')"
                class="gl-hero-kpi px-4 py-3 rounded-xl text-white font-black text-xs inline-flex items-center gap-2 hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
            <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
            <span>Solicitar Software / Actualización</span>
        </button>
    </div>
</div>

<section class="pb-12">

    {{-- ── INSTRUCCIONES BREVES DE USO ── --}}
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-4 mb-5 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs text-[#526E68]">
        <div class="flex items-start sm:items-center gap-2.5">
            <span class="px-2.5 py-0.5 rounded-full bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] font-extrabold text-[10px] uppercase shrink-0">Instrucciones</span>
            <span>Filtra por categoría o busca cualquier programa, haz clic en su tarjeta para consultar requisitos y versiones, o presiona las etiquetas de sala (ej. <strong>L-01</strong>) para ver sus equipos disponibles. Los <strong>Docentes</strong> pueden solicitar instalación o actualización desde el botón superior.</span>
        </div>
    </div>

    {{-- ── BARRA DE FILTROS Y BUSCADOR INSTANTÁNEO EN VIVO ──────────────────── --}}
    <div class="rounded-2xl border border-surface-container-highest p-6 mb-6 bg-surface-container-lowest shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            {{-- Filtros por Categoría en vivo --}}
            <div class="flex flex-wrap items-center gap-1.5" id="sw-filtros-cat">
                <button type="button"
                        data-sw-cat="todos"
                        onclick="filtrarSoftwareCat('todos', true)"
                        class="sw-cat-btn px-3.5 py-1.5 rounded-xl text-xs font-extrabold border hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer bg-primary text-white border-primary shadow-xs">
                    Todos ({{ count($catalogoList) }})
                </button>
                @foreach($categoriasList as $cat)
                    <button type="button"
                            data-sw-cat="{{ strtolower($cat) }}"
                            onclick="filtrarSoftwareCat('{{ strtolower($cat) }}', true)"
                            class="sw-cat-btn px-3.5 py-1.5 rounded-xl text-xs font-bold border hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer bg-surface-container-low text-on-surface-variant border-surface-container-highest hover:bg-surface-container hover:text-on-surface">
                        {{ $cat }}
                    </button>
                @endforeach
                <span id="sw-contador-resultados" class="px-3 py-1 rounded-full bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] font-mono text-[11px] font-extrabold">
                    {{ count($catalogoList) }} de {{ count($catalogoList) }} paquetes
                </span>
            </div>

            {{-- Buscador en vivo --}}
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <input type="search"
                       id="input-buscar-sw"
                       value="{{ $busqueda ?? '' }}"
                       oninput="aplicarFiltrosSoftware()"
                       placeholder="Buscar aplicación, fabricante o sala..."
                       class="h-9 flex-1 sm:w-64 px-3.5 rounded-xl border border-outline-variant bg-surface-container-low text-xs font-semibold text-on-surface focus:outline-none focus:border-primary focus:bg-surface-container-lowest transition-colors">
                <button type="button"
                        onclick="limpiarFiltrosSoftware()"
                        class="h-9 px-3.5 text-[#0D4A3E] bg-[#ECFDF5] border border-[#A7F3D0] font-black rounded-xl text-xs cursor-pointer hover:-translate-y-0.5 active:scale-95 transition-all duration-150">
                    Limpiar
                </button>
            </div>
        </div>
    </div>

    {{-- Estado vacío (Empty State) con ilustración SVG w-28 h-28 --}}
    <div id="software-sin-resultados" class="hidden rounded-2xl border border-[#DCEAE5] bg-white p-8 text-center mb-6 shadow-xs flex-col items-center justify-center">
        <svg class="w-28 h-28 mx-auto mb-3" viewBox="0 0 120 120" fill="none" aria-hidden="true">
            <circle cx="60" cy="60" r="50" fill="#ECFDF5" stroke="#DCEAE5" stroke-width="2"/>
            <rect x="26" y="32" width="62" height="44" rx="8" fill="#FFFFFF" stroke="#0D4A3E" stroke-width="2.5"/>
            <path d="M46 48 L38 54 L46 60 M64 48 L72 54 L64 60" stroke="#10B981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="80" cy="72" r="15" fill="#A7F3D0" fill-opacity="0.45" stroke="#10B981" stroke-width="2.8"/>
            <line x1="91" y1="83" x2="102" y2="94" stroke="#0D4A3E" stroke-width="3.5" stroke-linecap="round"/>
        </svg>
        <p class="text-base font-extrabold text-[#0C3B32]">No se encontraron paquetes de software con ese criterio</p>
        <button type="button"
                onclick="limpiarFiltrosSoftware()"
                class="mt-3 px-4 py-2 rounded-full bg-[#0D4A3E] text-white text-xs font-extrabold hover:bg-[#09352C] hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer inline-flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
            <span>Limpiar filtros</span>
        </button>
    </div>

    {{-- ── CUADRÍCULA DE TARJETAS INTERACTIVAS DE SOFTWARE ────────────────── --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" id="grid-software-cards">
        @foreach($catalogoList as $idx => $sw)
            @php
                $esActualizado = ($sw['estado_version'] ?? 'Actualizado') === 'Actualizado';
                $accentIdx = $idx % 4;
                $accentMap = [
                    0 => ['left' => 'border-l-[#14B8A6]', 'icon' => 'bg-[#CCFBF1] border-[#5EEAD4]', 'dot' => '#14B8A6', 'div' => 'border-[#14B8A6]/45'],
                    1 => ['left' => 'border-l-[#10B981]', 'icon' => 'bg-[#D1FAE5] border-[#6EE7B7]', 'dot' => '#10B981', 'div' => 'border-[#10B981]/45'],
                    2 => ['left' => 'border-l-[#0EA5E9]', 'icon' => 'bg-[#E0F2FE] border-[#7DD3FC]', 'dot' => '#0EA5E9', 'div' => 'border-[#0EA5E9]/45'],
                    3 => ['left' => 'border-l-[#64748B]', 'icon' => 'bg-[#DBEAFE] border-[#94A3B8]', 'dot' => '#64748B', 'div' => 'border-[#64748B]/45'],
                ];
                $acc = $accentMap[$accentIdx];
                $swBlob = strtolower(implode(' ', [
                    $sw['nombre'] ?? '',
                    $sw['categoria'] ?? '',
                    $sw['fabricante'] ?? '',
                    implode(' ', $sw['labs'] ?? []),
                ]));
            @endphp
            <article onclick="window.SoftwareCatalogo.abrirDetalle({{ $idx }})"
                     data-sw-card="1"
                     data-sw-categoria="{{ strtolower($sw['categoria'] ?? '') }}"
                     data-sw-search="{{ $swBlob }}"
                     class="group rounded-2xl border border-[#99D5C9] border-l-[4px] {{ $acc['left'] }} p-5 flex flex-col justify-between gap-4 hover:-translate-y-0.5 transition-all duration-150 cursor-pointer hover:border-[#14B8A6] bg-white shadow-sm hover:shadow-md">
                <div class="space-y-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-2xl flex items-center justify-center border {{ $acc['icon'] }} p-2 shrink-0 shadow-2xs transition-transform group-hover:scale-105">
                                <img src="{{ $sw['logo'] ?? asset('images/software/vscode.svg') }}"
                                     alt="{{ $sw['nombre'] }}"
                                     class="w-full h-full object-contain select-none">
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full shrink-0" style="background: {{ $acc['dot'] }};"></span>
                                    <h2 class="text-sm sm:text-base font-black truncate text-[#0C3B32] group-hover:text-[#0F766E] transition-colors">{{ $sw['nombre'] }}</h2>
                                </div>
                                <span class="text-[11px] font-semibold block truncate text-[#526E68] mt-0.5">
                                    {{ $sw['categoria'] }} · {{ $sw['fabricante'] }}
                                </span>
                            </div>
                        </div>

                        @if($esActualizado)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full border border-[#6EE7B7] text-[10px] font-extrabold shrink-0 bg-[#D1FAE5] text-[#065F46]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>
                                Actualizado
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full border border-[#7DD3FC] text-[10px] font-extrabold shrink-0 bg-[#E0F2FE] text-[#0369A1]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#0EA5E9]"></span>
                                Update disp.
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-3 p-3 rounded-xl border border-[#99D5C9]/70 text-xs bg-[#F0FDFA]">
                        <div>
                            <span class="text-[10px] font-bold uppercase block text-[#526E68]">En Labs</span>
                            <span class="font-mono font-extrabold text-[#0C3B32]">v{{ $sw['version'] }}</span>
                        </div>
                        <div class="pl-3 border-l-2 {{ $acc['div'] }}">
                            <span class="text-[10px] font-bold uppercase block text-[#526E68]">Oficial Reciente</span>
                            <span class="font-mono font-extrabold {{ $esActualizado ? 'text-[#065F46]' : 'text-[#0369A1]' }}">v{{ $sw['version_oficial'] ?? $sw['version'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-[#99D5C9]/60 flex items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1" onclick="event.stopPropagation();">
                        @foreach($sw['labs'] as $labCode)
                            <button type="button"
                                    data-open-map="{{ $labCode }}"
                                    class="px-2 py-0.5 rounded-full border border-[#5EEAD4] text-[10px] font-mono font-extrabold hover:-translate-y-0.5 transition-all duration-150 bg-[#CCFBF1] hover:bg-[#0D9488] text-[#0F766E] hover:text-white cursor-pointer">
                                {{ $labCode }}
                            </button>
                        @endforeach
                    </div>

                    <span class="px-2.5 py-1 rounded-lg bg-[#CCFBF1] group-hover:bg-[#0D9488] text-[#0F766E] group-hover:text-white text-[11px] font-extrabold inline-flex items-center gap-1 shrink-0 transition-colors">
                        <span>Detalles</span>
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </span>
                </div>
            </article>
        @endforeach
    </div>
</section>

<script>
window.__swCatActual = 'todos';
function filtrarSoftwareCat(cat, notify = false) {
    window.__swCatActual = cat || 'todos';
    document.querySelectorAll('.sw-cat-btn').forEach(btn => {
        const active = btn.dataset.swCat === window.__swCatActual;
        btn.className = active
            ? 'sw-cat-btn px-3.5 py-1.5 rounded-xl text-xs font-extrabold border hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer bg-primary text-white border-primary shadow-xs'
            : 'sw-cat-btn px-3.5 py-1.5 rounded-xl text-xs font-bold border hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer bg-surface-container-low text-on-surface-variant border-surface-container-highest hover:bg-surface-container hover:text-on-surface';
    });
    aplicarFiltrosSoftware();
}
function aplicarFiltrosSoftware() {
    const cat = window.__swCatActual || 'todos';
    const input = document.getElementById('input-buscar-sw');
    const q = (input ? input.value : '').trim().toLowerCase();
    const cards = document.querySelectorAll('[data-sw-card]');
    let visibles = 0;
    cards.forEach(card => {
        const okCat = cat === 'todos' || card.dataset.swCategoria === cat;
        const okQ = !q || (card.dataset.swSearch || '').includes(q);
        const show = okCat && okQ;
        card.style.display = show ? '' : 'none';
        if (show) {
            card.classList.remove('bm-reveal');
            void card.offsetWidth;
            card.classList.add('bm-reveal');
            visibles++;
        }
    });
    const cnt = document.getElementById('sw-contador-resultados');
    if (cnt) cnt.textContent = visibles + ' de ' + cards.length + ' paquetes';
    const emptyEl = document.getElementById('software-sin-resultados');
    if (emptyEl) {
        emptyEl.classList.toggle('hidden', visibles > 0);
        emptyEl.classList.toggle('flex', visibles === 0);
    }
    return visibles;
}
function limpiarFiltrosSoftware() {
    const input = document.getElementById('input-buscar-sw');
    if (input) input.value = '';
    filtrarSoftwareCat('todos', true);
}
</script>

{{-- ── MODAL INTERACTIVO DE VERSIÓN MÁS RECIENTE Y DETALLES TÉCNICOS ──────── --}}
<div id="modal-detalle-software" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#0C3B32]/60 backdrop-blur-sm">
    <div class="w-full max-w-2xl rounded-2xl border border-surface-container-highest overflow-hidden shadow-2xl bg-surface-container-lowest text-on-surface">
        <div class="px-6 py-4 border-b border-surface-container-highest flex items-center justify-between gap-3 bg-surface-container-low">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-14 h-14 rounded-xl border border-surface-container-highest p-2 flex items-center justify-center shrink-0 bg-surface-container-lowest shadow-xs">
                    <img id="md-sw-logo" src="{{ asset('images/software/vscode.svg') }}" alt="Logo Software" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-lg font-extrabold text-on-surface" id="md-sw-nombre">Visual Studio Code</h3>
                        <span id="md-sw-badge" class="px-2.5 py-0.5 rounded-md text-xs font-extrabold border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]">Actualizado</span>
                    </div>
                    <span class="text-xs block mt-0.5 text-outline" id="md-sw-meta">Desarrollo · Microsoft · Open Source MIT</span>
                </div>
            </div>
            <button type="button" onclick="window.SoftwareCatalogo.closeModal('modal-detalle-software')"
                    class="w-8 h-8 rounded-lg border border-surface-container-highest flex items-center justify-center shrink-0 cursor-pointer bg-surface-container text-on-surface-variant hover:text-on-surface">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>

        <div class="px-6 py-5 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-3.5 rounded-xl border border-surface-container-highest bg-surface-container-low">
                <div class="p-2.5 rounded-lg border border-surface-container-highest bg-surface-container-lowest">
                    <span class="text-[10px] font-bold uppercase block text-outline">Versión en Labs</span>
                    <span class="text-base font-mono font-extrabold mt-0.5 block text-on-surface" id="md-sw-ver-inst">v1.97</span>
                </div>
                <div class="p-2.5 rounded-lg border border-surface-container-highest bg-surface-container-lowest">
                    <span class="text-[10px] font-bold uppercase block text-outline">Versión Oficial Reciente</span>
                    <span class="text-base font-mono font-extrabold mt-0.5 block text-primary" id="md-sw-ver-ofic">v1.97.2</span>
                </div>
                <div class="p-2.5 rounded-lg border border-surface-container-highest bg-surface-container-lowest">
                    <span class="text-[10px] font-bold uppercase block text-outline">Tipo de Licencia</span>
                    <span class="text-xs font-extrabold mt-1 block text-primary" id="md-sw-licencia">Open Source</span>
                </div>
            </div>

            <p class="text-xs leading-relaxed text-on-surface-variant" id="md-sw-desc"></p>

            <div class="rounded-xl border border-surface-container-highest overflow-hidden bg-surface-container-lowest">
                <div class="px-4 py-2.5 border-b border-surface-container-highest text-xs font-bold uppercase tracking-wider flex items-center gap-2 bg-surface-container-low text-on-surface">
                    <svg class="w-4 h-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/></svg>
                    Requisitos de Hardware Recomendados
                </div>
                <div class="p-3.5 grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs" id="md-sw-req-grid"></div>
            </div>

            <div class="rounded-xl border border-surface-container-highest overflow-hidden bg-surface-container-lowest">
                <div class="px-4 py-2.5 border-b border-surface-container-highest text-xs font-bold uppercase tracking-wider flex items-center gap-2 bg-surface-container-low text-on-surface">
                    <svg class="w-4 h-4 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                    Módulos y Extensiones Incluidas
                </div>
                <div class="p-3.5 flex flex-wrap gap-1.5" id="md-sw-modulos"></div>
            </div>

            <div class="p-3.5 rounded-xl border border-surface-container-highest flex flex-wrap items-center justify-between gap-2 bg-surface-container-low">
                <span class="text-xs font-bold text-outline">Laboratorios con este paquete:</span>
                <div class="flex flex-wrap gap-1.5" id="md-sw-labs"></div>
            </div>
        </div>

        <div class="px-6 py-4 border-t border-surface-container-highest flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 bg-surface-container-low">
            <span class="text-[11px] text-outline">¿Requieres este paquete en otro laboratorio o actualizar versión?</span>
            <button type="button"
                    id="md-sw-btn-solicitar"
                    class="px-5 py-2.5 rounded-xl text-white font-black text-xs inline-flex items-center justify-center gap-2 cursor-pointer transition hover:bg-primary-container shadow-xs bg-primary">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                Solicitar Software / Actualización
            </button>
        </div>
    </div>
</div>

{{-- ── MODAL DE SOLICITUD DE SOFTWARE / ACTUALIZACIÓN ────────────────────── --}}
<div id="modal-solicitar-sw" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#0C3B32]/60 backdrop-blur-sm">
    <div class="w-full max-w-lg rounded-2xl border border-surface-container-highest p-6 shadow-2xl bg-surface-container-lowest text-on-surface">
        <div class="flex items-center justify-between pb-3 border-b border-surface-container-highest">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-wider block text-primary">Mesa de Ingeniería · Gestión de Laboratorios</span>
                <h3 class="text-lg font-extrabold text-on-surface">Solicitar Instalación o Actualización de Software</h3>
            </div>
            <button type="button" onclick="window.SoftwareCatalogo.closeModal('modal-solicitar-sw')"
                    class="w-8 h-8 rounded-lg border border-surface-container-highest flex items-center justify-center cursor-pointer bg-surface-container-low text-on-surface-variant hover:text-on-surface">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('software.solicitar') }}" class="mt-4 space-y-3.5">
            @csrf
            <input type="hidden" name="tipo" value="software">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase mb-1 text-outline">Solicitante *</label>
                    <input type="text" name="solicitante" required value="{{ Auth::check() ? Auth::user()->name : '' }}" placeholder="Nombre completo"
                           class="w-full h-10 px-3 rounded-lg border border-outline-variant bg-surface-container-low text-xs text-on-surface focus:outline-none focus:border-primary">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase mb-1 text-outline">Laboratorio Destino *</label>
                    <select name="sala" id="sw-sol-sala"
                            class="w-full h-10 px-3 rounded-lg border border-outline-variant bg-surface-container-low text-xs font-bold text-on-surface focus:outline-none focus:border-primary">
                        @for($i = 1; $i <= 10; $i++)
                            @php $code = 'L-' . str_pad((string)$i, 2, '0', STR_PAD_LEFT); @endphp
                            <option value="{{ $code }}">{{ $code }}</option>
                        @endfor
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase mb-1 text-outline">Software y Versión Requerida *</label>
                <input type="text" name="recurso" id="sw-sol-input" required placeholder="Ej. Docker Desktop v4.38 / Wireshark 4.4"
                       class="w-full h-10 px-3 rounded-lg border border-outline-variant bg-surface-container-low text-xs font-bold text-on-surface focus:outline-none focus:border-primary">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase mb-1 text-outline">Justificación Académica *</label>
                <textarea name="descripcion" rows="3" required placeholder="Indica la materia, grupo y prácticas que requieren este paquete..."
                          class="w-full p-3 rounded-lg border border-outline-variant bg-surface-container-low text-xs text-on-surface focus:outline-none focus:border-primary"></textarea>
            </div>
            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="window.SoftwareCatalogo.closeModal('modal-solicitar-sw')"
                        class="px-4 py-2 rounded-lg text-xs font-semibold border border-surface-container-highest bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-on-surface cursor-pointer">
                    Cancelar
                </button>
                <button type="submit"
                        class="px-5 py-2 text-white font-black rounded-lg text-xs cursor-pointer bg-primary hover:bg-primary-container transition shadow-xs">
                    Enviar Solicitud
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    window.SoftwareCatalogo = (function () {
        const ITEMS = @json(array_values($catalogoList));
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        function openModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('hidden');
            el.classList.add('flex');
        }

        function closeModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.add('hidden');
            el.classList.remove('flex');
        }

        function abrirModalSolicitud(nombreSw, labCode = 'L-01') {
            const input = document.getElementById('sw-sol-input');
            const sala = document.getElementById('sw-sol-sala');
            if (input) input.value = nombreSw || '';
            if (sala && labCode) sala.value = labCode;
            openModal('modal-solicitar-sw');
        }

        function abrirDetalle(idx) {
            const sw = ITEMS[idx];
            if (!sw) return;

            document.getElementById('md-sw-logo').src = sw.logo || '';
            document.getElementById('md-sw-nombre').textContent = sw.nombre;
            document.getElementById('md-sw-meta').textContent = `${sw.categoria} · ${sw.fabricante}`;
            document.getElementById('md-sw-ver-inst').textContent = 'v' + sw.version;
            document.getElementById('md-sw-ver-ofic').textContent = 'v' + (sw.version_oficial || sw.version);
            document.getElementById('md-sw-licencia').textContent = sw.licencia;
            document.getElementById('md-sw-desc').textContent = sw.descripcion;

            const isUp = (sw.estado_version || 'Actualizado') === 'Actualizado';
            const badge = document.getElementById('md-sw-badge');
            badge.textContent = isUp ? 'Actualizado' : 'Update disponible';
            badge.className = isUp
                ? 'px-2.5 py-0.5 rounded-md text-xs font-extrabold border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]'
                : 'px-2.5 py-0.5 rounded-md text-xs font-extrabold border border-[#fde68a] bg-[#FFFBEB] text-[#B45309]';

            const req = sw.requisitos || { cpu: 'Multi-Core 64-bit', ram: '16 GB RAM', gpu: 'Integrada / Dedicada', disco: '10 GB SSD' };
            document.getElementById('md-sw-req-grid').innerHTML = [
                ['CPU', req.cpu],
                ['RAM', req.ram],
                ['GPU', req.gpu],
                ['Almacenamiento', req.disco],
            ].map(([k, v]) => (
                '<div class="p-2.5 rounded-lg border border-surface-container-highest bg-surface-container-lowest">' +
                    '<span class="text-[10px] font-bold uppercase block text-outline">' + esc(k) + '</span>' +
                    '<span class="font-semibold mt-0.5 block text-on-surface">' + esc(v) + '</span>' +
                '</div>'
            )).join('');

            const mods = sw.modulos || ['Paquete Base Homologado'];
            document.getElementById('md-sw-modulos').innerHTML = mods.map(m => (
                '<span class="px-2.5 py-1 rounded-lg border border-surface-container-highest text-xs font-medium bg-surface-container text-on-surface">' + esc(m) + '</span>'
            )).join('');

            const labsWrap = document.getElementById('md-sw-labs');
            labsWrap.innerHTML = '';
            (sw.labs || []).forEach(code => {
                const link = document.createElement('a');
                link.href = `{{ route('public.salas') }}`;
                link.className = 'px-3 py-1 rounded-lg border border-surface-container-highest font-mono text-xs font-bold transition hover:bg-surface-container bg-surface-container-lowest text-primary shadow-xs';
                link.textContent = code + ' · Ver equipos';
                labsWrap.appendChild(link);
            });

            document.getElementById('md-sw-btn-solicitar').onclick = () => {
                closeModal('modal-detalle-software');
                abrirModalSolicitud(`${sw.nombre} (v${sw.version_oficial || sw.version})`, (sw.labs && sw.labs[0]) || 'L-01');
            };

            openModal('modal-detalle-software');
        }

        return { abrirDetalle, abrirModalSolicitud, openModal, closeModal };
    })();
</script>
@endsection
