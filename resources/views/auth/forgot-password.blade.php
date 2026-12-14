@extends('layouts.public')

@section('title', 'Recuperar Contraseña · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
<div class="max-w-md mx-auto my-6">
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-8 shadow-sm space-y-5">
        <div class="pb-4 border-b border-[#DCEAE5] space-y-1">
            <span class="px-2.5 py-0.5 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] text-[10px] font-extrabold uppercase tracking-wider">
                Seguridad de Cuenta
            </span>
            <h1 class="text-xl font-black text-[#0C3B32] mt-1">Recuperar Contraseña</h1>
            <p class="text-xs text-[#526E68]">
                Ingresa tu correo institucional y te enviaremos un enlace con token temporal (válido por 60 minutos) para restablecer tu contraseña.
            </p>
        </div>

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-[#FFF1F2] border border-[#FECDD3] text-xs font-bold text-[#BE123C]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label for="reset-email" class="block text-[11px] font-extrabold uppercase tracking-wider text-[#526E68] mb-1.5">
                    Correo Institucional
                </label>
                <input type="email" id="reset-email" name="email" value="{{ old('email') }}" required
                       placeholder="usuario@sglti.edu.mx"
                       class="w-full h-11 px-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-sm font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
            </div>

            <button type="submit"
                    class="w-full h-11 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white font-black text-xs uppercase tracking-wider flex items-center justify-center gap-2 cursor-pointer transition shadow-xs">
                <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                <span>Enviar Enlace de Recuperación</span>
            </button>
        </form>

        <div class="pt-3 border-t border-[#DCEAE5] text-center">
            <a href="{{ route('login') }}" class="text-xs font-extrabold text-[#0D4A3E] hover:underline">&larr; Volver al Inicio de Sesión</a>
        </div>
    </div>
</div>
@endsection
