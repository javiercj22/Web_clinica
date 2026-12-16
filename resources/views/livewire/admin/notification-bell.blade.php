<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" wire:poll.60s.visible>
    <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true"
            class="relative grid size-10 place-items-center rounded-xl border border-line text-muted hover:text-accent"
            aria-label="Notificaciones{{ $items ? ': '.count($items).' pendientes' : '' }}">
        <x-icon name="bell" :size="18" />
        @if($items)<span class="absolute right-2.5 top-2.5 size-2 rounded-full bg-rose-500 ring-2 ring-surface"></span>@endif
    </button>
    <div x-show="open" x-transition.opacity x-cloak class="absolute right-0 top-full z-40 mt-2 w-80 rounded-2xl border border-line bg-surface p-2 shadow-xl">
        <p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-muted">Pendientes</p>
        @forelse($items as $it)
            <a href="{{ $it['url'] }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-surface-2">
                <span @class(['grid size-8 shrink-0 place-items-center rounded-lg',
                    'bg-amber-100 text-amber-800 dark:bg-amber-400/15 dark:text-amber-300' => $it['tone'] === 'amber',
                    'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300' => $it['tone'] === 'emerald',
                    'bg-sky-100 text-sky-800 dark:bg-sky-400/15 dark:text-sky-300' => $it['tone'] === 'sky'])><x-icon :name="$it['icon']" :size="16" /></span>
                <span class="font-medium">{{ $it['text'] }}</span>
            </a>
        @empty
            <p class="flex items-center gap-2 px-3 py-5 text-sm text-muted"><x-icon name="circle-check" :size="16" class="text-emerald-600" /> Todo al día.</p>
        @endforelse
    </div>
</div>
