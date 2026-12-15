@extends('layouts.private')

@section('title', 'Dashboard de Administrador · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
@php
    $seccion = $seccion ?? 'resumen';
    $labsList = $laboratorios ?? $bmLabs ?? [];
    $usuariosList = $usuarios ?? collect();
    $cuentasPendientesList = $cuentasPendientes ?? collect();
    $docentesList = $docentesRegistrados ?? collect();
    $bitacorasList = $bitacoras ?? collect();
    $fijos = $horariosFijos ?? $bmHorariosFijosJs ?? [];
    $eventuales = $reservasEventuales ?? $bmReservasEventualesJs ?? [];
    $horas = $bloquesHora ?? ['07:00','08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00'];
    $diasMap = $diasEscolares ?? [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado'];
    $kpis = $kpisSistema ?? [];
    $titulosSeccion = [
        'resumen' => 'Resumen Ejecutivo',
        'accesos' => 'Cuentas y Solicitudes de Acceso',
        'horarios' => 'Horarios Fijos y Reservas',
        'equipos' => 'Laboratorios y Equipos',
        'indicadores' => 'Indicadores y Bitácora',
    ];
@endphp

<div class="space-y-6">
    {{-- ======================================================================= --}}
    {{-- CABECERA LIMPIA DE ADMINISTRADOR                                        --}}
    {{-- ======================================================================= --}}
    <div class="p-5 sm:p-6 rounded-2xl border border-[#DCEAE5] flex flex-wrap items-center justify-between gap-4 bg-white shadow-xs">
        <div class="flex items-center gap-4 min-w-0">
            <div class="w-12 h-12 rounded-2xl border border-[#A7F3D0] flex items-center justify-center bg-[#ECFDF5] text-[#0D4A3E] shrink-0">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-lg border border-[#A7F3D0] text-[10px] font-extrabold uppercase bg-[#ECFDF5] text-[#047857]">
                        Administrador
                    </span>
                    <span class="text-xs font-mono font-bold text-[#526E68] truncate">{{ $usuario->matricula ?? 'SGLTI-ADM-001' }}</span>
                </div>
                <h1 class="text-lg sm:text-2xl font-black mt-1 text-[#0C3B32] leading-tight">
                    {{ $titulosSeccion[$seccion] ?? 'Resumen Ejecutivo' }}
                </h1>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 font-mono w-full lg:w-auto">
            <div class="px-3 py-2.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5]">
                <span id="adm-kpi-disp" class="text-base font-black block leading-none text-[#047857]">{{ $totales['disponible'] ?? 88 }}</span>
                <span class="text-[10px] font-sans font-extrabold uppercase text-[#047857] mt-1 block">Equipos disp.</span>
            </div>
            <div class="px-3 py-2.5 rounded-xl border border-[#FDE68A] bg-[#FFFBEB]">
                <span id="adm-kpi-pendientes" class="text-base font-black block leading-none text-[#B45309]">{{ $kpis['cuentas_pendientes'] ?? $cuentasPendientesList->count() }}</span>
                <span class="text-[10px] font-sans font-extrabold uppercase text-[#B45309] mt-1 block">Pendientes</span>
            </div>
            <div class="px-3 py-2.5 rounded-xl border border-[#BAE6FD] bg-[#F0F9FF]">
                <span id="adm-kpi-horarios" class="text-base font-black block leading-none text-[#0284C7]">{{ count($fijos) }}</span>
                <span class="text-[10px] font-sans font-extrabold uppercase text-[#0284C7] mt-1 block">Clases fijas</span>
            </div>
            <div class="px-3 py-2.5 rounded-xl border border-[#FECDD3] bg-[#FFF1F2]">
                <span class="text-base font-black block leading-none text-[#BE123C]">{{ $kpis['incidencias_abiertas'] ?? ($totales['mantenimiento'] ?? 0) }}</span>
                <span class="text-[10px] font-sans font-extrabold uppercase text-[#BE123C] mt-1 block">En revisión</span>
            </div>
        </div>
    </div>

    @if($seccion === 'resumen')
        {{-- TARJETAS DE ACCESO A CADA MÓDULO PRIVADO --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <a href="{{ route('panel.admin.accesos') }}" class="group p-5 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#FFFBEB] text-[#B45309] border border-[#FDE68A]">
                        {{ $kpis['cuentas_pendientes'] ?? 0 }} pendientes
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Cuentas y Accesos</h2>
                    <p class="text-xs text-[#526E68] mt-1">Aprobar nuevas cuentas institucionales y administrar usuarios activos ({{ $kpis['usuarios_activos'] ?? 0 }}).</p>
                </div>
            </a>

            <a href="{{ route('panel.admin.horarios') }}" class="group p-5 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]">
                        {{ count($fijos) }} fijos
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Horarios y Reservas</h2>
                    <p class="text-xs text-[#526E68] mt-1">Aprobar horarios fijos solicitados por docentes y supervisar bloques de Lunes a Sábado.</p>
                </div>
            </a>

            <a href="{{ route('panel.admin.equipos') }}" class="group p-5 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#F0F9FF] text-[#0284C7] border border-[#BAE6FD]">
                        {{ $totales['labs'] ?? 10 }} salas
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Laboratorios y Equipos</h2>
                    <p class="text-xs text-[#526E68] mt-1">Supervisar estaciones ocupadas y liberar equipos de forma anticipada en 1 clic.</p>
                </div>
            </a>

            <a href="{{ route('panel.admin.indicadores') }}" class="group p-5 rounded-2xl border border-[#DCEAE5] bg-white hover:border-[#0D4A3E] shadow-xs transition flex flex-col justify-between gap-4">
                <div class="flex items-start justify-between gap-3">
                    <span class="w-11 h-11 rounded-xl bg-[#EFF7F4] border border-[#DCEAE5] text-[#0D4A3E] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                    </span>
                    <span class="px-2.5 py-1 rounded-full font-mono text-xs font-extrabold bg-[#EFF7F4] text-[#0D4A3E] border border-[#DCEAE5]">
                        {{ $kpis['eventos_bitacora'] ?? 0 }} eventos
                    </span>
                </div>
                <div>
                    <h2 class="text-base font-black text-[#0C3B32] group-hover:text-[#0D4A3E]">Indicadores y Bitácora</h2>
                    <p class="text-xs text-[#526E68] mt-1">Consultar métricas institucionales y trazabilidad completa de auditoría.</p>
                </div>
            </a>
        </section>

        {{-- RESUMEN EJECUTIVO DE INFRAESTRUCTURA --}}
        <section class="p-6 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#DCEAE5]">
                <div>
                    <h2 class="text-base font-black text-[#0C3B32]">Panorama Rápido de Capacidad (L-01 a L-10)</h2>
                    <p class="text-xs text-[#526E68] mt-0.5">Estado consolidado de las 200 estaciones de cómputo institucionales.</p>
                </div>
                <a href="{{ route('panel.admin.equipos') }}" class="px-3.5 py-1.5 rounded-xl bg-[#F8FBFA] hover:bg-[#EFF7F4] border border-[#DCEAE5] text-xs font-extrabold text-[#0D4A3E] transition">
                    Gestionar equipos &rarr;
                </a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                @foreach($labsList as $labSummary)
                    <div class="p-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-lg bg-[#0D4A3E] text-white font-mono text-xs font-extrabold">{{ $labSummary['codigo'] }}</span>
                            <span class="px-2 py-0.5 rounded-md border text-[10px] font-extrabold {{ $labSummary['canon'] ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]' }}">
                                {{ $labSummary['canon'] ? 'Cañón' : 'Sin Cañón' }}
                            </span>
                        </div>
                        <p class="text-xs font-extrabold text-[#0C3B32] truncate" title="{{ $labSummary['nombre'] }}">{{ $labSummary['nombre_corto'] }}</p>
                        <div class="pt-2 border-t border-[#DCEAE5] flex items-center justify-between font-mono text-[11px] font-extrabold">
                            <span class="text-[#047857]">{{ $labSummary['conteo']['disponible'] }} disp.</span>
                            <span class="text-[#B45309]">{{ $labSummary['conteo']['ocupado'] }} ocup.</span>
                            <span class="text-[#BE123C]">{{ $labSummary['conteo']['mantenimiento'] }} rev.</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if($seccion === 'accesos')
    {{-- ======================================================================= --}}
    {{-- MÓDULO 1 Y 2: SOLICITUDES DE ACCESO Y CUENTAS INSTITUCIONALES           --}}
    {{-- ======================================================================= --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- MÓDULO 1 (5 cols): SOLICITUDES DE ACCESO (ALUMNOS, DOCENTES Y ENCARGADOS) --}}
        <section id="mod-admin-accesos" class="lg:col-span-5 p-6 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-5">
            <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#DCEAE5]">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="px-2.5 py-0.5 rounded-md bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309] text-[10px] font-extrabold uppercase tracking-wider">
                            Seguridad de Acceso
                        </span>
                    </div>
                    <h2 class="text-lg font-black text-[#0C3B32]">Solicitudes de Acceso Pendientes</h2>
                </div>
                <span id="adm-badge-pendientes" class="px-3.5 py-1.5 rounded-xl border font-mono text-xs font-extrabold shrink-0 {{ (method_exists($cuentasPendientesList, 'total') ? $cuentasPendientesList->total() : $cuentasPendientesList->count()) > 0 ? 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]' : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' }}">
                    {{ method_exists($cuentasPendientesList, 'total') ? $cuentasPendientesList->total() : $cuentasPendientesList->count() }}
                </span>
            </div>

            <div id="adm-pendientes-container" class="space-y-3.5 max-h-[430px] overflow-y-auto pr-1">
                @forelse($cuentasPendientesList as $usrPend)
                    @php
                        $pendSlug = $usrPend->primaryRoleSlug();
                        $pendLabel = $usrPend->primaryRoleLabel();
                        $pendBadgeCls = match($pendSlug) {
                            'encargado' => 'border-[#5EEAD4] bg-[#CCFBF1] text-[#0F766E]',
                            'docente'   => 'border-[#7DD3FC] bg-[#E0F2FE] text-[#0369A1]',
                            default     => 'border-[#6EE7B7] bg-[#D1FAE5] text-[#065F46]',
                        };
                        $pendLeftCls = match($pendSlug) {
                            'encargado' => 'border-l-[#14B8A6]',
                            'docente'   => 'border-l-[#0EA5E9]',
                            default     => 'border-l-[#10B981]',
                        };
                        $pendDotCol = match($pendSlug) {
                            'encargado' => '#14B8A6',
                            'docente'   => '#0EA5E9',
                            default     => '#10B981',
                        };
                    @endphp
                    <div id="pend-user-card-{{ $usrPend->id }}" class="p-4 rounded-2xl border border-[#99D5C9] border-l-[4px] {{ $pendLeftCls }} space-y-3 text-xs bg-white shadow-2xs hover:shadow-sm hover:border-[#14B8A6] transition">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0 flex items-start gap-2.5">
                                <span class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0" style="background: {{ $pendDotCol }};"></span>
                                <div class="min-w-0">
                                    <p class="font-black text-sm truncate text-[#0C3B32]">{{ $usrPend->name }}</p>
                                    <div class="pl-2.5 mt-1 border-l-2 border-[#14B8A6]/40 space-y-0.5">
                                        <span class="font-mono text-[11px] block truncate text-[#526E68]">{{ $usrPend->matricula }} · {{ $usrPend->email }}</span>
                                        @if($usrPend->created_at)
                                            <span class="text-[10.5px] text-[#526E68] block">Registrado: {{ $usrPend->created_at->format('d/m/Y H:i') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full border text-[10px] font-extrabold uppercase shrink-0 {{ $pendBadgeCls }}"
                                  title="Rol elegido en el registro (Fijo e Inmutable)">
                                {{ $pendLabel }}
                            </span>
                        </div>

                        <div class="flex items-center justify-end gap-2.5 pt-2.5 border-t border-[#DCEAE5]">
                            <form class="js-ajax-account-form" method="POST" action="{{ route('panel.usuario-estado') }}">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $usrPend->id }}">
                                <input type="hidden" name="accion" value="aprobar">
                                <button type="submit"
                                        class="px-4 py-2 rounded-xl text-white font-extrabold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition hover:bg-[#09352C] bg-[#0D4A3E] shadow-2xs">
                                    <svg class="w-3.5 h-3.5 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                    <span>Aceptar cuenta</span>
                                </button>
                            </form>
                            <form class="js-ajax-account-form" method="POST" action="{{ route('panel.usuario-estado') }}">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $usrPend->id }}">
                                <input type="hidden" name="accion" value="rechazar">
                                <button type="submit"
                                        class="px-3.5 py-2 rounded-xl border border-[#FECDD3] font-extrabold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition bg-[#FFF1F2] text-[#BE123C] hover:bg-[#BE123C] hover:text-white">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                    <span>Rechazar</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div id="adm-no-pendientes-msg" class="p-6 rounded-xl border border-dashed border-[#DCEAE5] bg-[#F8FBFA] text-center flex flex-col items-center justify-center space-y-2">
                        <svg class="w-28 h-28 mx-auto" viewBox="0 0 120 120" fill="none" aria-hidden="true">
                            <circle cx="60" cy="60" r="48" fill="#ECFDF5" stroke="#DCEAE5" stroke-width="2"/>
                            <path d="M60 24 L92 38 V64 C92 86 78 100 60 106 C42 100 28 86 28 64 V38 L60 24 Z" fill="#FFFFFF" stroke="#0D4A3E" stroke-width="2.5"/>
                            <circle cx="60" cy="64" r="18" fill="#A7F3D0" fill-opacity="0.45"/>
                            <polyline points="50 64 57 71 72 56" stroke="#10B981" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <p class="text-xs font-extrabold text-[#0C3B32]">Bandeja de solicitudes al día</p>
                        <button type="button"
                                onclick="window.filterAdminUsers && window.filterAdminUsers('all')"
                                class="mt-1 px-3.5 py-1.5 rounded-full bg-[#0D4A3E] text-white text-[11px] font-extrabold hover:bg-[#09352C] hover:-translate-y-0.5 active:scale-95 transition-all duration-150 cursor-pointer">
                            Ver cuentas activas
                        </button>
                    </div>
                @endforelse
            </div>

            @if(method_exists($cuentasPendientesList, 'hasPages') && $cuentasPendientesList->hasPages())
                <div class="pt-3 border-t border-[#DCEAE5]">
                    {{ $cuentasPendientesList->links() }}
                </div>
            @endif
        </section>

        {{-- MÓDULO 2 (7 cols): CUENTAS INSTITUCIONALES (ESTADO ACTIVO/INACTIVO · SIN CAMBIO DE ROL) --}}
        <section id="mod-admin-cuentas" class="lg:col-span-7 p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-[#DCEAE5]">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="px-2.5 py-0.5 rounded-md bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] text-[10px] font-extrabold uppercase tracking-wider">
                            Roles Fijos e Inmutables
                        </span>
                    </div>
                    <h2 class="text-lg font-black text-[#0C3B32]">Cuentas Institucionales (Activo / Inactivo)</h2>
                    <p class="text-xs text-[#526E68] mt-0.5">
                        El rol elegido durante el registro es inmutable. Aquí puedes activar o desactivar el acceso de cualquier cuenta institucional.
                    </p>
                </div>

                {{-- Filtro Rápido por Rol Fijo --}}
                <div class="flex flex-wrap items-center gap-1.5" id="adm-users-role-filters">
                    <button type="button" onclick="window.filterAdminUsers('all', this)"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#0D4A3E] text-white border-[#0D4A3E]">
                        Todos
                    </button>
                    <button type="button" onclick="window.filterAdminUsers('encargado', this)"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]">
                        Encargados
                    </button>
                    <button type="button" onclick="window.filterAdminUsers('docente', this)"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]">
                        Docentes
                    </button>
                    <button type="button" onclick="window.filterAdminUsers('alumno', this)"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]">
                        Alumnos
                    </button>
                </div>
            </div>

            {{-- Barra de búsqueda y filtro de servidor + opción ver desactivados (SoftDeletes) --}}
            <form method="GET" action="{{ route('panel.admin.accesos') }}" class="flex flex-wrap items-center gap-2 text-xs">
                <input type="text" name="q_usr" value="{{ $qUsr ?? '' }}" placeholder="Buscar por nombre, correo o matrícula..."
                       class="flex-1 min-w-[180px] h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                <select name="rol_usr" class="h-9 px-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] font-bold text-[#0C3B32]">
                    <option value="">Todos los roles</option>
                    <option value="admin" {{ ($rolUsr ?? '') === 'admin' ? 'selected' : '' }}>Administrador</option>
                    <option value="encargado" {{ ($rolUsr ?? '') === 'encargado' ? 'selected' : '' }}>Encargado</option>
                    <option value="docente" {{ ($rolUsr ?? '') === 'docente' ? 'selected' : '' }}>Docente</option>
                    <option value="alumno" {{ ($rolUsr ?? '') === 'alumno' ? 'selected' : '' }}>Alumno</option>
                </select>
                <label class="inline-flex items-center gap-1.5 px-2.5 h-9 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] font-bold text-[#526E68] cursor-pointer">
                    <input type="checkbox" name="ver_bajas_usr" value="1" {{ !empty($verBajasUsr) ? 'checked' : '' }} class="rounded">
                    <span>Ver bajas</span>
                </label>
                <button type="submit" class="h-9 px-3.5 rounded-xl bg-[#0D4A3E] text-white font-extrabold cursor-pointer">Buscar</button>
            </form>

            <div id="adm-approved-users-list" class="space-y-3 max-h-[430px] overflow-y-auto pr-1">
                @forelse($usuariosList as $usr)
                    @php
                        $usrRoleSlug = $usr->primaryRoleSlug();
                        $usrRoleLabel = $usr->primaryRoleLabel();
                        $isTrashed = method_exists($usr, 'trashed') && $usr->trashed();
                        $isActivo = !$isTrashed && (bool) ($usr->activo ?? true) && $usr->estado === 'aprobado';
                        $roleBadgeCls = match($usrRoleSlug) {
                            'admin'     => 'bg-[#0D4A3E] text-white border-[#0D4A3E]',
                            'encargado' => 'bg-[#F0F9FF] text-[#0284C7] border-[#BAE6FD]',
                            'docente'   => 'bg-[#FFFBEB] text-[#B45309] border-[#FDE68A]',
                            default     => 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]',
                        };
                    @endphp
                    <div id="inst-user-row-{{ $usr->id }}"
                         data-user-role="{{ $usrRoleSlug }}"
                         class="js-inst-user-row p-4 rounded-xl border border-[#DCEAE5] flex flex-wrap items-center justify-between gap-3 text-xs bg-[#F8FBFA] hover:border-[#A7F3D0] transition">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-extrabold text-sm text-[#0C3B32]">{{ $usr->name }}</p>
                                <span class="px-2.5 py-0.5 rounded-lg border text-[10px] font-extrabold shrink-0 {{ $roleBadgeCls }}"
                                      title="Rol fijo asignado en el registro (Inmutable)">
                                    Rol Fijo: {{ $usrRoleLabel }}
                                </span>
                            </div>
                            <span class="font-mono text-[11px] text-[#526E68] block mt-1">{{ $usr->matricula }} · {{ $usr->email }}</span>
                        </div>

                        <div class="shrink-0 flex items-center gap-2.5">
                            {{-- Badge de Estado Activo / Inactivo --}}
                            <span id="inst-user-badge-{{ $usr->id }}"
                                  class="px-3 py-1 rounded-lg border text-[10.5px] font-extrabold uppercase inline-flex items-center gap-1.5 {{ $isActivo ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : 'border-[#FECDD3] bg-[#FFF1F2] text-[#BE123C]' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isActivo ? 'bg-[#10B981]' : 'bg-[#F43F5E]' }}"></span>
                                <span class="js-state-label">{{ $isActivo ? 'Activo' : 'Inactivo' }}</span>
                            </span>

                            {{-- Botón para alternar estado Activo / Inactivo (Excepto cuentas de Administrador) --}}
                            @if($usrRoleSlug !== 'admin')
                                <form class="js-ajax-toggle-user-state" method="POST" action="{{ route('panel.usuario-estado') }}">
                                    @csrf
                                    <input type="hidden" name="user_id" value="{{ $usr->id }}">
                                    <input type="hidden" name="accion" value="{{ $isActivo ? 'suspender' : 'activar' }}">
                                    <button type="submit"
                                            class="px-3.5 py-1.5 rounded-xl border font-extrabold text-[11px] cursor-pointer transition {{ $isActivo ? 'border-[#FECDD3] bg-[#FFF1F2] text-[#BE123C] hover:bg-[#BE123C] hover:text-white' : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] hover:bg-[#0D4A3E] hover:text-white' }}">
                                        {{ $isActivo ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                                @if($isTrashed)
                                    <form method="POST" action="{{ route('panel.admin.restore', ['entidad' => 'usuario', 'id' => $usr->id]) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] hover:bg-[#047857] text-[#047857] hover:text-white font-extrabold text-[11px] cursor-pointer transition">
                                            Reactivar
                                        </button>
                                    </form>
                                @elseif($usr->id !== ($usuario->id ?? 0))
                                    <form method="POST" action="{{ route('panel.admin.soft-delete', ['entidad' => 'usuario', 'id' => $usr->id]) }}" onsubmit="return confirm('¿Aplicar baja lógica a esta cuenta? Podrás reactivarla después.');">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-xl border border-[#FECDD3] bg-[#FFF1F2] hover:bg-[#BE123C] text-[#BE123C] hover:text-white font-extrabold text-[11px] cursor-pointer transition">
                                            Baja lógica
                                        </button>
                                    </form>
                                @endif
                            @else
                                <span class="px-3 py-1.5 rounded-xl border border-[#DCEAE5] bg-white text-[#526E68] text-[10.5px] font-bold">
                                    Protegido
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-6 rounded-xl border border-dashed border-[#DCEAE5] bg-[#F8FBFA] text-center text-xs text-[#526E68]">
                        No se encontraron cuentas con los criterios de búsqueda seleccionados.
                    </div>
                @endforelse
            </div>

            @if(method_exists($usuariosList, 'hasPages') && $usuariosList->hasPages())
                <div class="pt-3 border-t border-[#DCEAE5]">
                    {{ $usuariosList->links() }}
                </div>
            @endif
        </section>
    </div>
    @endif

    @if($seccion === 'horarios')
    {{-- ======================================================================= --}}
    {{-- MÓDULO 3: HORARIOS FIJOS DE DOCENTES (CUADRÍCULA REDONDEADA + CRUD)     --}}
    {{-- ======================================================================= --}}
    <section id="mod-admin-horarios" class="rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-xs space-y-6">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-5 border-b border-[#DCEAE5]">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-md bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] text-[10px] font-extrabold uppercase tracking-wider">
                        Sincronización en Tiempo Real
                    </span>
                    <span class="text-[11px] font-mono font-bold text-[#526E68]">Lunes a Sábado · 07:00 a 20:00</span>
                </div>
                <h2 class="text-lg sm:text-xl font-black text-[#0C3B32]">
                    Horarios Fijos de Docentes y Disponibilidad Semanal
                </h2>
                <p class="text-xs text-[#526E68] mt-0.5">
                    Los horarios fijos los crean los Docentes desde su panel. Aquí solo apruebas o rechazas sus solicitudes; al aprobarlas quedan visibles en el horario oficial (bloques en ámbar). Puedes eliminar una clase fija haciendo clic sobre ella.
                </p>
            </div>
        </div>

        {{-- Solicitudes de horario fijo enviadas por Docentes pendientes de aprobación --}}
        @php $pendHorarios = collect($horariosFijosPendientes ?? [])->groupBy('solicitud_lote'); @endphp
        <div id="adm-horarios-pendientes" class="rounded-2xl border border-[#FDE68A] bg-[#FFFBEB]/60 p-5 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <h3 class="text-sm font-black text-[#B45309]">Solicitudes de Horario Fijo Pendientes</h3>
                <span class="px-3 py-1 rounded-xl border border-[#FDE68A] bg-white font-mono text-xs font-extrabold text-[#B45309]">{{ $pendHorarios->count() }}</span>
            </div>
            @forelse($pendHorarios as $lote => $bloques)
                @php $b0 = $bloques->first(); @endphp
                <div class="p-4 rounded-xl border border-[#FDE68A] bg-white flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="min-w-0 flex-1 space-y-1">
                        <p class="font-extrabold text-sm text-[#0C3B32]">{{ $b0['materia'] }} <span class="font-mono text-[11px] text-[#526E68]">· {{ $b0['grupo'] }}</span></p>
                        <p class="text-[#526E68]">{{ $b0['docente_nombre'] }} · {{ $b0['lab_codigo'] }} · {{ $b0['alcance_label'] }} · {{ $b0['fecha_rango_label'] }}</p>
                        <p class="font-mono text-[11px] text-[#0D4A3E]">
                            @foreach($bloques as $bl){{ $bl['dia_nombre'] }} {{ $bl['rango'] }}@if(!$loop->last) · @endif @endforeach
                        </p>
                    </div>
                    <form method="POST" action="{{ route('panel.admin.horarios-fijos.resolver') }}" class="flex items-center gap-2 shrink-0">
                        @csrf
                        <input type="hidden" name="solicitud_lote" value="{{ $lote }}">
                        <button type="submit" name="accion" value="aprobar" class="px-3.5 py-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] hover:bg-[#0D4A3E] hover:text-white font-extrabold text-[11px] cursor-pointer transition">Aprobar</button>
                        <button type="submit" name="accion" value="rechazar" class="px-3.5 py-1.5 rounded-xl border border-[#FECDD3] bg-[#FFF1F2] text-[#BE123C] hover:bg-[#BE123C] hover:text-white font-extrabold text-[11px] cursor-pointer transition">Rechazar</button>
                    </form>
                </div>
            @empty
                <p class="text-xs text-[#526E68]">No hay solicitudes de horario fijo pendientes.</p>
            @endforelse
        </div>
        {{-- Selector Rápido de los 10 Laboratorios (L-01 a L-10) sin recargar la página + Leyenda Pastel --}}
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2" id="adm-schedule-lab-tabs">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#0D4A3E] mr-1">Sala:</span>
                @foreach($labsList as $idx => $l)
                    <button type="button"
                            data-adm-sched-lab="{{ $l['id'] }}"
                            onclick="window.AdminHorariosCRUD.selectLab({{ $l['id'] }})"
                            class="px-3.5 py-2 rounded-xl text-xs font-mono font-extrabold border transition-all cursor-pointer flex items-center gap-1.5 {{ $idx === 0 ? 'bg-[#0D4A3E] text-white border-[#0D4A3E] shadow-xs' : 'bg-[#F8FBFA] text-[#0C3B32] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:border-[#A7F3D0]' }}">
                        <span>{{ $l['codigo'] }}</span>
                        <span class="text-[10px] font-sans font-bold opacity-80 hidden md:inline">· {{ Str::limit($l['nombre_corto'], 15) }}</span>
                    </button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2.5 text-xs font-extrabold">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#10B981]"></span>
                    Disponible (Clic para asignar)
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#F59E0B]"></span>
                    Clase Fija de Docente (Clic para editar)
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7]">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#0284C7]"></span>
                    Reserva Eventual / Práctica
                </span>
            </div>
        </div>

        {{-- Info rápida del laboratorio activo en el módulo de horarios --}}
        <div class="p-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-2.5">
                <span id="adm-sched-lab-code" class="px-3 py-1 rounded-lg bg-[#0D4A3E] text-white font-mono font-extrabold">L-01</span>
                <strong id="adm-sched-lab-name" class="text-sm font-black text-[#0C3B32]">Lab 1</strong>
                <span id="adm-sched-lab-canon" class="px-2.5 py-0.5 rounded-md border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] font-bold">Cañón 4K Activo</span>
            </div>
            <div class="flex items-center gap-3 font-mono text-xs">
                <span class="text-[#047857] font-extrabold"><strong id="adm-sched-cnt-free">50</strong> bloques libres</span>
                <span class="text-[#DCEAE5]">|</span>
                <span class="text-[#B45309] font-extrabold"><strong id="adm-sched-cnt-fixed">10</strong> bloques fijos</span>
                <span class="text-[#DCEAE5]">|</span>
                <span class="text-[#0284C7] font-extrabold"><strong id="adm-sched-cnt-eventual">0</strong> eventuales</span>
            </div>
        </div>

        {{-- Cuadrícula Escolar Compacta con Bloques Continuos sin Scroll Horizontal (L-V en móvil / L-S en escritorio) --}}
        <div class="space-y-3 pb-2">
            <div class="rounded-xl border-2 border-[#99D5C9] overflow-hidden bg-white">
                {{-- Encabezados de Días --}}
                <div class="grid grid-cols-[40px_repeat(5,minmax(0,1fr))] md:grid-cols-[64px_repeat(6,minmax(0,1fr))] bg-[#0D9488] text-white border-b-2 border-[#0F766E]">
                    <div class="bg-[#CCFBF1] border-r border-[#99D5C9] py-2 px-0.5 flex items-center justify-center text-center">
                        <span class="text-[9px] sm:text-[10px] font-mono font-extrabold text-[#0F766E]">HORA</span>
                    </div>
                    @foreach($diasMap as $diaNum => $diaNombre)
                        @php
                            $cortoAdm = match ((int)$diaNum) { 1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', default => 'Sáb' };
                        @endphp
                        <div class="{{ (int)$diaNum === 6 ? 'hidden md:flex' : 'flex' }} flex-col items-center justify-center py-2 px-0.5 text-center border-r border-white/25 last:border-r-0">
                            <span class="text-[10px] sm:text-xs font-black leading-none md:hidden">{{ $cortoAdm }}</span>
                            <span class="hidden md:block text-xs font-black leading-none">{{ $diaNombre }}</span>
                            <span class="font-mono text-[8.5px] sm:text-[10px] text-[#CCFBF1] mt-0.5 leading-none" data-adm-day-date="{{ $diaNum }}">--/--</span>
                        </div>
                    @endforeach
                </div>

                {{-- Cuerpo de Bloques Continuos --}}
                <div id="adm-schedule-grid-body" class="grid grid-cols-[40px_repeat(5,minmax(0,1fr))] md:grid-cols-[64px_repeat(6,minmax(0,1fr))] bg-white"></div>
            </div>

            {{-- Leyenda de colores con íconos SVG abajo --}}
            <div class="pt-3 mt-1 border-t border-[#99D5C9]/70 flex flex-wrap items-center justify-center gap-x-3.5 gap-y-2 text-[11px] font-bold text-[#334155]">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#D1FAE5] text-[#065F46] border border-[#6EE7B7]">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                    <span>Clase Fija / Aprobado</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#E0F2FE] text-[#0369A1] border border-[#7DD3FC]">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Reserva Docente</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#CCFBF1] text-[#0F766E] border border-dashed border-[#14B8A6]">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>Pendiente</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#DBEAFE] text-[#334155] border border-[#64748B]">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                    <span>Mantenimiento</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#ECFDF5] text-[#065F46] border border-[#99D5C9]">
                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                    <span>Disponible</span>
                </span>
            </div>

            {{-- Navegación anual libre por semanas (Administrador) --}}
            <div class="pt-3 border-t border-[#DCEAE5] flex items-center justify-between gap-2">
                <button type="button"
                        onclick="window.AdminScheduleManager.shiftWeek(-1)"
                        aria-label="Semana anterior"
                        class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition shrink-0">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                    <span class="hidden sm:inline">Semana anterior</span>
                    <span class="sm:hidden">Anterior</span>
                </button>

                <button type="button"
                        onclick="window.AdminScheduleManager.resetWeek()"
                        class="px-3 py-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] text-center cursor-pointer transition min-w-0"
                        title="Volver a la semana actual">
                    <span id="adm-week-month-label" class="block text-[11px] sm:text-xs font-black leading-tight capitalize">Semana actual</span>
                    <span id="adm-week-range-label" class="block font-mono text-[10px] font-bold text-[#047857]/85 leading-tight mt-0.5">--/-- – --/--</span>
                </button>

                <button type="button"
                        onclick="window.AdminScheduleManager.shiftWeek(1)"
                        aria-label="Semana siguiente"
                        class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] text-xs font-extrabold inline-flex items-center gap-1.5 cursor-pointer transition shrink-0">
                    <span class="hidden sm:inline">Semana siguiente</span>
                    <span class="sm:hidden">Siguiente</span>
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            </div>
        </div>
    </section>
    @endif

    @if($seccion === 'equipos')
    {{-- ======================================================================= --}}
    {{-- MÓDULO 4: ALTA DINÁMICA DE LABORATORIOS Y LIBERACIÓN DE EQUIPOS         --}}
    {{-- ======================================================================= --}}
    <section id="mod-admin-equipos" class="space-y-6">
        {{-- Formulario de Alta Dinámica de 1 o más Laboratorios con cantidad configurable de PCs --}}
        <div class="p-5 sm:p-6 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-4">
            <div class="pb-3 border-b border-[#DCEAE5] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="px-2.5 py-0.5 rounded-md bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] text-[10px] font-extrabold uppercase tracking-wider">
                        Expansión de Infraestructura
                    </span>
                    <h2 class="text-lg font-black text-[#0C3B32] mt-1">Dar de Alta Nuevos Laboratorios y Configurar PCs</h2>
                    <p class="text-xs text-[#526E68] mt-0.5">Crea 1 o más laboratorios nuevos y define cuántas estaciones de cómputo (PCs) tendrá cada sala.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('panel.admin.laboratorios.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                @csrf
                <div>
                    <label for="new-lab-nombre" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Nombre del Laboratorio *</label>
                    <input type="text" id="new-lab-nombre" name="nombre" required placeholder="Ej. Laboratorio de Nube y DevOps"
                           class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label for="new-lab-ubicacion" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Ubicación / Planta *</label>
                    <input type="text" id="new-lab-ubicacion" name="ubicacion" required placeholder="Ej. Planta Alta · Edificio B"
                           class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label for="new-lab-pcs" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Cantidad de PCs por Lab *</label>
                    <input type="number" id="new-lab-pcs" name="cantidad_pcs" required min="1" max="60" value="20"
                           class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-extrabold text-[#0D4A3E] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label for="new-lab-qty" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Laboratorios a crear</label>
                    <input type="number" id="new-lab-qty" name="cantidad_labs" min="1" max="10" value="1"
                           class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-extrabold text-[#0D4A3E] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div class="sm:col-span-2">
                    <label for="new-lab-hw" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Especificaciones de Hardware</label>
                    <input type="text" id="new-lab-hw" name="hardware_especificaciones" value="Intel Core i7-13700, 32GB DDR5, 1TB SSD NVMe"
                           class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div class="sm:col-span-2">
                    <label for="new-lab-sw" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Software Instalado</label>
                    <input type="text" id="new-lab-sw" name="software_instalado" value="VS Code, Git, Docker, Python 3"
                           class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap items-center justify-between gap-3 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-[#0C3B32] cursor-pointer">
                        <input type="checkbox" name="canon_activo" value="1" checked class="rounded border-[#DCEAE5] text-[#0D4A3E]">
                        <span>Incluye Proyector / Cañón 4K Activo</span>
                    </label>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold inline-flex items-center gap-2 cursor-pointer transition shadow-xs">
                        <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Crear Laboratorio(s)</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Resumen Global de Disponibilidad de los Laboratorios --}}
        <div class="p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[#DCEAE5]">
                <div>
                    <span class="text-[10.5px] font-extrabold uppercase tracking-wider block text-[#0D4A3E]">Panorama General de Infraestructura</span>
                    <h2 class="text-lg font-black text-[#0C3B32]">Resumen Global de los 10 Laboratorios (200 Estaciones)</h2>
                    <p class="text-xs text-[#526E68] mt-0.5">
                        Vista ejecutiva del estado de las salas. La operación técnica detallada y el mantenimiento están a cargo del rol <strong class="text-[#0C3B32]">Encargado de Laboratorio</strong>.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                @foreach($labsList as $labSummary)
                    <div class="p-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:border-[#A7F3D0] transition space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-lg bg-[#0D4A3E] text-white font-mono text-xs font-extrabold">{{ $labSummary['codigo'] }}</span>
                            <span class="px-2 py-0.5 rounded-md border text-[10px] font-extrabold {{ $labSummary['canon'] ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]' }}">
                                {{ $labSummary['canon'] ? 'Cañón Activo' : 'Sin Cañón' }}
                            </span>
                        </div>
                        <p class="text-xs font-extrabold text-[#0C3B32] truncate" title="{{ $labSummary['nombre'] }}">{{ $labSummary['nombre_corto'] }}</p>
                        <div class="pt-2 border-t border-[#DCEAE5] flex items-center justify-between font-mono text-[11px] font-extrabold">
                            <span class="text-[#047857]"><strong data-lab-free-count="{{ $labSummary['id'] }}">{{ $labSummary['conteo']['disponible'] }}</strong> Eq. disp.</span>
                            <span class="text-[#B45309]"><strong data-lab-busy-count="{{ $labSummary['id'] }}">{{ $labSummary['conteo']['ocupado'] }}</strong> Ocup.</span>
                            <span class="text-[#BE123C]">{{ $labSummary['conteo']['mantenimiento'] }} Avería</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Liberación Anticipada de PCs Ocupadas y Supervisión de Reservas Activas (Admin) --}}
        @php
            $estacionesOcupadasAdmin = $estacionesOcupadasHoy ?? collect();
            $reservasSalasAdmin = $reservasSalasHoy ?? collect();
        @endphp
        <div id="mod-admin-liberar-pcs" class="p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-[#DCEAE5]">
                <div>
                    <span class="px-2.5 py-0.5 rounded-md bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] text-[10px] font-extrabold uppercase tracking-wider">
                        Liberación Anticipada en 1 Clic
                    </span>
                    <h2 class="text-lg font-black text-[#0C3B32] mt-1">
                        Estaciones Ocupadas y Reservas Activas · Liberar PC al Instante
                    </h2>
                    <p class="text-xs text-[#526E68] mt-0.5">
                        Si un alumno desocupa una computadora antes de que concluya su tiempo reservado, márcala como <strong class="text-[#047857]">Disponible</strong> al instante.
                    </p>
                </div>
                <span id="adm-occupied-count-badge" class="px-3 py-1 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] text-[#B45309] font-mono text-xs font-extrabold">
                    {{ method_exists($estacionesOcupadasAdmin, 'total') ? $estacionesOcupadasAdmin->total() : $estacionesOcupadasAdmin->count() }} en uso
                </span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-7 space-y-3">
                    <div class="space-y-3 max-h-[380px] overflow-y-auto pr-1" id="adm-occupied-stations-list">
                    @forelse($estacionesOcupadasAdmin as $estOcAdm)
                        @php
                            $labNumAdm = $estOcAdm->laboratorio_id ?? 1;
                            $pcNumAdm = (int) preg_replace('/\D+/', '', $estOcAdm->nombre ?? '1') ?: 1;
                            $estacionCodeAdm = sprintf('LAB%d-PC%02d', $labNumAdm, $pcNumAdm);
                            $labTagAdm = sprintf('L-%02d', $labNumAdm);
                            $usrOcAdm = $estOcAdm->ubicacion ?: 'Sesión de Práctica Activa';
                        @endphp
                        <div id="adm-oc-row-{{ $estacionCodeAdm }}"
                             data-occupied-row="{{ $estacionCodeAdm }}"
                             class="p-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-[#0D4A3E] text-white font-mono text-[11px] font-extrabold">{{ $labTagAdm }} · {{ $estOcAdm->nombre }}</span>
                                    <span class="font-extrabold text-[#0C3B32]">{{ $estOcAdm->laboratorio?->nombre ?? 'Laboratorio TI' }}</span>
                                </div>
                                <span class="text-[11px] text-[#526E68] block mt-1">
                                    Estado actual: <strong class="text-[#0C3B32]">{{ $usrOcAdm }}</strong>
                                </span>
                            </div>

                            <button type="button"
                                    onclick="window.liberarPcAnticipada('{{ $estacionCodeAdm }}', this)"
                                    class="px-3.5 py-1.5 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] hover:bg-[#047857] text-[#047857] hover:text-white font-extrabold text-[11px] inline-flex items-center gap-1.5 cursor-pointer transition shadow-2xs">
                                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                <span>Liberar PC</span>
                            </button>
                        </div>
                    @empty
                        <p class="text-xs text-[#526E68] py-4 text-center">No hay estaciones ocupadas pendientes de liberación.</p>
                    @endforelse
                    </div>
                    @if(method_exists($estacionesOcupadasAdmin, 'hasPages') && $estacionesOcupadasAdmin->hasPages())
                        <div class="pt-2 border-t border-[#DCEAE5]">
                            {{ $estacionesOcupadasAdmin->links() }}
                        </div>
                    @endif
                </div>

                <div class="lg:col-span-5 space-y-3 max-h-[380px] overflow-y-auto pr-1">
                    <h3 class="text-xs font-black uppercase tracking-wider text-[#0D4A3E]">Reservas Activas de Sala</h3>
                    @forelse($reservasSalasAdmin as $resSalaAdm)
                        <div id="adm-res-sala-{{ $resSalaAdm->id }}" class="p-4 rounded-xl border border-[#BAE6FD] bg-[#F0F9FF]/70 space-y-2 text-xs">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="px-2.5 py-0.5 rounded-lg bg-[#0D4A3E] text-white font-mono text-[10.5px] font-extrabold">
                                        {{ sprintf('L-%02d', $resSalaAdm->laboratorio_id ?? 1) }} · {{ $resSalaAdm->inicio ? \Carbon\Carbon::parse($resSalaAdm->inicio)->format('d/m/Y') : now()->format('d/m/Y') }}
                                    </span>
                                    <p class="font-extrabold text-[#0C3B32] mt-1.5">{{ $resSalaAdm->motivo ?? 'Práctica Académica' }}</p>
                                </div>
                                <span class="font-mono text-[11px] font-extrabold text-[#0284C7]">
                                    {{ $resSalaAdm->inicio ? \Carbon\Carbon::parse($resSalaAdm->inicio)->format('H:i') : '11:00' }} - {{ $resSalaAdm->fin ? \Carbon\Carbon::parse($resSalaAdm->fin)->format('H:i') : '13:00' }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#526E68] py-4 text-center">Sin reservas eventuales activas registradas hoy.</p>
                    @endforelse
                    @if(method_exists($reservasSalasAdmin, 'hasPages') && $reservasSalasAdmin->hasPages())
                        <div class="pt-2">
                            {{ $reservasSalasAdmin->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
        {{-- Listado Paginado de Laboratorios y Equipos con Búsqueda y Desactivación Lógica (SoftDeletes) --}}
        <div class="p-6 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-5">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-4 border-b border-[#DCEAE5]">
                <div>
                    <h2 class="text-base font-black text-[#0C3B32]">Inventario Paginado de Equipos y Baja Lógica (SoftDeletes)</h2>
                    <p class="text-xs text-[#526E68] mt-0.5">Filtra equipos por código, modelo o estado y desactiva o reactiva registros sin pérdida de historial.</p>
                </div>
                <form method="GET" action="{{ route('panel.admin.equipos') }}" class="flex flex-wrap items-center gap-2 text-xs">
                    <input type="text" name="q_eq" value="{{ $qEq ?? '' }}" placeholder="Buscar equipo o inventario..."
                           class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                    <select name="est_eq" class="h-9 px-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] font-bold text-[#0C3B32]">
                        <option value="">Todos los estados</option>
                        <option value="disponible" {{ ($estEq ?? '') === 'disponible' ? 'selected' : '' }}>Disponible</option>
                        <option value="ocupado" {{ ($estEq ?? '') === 'ocupado' ? 'selected' : '' }}>Ocupado</option>
                        <option value="mantenimiento" {{ ($estEq ?? '') === 'mantenimiento' ? 'selected' : '' }}>Mantenimiento</option>
                    </select>
                    <label class="inline-flex items-center gap-1.5 px-2.5 h-9 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] font-bold text-[#526E68] cursor-pointer">
                        <input type="checkbox" name="ver_bajas_eq" value="1" {{ !empty($verBajasEq) ? 'checked' : '' }} class="rounded">
                        <span>Ver bajas</span>
                    </label>
                    <button type="submit" class="h-9 px-3.5 rounded-xl bg-[#0D4A3E] text-white font-extrabold cursor-pointer">Filtrar</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#DCEAE5] text-[10.5px] uppercase text-[#526E68]">
                            <th class="py-2.5 px-3">Inventario</th>
                            <th class="py-2.5 px-3">Laboratorio / PC</th>
                            <th class="py-2.5 px-3">Estado</th>
                            <th class="py-2.5 px-3 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DCEAE5]/70">
                        @forelse($equiposPaginados ?? [] as $eqRow)
                            <tr class="hover:bg-[#F8FBFA]">
                                <td class="py-2.5 px-3 font-mono font-extrabold text-[#0D4A3E]">{{ $eqRow->codigo_inventario }}</td>
                                <td class="py-2.5 px-3 font-bold text-[#0C3B32]">{{ $eqRow->nombre }}</td>
                                <td class="py-2.5 px-3">
                                    @if($eqRow->trashed())
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 border border-slate-300 font-bold uppercase text-[10px]">Desactivado</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] font-bold uppercase text-[10px]">{{ $eqRow->estado }}</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    @if($eqRow->trashed())
                                        <form method="POST" action="{{ route('panel.admin.restore', ['entidad' => 'equipo', 'id' => $eqRow->id]) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#ECFDF5] hover:bg-[#047857] text-[#047857] hover:text-white border border-[#A7F3D0] font-extrabold text-[11px] cursor-pointer transition">Reactivar</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('panel.admin.soft-delete', ['entidad' => 'equipo', 'id' => $eqRow->id]) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#FFF1F2] hover:bg-[#BE123C] text-[#BE123C] hover:text-white border border-[#FECDD3] font-extrabold text-[11px] cursor-pointer transition">Desactivar</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-xs text-[#526E68]">No se encontraron equipos con los filtros aplicados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(isset($equiposPaginados) && method_exists($equiposPaginados, 'hasPages') && $equiposPaginados->hasPages())
                <div class="pt-3 border-t border-[#DCEAE5]">{{ $equiposPaginados->links() }}</div>
            @endif
        </div>
    </section>
    @endif

    @if($seccion === 'indicadores')
    @php
        $ind = $indicadoresReporte ?? [
            'horas_uso_total' => 0,
            'pct_disponibilidad' => 0,
            'total_reservas' => 0,
            'incidencias_abiertas' => 0,
            'incidencias_en_revision' => 0,
            'incidencias_resueltas' => 0,
            'total_mantenimientos' => 0,
            'por_laboratorio' => [],
        ];
    @endphp
    <section id="mod-admin-bitacora" class="space-y-6">
        {{-- DISPONIBILIDAD, INDICADORES Y EXPORTACIÓN CSV / PDF --}}
        <div class="p-6 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-[#DCEAE5]">
                <div>
                    <span class="px-2.5 py-0.5 rounded-md bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] text-[10px] font-extrabold uppercase tracking-wider">
                        Disponibilidad e Indicadores
                    </span>
                    <h2 class="text-lg font-black text-[#0C3B32] mt-1">Métricas del Sistema y Exportación de Reportes</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('panel.admin.export.csv', ['tipo' => 'indicadores']) }}"
                       class="px-3.5 py-2 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold inline-flex items-center gap-1.5 transition shadow-xs">
                        <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        <span>Exportar CSV</span>
                    </a>
                    <a href="{{ route('panel.admin.export.pdf', ['tipo' => 'indicadores']) }}"
                       class="px-3.5 py-2 rounded-xl border border-[#FECDD3] bg-[#FFF1F2] hover:bg-[#BE123C] text-[#BE123C] hover:text-white text-xs font-extrabold inline-flex items-center gap-1.5 transition">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        <span>Exportar PDF</span>
                    </a>
                    <a href="{{ route('panel.admin.export.csv', ['tipo' => 'bitacora']) }}"
                       class="px-3 py-2 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] text-xs font-extrabold transition">
                        Bitácora CSV
                    </a>
                    <a href="{{ route('panel.admin.export.pdf', ['tipo' => 'equipos']) }}"
                       class="px-3 py-2 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] text-xs font-extrabold transition">
                        Equipos PDF
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 font-mono">
                <div class="p-4 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5]">
                    <span class="text-[10px] font-sans font-extrabold uppercase text-[#047857] block">Disponibilidad Global</span>
                    <span class="text-2xl font-black text-[#047857] mt-1 block">{{ $ind['pct_disponibilidad'] }}%</span>
                </div>
                <div class="p-4 rounded-xl border border-[#BAE6FD] bg-[#F0F9FF]">
                    <span class="text-[10px] font-sans font-extrabold uppercase text-[#0284C7] block">Horas de Uso Acumuladas</span>
                    <span class="text-2xl font-black text-[#0284C7] mt-1 block">{{ $ind['horas_uso_total'] }} h</span>
                </div>
                <div class="p-4 rounded-xl border border-[#FDE68A] bg-[#FFFBEB]">
                    <span class="text-[10px] font-sans font-extrabold uppercase text-[#B45309] block">Total de Reservas</span>
                    <span class="text-2xl font-black text-[#B45309] mt-1 block">{{ $ind['total_reservas'] }}</span>
                </div>
                <div class="p-4 rounded-xl border border-[#FECDD3] bg-[#FFF1F2]">
                    <span class="text-[10px] font-sans font-extrabold uppercase text-[#BE123C] block">Incidencias / Mant.</span>
                    <span class="text-2xl font-black text-[#BE123C] mt-1 block">{{ $ind['incidencias_abiertas'] + $ind['incidencias_en_revision'] }} / {{ $ind['total_mantenimientos'] }}</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#DCEAE5] text-[10.5px] uppercase text-[#526E68]">
                            <th class="py-2.5 px-3">Laboratorio</th>
                            <th class="py-2.5 px-3">PCs</th>
                            <th class="py-2.5 px-3">% Disp.</th>
                            <th class="py-2.5 px-3">Horas Uso</th>
                            <th class="py-2.5 px-3">Reservas</th>
                            <th class="py-2.5 px-3">Inc. Abiertas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DCEAE5]/70">
                        @forelse($ind['por_laboratorio'] as $rowLab)
                            <tr class="hover:bg-[#F8FBFA]">
                                <td class="py-2.5 px-3 font-extrabold text-[#0C3B32]">{{ $rowLab['codigo'] }} · {{ $rowLab['nombre'] }}</td>
                                <td class="py-2.5 px-3 font-mono">{{ $rowLab['disponibles'] }}/{{ $rowLab['total_pcs'] }}</td>
                                <td class="py-2.5 px-3 font-mono font-bold text-[#047857]">{{ $rowLab['pct_disponibilidad'] }}%</td>
                                <td class="py-2.5 px-3 font-mono font-bold text-[#0284C7]">{{ $rowLab['horas_uso'] }} h</td>
                                <td class="py-2.5 px-3 font-mono">{{ $rowLab['total_reservas'] }}</td>
                                <td class="py-2.5 px-3 font-mono text-[#BE123C]">{{ $rowLab['incidencias_abiertas'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-5 text-center text-[#526E68]">No hay indicadores registrados todavía.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- IMPORTACIÓN MASIVA POR CSV (EQUIPOS O USUARIOS) --}}
        <div class="p-6 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-4">
            <div class="pb-3 border-b border-[#DCEAE5]">
                <h2 class="text-base font-black text-[#0C3B32]">Importación Masiva mediante Archivo CSV</h2>
                <p class="text-xs text-[#526E68] mt-0.5">
                    Columnas para <strong>Equipos</strong>: <code class="font-mono">laboratorio_id,estacion,codigo_inventario,nombre,marca,modelo,estado</code> ·
                    Para <strong>Usuarios</strong>: <code class="font-mono">name,email,matricula,rol,password,telefono</code> (mín. 8 caracteres).
                </p>
            </div>
            <form method="POST" action="{{ route('panel.admin.import.csv') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 items-end">
                @csrf
                <div>
                    <label for="csv-entidad" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Tipo de Carga *</label>
                    <select id="csv-entidad" name="entidad" required class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32]">
                        <option value="equipos">Equipos / PCs</option>
                        <option value="usuarios">Usuarios Institucionales</option>
                    </select>
                </div>
                <div>
                    <label for="csv-archivo" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Archivo CSV *</label>
                    <input type="file" id="csv-archivo" name="archivo_csv" accept=".csv,.txt" required
                           class="w-full h-10 px-3 py-2 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs text-[#0C3B32]">
                </div>
                <div>
                    <button type="submit"
                            class="w-full h-10 px-4 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold inline-flex items-center justify-center gap-2 cursor-pointer transition shadow-xs">
                        <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        <span>Importar CSV</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Tabla de Bitácora Institucional y Auditoría de Seguridad --}}
        <div class="p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-5">
            <form method="GET" action="{{ route('panel.admin.indicadores') }}" class="flex flex-wrap items-center gap-2 text-xs">
                <input type="text" name="q_bit" value="{{ $qBit ?? '' }}" placeholder="Buscar en bitácora por acción o módulo..."
                       class="flex-1 min-w-[200px] h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                <input type="text" name="mod_bit" value="{{ $modBit ?? '' }}" placeholder="Módulo (ej. Seguridad)"
                       class="h-9 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] font-semibold text-[#0C3B32]">
                <button type="submit" class="h-9 px-3.5 rounded-xl bg-[#0D4A3E] text-white font-extrabold cursor-pointer">Buscar</button>
            </form>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-[#DCEAE5]">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="px-2.5 py-0.5 rounded-md bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] text-[10px] font-extrabold uppercase tracking-wider">
                            Registro de Auditoría
                        </span>
                    </div>
                    <h2 class="text-lg font-black text-[#0C3B32]">Bitácora del Sistema y Trazabilidad de Seguridad</h2>
                    <p class="text-xs text-[#526E68] mt-0.5">
                        Historial cronológico de aprobaciones de cuentas, cambios en horarios fijos, mantenimiento e inventario operativo.
                    </p>
                </div>

                {{-- Filtros instantáneos por módulo de bitácora --}}
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" onclick="window.filterBitacora('all', this)"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#0D4A3E] text-white border-[#0D4A3E]">
                        Todos
                    </button>
                    <button type="button" onclick="window.filterBitacora('cuentas', this)"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]">
                        Cuentas
                    </button>
                    <button type="button" onclick="window.filterBitacora('horarios', this)"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]">
                        Horarios
                    </button>
                    <button type="button" onclick="window.filterBitacora('incidencias', this)"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]">
                        Incidencias
                    </button>
                    <button type="button" onclick="window.filterBitacora('inventario', this)"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]">
                        Inventario
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-[#DCEAE5] text-[10.5px] font-extrabold uppercase tracking-wider text-[#526E68] bg-[#F8FBFA]">
                            <th class="py-3.5 px-4 rounded-tl-xl">Fecha / Hora</th>
                            <th class="py-3.5 px-4">Módulo</th>
                            <th class="py-3.5 px-4">Evento Auditado</th>
                            <th class="py-3.5 px-4">Responsable</th>
                            <th class="py-3.5 px-4 rounded-tr-xl text-right">IP Origen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DCEAE5]">
                        @forelse($bitacorasList as $bit)
                            @php
                                $modLower = strtolower($bit->modulo ?? 'sistema');
                                $modBadgeCls = match(true) {
                                    str_contains($modLower, 'cuenta') || str_contains($modLower, 'auth') => 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]',
                                    str_contains($modLower, 'horario') => 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]',
                                    str_contains($modLower, 'incidencia') => 'border-[#FECDD3] bg-[#FFF1F2] text-[#BE123C]',
                                    default => 'border-[#BAE6FD] bg-[#F0F9FF] text-[#0284C7]',
                                };
                            @endphp
                            <tr data-bitacora-mod="{{ $modLower }}" class="js-bitacora-row hover:bg-[#F8FBFA] transition">
                                <td class="py-3.5 px-4 font-mono text-[11px] font-bold text-[#526E68] whitespace-nowrap">
                                    {{ $bit->created_at ? $bit->created_at->format('d/m/Y H:i') : 'Reciente' }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-lg border text-[10px] font-extrabold uppercase {{ $modBadgeCls }}">
                                        {{ $bit->modulo ?? 'sistema' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 font-bold text-[#0C3B32]">
                                    {{ $bit->accion }}
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="font-extrabold text-[#0C3B32]">{{ $bit->usuario?->name ?? 'Sistema Central' }}</span>
                                    @if($bit->usuario?->matricula)
                                        <span class="font-mono text-[10.5px] text-[#526E68] block">{{ $bit->usuario->matricula }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 font-mono text-[11px] text-[#526E68] text-right whitespace-nowrap">
                                    {{ $bit->ip ?? '127.0.0.1' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-xs text-[#526E68]">
                                    No hay registros en la bitácora de auditoría.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($bitacorasList, 'hasPages') && $bitacorasList->hasPages())
                <div class="pt-3 border-t border-[#DCEAE5]">
                    {{ $bitacorasList->links() }}
                </div>
            @endif
        </div>
    </section>
    @endif
</div>

@endsection

@push('scripts')
<script>
window.switchLabTab = function (containerId, targetPanel, btn) {
    const container = document.getElementById(containerId);
    if (!container) return;
    container.querySelectorAll('[data-tab-panel]').forEach(p => {
        p.classList.toggle('hidden', p.getAttribute('data-tab-panel') !== targetPanel);
    });
    const parent = btn.parentElement;
    if (parent) {
        parent.querySelectorAll('button').forEach(b => {
            b.className = 'adm-tab-btn px-3.5 py-2 rounded-xl border text-xs font-bold flex items-center gap-1.5 shrink-0 cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:text-[#0C3B32]';
        });
        btn.className = 'adm-tab-btn px-3.5 py-2 rounded-xl border text-xs font-bold flex items-center gap-1.5 shrink-0 cursor-pointer transition bg-[#0D4A3E] text-white border-[#0D4A3E]';
    }
};

window.filterAdminUsers = function (roleFilter, btn) {
    document.querySelectorAll('.js-inst-user-row').forEach(row => {
        const r = row.getAttribute('data-user-role');
        row.classList.toggle('hidden', roleFilter !== 'all' && r !== roleFilter);
    });
    if (btn && btn.parentElement) {
        btn.parentElement.querySelectorAll('button').forEach(b => {
            b.className = 'px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]';
        });
        btn.className = 'px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#0D4A3E] text-white border-[#0D4A3E]';
    }
};

window.filterBitacora = function (modFilter, btn) {
    document.querySelectorAll('.js-bitacora-row').forEach(row => {
        const m = row.getAttribute('data-bitacora-mod') || '';
        row.classList.toggle('hidden', modFilter !== 'all' && !m.includes(modFilter));
    });
    if (btn && btn.parentElement) {
        btn.parentElement.querySelectorAll('button').forEach(b => {
            b.className = 'px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#F8FBFA] text-[#526E68] border-[#DCEAE5] hover:bg-[#EFF7F4]';
        });
        btn.className = 'px-3 py-1.5 rounded-xl text-[11px] font-extrabold border cursor-pointer transition bg-[#0D4A3E] text-white border-[#0D4A3E]';
    }
};

/* =========================================================================
 * MÓDULO INTERACTIVO DE HORARIOS FIJOS DE DOCENTES (ADMIN CRUD EN TIEMPO REAL)
 * ========================================================================= */
window.AdminHorariosCRUD = (function () {
    const LABS = @json($labsResumen ?? \App\Support\CatalogoLaboratorios::resumenSalasLigero());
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

    let activeLabId = LABS.length > 0 ? Number(LABS[0].id) : 1;
    let editingId = null;

    function esc(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    let weekOffset = 0;
    const MESES_ADM = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];

    function getMondayOfWeek(offset) {
        const now = new Date();
        const day = now.getDay();
        const diffToMon = (day === 0 ? -6 : 1 - day) + (offset * 7);
        const mon = new Date(now.getFullYear(), now.getMonth(), now.getDate() + diffToMon);
        mon.setHours(0, 0, 0, 0);
        return mon;
    }

    function formatYmdAdm(d) {
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }

    function formatShortAdm(d) {
        return `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}`;
    }

    function shiftWeek(delta) {
        weekOffset += Number(delta || 0);
        renderGrid();
    }

    function resetWeek() {
        weekOffset = 0;
        renderGrid();
    }

    function toMin(hhmm) {
        const parts = String(hhmm || '00:00').split(':');
        return (parseInt(parts[0], 10) || 0) * 60 + (parseInt(parts[1], 10) || 0);
    }

    function nextHourLabel(hhmm, addHours = 2) {
        const h = parseInt(String(hhmm).split(':')[0], 10) || 7;
        const next = Math.min(21, h + addHours);
        return String(next).padStart(2, '0') + ':00';
    }

    function findFixed(labId, diaNum, horaStr) {
        const target = toMin(horaStr);
        return HORARIOS_FIJOS.find(h => {
            if (Number(h.laboratorio_id) !== Number(labId)) return false;
            if (Number(h.dia_semana) !== Number(diaNum)) return false;
            return target >= toMin(h.hora_inicio) && target < toMin(h.hora_fin);
        });
    }

    function findEventual(labId, diaNum, horaStr) {
        const target = toMin(horaStr);
        return RESERVAS_EVENTUALES.find(r => {
            if (Number(r.laboratorio_id) !== Number(labId)) return false;
            if (Number(r.dia_semana) !== Number(diaNum)) return false;
            return target >= toMin(r.hora_inicio) && target < toMin(r.hora_fin);
        });
    }

    function renderGrid() {
        const body = document.getElementById('adm-schedule-grid-body');
        if (!body) return;

        const lab = LABS.find(l => Number(l.id) === Number(activeLabId)) || LABS[0];
        if (lab) {
            const codeEl = document.getElementById('adm-sched-lab-code');
            const nameEl = document.getElementById('adm-sched-lab-name');
            const canonEl = document.getElementById('adm-sched-lab-canon');
            if (codeEl) codeEl.textContent = lab.codigo;
            if (nameEl) nameEl.textContent = lab.nombre;
            if (canonEl) canonEl.textContent = lab.canon ? 'Cañón 4K Activo' : 'Sin Proyector';
        }

        document.querySelectorAll('[data-adm-sched-lab]').forEach(btn => {
            const isSel = Number(btn.getAttribute('data-adm-sched-lab')) === Number(activeLabId);
            btn.className = 'px-3.5 py-2 rounded-xl text-xs font-mono font-extrabold border transition-all cursor-pointer flex items-center gap-1.5 ' +
                (isSel ? 'bg-[#0D4A3E] text-white border-[#0D4A3E] shadow-xs' : 'bg-[#F8FBFA] text-[#0C3B32] border-[#DCEAE5] hover:bg-[#EFF7F4] hover:border-[#A7F3D0]');
        });

        const monDate = getMondayOfWeek(weekOffset);
        const satDate = new Date(monDate.getFullYear(), monDate.getMonth(), monDate.getDate() + 5);
        const weekMonthEl = document.getElementById('adm-week-month-label');
        const weekRangeEl = document.getElementById('adm-week-range-label');
        if (weekMonthEl) {
            weekMonthEl.textContent = `${MESES_ADM[monDate.getMonth()]} ${monDate.getFullYear()}`;
        }
        if (weekRangeEl) {
            weekRangeEl.textContent = `${formatShortAdm(monDate)} – ${formatShortAdm(satDate)}/${monDate.getFullYear()}`;
        }

        const dayDates = {};
        DIAS.forEach(d => {
            const dt = new Date(monDate.getFullYear(), monDate.getMonth(), monDate.getDate() + (d.num - 1));
            dayDates[d.num] = formatYmdAdm(dt);
            const lbl = document.querySelector(`[data-adm-day-date="${d.num}"]`);
            if (lbl) lbl.textContent = formatShortAdm(dt);
        });

        let cntFree = 0;
        let cntFixed = 0;
        let cntEventual = 0;
        const frag = document.createDocumentFragment();
        const labFijos = HORARIOS_FIJOS.filter(h => Number(h.laboratorio_id) === Number(activeLabId));
        const labEventuales = RESERVAS_EVENTUALES.filter(r => Number(r.laboratorio_id) === Number(activeLabId));

        const cleanDocente = s => String(s ?? '').replace(/^[¿?\uFFFD\s·•\-]+/g, '').replace(/¿+/g, '').trim() || 'Docente Titular';
        const dispPcs = Number((lab && lab.conteo && lab.conteo.disponible) ?? (lab && lab.libres) ?? 0);
        const ocupPcs = Number((lab && lab.conteo && lab.conteo.ocupado) ?? (lab && lab.ocupadas) ?? 0);
        const mantPcs = Number((lab && lab.conteo && lab.conteo.mantenimiento) ?? (lab && lab.mantenimiento) ?? 0);
        const totalPcs = Math.max(1, dispPcs + ocupPcs + mantPcs);
        const labEnMantenimiento = mantPcs >= totalPcs;
        const shortNameAdm = (doc, mat) => {
            const c = cleanDocente(doc).replace(/^(Dr\.|Dra\.|Ing\.|Mtro\.|Mtra\.|Lic\.|Prof\.)\s*/i, '').trim();
            const parts = c.split(/\s+/).filter(Boolean);
            if (parts.length >= 2) return parts[parts.length - 1];
            if (parts.length === 1 && parts[0].length <= 12) return parts[0];
            const m = String(mat || 'Clase').trim();
            return m.length > 10 ? m.slice(0, 10) + '…' : m;
        };

        body.style.gridTemplateRows = `repeat(${HORAS.length}, minmax(44px, auto))`;

        HORAS.forEach((horaStr, rowIdx) => {
            const finStr = nextHourLabel(horaStr, 1);
            const timeCell = document.createElement('div');
            timeCell.style.gridColumn = '1';
            timeCell.style.gridRow = String(rowIdx + 1);
            timeCell.className = 'min-h-[44px] sm:min-h-[54px] bg-[#F8FBFA] border-b border-r border-[#DCEAE5] flex flex-col items-center justify-center px-0.5 text-center select-none';
            timeCell.innerHTML = `
                <span class="font-mono text-[9.5px] sm:text-[11px] font-black text-[#0D4A3E] leading-none">${esc(horaStr)}</span>
                <span class="hidden md:block font-mono text-[8.5px] font-bold text-[#526E68] mt-0.5 leading-none">${esc(finStr)}</span>
            `;
            frag.appendChild(timeCell);
        });

        function buildAdmSlotState(dia, horaStr) {
            if (labEnMantenimiento) {
                return { kind: 'mantenimiento', key: 'mant-all', data: null };
            }
            const dateIso = dayDates[dia.num];
            const target = toMin(horaStr);
            const fijo = labFijos.find(h => {
                if (Number(h.dia_semana) !== Number(dia.num)) return false;
                if (h.fecha_inicio && dateIso < String(h.fecha_inicio).slice(0, 10)) return false;
                if (h.fecha_fin && dateIso > String(h.fecha_fin).slice(0, 10)) return false;
                return target >= toMin(h.hora_inicio) && target < toMin(h.hora_fin);
            });
            if (fijo) {
                const k = fijo.id ? `fijo-${fijo.id}` : `fijo-${String(fijo.materia || '').trim()}|${String(fijo.docente_nombre || '').trim()}`;
                return { kind: 'fijo', key: k, data: fijo };
            }
            const eventual = labEventuales.find(r => {
                if (r.fecha) {
                    if (String(r.fecha).slice(0, 10) !== dateIso) return false;
                } else if (Number(r.dia_semana) !== Number(dia.num)) {
                    return false;
                }
                return target >= toMin(r.hora_inicio) && target < toMin(r.hora_fin);
            });
            if (eventual) {
                const est = String(eventual.estado || '').toLowerCase();
                const isPend = est === 'pendiente';
                const k = eventual.id ? `ev-${eventual.id}` : `ev-${est}|${String(eventual.materia || '').trim()}|${String(eventual.docente_nombre || '').trim()}`;
                return { kind: isPend ? 'pendiente' : 'eventual', key: k, data: eventual };
            }
            return { kind: 'libre', key: null, data: null };
        }

        DIAS.forEach(dia => {
            const colIndex = Number(dia.num) + 1;
            const hideSat = Number(dia.num) === 6 ? 'hidden md:flex' : 'flex';
            const states = HORAS.map(h => buildAdmSlotState(dia, h));

            let r = 0;
            while (r < HORAS.length) {
                const st = states[r];

                if (st.kind === 'libre') {
                    cntFree++;
                    const emptyCell = document.createElement('div');
                    emptyCell.style.gridColumn = String(colIndex);
                    emptyCell.style.gridRow = String(r + 1);
                    emptyCell.className = `${hideSat} min-h-[44px] sm:min-h-[54px] w-full h-full bg-[#ECFDF5] border-b border-r border-[#99D5C9] items-center justify-center gap-1 px-0.5`;
                    emptyCell.innerHTML = `
                        <svg class="w-3 h-3 text-[#10B981] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        <span class="sm:hidden text-[9px] font-bold text-[#065F46]/80">Libre</span>
                        <span class="hidden sm:inline text-[10.5px] font-bold text-[#065F46]/80">Disponible</span>
                    `;
                    frag.appendChild(emptyCell);
                    r++;
                    continue;
                }

                let span = 1;
                while (r + span < HORAS.length && states[r + span].kind === st.kind && states[r + span].key === st.key) {
                    span++;
                }

                const startHour = HORAS[r];
                const endHour = nextHourLabel(HORAS[r + span - 1], 1);
                const rangoContinuo = `${startHour} - ${endHour}`;

                if (st.kind === 'fijo') cntFixed += span;
                if (st.kind === 'eventual' || st.kind === 'pendiente') cntEventual += span;

                const slotWrap = document.createElement('div');
                slotWrap.style.gridColumn = String(colIndex);
                slotWrap.style.gridRow = `${r + 1} / span ${span}`;
                slotWrap.className = `${hideSat} p-[3px] sm:p-1 border-b border-r border-[#99D5C9] bg-[#F0FDFA]`;

                const blockBtn = document.createElement('button');
                blockBtn.type = 'button';
                blockBtn.className = 'w-full h-full rounded-lg px-1.5 py-1 sm:px-2 sm:py-1.5 flex flex-col items-start justify-center text-left cursor-pointer transition overflow-hidden';

                if (st.kind === 'mantenimiento') {
                    blockBtn.className += ' bg-[#DBEAFE] hover:bg-[#BFDBFE] text-[#334155] border border-[#64748B] shadow-2xs';
                    blockBtn.innerHTML = `
                        <span class="inline-flex items-center gap-1 text-[9.5px] sm:text-[11px] font-black leading-tight truncate w-full">
                            <svg class="w-3 h-3 shrink-0 text-[#475569]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                            <span class="truncate">Revisión</span>
                        </span>
                        <span class="text-[8.5px] sm:text-[10px] font-semibold text-[#475569] truncate w-full mt-0.5">Mantenimiento</span>
                    `;
                } else if (st.kind === 'fijo') {
                    const fijo = st.data;
                    const docenteLimpio = cleanDocente(fijo.docente_nombre);
                    const shortTxt = shortNameAdm(docenteLimpio, fijo.materia);
                    blockBtn.className += ' bg-[#10B981] hover:bg-[#059669] text-white shadow-xs';
                    blockBtn.setAttribute('data-tip', `Clic para gestionar horario fijo: ${fijo.materia} (${docenteLimpio} · ${rangoContinuo})`);
                    blockBtn.innerHTML = `
                        <span class="inline-flex items-center gap-1 text-[9.5px] sm:text-[11px] font-black leading-tight truncate w-full">
                            <svg class="w-3 h-3 shrink-0 text-[#D1FAE5]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                            <span class="truncate">${esc(shortTxt)}</span>
                        </span>
                        <span class="text-[8.5px] sm:text-[10px] font-semibold text-white/95 leading-tight ${span >= 2 ? 'line-clamp-2' : 'truncate'} w-full mt-0.5">${esc(fijo.materia || 'Clase Fija')}</span>
                        ${span >= 2 ? `<span class="mt-1 px-1.5 py-0.5 rounded bg-black/15 text-[8px] sm:text-[9px] font-extrabold uppercase leading-none">Fija</span>` : ''}
                    `;
                    blockBtn.onclick = () => openEditModal({ ...fijo, docente_nombre: docenteLimpio });
                } else if (st.kind === 'pendiente') {
                    const eventual = st.data;
                    const docenteLimpio = cleanDocente(eventual.docente_nombre);
                    const shortTxt = shortNameAdm(docenteLimpio, eventual.materia);
                    blockBtn.className += ' bg-[#CCFBF1] hover:bg-[#99F6E4] text-[#0F766E] border-2 border-dashed border-[#14B8A6]';
                    blockBtn.innerHTML = `
                        <span class="inline-flex items-center gap-1 text-[9.5px] sm:text-[11px] font-black leading-tight truncate w-full">
                            <svg class="w-3 h-3 shrink-0 text-[#0D9488]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <span class="truncate">${esc(shortTxt)}</span>
                        </span>
                        <span class="text-[8.5px] sm:text-[10px] font-bold text-[#0F766E]/85 leading-tight ${span >= 2 ? 'line-clamp-2' : 'truncate'} w-full mt-0.5">${esc(eventual.materia || 'Solicitud')}</span>
                        <span class="mt-0.5 px-1 py-0.5 rounded bg-[#14B8A6]/15 text-[#0F766E] text-[8px] sm:text-[9px] font-extrabold uppercase leading-none">Pendiente</span>
                    `;
                    blockBtn.onclick = () => {
                        if (window.LabTIUI && window.LabTIUI.openClassDrawer) {
                            window.LabTIUI.openClassDrawer({ ...eventual, docente_nombre: docenteLimpio, dia_nombre: dia.nombre, rango: rangoContinuo, tipo: 'eventual' });
                        }
                    };
                } else {
                    const eventual = st.data;
                    const docenteLimpio = cleanDocente(eventual.docente_nombre);
                    const shortTxt = shortNameAdm(docenteLimpio, eventual.materia);
                    blockBtn.className += ' bg-[#0EA5E9] hover:bg-[#0284C7] text-white shadow-xs';
                    blockBtn.innerHTML = `
                        <span class="inline-flex items-center gap-1 text-[9.5px] sm:text-[11px] font-black leading-tight truncate w-full">
                            <svg class="w-3 h-3 shrink-0 text-[#E0F2FE]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            <span class="truncate">${esc(shortTxt)}</span>
                        </span>
                        <span class="text-[8.5px] sm:text-[10px] font-semibold text-white/95 leading-tight ${span >= 2 ? 'line-clamp-2' : 'truncate'} w-full mt-0.5">${esc(eventual.materia || 'Reserva')}</span>
                        ${span >= 2 ? `<span class="mt-1 px-1.5 py-0.5 rounded bg-black/15 text-[8px] sm:text-[9px] font-extrabold uppercase leading-none">Reserva</span>` : ''}
                    `;
                    blockBtn.onclick = () => {
                        if (window.LabTIUI && window.LabTIUI.openClassDrawer) {
                            window.LabTIUI.openClassDrawer({ ...eventual, docente_nombre: docenteLimpio, dia_nombre: dia.nombre, rango: rangoContinuo, tipo: 'eventual' });
                        }
                    };
                }

                slotWrap.appendChild(blockBtn);
                frag.appendChild(slotWrap);
                r += span;
            }
        });
        body.replaceChildren(frag);

        const elFree = document.getElementById('adm-sched-cnt-free');
        const elFixed = document.getElementById('adm-sched-cnt-fixed');
        const elEv = document.getElementById('adm-sched-cnt-eventual');
        const elKpiHor = document.getElementById('adm-kpi-horarios');
        if (elFree) elFree.textContent = cntFree;
        if (elFixed) elFixed.textContent = cntFixed;
        if (elEv) elEv.textContent = cntEventual;
        if (elKpiHor) elKpiHor.textContent = HORARIOS_FIJOS.length;
    }

    function selectLab(labId) {
        activeLabId = Number(labId);
        renderGrid();
    }

    function openEditModal(fijo) {
        if (!fijo || !fijo.id) return;
        if (!window.confirm(`¿Eliminar el horario fijo "${fijo.materia}" (${fijo.dia_nombre} ${fijo.hora_inicio}-${fijo.hora_fin})?`)) return;
        editingId = fijo.id;
        deleteCurrent();
    }

    function closeModal() {}

    async function deleteCurrent() {
        if (!editingId) return;
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
            const res = await fetch(`/panel/horarios-fijos/${editingId}/eliminar`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (data.success) {
                HORARIOS_FIJOS = data.horariosFijos || HORARIOS_FIJOS.filter(h => Number(h.id) !== Number(editingId));
                if (window.BM_DATA) window.BM_DATA.horariosFijos = HORARIOS_FIJOS;
                renderGrid();
            }
        } catch (err) {
        }
    }

    function initAdminView() {
        renderGrid();
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        // Submit AJAX para Aceptar / Rechazar Cuentas Pendientes (Rol Fijo + Notificación SMTP Real)
        document.querySelectorAll('.js-ajax-account-form').forEach(f => {
            if (f.dataset.ajaxBound === '1') return;
            f.dataset.ajaxBound = '1';
            f.addEventListener('submit', function (e) {
                e.preventDefault();
                const runAccountAction = async () => {
                    const fd = new FormData(f);
                    const userId = fd.get('user_id');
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
                            const card = document.getElementById(`pend-user-card-${userId}`);
                            if (card) card.remove();
                            const pendBadge = document.getElementById('adm-badge-pendientes');
                            const kpiPend = document.getElementById('adm-kpi-pendientes');
                            const navPend = document.getElementById('nav-badge-pendientes');
                            if (pendBadge) {
                                const nextCount = Math.max(0, (parseInt(pendBadge.textContent, 10) || 1) - 1);
                                pendBadge.textContent = nextCount;
                                if (kpiPend) kpiPend.textContent = nextCount;
                                if (navPend) {
                                    navPend.textContent = nextCount;
                                    if (nextCount === 0) navPend.classList.add('hidden');
                                }
                            }
                            if (data.estado === 'aprobado' && data.usuario) {
                                const list = document.getElementById('adm-approved-users-list');
                                if (list) {
                                    const row = document.createElement('div');
                                    row.className = 'js-inst-user-row p-4 rounded-xl border border-[#A7F3D0] flex flex-wrap items-center justify-between gap-3 text-xs bg-[#ECFDF5]/60 bm-reveal';
                                    row.setAttribute('data-user-role', data.usuario.rol_slug || 'alumno');
                                    row.innerHTML = `
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="font-extrabold text-sm text-[#0C3B32]">${esc(data.usuario.name)}</p>
                                                <span class="px-2.5 py-0.5 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] text-[10px] font-extrabold shrink-0">Rol Fijo: ${esc(data.usuario.rol_label)}</span>
                                            </div>
                                            <span class="font-mono text-[11px] text-[#526E68] block mt-1">${esc(data.usuario.matricula)} · ${esc(data.usuario.email)}</span>
                                        </div>
                                        <div class="shrink-0">
                                            <span class="px-3 py-1 rounded-lg border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] text-[10.5px] font-extrabold uppercase inline-flex items-center gap-1.5">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>
                                                <span>Activo</span>
                                            </span>
                                        </div>
                                    `;
                                    list.prepend(row);
                                }
                            }
                            // Notificar únicamente cuando se confirma/aprueba la solicitud de cuenta
                            if (window.LabTIUI && data.estado === 'aprobado') {
                                const tone = data.mail_sent === false ? 'warning' : 'ok';
                                const duration = data.mail_sent === false ? 6500 : 4200;
                                window.LabTIUI.toast(esc(data.message || 'Solicitud de cuenta aprobada.'), tone, duration);
                            }
                        }
                    } catch (err) {
                    }
                };
                if (window.LabTIUI && window.LabTIUI.withSubmitLock) {
                    window.LabTIUI.withSubmitLock(f, runAccountAction, 'Procesando...');
                } else {
                    runAccountAction();
                }
            });
        });

        // Submit AJAX para Alternar Estado Activo / Inactivo de Cuentas Institucionales
        document.querySelectorAll('.js-ajax-toggle-user-state').forEach(f => {
            if (f.dataset.ajaxBound === '1') return;
            f.dataset.ajaxBound = '1';
            f.addEventListener('submit', function (e) {
                e.preventDefault();
                const runToggle = async () => {
                    const fd = new FormData(f);
                    const userId = fd.get('user_id');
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
                            const isNowActive = data.activo !== undefined ? Boolean(data.activo) : (data.estado === 'aprobado');
                            const badge = document.getElementById(`inst-user-badge-${userId}`);
                            if (badge) {
                                badge.className = 'px-3 py-1 rounded-lg border text-[10.5px] font-extrabold uppercase inline-flex items-center gap-1.5 ' +
                                    (isNowActive ? 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]' : 'border-[#FECDD3] bg-[#FFF1F2] text-[#BE123C]');
                                badge.innerHTML = `
                                    <span class="w-1.5 h-1.5 rounded-full ${isNowActive ? 'bg-[#10B981]' : 'bg-[#F43F5E]'}"></span>
                                    <span class="js-state-label">${isNowActive ? 'Activo' : 'Inactivo'}</span>
                                `;
                            }
                            const accionInput = f.querySelector('input[name="accion"]');
                            const btn = f.querySelector('button[type="submit"]');
                            if (accionInput) accionInput.value = isNowActive ? 'suspender' : 'activar';
                            if (btn) {
                                btn.textContent = isNowActive ? 'Desactivar' : 'Activar';
                                btn.className = 'px-3.5 py-1.5 rounded-xl border font-extrabold text-[11px] cursor-pointer transition ' +
                                    (isNowActive
                                        ? 'border-[#FECDD3] bg-[#FFF1F2] text-[#BE123C] hover:bg-[#BE123C] hover:text-white'
                                        : 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] hover:bg-[#0D4A3E] hover:text-white');
                            }
                        }
                    } catch (err) {
                    }
                };
                if (window.LabTIUI && window.LabTIUI.withSubmitLock) {
                    window.LabTIUI.withSubmitLock(f, runToggle, 'Actualizando...');
                } else {
                    runToggle();
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAdminView, { once: true });
    } else {
        initAdminView();
    }

    return { selectLab, shiftWeek, resetWeek, renderGrid, openEditModal, closeModal, deleteCurrent };
})();
</script>
@endpush
