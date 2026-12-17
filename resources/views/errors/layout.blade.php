<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $code }} · {{ $title }} · SGLTI</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alegreya+Sans:wght@400;600;700;800&family=JetBrains+Mono:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        "surface": "#F2F8F6",
                        "surface-container": "#EFF7F4",
                        "outline-variant": "#DCEAE5",
                        "primary": "#0D4A3E",
                        "primary-container": "#09352C",
                        "secondary": "#047857",
                        "error": "#BE123C",
                        "error-container": "#FFF1F2",
                        "on-surface": "#0C3B32",
                        "on-surface-variant": "#526E68"
                    },
                    fontFamily: {
                        sans: ['Alegreya Sans', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace']
                    }
                }
            }
        };
    </script>
</head>
<body class="min-h-screen bg-surface text-on-surface font-sans flex items-center justify-center p-6">
    <main class="w-full max-w-xl bg-white border border-outline-variant rounded-2xl shadow-sm p-8 sm:p-10">
        <div class="flex items-center justify-between gap-4 border-b border-outline-variant pb-5 mb-6">
            <div>
                <p class="text-xs font-mono font-bold uppercase tracking-widest text-secondary">
                    Sistema de Gestión de Laboratorios de TI
                </p>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-on-surface mt-1">
                    {{ $title }}
                </h1>
            </div>
            <span class="shrink-0 inline-flex items-center justify-center px-3.5 py-1.5 rounded-xl bg-error-container text-error font-mono font-bold text-lg border border-error/20">
                HTTP {{ $code }}
            </span>
        </div>

        <p class="text-base text-on-surface-variant leading-relaxed">
            {{ $message }}
        </p>

        @if (!empty($detail))
            <div class="mt-4 rounded-xl bg-surface-container border border-outline-variant px-4 py-3 text-sm text-on-surface">
                <span class="font-bold">Detalle:</span> {{ $detail }}
            </div>
        @endif

        @php
            $isLoggedIn = false;
            if (($code ?? 500) !== 500) {
                try {
                    $isLoggedIn = auth()->check();
                } catch (\Throwable $e) {
                    $isLoggedIn = false;
                }
            }
        @endphp

        <div class="mt-8 flex flex-wrap items-center gap-3">
            <a href="{{ url('/') }}"
               class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-container text-white font-bold text-sm transition-colors">
                Ir al inicio
            </a>

            @if ($isLoggedIn)
                <a href="{{ url('/panel-operativo') }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-surface-container hover:bg-outline-variant text-primary font-bold text-sm border border-outline-variant transition-colors">
                    Volver a mi panel
                </a>
            @else
                <a href="{{ url('/login') }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-surface-container hover:bg-outline-variant text-primary font-bold text-sm border border-outline-variant transition-colors">
                    Iniciar sesión
                </a>
            @endif
        </div>
    </main>
</body>
</html>
