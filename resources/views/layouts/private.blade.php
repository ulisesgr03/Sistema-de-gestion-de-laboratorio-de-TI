<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="shell-type" content="private_dashboard">

    <title>@yield('title', 'Dashboard Privado') · {{ $institutionName ?? config('app.institution_name', 'Gestión de Laboratorios') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alegreya+Sans:wght@400;600;700;800;900&family=JetBrains+Mono:wght@600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        "surface": "#F2F8F6",
                        "surface-dim": "#DCEAE5",
                        "surface-bright": "#FFFFFF",
                        "surface-container-lowest": "#FFFFFF",
                        "surface-container-low": "#F8FBFA",
                        "surface-container": "#EFF7F4",
                        "surface-container-high": "#E5F2ED",
                        "surface-container-highest": "#DCEAE5",
                        "outline": "#526E68",
                        "outline-variant": "#DCEAE5",
                        "primary": "#0D4A3E",
                        "primary-container": "#09352C",
                        "on-primary": "#FFFFFF",
                        "secondary": "#047857",
                        "secondary-container": "#ECFDF5",
                        "on-secondary-container": "#047857",
                        "tertiary": "#526E68",
                        "error": "#BE123C",
                        "error-container": "#FFF1F2",
                        "on-surface": "#0C3B32",
                        "on-surface-variant": "#526E68",

                        "status-available": "#047857",
                        "status-occupied": "#B45309",
                        "status-unavailable": "#BE123C",

                        "text-main": "#0C3B32",
                        "text-sub": "#526E68",
                        "text-muted": "#526E68",

                        "dark-spruce": "#FFFFFF",
                        "sea-green": "#F8FBFA",
                        "muted-teal": "#DCEAE5",
                        "icy-blue": "#0D4A3E",
                        "tea-green": "#ECFDF5",
                        "dark-slate-grey": "#FFFFFF",
                        "fern": "#F8FBFA",
                        "sage-green": "#DCEAE5",
                        "willow-green": "#0D4A3E",
                        "pearl-aqua": "#0D4A3E",
                        "carbon-black": "#FFFFFF",
                        "black-forest": "#F8FBFA",
                        "hunter-green": "#DCEAE5",
                        "aquamarine": "#0D4A3E",
                        "text-primary": "#0C3B32",
                        "text-secondary": "#526E68"
                    },
                    fontFamily: {
                        sans: ['Alegreya Sans', 'Work Sans', 'sans-serif'],
                        slab: ['Roboto Slab', 'serif'],
                        oswald: ['Oswald', 'sans-serif'],
                        serif: ['Lora', 'Noto Serif', 'serif'],
                        surfer: ['Original Surfer', 'cursive'],
                        mono: ['JetBrains Mono', 'monospace']
                    }
                }
            }
        };
    </script>

    <style>
        :root {
            --surface: #F2F8F6;
            --surface-canvas: #F2F8F6;
            --surface-dim: #DCEAE5;
            --surface-bright: #FFFFFF;
            --surface-container-lowest: #FFFFFF;
            --surface-container-low: #F8FBFA;
            --surface-container: #EFF7F4;
            --surface-container-high: #E5F2ED;
            --surface-container-highest: #DCEAE5;
            --on-surface: #0C3B32;
            --on-surface-variant: #526E68;
            --inverse-surface: #0C3B32;
            --inverse-on-surface: #F2F8F6;
            --outline: #526E68;
            --outline-variant: #DCEAE5;
            --surface-tint: #0D4A3E;
            --primary: #0D4A3E;
            --on-primary: #FFFFFF;
            --primary-container: #09352C;
            --on-primary-container: #ECFDF5;
            --inverse-primary: #A7F3D0;
            --secondary: #047857;
            --on-secondary: #FFFFFF;
            --secondary-container: #ECFDF5;
            --on-secondary-container: #047857;
            --tertiary: #526E68;
            --on-tertiary: #FFFFFF;
            --tertiary-container: #526E68;
            --on-tertiary-container: #FFFFFF;
            --error: #BE123C;
            --on-error: #FFFFFF;
            --error-container: #FFF1F2;
            --on-error-container: #BE123C;
            --background: #F2F8F6;
            --on-background: #0C3B32;
            --surface-variant: #DCEAE5;

            --status-available:   #10B981;
            --status-occupied:    #F59E0B;
            --status-unavailable: #F43F5E;

            --text-main:    #0C3B32;
            --text-sub:     #526E68;
            --text-muted:   #526E68;

            --state-free: #047857;
            --state-free-bg: #ECFDF5;
            --state-free-border: #A7F3D0;
            --state-free-text: #047857;

            --state-busy: #B45309;
            --state-busy-bg: #FFFBEB;
            --state-busy-border: #FDE68A;
            --state-busy-text: #B45309;

            --state-down: #BE123C;
            --state-down-bg: #FFF1F2;
            --state-down-border: #FECDD3;
            --state-down-text: #BE123C;
        }

        html {
            scroll-behavior: smooth;
        }

        html, body {
            margin: 0;
            padding: 0;
            background-color: var(--surface);
            color: var(--on-surface);
            font-family: 'Alegreya Sans', 'Work Sans', sans-serif;
        }

        ::-webkit-scrollbar { width: 7px; height: 7px; }
        ::-webkit-scrollbar-track { background: var(--surface-container-low); }
        ::-webkit-scrollbar-thumb { background: var(--surface-container-highest); border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--outline-variant); }

        .mn-legend-capsule {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.85rem;
            padding: 0.45rem 1rem;
            border-radius: 9999px;
            background: #FFFFFF;
            border: 1px solid #DCEAE5;
            font-size: 11.5px;
            font-weight: 700;
            color: #526E68;
        }

        .mn-legend-item {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            white-space: nowrap;
        }

        .mn-legend-dot {
            width: 0.6rem;
            height: 0.6rem;
            border-radius: 9999px;
            display: inline-block;
            flex-shrink: 0;
        }

        .mn-legend-dot--free { background: #10B981; }
        .mn-legend-dot--busy { background: #F59E0B; }
        .mn-legend-dot--down { background: #F43F5E; }
        .mn-legend-dot--sky  { background: #0284C7; }
    </style>

    @include('partials.theme-toggle-head')
    @stack('styles')
</head>
<body class="font-sans antialiased min-h-screen flex flex-col bg-surface text-on-surface selection:bg-secondary-container selection:text-on-secondary-container">

    @php
        $user = Auth::user();
        $roleSlug = $user ? $user->primaryRoleSlug() : 'alumno';
        $roleLabel = $user ? $user->primaryRoleLabel() : 'Usuario';
        $dashboardUrl = $user ? $user->dashboardRoute() : route('panel.operativo');

        // Notificaciones limitadas estrictamente a: (1) solicitudes realizadas y (2) solicitudes confirmadas/aprobadas
        $notifItems = [];

        if ($user) {
            if ($roleSlug === 'admin') {
                $cPend = isset($cuentasPendientes) ? (method_exists($cuentasPendientes, 'total') ? $cuentasPendientes->total() : (is_countable($cuentasPendientes) ? count($cuentasPendientes) : 0)) : 0;
                $cHorPend = isset($horariosFijosPendientes) && is_countable($horariosFijosPendientes) ? count($horariosFijosPendientes) : 0;

                if ($cPend > 0) {
                    $notifItems[] = [
                        'id'     => 'adm-cuenta-pend-' . $cPend,
                        'titulo' => 'Solicitud realizada: ' . $cPend . ' cuenta(s) por aprobar',
                        'sub'    => 'Solicitudes de acceso recibidas · Presiona para quitar',
                        'color'  => '#F59E0B',
                        'url'    => '#mod-admin-accesos',
                    ];
                }
                if ($cHorPend > 0) {
                    $notifItems[] = [
                        'id'     => 'adm-hf-pend-' . $cHorPend,
                        'titulo' => 'Solicitud realizada: ' . $cHorPend . ' horario(s) fijo(s) docente(s)',
                        'sub'    => 'Pendientes de aprobación · Presiona para quitar',
                        'color'  => '#0284C7',
                        'url'    => '#mod-admin-horarios',
                    ];
                }
            } elseif ($roleSlug === 'encargado') {
                $cProc = $solicitudesPendientesCount ?? 0;
                if ($cProc > 0) {
                    $notifItems[] = [
                        'id'     => 'enc-sol-pend-' . $cProc,
                        'titulo' => 'Solicitud realizada: ' . $cProc . ' solicitud(es) de software',
                        'sub'    => 'Enviadas por docentes · Presiona para quitar',
                        'color'  => '#F59E0B',
                        'url'    => '#mod-enc-inventario',
                    ];
                }
            } elseif ($roleSlug === 'docente') {
                $cHfPend = isset($misHorariosPendientes) && is_countable($misHorariosPendientes) ? count($misHorariosPendientes) : 0;
                $cHfAprob = isset($misClases) && is_countable($misClases) ? count($misClases) : 0;
                $resItems = isset($misReservasSala) ? (method_exists($misReservasSala, 'items') ? collect($misReservasSala->items()) : collect($misReservasSala)) : collect();
                $cResAprob = $resItems->whereIn('estado', ['confirmada', 'aprobada'])->count();
                $solItems = isset($misSolicitudes) ? (method_exists($misSolicitudes, 'items') ? collect($misSolicitudes->items()) : collect($misSolicitudes)) : collect();
                $cSolPend = $solItems->where('estado', 'pendiente')->count();
                $cSolAprob = $solItems->whereIn('estado', ['aprobado', 'aprobada', 'confirmada'])->count();

                if ($cHfPend > 0) {
                    $notifItems[] = [
                        'id'     => 'doc-hf-pend-' . $cHfPend,
                        'titulo' => 'Solicitud realizada: ' . $cHfPend . ' bloque(s) de horario fijo',
                        'sub'    => 'Enviada al Administrador · Presiona para quitar',
                        'color'  => '#F59E0B',
                        'url'    => '#mod-docente-agenda',
                    ];
                }
                if ($cHfAprob > 0) {
                    $notifItems[] = [
                        'id'     => 'doc-hf-aprob-' . $cHfAprob,
                        'titulo' => 'Solicitud aprobada: ' . $cHfAprob . ' clase(s) fija(s) confirmada(s)',
                        'sub'    => 'Publicada en el horario oficial · Presiona para quitar',
                        'color'  => '#10B981',
                        'url'    => '#mod-docente-agenda',
                    ];
                }
                if ($cResAprob > 0) {
                    $notifItems[] = [
                        'id'     => 'doc-res-aprob-' . $cResAprob,
                        'titulo' => 'Solicitud confirmada: ' . $cResAprob . ' laboratorio(s) aprobado(s)',
                        'sub'    => 'Peticiones de laboratorio confirmadas · Presiona para quitar',
                        'color'  => '#10B981',
                        'url'    => '#mod-docente-agenda',
                    ];
                }
                if ($cSolPend > 0) {
                    $notifItems[] = [
                        'id'     => 'doc-sw-pend-' . $cSolPend,
                        'titulo' => 'Solicitud realizada: ' . $cSolPend . ' instalación(es) de software',
                        'sub'    => 'En espera de autorización · Presiona para quitar',
                        'color'  => '#0284C7',
                        'url'    => '#mod-docente-solicitudes',
                    ];
                }
                if ($cSolAprob > 0) {
                    $notifItems[] = [
                        'id'     => 'doc-sw-aprob-' . $cSolAprob,
                        'titulo' => 'Solicitud aprobada: ' . $cSolAprob . ' solicitud(es) de software',
                        'sub'    => 'Confirmada para laboratorio · Presiona para quitar',
                        'color'  => '#10B981',
                        'url'    => '#mod-docente-solicitudes',
                    ];
                }
            } else {
                $solItems = isset($misSolicitudes) ? (method_exists($misSolicitudes, 'items') ? collect($misSolicitudes->items()) : collect($misSolicitudes)) : collect();
                $cPcAprob = $solItems->where('tipo', 'reserva_pc')->whereIn('estado', ['aprobado', 'confirmada'])->count();
                if ($cPcAprob > 0) {
                    $notifItems[] = [
                        'id'     => 'alu-pc-aprob-' . $cPcAprob,
                        'titulo' => 'Solicitud confirmada: ' . $cPcAprob . ' equipo(s) apartado(s)',
                        'sub'    => 'Reserva de estación confirmada · Presiona para quitar',
                        'color'  => '#10B981',
                        'url'    => '#mod-alumno-estado',
                    ];
                }
            }
        }
        $notifTotal = count($notifItems);
    @endphp

    <!-- ======================================================================= -->
    <!-- BARRA DE NAVEGACIÓN SUPERIOR PRIVADA (EXCLUSIVA DEL DASHBOARD POR ROL)   -->
    <!-- ======================================================================= -->
    <header class="sticky top-0 left-0 right-0 z-30 mn-pill-navbar">
        <div class="max-w-[1720px] w-full mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <!-- 1. ZONA IZQUIERDA (Identidad Institucional -> Dashboard Privado) -->
            <a href="{{ $dashboardUrl }}"
               data-no-instant="1"
               title="Mi Dashboard Privado · {{ $roleLabel }}"
               class="flex items-center gap-3 hover:opacity-95 transition-opacity shrink-0">
                <div class="w-10 h-10 rounded-xl bg-[#0D4A3E] flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none">
                        <rect x="8.5" y="3.5" width="7" height="4.5" rx="1.2" stroke="#A7F3D0" stroke-width="1.8"/>
                        <path d="M12 8V12.5M5.5 12.5H18.5M5.5 12.5V15.5M12 12.5V15.5M18.5 12.5V15.5" stroke="#6EE7B7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="3" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.6"/>
                        <rect x="9.5" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.6"/>
                        <rect x="16" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.6"/>
                    </svg>
                </div>
                <div class="leading-tight">
                    <span class="text-base font-extrabold tracking-tight text-[#0C3B32] block">Gestión de Laboratorios</span>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-[#047857] block">DASHBOARD PRIVADO · {{ strtoupper($roleLabel) }}</span>
                </div>
            </a>

            <!-- 2. ZONA CENTRO (Módulos Exclusivos del Dashboard según el Rol · Sin Enlaces Públicos) -->
            <nav aria-label="Módulos del Dashboard" class="hidden md:flex items-center justify-center gap-2">
                @if($roleSlug === 'admin')
                    <a href="#mod-admin-accesos" data-no-instant="1" class="mn-pill-link is-active inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                        <span>Solicitudes de Acceso</span>
                        @php
                            $navPendCount = isset($cuentasPendientes) ? (method_exists($cuentasPendientes, 'total') ? $cuentasPendientes->total() : $cuentasPendientes->count()) : 0;
                        @endphp
                        @if($navPendCount > 0)
                            <span id="nav-badge-pendientes" class="px-2 py-0.5 rounded-full bg-[#FFFBEB] text-[#B45309] border border-[#FDE68A] font-mono text-[10.5px] font-black">{{ $navPendCount }}</span>
                        @endif
                    </a>
                    <a href="#mod-admin-cuentas" data-no-instant="1" class="mn-pill-link inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                        <span>Cuentas Institucionales</span>
                    </a>
                    <a href="#mod-admin-horarios" data-no-instant="1" class="mn-pill-link inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#047857]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>Horarios Fijos Docentes</span>
                    </a>
                    <a href="#mod-admin-bitacora" data-no-instant="1" class="mn-pill-link inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#526E68]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        <span>Bitácora y Resumen</span>
                    </a>
                @elseif($roleSlug === 'encargado')
                    <a href="#mod-enc-incidencias" data-no-instant="1" class="mn-pill-link is-active inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                        <span>Incidencias y Mantenimiento</span>
                        @if(($incidenciasAbiertasCount ?? 0) > 0)
                            <span id="nav-badge-incidencias" class="px-2 py-0.5 rounded-full bg-[#FFF1F2] text-[#BE123C] border border-[#FECDD3] font-mono text-[10.5px] font-black">{{ $incidenciasAbiertasCount }}</span>
                        @endif
                    </a>
                    <a href="#mod-enc-control" data-no-instant="1" class="mn-pill-link inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#047857]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                        <span>Control 10 Labs / 200 PCs</span>
                    </a>
                    <a href="#mod-enc-inventario" data-no-instant="1" class="mn-pill-link inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#0284C7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                        <span>Inventario HW y Software</span>
                    </a>
                    <a href="#mod-enc-reservas" data-no-instant="1" class="mn-pill-link inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#B45309]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span>Supervisión de Reservas</span>
                    </a>
                @elseif($roleSlug === 'docente')
                    <a href="#mod-docente-calendario" data-no-instant="1" class="mn-pill-link is-active inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        <span>Calendario Interactivo</span>
                    </a>
                    <a href="#mod-docente-agenda" data-no-instant="1" class="mn-pill-link inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#047857]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span>Mis Clases y Reservas</span>
                    </a>
                    <a href="#mod-docente-solicitudes" data-no-instant="1" class="mn-pill-link inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#0284C7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                        <span>Requerimientos de Sala</span>
                    </a>
                @else
                    <a href="#mod-alumno-mapa" data-no-instant="1" class="mn-pill-link is-active inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                        <span>Apartar Computadora</span>
                    </a>
                    <a href="#mod-alumno-horarios" data-no-instant="1" class="mn-pill-link inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#047857]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span>Horarios Semanales</span>
                    </a>
                    <a href="#mod-alumno-estado" data-no-instant="1" class="mn-pill-link inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[#B45309]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                        <span>Mis Solicitudes y Reportes</span>
                    </a>
                @endif
            </nav>

            <!-- 3. ZONA DERECHA (Herramientas Operativas y Botón Directo de Cerrar Sesión) -->
            <div class="flex items-center gap-2.5 shrink-0">
                <!-- Botón Ícono con Tooltip para Inspección Rápida de Estaciones -->
                @if($roleSlug === 'docente')
                    <a href="#doc-control-lab-panel"
                       data-no-instant="1"
                       class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] transition-colors cursor-pointer"
                       title="Ir a Control Reactivo de Laboratorio">
                        <svg class="w-4 h-4 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    </a>
                @else
                    <button type="button"
                            data-open-map="1"
                            class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] transition-colors cursor-pointer"
                            title="Inspeccionar Plano de 200 Estaciones">
                        <svg class="w-4 h-4 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    </button>
                @endif

                <!-- Campana de Notificaciones -->
                <div class="relative">
                    <button type="button"
                            data-nav-dropdown-trigger="1"
                            onclick="window.toggleNavDropdown('nav-notif-dropdown', event)"
                            class="relative w-9 h-9 rounded-full bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] inline-flex items-center justify-center transition-colors cursor-pointer"
                            title="Notificaciones de mi Dashboard">
                        <svg class="w-4 h-4 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        @if($notifTotal > 0)
                            <span id="nav-notif-counter" class="absolute -top-0.5 -right-0.5 min-w-[17px] h-[17px] px-1 rounded-full bg-[#F59E0B] text-white font-mono text-[10px] font-black flex items-center justify-center border-2 border-white">
                                {{ $notifTotal > 9 ? '9+' : $notifTotal }}
                            </span>
                        @endif
                    </button>

                    <!-- Menú Desplegable de Notificaciones (Auto-descartables al presionarlas) -->
                    <div id="nav-notif-dropdown"
                         data-nav-dropdown="1"
                         class="hidden gl-dropdown-panel absolute right-0 mt-2 w-80 rounded-2xl p-4 z-50">
                        <div class="flex items-center justify-between pb-2.5 mb-2.5 border-b border-[#DCEAE5]">
                            <span class="text-xs font-extrabold text-[#0C3B32]">Solicitudes y Confirmaciones</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]">
                                {{ $roleLabel }}
                            </span>
                        </div>
                        <div id="nav-notif-list" class="space-y-2">
                            @foreach($notifItems as $item)
                                <a href="{{ $item['url'] }}"
                                   data-no-instant="1"
                                   data-notif-id="{{ $item['id'] }}"
                                   onclick="window.dismissSgltiNotif(this, '{{ $item['id'] }}')"
                                   class="js-notif-item flex items-start justify-between gap-2.5 p-2.5 rounded-xl bg-[#F8FBFA] hover:bg-[#EFF7F4] border border-[#DCEAE5] transition cursor-pointer">
                                    <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                        <span class="w-2 h-2 rounded-full mt-1.5 shrink-0" style="background: {{ $item['color'] }};"></span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-extrabold text-[#0C3B32] leading-snug">{{ $item['titulo'] }}</p>
                                            <p class="text-[11px] text-[#526E68] truncate mt-0.5">{{ $item['sub'] }}</p>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-mono text-[#526E68] shrink-0">✕</span>
                                </a>
                            @endforeach
                        </div>
                        <p id="nav-notif-empty" class="{{ count($notifItems) > 0 ? 'hidden' : '' }} text-xs text-[#526E68] py-3 text-center">
                            No tienes notificaciones de solicitudes ni aprobaciones pendientes.
                        </p>
                    </div>
                </div>

                <!-- Botón Vista de Escritorio en Móviles y Tema Claro/Oscuro -->
                @include('partials.desktop-view-btn')
                @include('partials.theme-toggle-btn')

                <!-- Identificador de Perfil y Rol Fijo -->
                <div class="hidden sm:flex items-center gap-2 h-9 pl-3 pr-3.5 rounded-full bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] text-xs font-extrabold"
                     title="Rol institucional fijo: {{ $roleLabel }}">
                    <span class="w-2 h-2 rounded-full bg-[#10B981]"></span>
                    <span id="nav-pill-user-label" class="truncate max-w-[165px]">{{ $roleLabel }} · {{ $user ? $user->name : 'Usuario' }}</span>
                </div>

                <!-- Botón Directo de Cerrar Sesión (Redirige a la vista pública al salir) -->
                <form method="POST" action="{{ route('logout') }}" class="inline-flex">
                    @csrf
                    <button type="submit"
                            class="h-9 px-3.5 rounded-full bg-[#FFF1F2] hover:bg-[#BE123C] text-[#BE123C] hover:text-white border border-[#FECDD3] text-xs font-extrabold inline-flex items-center gap-1.5 transition-colors cursor-pointer shadow-2xs"
                            title="Cerrar sesión y volver al portal público">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Cerrar sesión</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- ÁREA PRINCIPAL AMPLIA Y DESCONGESTIONADA (max-w-[1720px]) -->
    <main class="w-full pt-6 pb-12 flex-1">
        <div class="max-w-[1720px] w-full mx-auto px-4 sm:px-6 lg:px-8">

            @if(session('success') || session('status'))
                <div onclick="this.remove()" title="Presiona para cerrar esta notificación" class="cursor-pointer mb-6 p-4 rounded-2xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] flex items-center justify-between gap-3 text-xs font-bold shadow-xs" role="alert">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 text-[#047857]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <span>{{ session('success') ?? session('status') }}</span>
                    </div>
                    <span class="text-[10px] font-mono opacity-75">✕</span>
                </div>
            @endif

            @if(session('warning'))
                <div onclick="this.remove()" title="Presiona para cerrar esta notificación" class="cursor-pointer mb-6 p-4 rounded-2xl bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309] flex items-center justify-between gap-3 text-xs font-bold shadow-xs" role="alert">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 text-[#B45309]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        <span>{{ session('warning') }}</span>
                    </div>
                    <span class="text-[10px] font-mono opacity-75">✕</span>
                </div>
            @endif

            @if(session('error') || $errors->any())
                <div onclick="this.remove()" title="Presiona para cerrar esta notificación" class="cursor-pointer mb-6 p-4 rounded-2xl bg-[#FFF1F2] border border-[#FECDD3] text-[#BE123C] flex items-center justify-between gap-3 text-xs font-bold shadow-xs" role="alert">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 text-[#BE123C]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <span>{{ session('error') ?? $errors->first() }}</span>
                    </div>
                    <span class="text-[10px] font-mono opacity-75">✕</span>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <script>
        (function () {
            var storageKey = 'sglti_dismissed_notifs_{{ $user ? $user->id : 0 }}';
            function getDismissed() {
                try {
                    return JSON.parse(localStorage.getItem(storageKey) || '[]');
                } catch (e) {
                    return [];
                }
            }
            function saveDismissed(list) {
                try {
                    localStorage.setItem(storageKey, JSON.stringify(list));
                } catch (e) {}
            }
            function syncNotifBadge() {
                var remaining = document.querySelectorAll('#nav-notif-list .js-notif-item').length;
                var counter = document.getElementById('nav-notif-counter');
                var emptyMsg = document.getElementById('nav-notif-empty');
                if (counter) {
                    if (remaining <= 0) {
                        counter.remove();
                    } else {
                        counter.textContent = remaining > 9 ? '9+' : String(remaining);
                    }
                }
                if (emptyMsg) {
                    emptyMsg.classList.toggle('hidden', remaining > 0);
                }
            }

            window.dismissSgltiNotif = function (el, notifId) {
                if (notifId) {
                    var dismissed = getDismissed();
                    if (dismissed.indexOf(notifId) === -1) {
                        dismissed.push(notifId);
                        saveDismissed(dismissed);
                    }
                }
                if (el && el.remove) {
                    el.remove();
                }
                syncNotifBadge();
                var dropdown = document.getElementById('nav-notif-dropdown');
                if (dropdown && document.querySelectorAll('#nav-notif-list .js-notif-item').length === 0) {
                    dropdown.classList.add('hidden');
                }
            };

            document.addEventListener('DOMContentLoaded', function () {
                var dismissed = getDismissed();
                if (dismissed.length > 0) {
                    document.querySelectorAll('#nav-notif-list .js-notif-item').forEach(function (el) {
                        var id = el.getAttribute('data-notif-id');
                        if (id && dismissed.indexOf(id) !== -1) {
                            el.remove();
                        }
                    });
                    syncNotifBadge();
                }
            });
        })();
    </script>

    <!-- Pie de página privado (Sin enlaces a páginas públicas) -->
    <footer class="w-full bg-white border-t border-[#DCEAE5] mt-auto">
        <div class="max-w-[1720px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-3 text-xs text-[#526E68]">
            <div class="flex items-center gap-2.5 font-bold text-[#0C3B32]">
                <div class="w-6 h-6 rounded-md bg-[#0D4A3E] flex items-center justify-center shrink-0">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none">
                        <rect x="8.5" y="3.5" width="7" height="4.5" rx="1.2" stroke="#A7F3D0" stroke-width="2"/>
                        <path d="M12 8V12.5M5.5 12.5H18.5M5.5 12.5V15.5M12 12.5V15.5M18.5 12.5V15.5" stroke="#6EE7B7" stroke-width="2" stroke-linecap="round"/>
                        <rect x="3" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.8"/>
                        <rect x="9.5" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.8"/>
                        <rect x="16" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.8"/>
                    </svg>
                </div>
                <span>Gestión de Laboratorios · ENTORNO PRIVADO ({{ strtoupper($roleLabel) }})</span>
            </div>
            <div class="flex items-center gap-3">
                <span class="font-mono text-[11px] text-[#047857] font-bold">Sesión verificada · Rol Fijo: {{ $roleLabel }}</span>
            </div>
        </div>
    </footer>

    @include('partials.bm-interactivo', ['isPrivateShell' => true])

    @stack('scripts')
</body>
</html>
