<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="shell-type" content="web_standard">

    <title>@yield('title', 'Laboratorios de TI') · {{ $institutionName ?? config('app.institution_name', 'Gestión de Laboratorios') }}</title>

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

                        // Aliases para compatibilidad total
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
            /* Tema Global Menta y Verde Institucional */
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

            /* Colores Semánticos de Estado */
            --status-available:   #10B981;
            --status-occupied:    #F59E0B;
            --status-unavailable: #F43F5E;

            /* Jerarquía de Texto */
            --text-main:    #0C3B32;
            --text-sub:     #526E68;
            --text-muted:   #526E68;

            /* Aliases de compatibilidad */
            --dark-spruce: var(--surface-container-lowest);
            --sea-green:   var(--surface-container-low);
            --muted-teal:  var(--surface-container-highest);
            --icy-blue:    var(--primary);
            --tea-green:   var(--secondary-container);

            --dark-slate-grey: var(--surface-container-lowest);
            --fern:            var(--surface-container-low);
            --sage-green:      var(--surface-container-highest);
            --willow-green:    var(--primary);
            --pearl-aqua:      var(--primary);
            --carbon-black:    var(--surface-container-lowest);
            --black-forest:    var(--surface-container-low);
            --hunter-green:    var(--surface-container-highest);
            --aquamarine:      var(--primary);
            --text-primary:    var(--text-main);
            --text-secondary:  var(--text-sub);

            /* Colores Semánticos Pastel */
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

        html, body {
            background-color: var(--surface);
            color: var(--on-surface);
            font-family: 'Alegreya Sans', 'Work Sans', sans-serif;
            overflow-x: clip;
        }

        /* Enlaces rápidos y accesibilidad */
        .skip-link {
            position: absolute;
            top: -40px;
            left: 0;
            background: var(--primary);
            color: #ffffff;
            padding: 8px;
            z-index: 100;
        }
        .skip-link:focus {
            top: 0;
        }

        /* Cápsula compacta de simbología de 3 estados (Verde / Ámbar / Rosa-Rojo) */
        .mn-legend-capsule {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.75rem;
            padding: 0.35rem 0.85rem;
            border-radius: 9999px;
            background: #FFFFFF;
            border: 1px solid #DCEAE5;
            font-size: 11px;
            font-weight: 700;
            color: #526E68;
        }

        .mn-legend-item {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            white-space: nowrap;
        }

        .mn-legend-dot {
            width: 0.55rem;
            height: 0.55rem;
            border-radius: 9999px;
            display: inline-block;
            flex-shrink: 0;
        }

        .mn-legend-dot--free { background: #10B981; }
        .mn-legend-dot--busy { background: #F59E0B; }
        .mn-legend-dot--down { background: #F43F5E; }
    </style>

    @include('partials.theme-toggle-head')
    @stack('styles')
</head>
<body class="font-sans antialiased min-h-screen flex flex-col bg-surface text-on-surface selection:bg-secondary-container selection:text-on-secondary-container">

    <!-- ======================================================================= -->
    <!-- BARRA DE NAVEGACIÓN SUPERIOR CONSOLIDADA (TOP NAVBAR · 3 ZONAS)         -->
    <!-- ======================================================================= -->
    <header class="sticky top-0 left-0 right-0 z-30 mn-pill-navbar">
        @php
            $onInicio = request()->routeIs('home', 'inicio') || request()->is('/') || request()->is('inicio');
            $onSalas = request()->routeIs('public.salas*') || request()->is('salas*');
            $onHorarios = request()->routeIs('public.horarios*') || request()->is('horarios*');
            $onSoftware = request()->routeIs('software.*') || request()->is('software*');
            $onContacto = request()->routeIs('public.contacto*') || request()->is('contacto*');
            $onPrivacidad = request()->routeIs('public.privacidad*') || request()->is('aviso-de-privacidad*');
            $totalesNav = $bmTotales ?? ['disponible' => 88];

            $authUser = Auth::user();
            $authRoleSlug = $authUser ? $authUser->primaryRoleSlug() : null;
            $authRoleLabel = $authUser ? $authUser->primaryRoleLabel() : null;
            $notifItems = [];
            $notifTotal = 0;
        @endphp

        <div class="max-w-[1720px] w-full mx-auto px-3 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2 sm:gap-4">
            <!-- 1. ZONA IZQUIERDA (Identidad Institucional Compacta en Móvil) -->
            <a href="{{ url('/') }}"
               class="flex items-center gap-2.5 sm:gap-3 hover:opacity-95 transition-all min-w-0 flex-1 lg:flex-initial lg:shrink-0"
               title="Gestión de Laboratorios · Inicio">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[#0D4A3E] flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" viewBox="0 0 24 24" fill="none">
                        <rect x="8.5" y="3.5" width="7" height="4.5" rx="1.2" stroke="#A7F3D0" stroke-width="1.8"/>
                        <path d="M12 8V12.5M5.5 12.5H18.5M5.5 12.5V15.5M12 12.5V15.5M18.5 12.5V15.5" stroke="#6EE7B7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="3" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.6"/>
                        <rect x="9.5" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.6"/>
                        <rect x="16" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.6"/>
                    </svg>
                </div>
                <div class="leading-tight min-w-0">
                    <span class="text-sm sm:text-base font-extrabold tracking-tight text-[#0C3B32] block truncate">
                        Gestión de Laboratorios
                    </span>
                    <span class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider sm:tracking-widest text-[#526E68] block truncate">
                        LABORATORIOS DE INGENIERÍA
                    </span>
                </div>
            </a>

            <!-- 2. ZONA CENTRO (Navegación Principal Tipo Píldora · Solo Escritorio >= 1024px) -->
            <nav class="hidden lg:flex items-center justify-center gap-2" aria-label="Navegación Principal">
                <a href="{{ url('/') }}" aria-current="{{ $onInicio ? 'page' : 'false' }}" class="mn-pill-link {{ $onInicio ? 'is-active' : '' }} inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 {{ $onInicio ? 'text-white' : 'text-[#0284C7]' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                    <span>Mapa 3D</span>
                </a>
                <a href="{{ url('/salas') }}" aria-current="{{ $onSalas ? 'page' : 'false' }}" class="mn-pill-link {{ $onSalas ? 'is-active' : '' }} inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 {{ $onSalas ? 'text-[#6EE7B7]' : 'text-[#526E68]' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                    <span>Laboratorios</span>
                    <span class="px-2 py-0.5 rounded-full {{ $onSalas ? 'bg-[#10B981]/25 text-[#A7F3D0]' : 'bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]' }} font-mono text-[11px] font-extrabold" title="Equipos disponibles" data-total-count="disponible">{{ $totalesNav['disponible'] ?? 88 }}</span>
                </a>
                <a href="{{ url('/horarios') }}" aria-current="{{ $onHorarios ? 'page' : 'false' }}" class="mn-pill-link {{ $onHorarios ? 'is-active' : '' }} inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>Horarios</span>
                </a>
                <a href="{{ url('/software') }}" aria-current="{{ $onSoftware ? 'page' : 'false' }}" class="mn-pill-link {{ $onSoftware ? 'is-active' : '' }} inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                    <span>Software</span>
                </a>
                <a href="{{ route('public.contacto') }}" aria-current="{{ $onContacto ? 'page' : 'false' }}" class="mn-pill-link {{ $onContacto ? 'is-active' : '' }} inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    <span>Contacto</span>
                </a>
            </nav>

            <!-- 3. ZONA DERECHA (Utilidades Escritorio >= 1024px · En Móvil SOLO Botón Hamburguesa) -->
            <div class="flex items-center gap-2 shrink-0">
                <div class="hidden lg:flex items-center gap-2 shrink-0">
                    <!-- Botón Ícono con Tooltip para "Plano 200 Estaciones" -->
                    <button type="button"
                            data-open-map="1"
                            class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] transition-colors cursor-pointer"
                            title="Plano 200 Estaciones">
                        <svg class="w-4 h-4 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    </button>

                    <!-- Campana de Notificaciones (Solo visible al iniciar sesión) -->
                    @auth
                        <div class="relative">
                            <button type="button"
                                    data-nav-dropdown-trigger="1"
                                    aria-controls="nav-notif-dropdown"
                                    aria-expanded="false"
                                    onclick="window.toggleNavDropdown('nav-notif-dropdown', event)"
                                    class="relative w-9 h-9 rounded-full bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] inline-flex items-center justify-center transition-colors cursor-pointer"
                                    title="Notificaciones y Avisos">
                                <svg class="w-4 h-4 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                                @if($notifTotal > 0)
                                    <span class="absolute -top-0.5 -right-0.5 min-w-[17px] h-[17px] px-1 rounded-full bg-[#F59E0B] text-white font-mono text-[10px] font-black flex items-center justify-center border-2 border-white">
                                        {{ $notifTotal > 9 ? '9+' : $notifTotal }}
                                    </span>
                                @endif
                            </button>

                            <!-- Menú Desplegable de Notificaciones -->
                            <div id="nav-notif-dropdown"
                                 data-nav-dropdown="1"
                                 class="hidden gl-dropdown-panel absolute right-0 mt-2 w-80 rounded-2xl p-3.5 z-50">
                                <div class="flex items-center justify-between pb-2.5 mb-2.5 border-b border-[#DCEAE5]">
                                    <span class="text-xs font-extrabold text-[#0C3B32]">Avisos Operativos</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]">
                                        {{ $authRoleLabel }}
                                    </span>
                                </div>
                                @if(count($notifItems) > 0)
                                    <div class="space-y-2">
                                        @foreach($notifItems as $item)
                                            <a href="{{ $item['url'] }}"
                                               onclick="this.remove()"
                                               class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F8FBFA] hover:bg-[#EFF7F4] border border-[#DCEAE5] transition">
                                                <span class="w-2 h-2 rounded-full mt-1.5 shrink-0" style="background: {{ $item['color'] }};"></span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-xs font-extrabold text-[#0C3B32] leading-snug">{{ $item['titulo'] }}</p>
                                                    <p class="text-[11px] text-[#526E68] truncate mt-0.5">{{ $item['sub'] }}</p>
                                                </div>
                                            </a>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-xs text-[#526E68] py-3 text-center">No hay avisos pendientes en este momento.</p>
                                @endif
                                <div class="mt-2.5 pt-2 border-t border-[#DCEAE5] text-right">
                                    <a href="{{ $authUser->dashboardRoute() }}" class="text-[11px] font-extrabold text-[#0D4A3E] hover:underline">
                                        Abrir mi panel operativo &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endauth

                    <!-- Botón Vista de Escritorio y Tema Claro/Oscuro (Solo Escritorio) -->
                    @include('partials.desktop-view-btn')
                    @include('partials.theme-toggle-btn')

                    <!-- Botón de "Iniciar sesión" (Vista Pública) o Menú Desplegable Compacto de Perfil (Autenticado) -->
                    @auth
                        <div class="relative">
                            <button type="button"
                                    data-nav-dropdown-trigger="1"
                                    aria-controls="nav-profile-dropdown"
                                    aria-expanded="false"
                                    onclick="window.toggleNavDropdown('nav-profile-dropdown', event)"
                                    class="h-9 pl-2.5 pr-3 rounded-full bg-[#ECFDF5] hover:bg-[#D1FAE5] text-[#047857] font-extrabold text-xs inline-flex items-center gap-2 transition-all border border-[#A7F3D0] cursor-pointer"
                                    title="Menú de Perfil ({{ $authUser->name }})">
                                <span class="w-2 h-2 rounded-full bg-[#10B981]"></span>
                                <span id="nav-pill-user-label" class="truncate max-w-[135px]">{{ $authRoleLabel }} · {{ $authUser->name }}</span>
                                <svg class="w-3.5 h-3.5 text-[#047857]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><polyline points="6 9 12 15 18 9"/></svg>
                            </button>

                            <!-- Menú Desplegable de Perfil -->
                            <div id="nav-profile-dropdown"
                                 data-nav-dropdown="1"
                                 class="hidden gl-dropdown-panel absolute right-0 mt-2 w-64 rounded-2xl p-3.5 z-50">
                                <div class="pb-3 mb-2.5 border-b border-[#DCEAE5]">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-xs font-extrabold text-[#0C3B32] truncate">{{ $authUser->name }}</p>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] shrink-0">
                                            {{ $authRoleLabel }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-[#526E68] truncate mt-0.5">{{ $authUser->email }}</p>
                                </div>

                                <div class="space-y-1">
                                    <a href="{{ $authUser->dashboardRoute() }}"
                                       class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-extrabold text-[#0C3B32] hover:bg-[#F2F8F6] transition">
                                        <svg class="w-4 h-4 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                                        <span>Mi Panel ({{ $authRoleLabel }})</span>
                                    </a>

                                    @if($authUser->isAdmin())
                                        <a href="{{ route('panel.docente') }}"
                                           class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold text-[#526E68] hover:text-[#0C3B32] hover:bg-[#F2F8F6] transition">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>
                                            <span>Vista Docente</span>
                                        </a>
                                        <a href="{{ route('panel.alumno') }}"
                                           class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold text-[#526E68] hover:text-[#0C3B32] hover:bg-[#F2F8F6] transition">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#0284C7]"></span>
                                            <span>Vista Alumno</span>
                                        </a>
                                    @endif
                                </div>

                                <div class="mt-2.5 pt-2.5 border-t border-[#DCEAE5]">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit"
                                                class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-[#FFF1F2] hover:bg-[#BE123C] hover:text-white text-[#BE123C] border border-[#FECDD3] text-xs font-extrabold transition-colors cursor-pointer">
                                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                            <span>Cerrar sesión</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        <a href="{{ url('/login') }}"
                           class="h-9 px-4 rounded-full bg-[#0D4A3E] hover:bg-[#09352C] text-white font-bold text-xs inline-flex items-center gap-2 transition-all shadow-xs">
                            <svg class="w-3.5 h-3.5 text-[#FDE68A]" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a5 5 0 0 0-5 5v3H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2h-1V7a5 5 0 0 0-5-5zm-3 5a3 3 0 0 1 6 0v3H9V7z"/></svg>
                            <span id="nav-pill-user-label">Iniciar sesión</span>
                        </a>
                    @endauth
                </div>

                <!-- Botón Menú Hamburguesa Desplegable (Móvil y Tablet < 1024px) -->
                <div class="relative lg:hidden">
                    <button type="button"
                            data-nav-dropdown-trigger="1"
                            onclick="window.toggleNavDropdown('nav-mobile-dropdown', event)"
                            aria-label="Abrir menú de navegación"
                            aria-controls="nav-mobile-dropdown"
                            aria-expanded="false"
                            style="touch-action: manipulation; -webkit-tap-highlight-color: transparent;"
                            class="w-10 h-10 rounded-xl bg-[#F8FBFA] hover:bg-[#EFF7F4] active:scale-95 text-[#0C3B32] border border-[#DCEAE5] inline-flex items-center justify-center cursor-pointer transition-all"
                            title="Menú de navegación">
                        <svg class="js-menu-icon-open w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
                        <svg class="js-menu-icon-close hidden w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>

                    <div id="nav-mobile-dropdown"
                         data-nav-dropdown="1"
                         class="hidden gl-dropdown-panel absolute right-0 mt-2 w-[min(18rem,calc(100vw-1.5rem))] max-h-[calc(100dvh-5rem)] overflow-y-auto rounded-2xl p-3 z-50 space-y-1.5">
                        @auth
                            <div class="px-2.5 py-2 mb-1 rounded-xl bg-[#F8FBFA] border border-[#DCEAE5]">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-extrabold text-[#0C3B32] truncate">{{ $authUser->name }}</p>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] shrink-0">
                                        {{ $authRoleLabel }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-[#526E68] truncate mt-0.5">{{ $authUser->email }}</p>
                            </div>
                        @endauth

                        <!-- Enlaces de navegación de páginas públicas -->
                        <a href="{{ url('/') }}" onclick="window.closeAllNavDropdowns()" aria-current="{{ $onInicio ? 'page' : 'false' }}" class="mn-pill-link {{ $onInicio ? 'is-active' : '' }} flex items-center gap-2.5 w-full">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                            <span>Mapa 3D</span>
                        </a>
                        <a href="{{ url('/salas') }}" onclick="window.closeAllNavDropdowns()" aria-current="{{ $onSalas ? 'page' : 'false' }}" class="mn-pill-link {{ $onSalas ? 'is-active' : '' }} flex items-center justify-between gap-2 w-full">
                            <span class="inline-flex items-center gap-2.5">
                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                                <span>Laboratorios</span>
                            </span>
                            <span class="px-2 py-0.5 rounded-full {{ $onSalas ? 'bg-[#10B981]/25 text-[#A7F3D0]' : 'bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]' }} font-mono text-[10px] font-extrabold"><span data-total-count="disponible">{{ $totalesNav['disponible'] ?? 88 }}</span> disp.</span>
                        </a>
                        <a href="{{ url('/horarios') }}" onclick="window.closeAllNavDropdowns()" aria-current="{{ $onHorarios ? 'page' : 'false' }}" class="mn-pill-link {{ $onHorarios ? 'is-active' : '' }} flex items-center gap-2.5 w-full">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <span>Horarios</span>
                        </a>
                        <a href="{{ url('/software') }}" onclick="window.closeAllNavDropdowns()" aria-current="{{ $onSoftware ? 'page' : 'false' }}" class="mn-pill-link {{ $onSoftware ? 'is-active' : '' }} flex items-center gap-2.5 w-full">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                            <span>Software</span>
                        </a>
                        <a href="{{ route('public.contacto') }}" onclick="window.closeAllNavDropdowns()" aria-current="{{ $onContacto ? 'page' : 'false' }}" class="mn-pill-link {{ $onContacto ? 'is-active' : '' }} flex items-center gap-2.5 w-full">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            <span>Contacto</span>
                        </a>
                        <a href="{{ route('public.privacidad') }}" onclick="window.closeAllNavDropdowns()" aria-current="{{ $onPrivacidad ? 'page' : 'false' }}" class="mn-pill-link {{ $onPrivacidad ? 'is-active' : '' }} flex items-center gap-2.5 w-full">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            <span>Aviso de privacidad</span>
                        </a>

                        <!-- Herramientas: Plano 200 Estaciones, Modo Oscuro/Claro y Vista de Escritorio -->
                        <div class="pt-2 mt-1 border-t border-[#DCEAE5] space-y-1.5">
                            <button type="button"
                                    data-open-map="1"
                                    onclick="window.closeAllNavDropdowns()"
                                    class="w-full h-9 px-3 rounded-xl bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] inline-flex items-center gap-2.5 text-xs font-extrabold cursor-pointer transition-colors">
                                <svg class="w-4 h-4 text-[#0D4A3E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                                <span>Plano 200 Estaciones</span>
                            </button>

                            <button type="button"
                                    onclick="window.toggleThemeMode()"
                                    class="js-theme-toggle-btn w-full h-9 px-3 rounded-xl bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] inline-flex items-center gap-2.5 text-xs font-extrabold cursor-pointer transition-colors"
                                    aria-label="Cambiar entre modo Claro y Oscuro">
                                <svg class="theme-icon-moon w-4 h-4 text-[#0D4A3E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                                <svg class="theme-icon-sun w-4 h-4 text-[#FBBF24] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                                <span class="js-theme-toggle-label">Modo oscuro</span>
                            </button>

                            <button type="button"
                                    onclick="window.toggleDesktopViewMode()"
                                    class="js-desktop-view-btn w-full h-9 px-3 rounded-xl bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] inline-flex items-center gap-2.5 text-xs font-extrabold cursor-pointer transition-colors">
                                <svg class="w-4 h-4 text-[#0D4A3E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                                <span class="js-desktop-view-label">Vista de escritorio</span>
                            </button>
                        </div>

                        <!-- Sesión / Acceso -->
                        <div class="pt-2 mt-1 border-t border-[#DCEAE5] space-y-1.5">
                            @auth
                                <a href="{{ $authUser->dashboardRoute() }}"
                                   class="w-full h-9 px-3 rounded-xl bg-[#ECFDF5] hover:bg-[#D1FAE5] text-[#047857] border border-[#A7F3D0] inline-flex items-center justify-center gap-2 text-xs font-extrabold transition-colors">
                                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                                    <span>Mi Panel ({{ $authRoleLabel }})</span>
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                            class="w-full h-9 px-3 rounded-xl bg-[#FFF1F2] hover:bg-[#BE123C] text-[#BE123C] hover:text-white border border-[#FECDD3] inline-flex items-center justify-center gap-2 text-xs font-extrabold transition-colors cursor-pointer">
                                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                        <span>Cerrar sesión</span>
                                    </button>
                                </form>
                            @else
                                <a href="{{ url('/login') }}"
                                   class="w-full h-10 px-3 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white inline-flex items-center justify-center gap-2 text-xs font-extrabold transition-colors shadow-xs">
                                    <svg class="w-4 h-4 text-[#6EE7B7] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                                    <span>Iniciar sesión</span>
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- ======================================================================= -->
    <!-- ÁREA DE CONTENIDO PRINCIPAL AMPLIA Y PROPORCIONADA (max-w-[1720px])     -->
    <!-- ======================================================================= -->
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

            @if(session('error'))
                <div onclick="this.remove()" title="Presiona para cerrar esta notificación" class="cursor-pointer mb-6 p-4 rounded-2xl bg-[#FFF1F2] border border-[#FECDD3] text-[#BE123C] flex items-center justify-between gap-3 text-xs font-bold shadow-xs" role="alert">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0 text-[#BE123C]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <span class="text-[10px] font-mono opacity-75">✕</span>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- Pie de página institucional -->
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
                <span>Gestión de Laboratorios · LABORATORIOS DE INGENIERÍA</span>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('public.contacto') }}" class="text-on-surface-variant font-semibold hover:text-primary">Contacto</a>
                <span class="text-outline-variant">|</span>
                <a href="{{ route('public.privacidad') }}" class="text-on-surface-variant font-semibold hover:text-primary">Aviso de privacidad</a>
                <span class="text-outline-variant">|</span>
                @auth
                    <a href="{{ Auth::user()->dashboardRoute() }}" class="text-primary font-bold hover:underline">Ir a mi Dashboard ({{ Auth::user()->primaryRoleLabel() }})</a>
                @else
                    <a href="{{ url('/') }}" class="text-primary font-semibold hover:underline">Inicio</a>
                    <span class="text-outline-variant">|</span>
                    <a href="{{ url('/login') }}" class="text-on-surface-variant font-semibold hover:text-primary">Iniciar Sesión</a>
                    <span class="text-outline-variant">|</span>
                    <a href="{{ url('/register') }}" class="text-on-surface-variant font-semibold hover:text-primary">Registro</a>
                @endauth
            </div>
        </div>
    </footer>

    @include('partials.bm-interactivo')

    @stack('scripts')
</body>
</html>
