{{-- Botón flotante de WhatsApp. Sólo enlaza cuando existe un número oficial configurado. --}}
@php($wa = config('clinic.contact.whatsapp'))
<div x-data="{ tip: false }" class="fixed bottom-5 right-5 z-40 flex items-center gap-3 sm:bottom-7 sm:right-7">
    <div x-show="tip" x-cloak x-transition class="max-w-[220px] rounded-2xl border border-line bg-surface px-4 py-3 text-xs text-muted shadow-xl">
        @if($wa) Escríbenos por WhatsApp @else <strong class="block text-ink">WhatsApp oficial</strong> El número se habilitará cuando el centro lo confirme. @endif
    </div>
    @if($wa)
        <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Hola, deseo información sobre una cita.') }}" target="_blank" rel="noopener"
           @mouseenter="tip = true" @mouseleave="tip = false" aria-label="Escribir por WhatsApp"
           class="grid size-14 place-items-center rounded-full bg-[#25D366] text-white shadow-[0_12px_30px_-10px_rgba(37,211,102,.8)] transition hover:scale-105">
            <x-brand-icon name="whatsapp" :size="26" />
        </a>
    @else
        <button type="button" @click="tip = !tip" @mouseenter="tip = true" @mouseleave="tip = false" aria-label="WhatsApp oficial pendiente de configuración"
                class="relative grid size-14 place-items-center rounded-full bg-[#25D366] text-white shadow-[0_12px_30px_-10px_rgba(37,211,102,.8)] transition hover:scale-105">
            <x-brand-icon name="whatsapp" :size="26" />
            <span class="absolute -right-0.5 -top-0.5 size-3.5 rounded-full border-2 border-page bg-amber-400"></span>
        </button>
    @endif
</div>
