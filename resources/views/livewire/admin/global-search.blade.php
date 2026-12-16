<div class="relative hidden flex-1 md:block md:max-w-sm" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false"
     @keydown.window.ctrl.k.prevent="$refs.q.focus()" @keydown.window.meta.k.prevent="$refs.q.focus()">
    <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 focus-within:border-brand-500">
        <x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar en el panel</span>
        <input x-ref="q" type="search" wire:model.live.debounce.300ms="q" @focus="open = true" @input="open = true"
               @keydown.arrow-down.prevent="$refs.list.querySelector('a')?.focus()"
               placeholder="Buscar citas, módulos, profesionales…" autocomplete="off" maxlength="60"
               role="combobox" aria-controls="gs-results" :aria-expanded="open && $wire.q.length > 1" class="w-full bg-transparent text-sm focus:outline-none">
        <kbd class="hidden whitespace-nowrap rounded border border-line px-1.5 text-[10px] text-muted lg:inline">Ctrl K</kbd>
    </label>
    <div x-show="open && $wire.q.length > 1" x-transition.opacity x-cloak id="gs-results" x-ref="list"
         @keydown.arrow-down.prevent="let a = [...$el.querySelectorAll('a')]; a[Math.min(a.indexOf(document.activeElement) + 1, a.length - 1)]?.focus()"
         @keydown.arrow-up.prevent="let a = [...$el.querySelectorAll('a')]; let k = a.indexOf(document.activeElement) - 1; k < 0 ? $refs.q.focus() : a[k].focus()"
         class="absolute inset-x-0 top-full z-40 mt-2 max-h-[70vh] overflow-y-auto rounded-2xl border border-line bg-surface p-2 shadow-xl">
        @forelse($groups as $label => $items)
            <p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-muted">{{ $label }}</p>
            @foreach($items as $r)
                <a href="{{ $r['url'] }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm outline-none hover:bg-surface-2 focus:bg-surface-2">
                    <x-icon :name="$r['icon']" :size="16" class="text-accent" />
                    <span class="min-w-0"><span class="block truncate font-medium">{{ $r['title'] }}</span><span class="block truncate text-xs text-muted">{{ $r['meta'] }}</span></span>
                </a>
            @endforeach
        @empty
            <p class="px-3 py-6 text-center text-sm text-muted">Sin resultados para «{{ $q }}».</p>
        @endforelse
    </div>
</div>
