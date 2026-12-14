@extends('layouts.public')

@section('title', 'Aviso de Privacidad · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <section class="rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-8 shadow-xs space-y-2">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#ECFDF5] border border-[#A7F3D0] text-[10px] font-extrabold uppercase tracking-wider text-[#047857]">
            Protección de Datos Personales
        </span>
        <h1 class="text-2xl sm:text-3xl font-black text-[#0C3B32] tracking-tight">Aviso de Privacidad Integral</h1>
        <p class="text-xs sm:text-sm text-[#526E68]">
            Última actualización: {{ now()->format('d/m/Y') }} · {{ config('app.institution_full', 'Sistema de Gestión de Laboratorio de TI · Ingeniería en Sistemas') }}.
        </p>
    </section>

    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-8 shadow-xs space-y-6 text-xs sm:text-sm text-[#526E68] leading-relaxed">
        <div class="space-y-2">
            <h2 class="text-base font-black text-[#0C3B32] flex items-center gap-2">
                <svg class="w-4 h-4 text-[#0D4A3E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span>1. Responsable del Tratamiento de Datos</span>
            </h2>
            <p>
                La Coordinación del Sistema de Gestión de Laboratorio de TI (SGLTI) de la carrera de Ingeniería en Sistemas es responsable del uso, resguardo y protección de los datos personales recabados a través de esta plataforma institucional.
            </p>
        </div>

        <div class="space-y-2 pt-4 border-t border-[#DCEAE5]">
            <h2 class="text-base font-black text-[#0C3B32] flex items-center gap-2">
                <svg class="w-4 h-4 text-[#0D4A3E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <span>2. Datos Personales Recabados</span>
            </h2>
            <p>Para operar el acceso institucional, reservas de salas/equipos y seguimiento de incidencias se recaban únicamente:</p>
            <ul class="list-disc pl-5 space-y-1">
                <li>Nombre completo y matrícula o clave institucional.</li>
                <li>Correo electrónico institucional y teléfono de contacto (opcional).</li>
                <li>Rol institucional asignado (Alumno, Docente, Encargado de Laboratorio o Administrador).</li>
                <li>Registros de auditoría de uso (reservas, reportes de falla y bitácora de seguridad con dirección IP).</li>
            </ul>
        </div>

        <div class="space-y-2 pt-4 border-t border-[#DCEAE5]">
            <h2 class="text-base font-black text-[#0C3B32] flex items-center gap-2">
                <svg class="w-4 h-4 text-[#0D4A3E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>3. Finalidades y Medidas de Seguridad</span>
            </h2>
            <p>
                Sus datos se utilizan exclusivamente para gestionar el acceso seguro a los laboratorios, asignar estaciones de cómputo, autorizar horarios académicos, atender incidencias técnicas y generar estadísticas agregadas de uso. Las contraseñas se almacenan irreversiblemente cifradas mediante hash seguro (`bcrypt`) y los accesos cuentan con limitación de intentos y bitácora de auditoría.
            </p>
        </div>

        <div class="space-y-2 pt-4 border-t border-[#DCEAE5]">
            <h2 class="text-base font-black text-[#0C3B32] flex items-center gap-2">
                <svg class="w-4 h-4 text-[#0D4A3E] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                <span>4. Derechos ARCO y Contacto</span>
            </h2>
            <p>
                Usted puede ejercer en todo momento sus derechos de Acceso, Rectificación, Cancelación u Oposición (ARCO) enviando una solicitud desde la página de <a href="{{ route('public.contacto') }}" class="text-[#0D4A3E] font-extrabold hover:underline">Contacto</a> o acudiendo directamente a la Coordinación de Laboratorios de TI.
            </p>
        </div>
    </div>
</div>
@endsection
