<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Acceso Institucional · {{ config('app.institution_name', 'Gestión de Laboratorios') }}</title>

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
            --outline: #526E68;
            --outline-variant: #DCEAE5;
            --primary: #0D4A3E;
            --on-primary: #FFFFFF;
            --primary-container: #09352C;
            --on-primary-container: #ECFDF5;
            --secondary: #047857;
            --secondary-container: #ECFDF5;
            --error: #BE123C;
            --error-container: #FFF1F2;

            --status-available:   #10B981;
            --status-occupied:    #F59E0B;
            --status-unavailable: #F43F5E;

            --text-main:    #0C3B32;
            --text-sub:     #526E68;
            --text-muted:   #526E68;

            --dark-spruce: var(--surface-container-lowest);
            --sea-green:   var(--surface-container-low);
            --muted-teal:  var(--surface-container-highest);
            --icy-blue:    var(--primary);
            --tea-green:   var(--secondary-container);
        }
        body {
            background-color: var(--surface);
            color: var(--on-surface);
            font-family: 'Alegreya Sans', 'Work Sans', sans-serif;
        }
    </style>
    @include('partials.theme-toggle-head')
</head>
<body class="antialiased min-h-screen flex flex-col justify-between p-4 bg-surface text-on-surface">

    {{-- Barra Superior de Navegación --}}
    <header class="w-full max-w-5xl mx-auto pt-2">
        <div class="rounded-2xl border border-[#DCEAE5] p-3 flex items-center justify-between bg-white shadow-xs">
            <a href="{{ url('/') }}" class="flex items-center gap-3 pl-1 pr-3" title="Volver al Mapa 3D">
                <div class="w-10 h-10 rounded-xl bg-[#0D4A3E] flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none">
                        <rect x="8.5" y="3.5" width="7" height="4.5" rx="1.2" stroke="#A7F3D0" stroke-width="1.8"/>
                        <path d="M12 8V12.5M5.5 12.5H18.5M5.5 12.5V15.5M12 12.5V15.5M18.5 12.5V15.5" stroke="#6EE7B7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="3" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.6"/>
                        <rect x="9.5" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.6"/>
                        <rect x="16" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.6"/>
                    </svg>
                </div>
                <div>
                    <span class="text-sm font-black tracking-tight block leading-none text-[#0C3B32]">Gestión de Laboratorios</span>
                    <span class="text-[10px] font-bold uppercase tracking-widest hidden sm:block mt-0.5 text-[#526E68]">LABORATORIOS DE INGENIERÍA</span>
                </div>
            </a>
            <div class="flex items-center gap-1 sm:gap-2 text-xs font-bold text-[#526E68]">
                <a href="{{ url('/') }}" class="px-3.5 py-1.5 rounded-full border border-[#DCEAE5] bg-[#F8FBFA] hover:bg-[#EFF7F4] hover:text-[#0C3B32] transition inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-[#0284C7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    <span>Mapa 3D</span>
                </a>
                <a href="{{ url('/salas') }}" class="px-3.5 py-1.5 rounded-full hover:bg-[#EFF7F4] hover:text-[#0C3B32] transition">Laboratorios</a>
                <a href="{{ url('/horarios') }}" class="px-3.5 py-1.5 rounded-full hover:bg-[#EFF7F4] hover:text-[#0C3B32] transition">Horarios</a>
                <a href="{{ url('/software') }}" class="px-3.5 py-1.5 rounded-full hover:bg-[#EFF7F4] hover:text-[#0C3B32] transition">Software</a>
            </div>
            <div class="flex items-center gap-2">
                @include('partials.theme-toggle-btn')
                <a href="{{ route('register') }}"
                   class="h-9 px-4 rounded-full bg-[#0D4A3E] hover:bg-[#09352C] text-xs font-extrabold flex items-center transition text-white shadow-xs">
                    Crear Cuenta
                </a>
            </div>
        </div>
    </header>

    {{-- Contenedor Principal de Autenticación Segura --}}
    <main class="w-full max-w-[460px] mx-auto my-6">
        <div class="rounded-2xl p-6 sm:p-8 border border-[#DCEAE5] space-y-5 bg-white shadow-sm">
            {{-- Encabezado Institucional --}}
            <div class="flex items-center gap-3.5 pb-4 border-b border-[#DCEAE5]">
                <div class="w-12 h-12 rounded-xl bg-[#0D4A3E] flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none">
                        <rect x="8.5" y="3.5" width="7" height="4.5" rx="1.2" stroke="#A7F3D0" stroke-width="1.8"/>
                        <path d="M12 8V12.5M5.5 12.5H18.5M5.5 12.5V15.5M12 12.5V15.5M18.5 12.5V15.5" stroke="#6EE7B7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        <rect x="3" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.6"/>
                        <rect x="9.5" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.6"/>
                        <rect x="16" y="15.5" width="5" height="4.5" rx="1" stroke="#ECFDF5" stroke-width="1.6"/>
                    </svg>
                </div>
                <div>
                    <span class="px-2.5 py-0.5 rounded-full border border-[#A7F3D0] font-mono text-[10px] font-extrabold uppercase tracking-wider bg-[#ECFDF5] text-[#047857]">
                        Acceso Institucional
                    </span>
                    <h1 class="text-xl font-black mt-1 leading-tight text-[#0C3B32]">
                        Gestión de Laboratorios
                    </h1>
                    <p class="text-xs font-semibold uppercase tracking-wider text-[#526E68]">
                        LABORATORIOS DE INGENIERÍA
                    </p>
                </div>
            </div>

            @if(session('status') || session('success'))
                <div class="p-3.5 rounded-xl border border-[#A7F3D0] text-xs font-bold flex items-start gap-2.5 bg-[#ECFDF5] text-[#047857]" role="alert">
                    <svg class="w-4 h-4 shrink-0 mt-0.5 text-[#047857]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <span>{{ session('status') ?? session('success') }}</span>
                </div>
            @endif

            @if(!empty($avisoContexto))
                <div class="p-3.5 rounded-xl border border-[#FDE68A] text-xs flex items-start gap-2.5 bg-[#FFFBEB] text-[#B45309]">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>{{ $avisoContexto }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-3.5 rounded-xl border border-[#FECDD3] text-xs font-bold space-y-1 bg-[#FFF1F2] text-[#BE123C]">
                    @foreach ($errors->all() as $error)
                        <p class="flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                            <span>{{ $error }}</span>
                        </p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="identifier" class="block text-[11px] font-extrabold uppercase tracking-wider mb-1.5 text-on-surface-variant">
                        Correo Institucional o Matrícula
                    </label>
                    <input type="text"
                           id="identifier"
                           name="identifier"
                           value="{{ old('identifier') }}"
                           required
                           placeholder="usuario@sglti.edu.mx o MN-ALU-2026"
                           class="w-full h-11 px-4 rounded-xl border border-outline-variant text-sm font-semibold focus:outline-none focus:border-primary focus:bg-surface-container-lowest transition-colors bg-surface-container-low text-on-surface">
                </div>

                <div>
                    <label for="password" class="block text-[11px] font-extrabold uppercase tracking-wider mb-1.5 text-on-surface-variant">
                        Contraseña de Seguridad
                    </label>
                    <input type="password"
                           id="password"
                           name="password"
                           required
                           placeholder="••••••••••••"
                           class="w-full h-11 px-4 rounded-xl border border-outline-variant text-sm font-semibold focus:outline-none focus:border-primary focus:bg-surface-container-lowest transition-colors bg-surface-container-low text-on-surface">
                </div>

                <div class="flex items-center justify-between text-xs text-on-surface-variant">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="remember" class="rounded accent-[#0D4A3E]">
                        <span>Mantener sesión</span>
                    </label>
                    <a href="{{ route('register') }}" class="font-bold text-primary hover:underline">
                        Crear nueva cuenta
                    </a>
                </div>

                <button type="submit"
                        class="w-full h-11 rounded-xl text-white font-black text-sm flex items-center justify-center gap-2 cursor-pointer transition hover:bg-primary-container shadow-sm bg-primary">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                    <span>Autenticar e Ingresar a mi Panel</span>
                </button>
            </form>

            {{-- Selector Rápido de Credenciales Semilla (.env) para Pruebas de los 4 Roles --}}
            <div class="pt-4 border-t border-surface-container-highest">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-outline">
                        Cuentas Semilla Institucionales (4 Roles)
                    </span>
                    <span class="text-[10px] font-mono font-bold text-primary">Clic para rellenar</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button"
                            onclick="fillRoleCredentials('{{ config('app.demo_accounts.student_email', 'alumno@sglti.edu.mx') }}', '{{ config('app.demo_accounts.student_password', 'StudentMN2026!') }}')"
                            class="p-2.5 rounded-xl border border-surface-container-highest text-left transition cursor-pointer hover:border-primary hover:bg-surface-container bg-surface-container-low">
                        <span class="text-[10px] font-mono font-bold uppercase block text-primary">Alumno</span>
                        <span class="text-[11px] font-semibold truncate block text-on-surface">{{ config('app.demo_accounts.student_email', 'alumno@sglti.edu.mx') }}</span>
                    </button>
                    <button type="button"
                            onclick="fillRoleCredentials('{{ config('app.demo_accounts.teacher_email', 'docente@sglti.edu.mx') }}', '{{ config('app.demo_accounts.teacher_password', 'TeacherMN2026!') }}')"
                            class="p-2.5 rounded-xl border border-surface-container-highest text-left transition cursor-pointer hover:border-primary hover:bg-surface-container bg-surface-container-low">
                        <span class="text-[10px] font-mono font-bold uppercase block text-status-occupied">Docente</span>
                        <span class="text-[11px] font-semibold truncate block text-on-surface">{{ config('app.demo_accounts.teacher_email', 'docente@sglti.edu.mx') }}</span>
                    </button>
                    <button type="button"
                            onclick="fillRoleCredentials('{{ config('app.demo_accounts.manager_email', 'encargado@sglti.edu.mx') }}', '{{ config('app.demo_accounts.manager_password', 'ManagerMN2026!') }}')"
                            class="p-2.5 rounded-xl border border-surface-container-highest text-left transition cursor-pointer hover:border-primary hover:bg-surface-container bg-surface-container-low">
                        <span class="text-[10px] font-mono font-bold uppercase block text-[#0284C7]">Encargado de Lab</span>
                        <span class="text-[11px] font-semibold truncate block text-on-surface">{{ config('app.demo_accounts.manager_email', 'encargado@sglti.edu.mx') }}</span>
                    </button>
                    <button type="button"
                            onclick="fillRoleCredentials('{{ config('app.demo_accounts.admin_email', 'admin@sglti.edu.mx') }}', '{{ config('app.demo_accounts.admin_password', 'AdminMN2026!') }}')"
                            class="p-2.5 rounded-xl border border-surface-container-highest text-left transition cursor-pointer hover:border-primary hover:bg-surface-container bg-surface-container-low">
                        <span class="text-[10px] font-mono font-bold uppercase block text-primary">Administrador</span>
                        <span class="text-[11px] font-semibold truncate block text-on-surface">{{ config('app.demo_accounts.admin_email', 'admin@sglti.edu.mx') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </main>

    <footer class="text-center text-xs pb-2 text-outline">
        <a href="{{ url('/') }}" class="text-primary hover:underline font-semibold">Volver al Inicio (Mapa 3D)</a>
        <span class="mx-2 text-outline-variant">·</span>
        <span>{{ config('app.institution_full', 'Gestión de Laboratorios · Ingeniería en Sistemas') }}</span>
    </footer>

    <script>
        function fillRoleCredentials(email, password) {
            document.getElementById('identifier').value = email;
            document.getElementById('password').value = password;
        }
    </script>
</body>
</html>
