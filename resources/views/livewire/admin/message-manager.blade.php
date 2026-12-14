<div x-data="{ toast: null, t: null }" @toast.window="toast = $event.detail.message; clearTimeout(t); t = setTimeout(() => toast = null, 2800)">
    <div x-show="toast" x-cloak x-transition class="fixed bottom-6 right-6 z-[70] flex items-center gap-3 rounded-2xl bg-navy px-5 py-3.5 text-sm text-white shadow-2xl dark:bg-surface-2" role="status">
        <x-icon name="circle-check" :size="18" class="text-emerald-400" /><span x-text="toast"></span>
    </div>

    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-300/60 bg-emerald-50 px-5 py-4 text-sm text-emerald-950 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-100">
        <x-icon name="database" :size="18" class="mt-0.5" />
        <p><strong>Módulo funcional.</strong> Mensajes recibidos desde el formulario de contacto del sitio. Respóndelos desde el correo institucional.</p>
    </div>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
        <div class="card overflow-hidden">
            <div class="space-y-3 border-b border-line p-4">
                <div class="flex gap-2" role="tablist" aria-label="Bandeja">
                    @foreach(['inbox' => 'Bandeja', 'archived' => 'Archivados'] as $k => $l)
                        <button type="button" wire:click="$set('status', '{{ $k }}')" role="tab" aria-selected="{{ $status === $k ? 'true' : 'false' }}" @class(['flex items-center gap-2 rounded-full border px-4 py-1.5 text-sm font-medium transition', 'border-transparent bg-navy text-white dark:bg-brand-500 dark:text-navy-950' => $status === $k, 'border-line text-muted hover:text-ink' => $status !== $k])>{{ $l }}@if($k === 'inbox' && $unread)<span class="rounded-full bg-brand-500 px-1.5 text-[11px] text-white">{{ $unread }}</span>@endif</button>
                    @endforeach
                </div>
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input wire:model.live.debounce.300ms="search" type="search" placeholder="Nombre, correo o asunto…" class="w-full bg-transparent text-sm focus:outline-none"></label>
            </div>
            <ul class="divide-y divide-line">
                @forelse($items as $m)
                    <li wire:key="msg-{{ $m->id }}">
                        <button type="button" wire:click="open({{ $m->id }})" @class(['flex w-full items-start gap-3 px-5 py-4 text-left transition hover:bg-page/60', 'bg-brand-50/60 dark:bg-brand-400/5' => $selected?->id === $m->id])>
                            <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-brand-500' => $m->status === 'new', 'bg-transparent' => $m->status !== 'new'])><span class="sr-only">{{ $m->status === 'new' ? 'No leído' : '' }}</span></span>
                            <span class="min-w-0 flex-1">
                                <span class="flex justify-between gap-3"><span @class(['truncate', 'font-semibold' => $m->status === 'new', 'font-medium' => $m->status !== 'new'])>{{ $m->name }}</span><span class="shrink-0 text-xs text-muted">{{ $m->created_at->diffForHumans(short: true) }}</span></span>
                                <span class="block truncate text-sm">{{ $m->subject }}</span>
                                <span class="block truncate text-xs text-muted">{{ \Illuminate\Support\Str::limit($m->message, 90) }}</span>
                            </span>
                        </button>
                    </li>
                @empty
                    <li class="px-5 py-16 text-center text-sm text-muted"><x-icon name="inbox" :size="28" class="mx-auto mb-3 opacity-50" />No hay mensajes aquí.</li>
                @endforelse
            </ul>
            @if($items->hasPages())<div class="border-t border-line px-5 py-3">{{ $items->links() }}</div>@endif
        </div>

        <div class="card p-6 lg:sticky lg:top-24 lg:self-start">
            @if($selected)
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0"><h2 class="text-xl font-semibold">{{ $selected->subject }}</h2>
                        <p class="mt-1 text-sm text-muted">{{ $selected->name }} · <a href="mailto:{{ $selected->email }}?subject={{ rawurlencode('Re: '.$selected->subject) }}" class="text-accent">{{ $selected->email }}</a></p>
                        <p class="text-xs text-muted">{{ $selected->created_at->isoFormat('dddd D MMM YYYY, HH:mm') }}</p></div>
                    <button type="button" wire:click="close" class="rounded-lg p-1 text-muted hover:text-ink lg:hidden" aria-label="Cerrar"><x-icon name="x" :size="20" /></button>
                </div>
                <div class="mt-6 whitespace-pre-line rounded-2xl bg-page p-5 text-sm leading-relaxed">{{ $selected->message }}</div>
                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="mailto:{{ $selected->email }}?subject={{ rawurlencode('Re: '.$selected->subject) }}" class="btn-primary btn-sm"><x-icon name="reply" :size="15" /> Responder</a>
                    @if($selected->status === 'archived')
                        <button type="button" wire:click="setStatus({{ $selected->id }}, 'read')" class="btn-ghost btn-sm"><x-icon name="inbox" :size="15" /> Mover a bandeja</button>
                    @else
                        <button type="button" wire:click="setStatus({{ $selected->id }}, 'archived')" class="btn-ghost btn-sm"><x-icon name="archive" :size="15" /> Archivar</button>
                        <button type="button" wire:click="setStatus({{ $selected->id }}, 'new')" class="btn-ghost btn-sm"><x-icon name="mail" :size="15" /> Marcar no leído</button>
                    @endif
                    <button type="button" wire:click="$set('confirmingDelete', {{ $selected->id }})" class="btn btn-sm border border-rose-200 text-rose-600 hover:bg-rose-50 dark:border-rose-500/30 dark:hover:bg-rose-500/10"><x-icon name="trash-2" :size="15" /> Eliminar</button>
                </div>
                @if($confirmingDelete === $selected->id)
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200" role="alert">
                        <span>¿Eliminar definitivamente este mensaje? No se puede deshacer.</span>
                        <span class="flex gap-2"><button type="button" wire:click="$set('confirmingDelete', null)" class="btn-ghost btn-sm">No</button><button type="button" wire:click="delete" class="btn btn-sm bg-rose-600 text-white hover:bg-rose-700">Eliminar</button></span>
                    </div>
                @endif
            @else
                <div class="grid place-items-center py-20 text-center text-sm text-muted"><x-icon name="mail-open" :size="32" class="mb-3 opacity-50" />Selecciona un mensaje para leerlo.</div>
            @endif
        </div>
    </div>
</div>
