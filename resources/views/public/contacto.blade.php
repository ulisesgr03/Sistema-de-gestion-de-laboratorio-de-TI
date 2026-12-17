@extends('layouts.public')

@section('title', 'Contacto · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <section class="rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-8 shadow-xs space-y-2">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#ECFDF5] border border-[#A7F3D0] text-[10px] font-extrabold uppercase tracking-wider text-[#047857]">
            Atención Institucional
        </span>
        <h1 class="text-2xl sm:text-3xl font-black text-[#0C3B32] tracking-tight">Contacto y Soporte de Laboratorios de TI</h1>
        <p class="text-xs sm:text-sm text-[#526E68] max-w-2xl">
            Comunícate con la Coordinación de Laboratorios de Ingeniería en Sistemas para dudas sobre accesos, reservas académicas, software especializado o soporte técnico.
        </p>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-5 space-y-4">
            <div class="rounded-2xl border border-[#DCEAE5] bg-white p-5 shadow-xs flex items-start gap-3.5">
                <span class="w-10 h-10 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#047857] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                </span>
                <div>
                    <h2 class="text-sm font-black text-[#0C3B32]">Correo Institucional</h2>
                    <p class="text-xs text-[#526E68] mt-0.5">soporte.laboratorios@sglti.edu.mx</p>
                    <p class="text-[11px] text-[#526E68] mt-1">Tiempo estimado de respuesta: 24 horas hábiles.</p>
                </div>
            </div>

            <div class="rounded-2xl border border-[#DCEAE5] bg-white p-5 shadow-xs flex items-start gap-3.5">
                <span class="w-10 h-10 rounded-xl bg-[#F0F9FF] border border-[#BAE6FD] text-[#0284C7] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <div>
                    <h2 class="text-sm font-black text-[#0C3B32]">Ubicación Física</h2>
                    <p class="text-xs text-[#526E68] mt-0.5">Edificio de Laboratorios de TI · Planta Baja, Cubículo de Coordinación</p>
                    <p class="text-[11px] text-[#526E68] mt-1">Salas L-01 a L-10 (Planta Baja y Planta Alta).</p>
                </div>
            </div>

            <div class="rounded-2xl border border-[#DCEAE5] bg-white p-5 shadow-xs flex items-start gap-3.5">
                <span class="w-10 h-10 rounded-xl bg-[#FFFBEB] border border-[#FDE68A] text-[#B45309] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </span>
                <div>
                    <h2 class="text-sm font-black text-[#0C3B32]">Horario de Atención</h2>
                    <p class="text-xs text-[#526E68] mt-0.5">Lunes a Sábado · 07:00 a 20:00 hrs</p>
                    <p class="text-[11px] text-[#526E68] mt-1">Extensión interna: 8001 (Administración) · 8002 (Soporte Técnico).</p>
                </div>
            </div>
        </div>

        <div class="lg:col-span-7 rounded-2xl border border-[#DCEAE5] bg-white p-6 shadow-xs space-y-4">
            <div class="pb-3 border-b border-[#DCEAE5]">
                <h2 class="text-base font-black text-[#0C3B32]">Enviar Mensaje a Coordinación</h2>
                <p class="text-xs text-[#526E68] mt-0.5">Los datos proporcionados se tratan conforme a nuestro <a href="{{ route('public.privacidad') }}" class="text-[#0D4A3E] font-bold hover:underline">Aviso de privacidad</a>.</p>
            </div>

            @if($errors->any())
                <div class="p-3.5 rounded-xl bg-[#FFF1F2] border border-[#FECDD3] text-xs font-bold text-[#BE123C]">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('public.contacto.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="contacto-nombre" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Nombre Completo *</label>
                        <input type="text" id="contacto-nombre" name="nombre" required value="{{ old('nombre', Auth::user()->name ?? '') }}"
                               class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                    </div>
                    <div>
                        <label for="contacto-correo" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Correo Institucional *</label>
                        <input type="email" id="contacto-correo" name="correo" required value="{{ old('correo', Auth::user()->email ?? '') }}"
                               class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                    </div>
                </div>
                <div>
                    <label for="contacto-asunto" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Asunto *</label>
                    <input type="text" id="contacto-asunto" name="asunto" required value="{{ old('asunto') }}" placeholder="Ej. Solicitud de información sobre laboratorios"
                           class="w-full h-10 px-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-bold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
                </div>
                <div>
                    <label for="contacto-mensaje" class="block text-[11px] font-extrabold uppercase text-[#526E68] mb-1">Mensaje *</label>
                    <textarea id="contacto-mensaje" name="mensaje" rows="4" required placeholder="Describe tu consulta o requerimiento..."
                              class="w-full p-3 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-xs font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">{{ old('mensaje') }}</textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white text-xs font-extrabold inline-flex items-center gap-2 cursor-pointer transition shadow-xs">
                        <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        <span>Enviar Mensaje</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
