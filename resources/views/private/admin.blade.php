@extends('layouts.private')

@section('title', 'Dashboard de Administrador · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
@php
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
@endphp

<div class="space-y-8">
    {{-- ======================================================================= --}}
    {{-- CABECERA INSTITUCIONAL CON ILUSTRACIÓN SVG Y KPIS CON ÍCONOS PASTEL     --}}
    {{-- ======================================================================= --}}
    <div class="relative overflow-hidden p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] flex flex-wrap items-center justify-between gap-6 bg-white shadow-xs">
        <svg class="pointer-events-none select-none absolute -right-4 -top-6 w-72 h-52 opacity-20 text-[#10B981]" viewBox="0 0 280 200" fill="none" aria-hidden="true">
            <path d="M180 24 L240 46 V102 C240 142 212 172 180 184 C148 172 120 142 120 102 V46 L180 24 Z" stroke="#0D4A3E" stroke-width="2.5" fill="#A7F3D0" fill-opacity="0.35"/>
            <polyline points="158 104 174 120 206 88" stroke="#10B981" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="76" cy="54" r="6" fill="#10B981"/>
            <circle cx="58" cy="128" r="5" fill="#0D4A3E"/>
            <path d="M76 54 L120 68 M58 128 L124 114" stroke="#10B981" stroke-width="1.5" stroke-dasharray="4 4"/>
        </svg>

        <div class="relative z-10 flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl border border-[#A7F3D0] flex items-center justify-center bg-[#ECFDF5] text-[#0D4A3E] shrink-0">
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="px-3 py-1 rounded-lg border border-[#A7F3D0] text-[10.5px] font-extrabold uppercase bg-[#ECFDF5] text-[#047857]">
                        Rol Fijo: Administrador Central
                    </span>
                    <span class="text-xs font-mono font-bold text-[#526E68]">{{ $usuario->matricula ?? 'MN-ADM-001' }} · {{ $usuario->email ?? 'admin@metalnet.edu' }}</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-black mt-1 text-[#0C3B32]">
                    Gobierno Institucional, Seguridad y Horarios Académicos
                </h1>
            </div>
        </div>

        {{-- KPIs Globales del Sistema con contenedores SVG pastel w-11 h-11 --}}
        <div class="relative z-10 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 font-mono">
            <div class="px-3.5 py-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] flex items-center gap-2.5">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-[#EFF7F4] text-[#0D4A3E] shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/></svg>
                </span>
                <div>
                    <span class="text-lg font-black block leading-none text-[#0C3B32]">{{ $totales['labs'] ?? 10 }}</span>
                    <span class="text-[10px] font-sans font-extrabold uppercase text-[#526E68] mt-1 block">Salas</span>
                </div>
            </div>
            <div class="px-3.5 py-3 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] flex items-center gap-2.5">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-white text-[#047857] shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </span>
                <div>
                    <span id="adm-kpi-disp" class="text-lg font-black block leading-none text-[#047857]">{{ $totales['disponible'] ?? 88 }}</span>
                    <span class="text-[10px] font-sans font-extrabold uppercase text-[#047857] mt-1 block">Libres</span>
                </div>
            </div>
            <div class="px-3.5 py-3 rounded-xl border border-[#FDE68A] bg-[#FFFBEB] flex items-center gap-2.5">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-white text-[#B45309] shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
                <div>
                    <span id="adm-kpi-pendientes" class="text-lg font-black block leading-none text-[#B45309]">{{ $kpis['cuentas_pendientes'] ?? $cuentasPendientesList->count() }}</span>
                    <span class="text-[10px] font-sans font-extrabold uppercase text-[#B45309] mt-1 block">Pendientes</span>
                </div>
            </div>
            <div class="px-3.5 py-3 rounded-xl border border-[#A7F3D0] bg-[#ECFDF5] flex items-center gap-2.5">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-white text-[#0D4A3E] shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                </span>
                <div>
                    <span id="adm-kpi-usuarios" class="text-lg font-black block leading-none text-[#0D4A3E]">{{ $kpis['usuarios_activos'] ?? $usuariosList->count() }}</span>
                    <span class="text-[10px] font-sans font-extrabold uppercase text-[#0D4A3E] mt-1 block">Cuentas</span>
                </div>
            </div>
            <div class="px-3.5 py-3 rounded-xl border border-[#BAE6FD] bg-[#F0F9FF] flex items-center gap-2.5">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-white text-[#0284C7] shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </span>
                <div>
                    <span id="adm-kpi-horarios" class="text-lg font-black block leading-none text-[#0284C7]">{{ count($fijos) }}</span>
                    <span class="text-[10px] font-sans font-extrabold uppercase text-[#0284C7] mt-1 block">Clases</span>
                </div>
            </div>
            <div class="px-3.5 py-3 rounded-xl border border-[#FECDD3] bg-[#FFF1F2] flex items-center gap-2.5">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center bg-white text-[#BE123C] shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/></svg>
                </span>
                <div>
                    <span class="text-lg font-black block leading-none text-[#BE123C]">{{ $kpis['incidencias_abiertas'] ?? ($totales['mantenimiento'] ?? 0) }}</span>
                    <span class="text-[10px] font-sans font-extrabold uppercase text-[#BE123C] mt-1 block">Fallas</span>
                </div>
            </div>
        </div>
    </div>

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
                            'encargado' => 'border-[#BAE6FD] bg-[#F0F9FF] text-[#0284C7]',
                            'docente'   => 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]',
                            default     => 'border-[#A7F3D0] bg-[#ECFDF5] text-[#047857]',
                        };
                    @endphp
                    <div id="pend-user-card-{{ $usrPend->id }}" class="p-4 rounded-xl border border-[#DCEAE5] space-y-3 text-xs bg-[#F8FBFA] hover:border-[#A7F3D0] transition">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-extrabold text-sm truncate text-[#0C3B32]">{{ $usrPend->name }}</p>
                                <span class="font-mono text-[11px] block truncate text-[#526E68] mt-0.5">{{ $usrPend->matricula }} · {{ $usrPend->email }}</span>
                                @if($usrPend->created_at)
                                    <span class="text-[10.5px] text-[#526E68] block mt-1">Registrado: {{ $usrPend->created_at->format('d/m/Y H:i') }}</span>
                                @endif
                            </div>
                            <span class="px-2.5 py-1 rounded-lg border text-[10px] font-extrabold uppercase shrink-0 {{ $pendBadgeCls }}"
                                  title="Rol elegido en el registro (Fijo e Inmutable)">
                                Rol Fijo: {{ $pendLabel }}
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

            <div id="adm-approved-users-list" class="space-y-3 max-h-[430px] overflow-y-auto pr-1">
                @foreach($usuariosList as $usr)
                    @php
                        $usrRoleSlug = $usr->primaryRoleSlug();
                        $usrRoleLabel = $usr->primaryRoleLabel();
                        $isActivo = (bool) ($usr->activo ?? true) && $usr->estado === 'aprobado';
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
                            @else
                                <span class="px-3 py-1.5 rounded-xl border border-[#DCEAE5] bg-white text-[#526E68] text-[10.5px] font-bold">
                                    Protegido
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if(method_exists($usuariosList, 'hasPages') && $usuariosList->hasPages())
                <div class="pt-3 border-t border-[#DCEAE5]">
                    {{ $usuariosList->links() }}
                </div>
            @endif
        </section>
    </div>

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
                    Haz clic en cualquier bloque verde (<strong class="text-[#047857]">Disponible</strong>) para asignar una clase fija en 2 clics, o haz clic sobre una clase en ámbar (<strong class="text-[#B45309]">Clase Fija</strong>) para editarla o eliminarla.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <button type="button"
                        onclick="window.AdminHorariosCRUD.openCreateModal()"
                        class="px-5 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-black inline-flex items-center gap-2 cursor-pointer transition shadow-xs">
                    <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Asignar Nuevo Horario Fijo</span>
                </button>
            </div>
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
                <strong id="adm-sched-lab-name" class="text-sm font-black text-[#0C3B32]">Redes Cisco y Telecomunicaciones</strong>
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

        {{-- Cuadrícula Escolar Moderna Redondeada (Lunes a Sábado · 07:00 a 20:00) --}}
        <div class="overflow-x-auto pb-2">
            <div class="min-w-[1160px] space-y-4">
                {{-- Encabezados de Días en Píldoras Redondeadas --}}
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

                {{-- Cuerpo de Celdas Independientes Redondeadas --}}
                <div id="adm-schedule-grid-body" class="space-y-4"></div>
            </div>
        </div>
    </section>

    {{-- ======================================================================= --}}
    {{-- MÓDULO 4: BITÁCORA DE AUDITORÍA Y RESUMEN GLOBAL DEL SISTEMA            --}}
    {{-- ======================================================================= --}}
    <section id="mod-admin-bitacora" class="space-y-7">
        {{-- Resumen Global de Disponibilidad de los 10 Laboratorios --}}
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
                            <span class="text-[#047857]"><strong data-lab-free-count="{{ $labSummary['id'] }}">{{ $labSummary['conteo']['disponible'] }}</strong> Libres</span>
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

        {{-- Tabla de Bitácora Institucional y Auditoría de Seguridad --}}
        <div class="p-6 sm:p-7 rounded-2xl border border-[#DCEAE5] bg-white shadow-xs space-y-5">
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
</div>

{{-- ======================================================================= --}}
{{-- MODAL CRUD: CREAR / EDITAR / ELIMINAR HORARIO FIJO DE DOCENTE           --}}
{{-- ======================================================================= --}}
<div id="modal-admin-horario-fijo" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#0C3B32]/60 backdrop-blur-xs">
    <div class="w-full max-w-lg rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-7 shadow-2xl space-y-5">
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-[#DCEAE5]">
            <div>
                <span id="mah-badge" class="px-2.5 py-0.5 rounded-lg bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309] text-[10.5px] font-extrabold uppercase tracking-wider">
                    Módulo de Horarios Fijos
                </span>
                <h3 id="mah-title" class="text-lg font-black text-[#0C3B32] mt-1.5">
                    Asignar Horario Fijo de Docente
                </h3>
                <p class="text-xs text-[#526E68] mt-0.5">
                    Se sincroniza automáticamente con la vista pública y con el calendario de docentes.
                </p>
            </div>
            <button type="button" onclick="window.AdminHorariosCRUD.closeModal()"
                    class="w-8 h-8 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#526E68] flex items-center justify-center cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
            </button>
        </div>

        <form id="form-admin-horario-fijo" method="POST" action="{{ route('panel.horarios-fijos.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="horario_id" id="mah-horario-id" value="">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Laboratorio (L-01 a L-10) *</label>
                    <select name="laboratorio_id" id="mah-lab-id" required
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                        @foreach($labsList as $l)
                            <option value="{{ $l['id'] }}">{{ $l['codigo'] }} · {{ $l['nombre_corto'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Día de la Semana *</label>
                    <select name="dia_semana" id="mah-dia-semana" required
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                        @foreach($diasMap as $dNum => $dNom)
                            <option value="{{ $dNum }}">{{ $dNom }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Hora de Inicio *</label>
                    <select name="hora_inicio" id="mah-hora-inicio" required
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-extrabold text-[#0D4A3E] focus:outline-none focus:border-[#0D4A3E]">
                        @foreach($horas as $h)
                            <option value="{{ $h }}">{{ $h }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Hora de Fin *</label>
                    <select name="hora_fin" id="mah-hora-fin" required
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-extrabold text-[#0D4A3E] focus:outline-none focus:border-[#0D4A3E]">
                        @foreach(['08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00','21:00'] as $hFin)
                            <option value="{{ $hFin }}">{{ $hFin }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Docente Registrado (Opcional)</label>
                    <select name="user_id" id="mah-user-id"
                            onchange="window.AdminHorariosCRUD.syncDocenteName(this)"
                            class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                        <option value="">--Escribir nombre manual--</option>
                        @foreach($docentesList as $docItem)
                            <option value="{{ $docItem->id }}" data-doc-name="{{ $docItem->name }}">
                                {{ $docItem->name }} ({{ $docItem->matricula }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Nombre del Docente *</label>
                    <input type="text" name="docente_nombre" id="mah-docente-nombre" required
                           placeholder="Ej. Mtro. Carlos Mendoza"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Materia / Clase *</label>
                    <input type="text" name="materia" id="mah-materia" required
                           placeholder="Ej. Enrutamiento y Conmutación WAN (CCNA)"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Grupo</label>
                    <input type="text" name="grupo" id="mah-grupo" value="MN-TI-801"
                           class="w-full h-10 px-3.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-mono font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2.5 pt-3 border-t border-[#DCEAE5]">
                <button type="button" id="mah-btn-delete"
                        onclick="window.AdminHorariosCRUD.deleteCurrent()"
                        class="hidden px-4 py-2.5 rounded-xl border border-[#FECDD3] bg-[#FFF1F2] hover:bg-[#BE123C] text-[#BE123C] hover:text-white text-xs font-extrabold cursor-pointer transition">
                    Eliminar Horario Fijo
                </button>
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" onclick="window.AdminHorariosCRUD.closeModal()"
                            class="px-4 py-2.5 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] text-xs font-bold text-[#526E68] cursor-pointer">
                        Cancelar
                    </button>
                    <button type="submit" id="mah-btn-submit"
                            class="px-5 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-black cursor-pointer transition shadow-xs">
                        Guardar Horario Fijo
                    </button>
                </div>
            </div>
        </form>
    </div>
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
        const pcCountsBadgesHtml = `
            <div class="flex items-center justify-between gap-1 px-2 py-1 rounded-lg bg-white/80 border border-black/5 font-mono text-[9.5px] font-extrabold leading-none">
                <span class="inline-flex items-center gap-1 text-[#047857]"><span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>${dispPcs} disp</span>
                <span class="inline-flex items-center gap-1 text-[#B45309]"><span class="w-1.5 h-1.5 rounded-full bg-[#F59E0B]"></span>${ocupPcs} ocup</span>
                <span class="inline-flex items-center gap-1 text-[#BE123C]"><span class="w-1.5 h-1.5 rounded-full bg-[#F43F5E]"></span>${mantPcs} rev</span>
            </div>
        `;
        const BASE_CARD_CLASSES = 'h-[148px] min-h-[148px] max-h-[148px] p-3.5 rounded-2xl flex flex-col justify-between overflow-hidden transition-all duration-200';

        HORAS.forEach(horaStr => {
            const finStr = nextHourLabel(horaStr, 1);
            const row = document.createElement('div');
            row.className = 'grid grid-cols-7 gap-3.5 items-stretch';

            const timePill = document.createElement('div');
            timePill.className = `${BASE_CARD_CLASSES} bg-[#F8FBFA] border border-[#DCEAE5] text-center shadow-2xs`;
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
                const target = toMin(horaStr);
                const fijo = labFijos.find(h => Number(h.dia_semana) === Number(dia.num) && target >= toMin(h.hora_inicio) && target < toMin(h.hora_fin));
                const eventual = !fijo ? labEventuales.find(r => Number(r.dia_semana) === Number(dia.num) && target >= toMin(r.hora_inicio) && target < toMin(r.hora_fin)) : null;
                const cell = document.createElement('div');

                if (fijo) {
                    cntFixed++;
                    const docenteLimpio = cleanDocente(fijo.docente_nombre);
                    const rangoTxt = fijo.rango || `${horaStr} - ${finStr}`;
                    cell.className = `group ${BASE_CARD_CLASSES} bg-[#FFFBEB] border border-[#FDE68A] hover:border-amber-400 hover:-translate-y-1 hover:shadow-md cursor-pointer`;
                    cell.setAttribute('data-tip', `Clic para editar o eliminar horario fijo: ${fijo.materia} (${docenteLimpio})`);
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
                            <span class="font-extrabold text-[#0D4A3E] group-hover:underline shrink-0">Editar</span>
                        </div>
                    `;
                    cell.onclick = () => openEditModal({ ...fijo, docente_nombre: docenteLimpio });
                } else if (eventual) {
                    cntEventual++;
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
                            <span class="font-mono text-[10px] font-bold text-[#0284C7] shrink-0">${esc(eventual.grupo)}</span>
                        </div>
                    `;
                    cell.onclick = () => {
                        if (window.MetalNetUI && window.MetalNetUI.openClassDrawer) {
                            window.MetalNetUI.openClassDrawer({ ...eventual, docente_nombre: docenteLimpio, tipo: 'eventual' });
                        }
                    };
                } else {
                    cntFree++;
                    cell.className = `group ${BASE_CARD_CLASSES} bg-[#ECFDF5] border border-[#A7F3D0] hover:bg-[#D1FAE5] hover:-translate-y-1 hover:shadow-md hover:border-emerald-400 cursor-pointer`;
                    cell.setAttribute('data-tip', `Clic para asignar clase fija en ${lab.codigo} · ${dia.nombre} ${horaStr}`);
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
                            <span class="font-mono text-[10px] font-bold text-[#047857] truncate">${esc(lab.codigo)} · ${dispPcs} Libres</span>
                            <span class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#0D4A3E] group-hover:text-[#047857] shrink-0">
                                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/><line x1="12" x2="12" y1="13" y2="19"/><line x1="9" x2="15" y1="16" y2="16"/></svg>
                                <span class="group-hover:underline">Asignar &rarr;</span>
                            </span>
                        </div>
                    `;
                    cell.onclick = () => openCreateModal(activeLabId, dia.num, horaStr);
                }

                row.appendChild(cell);
            });

            frag.appendChild(row);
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

    function syncDocenteName(selectEl) {
        const opt = selectEl.options[selectEl.selectedIndex];
        const docName = opt ? opt.getAttribute('data-doc-name') : '';
        const input = document.getElementById('mah-docente-nombre');
        if (docName && input) {
            input.value = docName;
        }
    }

    function openCreateModal(labId = null, diaNum = 1, horaIni = '07:00') {
        editingId = null;
        document.getElementById('mah-horario-id').value = '';
        document.getElementById('mah-lab-id').value = labId || activeLabId;
        document.getElementById('mah-dia-semana').value = diaNum || 1;
        document.getElementById('mah-hora-inicio').value = horaIni || '07:00';
        document.getElementById('mah-hora-fin').value = nextHourLabel(horaIni || '07:00', 2);
        document.getElementById('mah-user-id').value = '';
        document.getElementById('mah-docente-nombre').value = '';
        document.getElementById('mah-materia').value = '';
        document.getElementById('mah-grupo').value = 'MN-TI-801';
        document.getElementById('mah-title').textContent = 'Asignar Nuevo Horario Fijo de Docente';
        document.getElementById('mah-btn-submit').textContent = 'Guardar Horario Fijo';
        document.getElementById('mah-btn-delete').classList.add('hidden');

        const modal = document.getElementById('modal-admin-horario-fijo');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function openEditModal(fijo) {
        editingId = fijo.id;
        document.getElementById('mah-horario-id').value = fijo.id;
        document.getElementById('mah-lab-id').value = fijo.laboratorio_id;
        document.getElementById('mah-dia-semana').value = fijo.dia_semana;
        document.getElementById('mah-hora-inicio').value = fijo.hora_inicio;
        document.getElementById('mah-hora-fin').value = fijo.hora_fin;
        document.getElementById('mah-user-id').value = fijo.user_id || '';
        document.getElementById('mah-docente-nombre').value = fijo.docente_nombre || '';
        document.getElementById('mah-materia').value = fijo.materia || '';
        document.getElementById('mah-grupo').value = fijo.grupo || 'MN-TI-801';
        document.getElementById('mah-title').textContent = `Editar Horario Fijo · ${fijo.lab_codigo} (${fijo.dia_nombre})`;
        document.getElementById('mah-btn-submit').textContent = 'Actualizar Horario Fijo';
        document.getElementById('mah-btn-delete').classList.remove('hidden');

        const modal = document.getElementById('modal-admin-horario-fijo');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal() {
        const modal = document.getElementById('modal-admin-horario-fijo');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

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
                closeModal();
                if (window.MetalNetUI) window.MetalNetUI.toast(data.message || 'Horario fijo eliminado.', 'ok');
            } else {
                if (window.MetalNetUI) window.MetalNetUI.toast(data.message || 'No se pudo eliminar el horario.', 'error');
            }
        } catch (err) {
            if (window.MetalNetUI) window.MetalNetUI.toast('Error de conexión al eliminar horario.', 'error');
        }
    }

    function initAdminView() {
        renderGrid();
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        // Submit AJAX de Crear/Editar Horario Fijo con bloqueo anti-doble clic
        const form = document.getElementById('form-admin-horario-fijo');
        if (form && form.dataset.ajaxBound !== '1') {
            form.dataset.ajaxBound = '1';
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const runSave = async () => {
                    const formData = new FormData(form);
                    try {
                        const res = await fetch(form.action, {
                            method: 'POST',
                            body: formData,
                            headers: {
                                'X-CSRF-TOKEN': token || formData.get('_token') || '',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            HORARIOS_FIJOS = data.horariosFijos || HORARIOS_FIJOS;
                            if (window.BM_DATA) window.BM_DATA.horariosFijos = HORARIOS_FIJOS;
                            activeLabId = Number(formData.get('laboratorio_id')) || activeLabId;
                            closeModal();
                            renderGrid();
                            if (window.MetalNetUI) window.MetalNetUI.toast(data.message || 'Horario fijo guardado.', 'ok');
                        } else {
                            if (window.MetalNetUI) window.MetalNetUI.toast((data && data.message) || 'Conflicto de horario detectado.', 'error');
                        }
                    } catch (err) {
                        if (window.MetalNetUI) window.MetalNetUI.toast('Error de conexión al guardar horario fijo.', 'error');
                    }
                };
                if (window.MetalNetUI && window.MetalNetUI.withSubmitLock) {
                    window.MetalNetUI.withSubmitLock(form, runSave, 'Guardando...');
                } else {
                    runSave();
                }
            });
        }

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
                            if (window.MetalNetUI) {
                                const tone = data.mail_sent === false ? 'warning' : 'ok';
                                const duration = data.mail_sent === false ? 6500 : 4200;
                                window.MetalNetUI.toast(esc(data.message || 'Cuenta actualizada.'), tone, duration);
                            }
                        } else if (window.MetalNetUI) {
                            window.MetalNetUI.toast(esc((data && data.message) || 'No fue posible actualizar la cuenta.'), 'error');
                        }
                    } catch (err) {
                        if (window.MetalNetUI) window.MetalNetUI.toast('Error al procesar la cuenta.', 'error');
                    }
                };
                if (window.MetalNetUI && window.MetalNetUI.withSubmitLock) {
                    window.MetalNetUI.withSubmitLock(f, runAccountAction, 'Procesando...');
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
                            if (window.MetalNetUI) window.MetalNetUI.toast(esc(data.message), 'ok');
                        } else if (window.MetalNetUI) {
                            window.MetalNetUI.toast(esc((data && data.message) || 'Acción no permitida.'), 'error');
                        }
                    } catch (err) {
                        if (window.MetalNetUI) window.MetalNetUI.toast('Error al cambiar estado de la cuenta.', 'error');
                    }
                };
                if (window.MetalNetUI && window.MetalNetUI.withSubmitLock) {
                    window.MetalNetUI.withSubmitLock(f, runToggle, 'Actualizando...');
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

    return { selectLab, renderGrid, openCreateModal, openEditModal, closeModal, deleteCurrent, syncDocenteName };
})();
</script>
@endpush
