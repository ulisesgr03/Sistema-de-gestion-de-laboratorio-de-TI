@extends('layouts.public')

@section('title', 'Restablecer Contraseña · ' . config('app.institution_name', 'Gestión de Laboratorios'))

@section('content')
<div class="max-w-md mx-auto my-6">
    <div class="rounded-2xl border border-[#DCEAE5] bg-white p-6 sm:p-8 shadow-sm space-y-5">
        <div class="pb-4 border-b border-[#DCEAE5] space-y-1">
            <span class="px-2.5 py-0.5 rounded-full border border-[#A7F3D0] bg-[#ECFDF5] text-[#047857] text-[10px] font-extrabold uppercase tracking-wider">
                Nueva Contraseña
            </span>
            <h1 class="text-xl font-black text-[#0C3B32] mt-1">Restablecer Contraseña</h1>
            <p class="text-xs text-[#526E68]">
                Define una contraseña segura de al menos 8 caracteres.
            </p>
        </div>

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-[#FFF1F2] border border-[#FECDD3] text-xs font-bold text-[#BE123C]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="rp-email" class="block text-[11px] font-extrabold uppercase tracking-wider text-[#526E68] mb-1">Correo Institucional</label>
                <input type="email" id="rp-email" name="email" value="{{ old('email', $email) }}" required
                       class="w-full h-11 px-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-sm font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
            </div>

            <div>
                <label for="rp-password" class="block text-[11px] font-extrabold uppercase tracking-wider text-[#526E68] mb-1">Nueva Contraseña (mín. 8 caracteres)</label>
                <input type="password" id="rp-password" name="password" required minlength="8"
                       class="w-full h-11 px-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-sm font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
            </div>

            <div>
                <label for="rp-password-confirm" class="block text-[11px] font-extrabold uppercase tracking-wider text-[#526E68] mb-1">Confirmar Contraseña</label>
                <input type="password" id="rp-password-confirm" name="password_confirmation" required minlength="8"
                       class="w-full h-11 px-4 rounded-xl border border-[#DCEAE5] bg-[#F8FBFA] text-sm font-semibold text-[#0C3B32] focus:outline-none focus:border-[#0D4A3E]">
            </div>

            <button type="submit"
                    class="w-full h-11 rounded-xl bg-[#0D4A3E] hover:bg-[#09352C] text-white font-black text-xs uppercase tracking-wider flex items-center justify-center gap-2 cursor-pointer transition shadow-xs">
                <svg class="w-4 h-4 text-[#6EE7B7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Guardar Nueva Contraseña</span>
            </button>
        </form>
    </div>
</div>
@endsection
