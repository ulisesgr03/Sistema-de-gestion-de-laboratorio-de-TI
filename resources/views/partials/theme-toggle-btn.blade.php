<button type="button"
        onclick="window.toggleThemeMode()"
        class="js-theme-toggle-btn w-9 h-9 rounded-full bg-[#F8FBFA] hover:bg-[#EFF7F4] text-[#0C3B32] border border-[#DCEAE5] inline-flex items-center justify-center transition-all cursor-pointer shrink-0 shadow-2xs"
        title="Cambiar entre modo Claro y Oscuro"
        aria-label="Cambiar entre modo Claro y Oscuro">
    {{-- Ícono de Luna (se muestra en modo claro para pasar a oscuro) --}}
    <svg class="theme-icon-moon w-4 h-4 text-[#0D4A3E]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
    </svg>
    {{-- Ícono de Sol (se muestra en modo oscuro para pasar a claro) --}}
    <svg class="theme-icon-sun w-4 h-4 text-[#FBBF24]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="5"/>
        <line x1="12" y1="1" x2="12" y2="3"/>
        <line x1="12" y1="21" x2="12" y2="23"/>
        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/>
        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
        <line x1="1" y1="12" x2="3" y2="12"/>
        <line x1="21" y1="12" x2="23" y2="12"/>
        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/>
        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
    </svg>
</button>
