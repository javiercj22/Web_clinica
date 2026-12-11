{{-- Logotipo PROVISIONAL. Reemplazar por el logotipo oficial en public/images/brand/ cuando esté disponible. --}}
@props(['compact' => false, 'light' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <span class="relative grid size-10 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-[0_8px_20px_-8px_rgba(0,124,145,.8)]">
        <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
            <path d="M12 5v14M5 12h14"/>
        </svg>
        <span class="absolute -bottom-1 -right-1 rounded-md bg-navy px-1 text-[9px] font-bold leading-4 tracking-wide text-white ring-2 ring-surface">PG</span>
    </span>
    @unless($compact)
        <span class="leading-tight">
            <span @class(['block font-display text-[15px] font-semibold tracking-tight', 'text-white' => $light, 'text-ink' => ! $light])>Centro Médico PG</span>
            <span @class(['block text-[11px] font-medium', 'text-white/60' => $light, 'text-muted' => ! $light])>Especialidades médicas</span>
        </span>
    @endunless
</span>
