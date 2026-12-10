@extends('layouts.private')

@section('title', 'Dashboard de Alumno · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
@php
    $labsList = $laboratorios ?? $bmLabs ?? [];
    $misReservasList = $misReservas ?? collect();
    $misSolicitudesList = $misSolicitudes ?? collect();
    $misIncidenciasList = $misIncidencias ?? collect();
    $fijos = $horariosFijos ?? $bmHorariosFijosJs ?? [];
    $eventuales = $reservasEventuales ?? $bmReservasEventualesJs ?? [];
    $horas = $bloquesHora ?? ['07:00','08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00'];
    $diasMap = $diasEscolares ?? [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado'];
@endphp

<div class="space-y-8">
    {{-- ── ENCABEZADO Y ACCIONES RÁPIDAS DEL ALUMNO CON ILUSTRACIÓN VECTORIAL SVG ── --}}
    <div class="relative overflow-hidden p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] flex flex-wrap items-center justify-between gap-6 bg-white shadow-xs">
        <svg class="pointer-events-none select-none absolute -right-4 -top-6 w-72 h-52 opacity-20 text-[#10B981]" viewBox="0 0 280 200" fill="none" aria-hidden="true">
            <rect x="132" y="30" width="118" height="78" rx="10" stroke="#0D4A3E" stroke-width="2.4" fill="#A7F3D0" fill-opacity="0.35"/>
            <circle cx="80" cy="64" r="6" fill="#10B981"/>
            <circle cx="96" cy="134" r="5" fill="#0D4A3E"/>
            <path d="M80 64 L132 68 M96 134 L148 108" stroke="#10B981" stroke-width="1.5" stroke-dasharray="4 4"/>
        </svg>

        <div class="relative z-10 flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl border border-[#A7F3D0] flex items-center justify-center bg-[#ECFDF5] text-[#0D4A3E] shrink-0">
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="px-3 py-1 rounded-lg border border-[#A7F3D0] text-[10.5px] font-extrabold uppercase bg-[#ECFDF5] text-[#047857]">
                        Rol Fijo: Alumno
                    </span>
                    <span class="text-xs font-mono font-bold text-[#526E68]">{{ $usuario->matricula ?? $usuario->email }}</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-black mt-1 text-[#0C3B32]">
                    Estación de Prácticas Libres y Horarios · {{ $usuario->name }}
                </h1>
            </div>
        </div>

        <div class="relative z-10 flex flex-wrap items-center gap-3">
            <button type="button"
                    onclick="window.LabTIUI && window.LabTIUI.abrirSolicitudSoftware('')"
                    class="px-4 py-2.5 rounded-xl text-xs font-extrabold inline-flex items-center gap-2 cursor-pointer hover:-translate-y-0.5 active:scale-95 transition-all duration-150 hover:bg-[#EFF7F4] border border-[#DCEAE5] bg-[#F8FBFA] text-[#0C3B32]">
                <svg class="w-4 h-4 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="4 17 10 11 4 5"/><line x1="12" x2="20" y1="19" y2="19"/></svg>
                <span>Solicitar Software / Kit</span>
            </button>
            <button type="button"
                    onclick="window.LabTIUI && window.LabTIUI.openModal('modal-incidencia-rapida')"
                    class="px-4 py-2.5 rounded-xl border border-[#FECDD3] text-xs font-extrabold inline-flex items-center gap-2 cursor-pointer hover:-translate-y-0.5 active:scale-95 transition-all duration-150 hover:bg-[#FFE4E6] bg-[#FFF1F2] text-[#BE123C]">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
                <span>Reportar Falla en PC</span>
            </button>
        </div>
    </div>

    {{-- ── INSTRUCCIONES BREVES DE USO PARA ALUMNOS ── --}}
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-4 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs text-[#526E68]">
        <div class="flex items-start sm:items-center gap-2.5">
            <span class="px-2.5 py-0.5 rounded-full bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] font-extrabold text-[10px] uppercase shrink-0">Instrucciones</span>
            <span><strong>1.</strong> Elige una pestaña de laboratorio (<strong>L-01</strong> a <strong>L-10</strong>) para consultar sus <strong>equipos disponibles</strong>. <strong>2.</strong> Haz clic en cualquier equipo verde (<strong>PC-01</strong> a <strong>PC-20</strong>) para ver su descripción y apartarlo en horario libre. <strong>3.</strong> En la columna derecha solicita préstamo de kits/mesas o consulta el estado de tus solicitudes.</span>
        </div>
    </div>

    {{-- ======================================================================= --}}
    {{-- MÓDULO 1: APARTAR COMPUTADORA INDIVIDUAL Y SOLICITUDES EN TIEMPO REAL   --}}
    {{-- ======================================================================= --}}
    <div id="mod-alumno-mapa" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Columna Izquierda (7 cols): Mapa Visual de Selección de Computadora --}}
        <div class="lg:col-span-7 space-y-6">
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
                                onclick="window.switchAluTab('alu-lab-{{ $labItem['id'] }}', this)"
                                class="alu-tab-btn px-3.5 py-2 rounded-xl border text-xs font-bold flex items-center gap-1.5 shrink-0 cursor-pointer transition {{ $i === 0 ? 'bg-[#0D4A3E] text-white border-[#0D4A3E]' : 'bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:text-[#0C3B32]' }}">
                            <span class="font-mono font-extrabold">{{ $labItem['codigo'] }}</span>
                            <span class="text-[10px] font-mono {{ $i === 0 ? 'text-[#A7F3D0]' : 'text-[#047857]' }}" title="Equipos disponibles">{{ $labItem['conteo']['disponible'] }} eq.</span>
                        </button>
                    @endforeach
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

        {{-- Columna Derecha (5 cols): Estado en Tiempo Real de Mis Reservas, Solicitudes y Reportes --}}
        <div id="mod-alumno-estado" class="lg:col-span-5 space-y-7">
            <div class="p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-4">
                <h3 class="text-base font-black text-[#0C3B32] flex items-center gap-2 pb-3 border-b border-[#DCEAE5]">
                    <svg class="w-5 h-5 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    <span>Solicitar Software, Hardware o Mesa de Trabajo</span>
                </h3>
                <form id="form-alumno-recurso" method="POST" action="{{ route('panel.solicitar-recurso') }}" class="space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10.5px] font-extrabold uppercase mb-1 text-[#526E68]">Categoría</label>
                            <select name="tipo"
                                    class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] text-xs font-bold focus:outline-none focus:border-[#0D4A3E] bg-[#F8FBFA] text-[#0C3B32]">
                                <option value="Software">Instalación / Update Software</option>
                                <option value="Hardware">Préstamo Kit Hardware</option>
                                <option value="Mesa">Asignación Mesa Trabajo</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10.5px] font-extrabold uppercase mb-1 text-[#526E68]">Sala</label>
                            <select name="sala"
                                    class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] text-xs font-bold focus:outline-none focus:border-[#0D4A3E] bg-[#F8FBFA] text-[#0C3B32]">
                                @foreach($labsList as $l)
                                    <option value="{{ $l['codigo'] }}">{{ $l['codigo'] }} · {{ $l['nombre_corto'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <input type="text" name="recurso" required placeholder="Ej. Kit Arduino Mega + Analizador Lógico o PyTorch 2.6"
                               class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] text-xs focus:outline-none focus:border-[#0D4A3E] bg-[#F8FBFA] text-[#0C3B32]">
                    </div>
                    <div>
                        <input type="text" name="descripcion" required placeholder="Detalle o justificación académica..."
                               class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] text-xs focus:outline-none focus:border-[#0D4A3E] bg-[#F8FBFA] text-[#0C3B32]">
                    </div>
                    <button type="submit"
                            class="w-full py-2.5 rounded-xl text-xs font-black cursor-pointer transition hover:bg-[#09352C] shadow-xs bg-[#0D4A3E] text-white">
                        Enviar Solicitud en Tiempo Real
                    </button>
                </form>
            </div>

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
                            $badgeClass = ($est === 'aprobado' || $est === 'completado')
                                ? 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]'
                                : ($est === 'rechazado'
                                    ? 'bg-[#FFF1F2] text-[#BE123C] border-[#FECDD3]'
                                    : 'bg-[#FFFBEB] text-[#B45309] border-[#FDE68A]');
                        @endphp
                        <div class="p-3.5 rounded-xl border border-[#DCEAE5] flex items-start justify-between gap-3 text-xs bg-[#F8FBFA]">
                            <div class="min-w-0">
                                <span class="font-mono text-[10.5px] font-extrabold text-[#0D4A3E]">#PROC-{{ sprintf('%04d', $sol->id) }}</span>
                                <p class="font-bold text-[#0C3B32] mt-0.5 leading-snug">{{ $sol->descripcion }}</p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-lg border text-[10px] font-extrabold uppercase shrink-0 {{ $badgeClass }}">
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
                            <button type="button"
                                    onclick="window.LabTIUI && window.LabTIUI.abrirSolicitudSoftware('')"
                                    class="px-3.5 py-1.5 rounded-full bg-[#0D4A3E] text-white text-[11px] font-extrabold hover:bg-[#09352C] hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                                Nueva solicitud
                            </button>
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
                        <div class="p-3.5 rounded-xl border border-[#FECDD3] flex items-center justify-between gap-3 text-xs bg-[#FFF1F2]">
                            <div class="min-w-0">
                                <span class="font-mono font-extrabold text-[#BE123C]">L-{{ sprintf('%02d', $inc->laboratorio_id ?? 1) }}</span>
                                <p class="font-bold truncate text-[#0C3B32] mt-0.5">{{ $inc->titulo }}</p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-lg border border-[#FECDD3] text-[10px] font-extrabold uppercase bg-white text-[#BE123C]">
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
    </div>

    {{-- ======================================================================= --}}
    {{-- MÓDULO 2: HORARIOS SEMANALES INTERACTIVOS EN BLOQUES REDONDEADOS        --}}
    {{-- ======================================================================= --}}
    <section id="mod-alumno-horarios" class="rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-xs space-y-6">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-4 border-b border-[#DCEAE5]">
            <div>
                <span class="text-[10.5px] font-extrabold uppercase tracking-wider text-[#0D4A3E] block">Consulta en Tiempo Real</span>
                <h2 class="text-lg sm:text-xl font-black text-[#0C3B32]">
                    Horarios Semanales de Laboratorios (Lunes a Sábado · 07:00 a 20:00)
                </h2>
                <p class="text-xs text-[#526E68] mt-0.5">
                    Verifica en qué horas cada laboratorio está libre de clases fijas para acudir a realizar tus prácticas individuales.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 text-xs font-extrabold">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></span>
                    Hora Disponible para Práctica Libre
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B]"></span>
                    Clase Fija de Docente
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0284C7]"></span>
                    Reserva Eventual
                </span>
            </div>
        </div>

        {{-- Selector Rápido L-01 a L-10 --}}
        <div class="flex flex-wrap items-center gap-2" id="alu-sched-lab-tabs">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0D4A3E] mr-1">Sala:</span>
            @foreach($labsList as $idx => $l)
                <button type="button"
                        data-alu-sched-lab="{{ $l['id'] }}"
                        onclick="window.AlumnoHorariosGrid.selectLab({{ $l['id'] }})"
                        class="px-3.5 py-2 rounded-xl text-xs font-mono font-extrabold border transition-all cursor-pointer flex items-center gap-1.5 {{ $idx === 0 ? 'bg-[#0D4A3E] text-white border-[#0D4A3E] shadow-xs' : 'bg-[#F8FBFA] text-[#0C3B32] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:border-[#A7F3D0]' }}">
                    <span>{{ $l['codigo'] }}</span>
                    <span class="text-[10px] font-sans font-bold opacity-80 hidden md:inline">· {{ Str::limit($l['nombre_corto'], 15) }}</span>
                </button>
            @endforeach
        </div>

        {{-- Cuadrícula Escolar Redondeada (Lunes a Sábado) --}}
        <div class="overflow-x-auto pb-2">
            <div class="min-w-[1160px] space-y-4">
                <div class="grid grid-cols-7 gap-3.5 items-stretch">
                    <div class="rounded-2xl bg-[#EFF7F4] border border-[#DCEAE5] px-4 py-3.5 flex items-center justify-center gap-2 text-center">
                        <svg class="w-4 h-4 shrink-0 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <div class="text-left">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#526E68] block leading-none">HORA</span>
                            <span class="text-xs font-black font-mono text-[#0D4A3E] mt-0.5 block leading-none">07–20h</span>
                        </div>
                    </div>
                    @foreach($diasMap as $diaNum => $diaNombre)
                        <div class="rounded-2xl bg-[#0D4A3E] text-white px-3.5 py-3.5 flex items-center justify-between shadow-2xs">
                            <div class="min-w-0">
                                <span class="text-[10px] font-extrabold uppercase tracking-widest text-[#A7F3D0] block">DÍA {{ $diaNum }}</span>
                                <span class="text-sm font-black truncate block">{{ $diaNombre }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-lg bg-white/15 text-[#ECFDF5] font-mono text-[10.5px] font-bold shrink-0">L–S</span>
                        </div>
                    @endforeach
                </div>

                <div id="alu-schedule-grid-body" class="space-y-4"></div>
            </div>
        </div>
    </section>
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
</script>
@endpush
