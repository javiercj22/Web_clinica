<x-layouts.admin :title="$meta['label']" :meta="$meta">
    <x-slot:actions><button type="button" class="btn-primary btn-sm" x-data @click="$dispatch('open-preview-modal')"><x-icon name="user-plus" :size="15" /> Nuevo profesional</button></x-slot:actions>
    @include('admin.partials.demo-note', ['text' => 'Perfiles demostrativos almacenados en la base de datos. La edición de perfiles se habilitará siguiendo el patrón del módulo de Especialidades.'])
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @foreach($professionals as $p)
            <div class="card card-hover overflow-hidden">
                <div class="relative h-40"><img src="{{ asset($p->photo) }}" alt="" class="size-full object-cover object-top"><div class="absolute inset-0 bg-gradient-to-t from-navy/70 to-transparent"></div>
                    <span @class(['absolute right-3 top-3 rounded-full px-2.5 py-1 text-[11px] font-semibold', 'bg-emerald-400/90 text-emerald-950' => $p->is_active, 'bg-white/80 text-navy' => ! $p->is_active])>{{ $p->is_active ? 'Publicado' : 'Oculto' }}</span>
                    <div class="absolute bottom-3 left-4 text-white"><p class="font-display font-semibold">{{ $p->name }}</p><p class="text-xs text-white/75">{{ $p->specialty?->name }}</p></div></div>
                <div class="p-5"><p class="line-clamp-2 text-sm text-muted">{{ $p->bio }}</p>
                    <div class="mt-4 flex gap-2"><button type="button" class="btn-ghost btn-sm flex-1" x-data @click="$dispatch('open-preview-modal')"><x-icon name="pencil" :size="14" /> Editar</button><a href="{{ route('admin.module', 'horarios') }}" class="btn-ghost btn-sm flex-1"><x-icon name="calendar-clock" :size="14" /> Horario</a></div></div>
            </div>
        @endforeach
    </div>
    @include('admin.partials.preview-modal', ['modalTitle' => 'Perfil profesional'])
</x-layouts.admin>
