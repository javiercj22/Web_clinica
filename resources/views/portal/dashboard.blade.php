<x-portal.shell title="Inicio" :account="$account" :patient="$patient" :people="$people" :unread="$unread">
    <div class="grid gap-4 sm:grid-cols-3">
        <a href="{{ route('portal.appointments') }}" class="card card-hover p-5"><x-icon name="calendar-check" :size="22" class="text-accent" /><p class="mt-3 text-3xl font-semibold">{{ $upcoming->count() }}</p><p class="text-sm text-muted">Próximas citas</p></a>
        <a href="{{ route('portal.results') }}" class="card card-hover p-5"><x-icon name="loader" :size="22" class="text-sky-600" /><p class="mt-3 text-3xl font-semibold">{{ $inProgress }}</p><p class="text-sm text-muted">Exámenes en proceso</p></a>
        <a href="{{ route('portal.results') }}" class="card card-hover p-5"><x-icon name="file-check-2" :size="22" class="text-emerald-600" /><p class="mt-3 text-3xl font-semibold">{{ $available->count() }}</p><p class="text-sm text-muted">Resultados recientes disponibles</p></a>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="card p-6" aria-labelledby="h-up">
            <div class="flex items-center justify-between"><h2 id="h-up" class="font-display font-semibold">Próximas citas</h2><a href="{{ route('appointment') }}" class="text-sm font-medium text-accent">Solicitar cita</a></div>
            <ul class="mt-4 space-y-3">
                @forelse($upcoming as $a)
                    <li class="flex items-center gap-4 rounded-2xl bg-page p-4">
                        <span class="grid w-14 shrink-0 place-items-center rounded-xl bg-surface py-2 text-center"><span class="text-[11px] uppercase text-muted">{{ $a->preferred_date->isoFormat('MMM') }}</span><span class="text-xl font-semibold leading-none">{{ $a->preferred_date->format('d') }}</span></span>
                        <span class="min-w-0 flex-1 text-sm"><span class="block font-medium">{{ $a->specialty?->name }}</span><span class="text-muted">{{ $a->preferred_time }} · {{ $a->professional?->name ?? 'Profesional por asignar' }}</span></span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ \App\Models\AppointmentRequest::STATUSES[$a->status]['class'] }}">{{ \App\Models\AppointmentRequest::STATUSES[$a->status]['label'] }}</span>
                    </li>
                @empty
                    <li class="rounded-2xl bg-page p-6 text-center text-sm text-muted">No tienes citas próximas.</li>
                @endforelse
            </ul>
        </section>
        <section class="card p-6" aria-labelledby="h-res">
            <div class="flex items-center justify-between"><h2 id="h-res" class="font-display font-semibold">Resultados disponibles</h2><a href="{{ route('portal.results') }}" class="text-sm font-medium text-accent">Ver todos</a></div>
            <ul class="mt-4 divide-y divide-line">
                @forelse($available as $it)
                    <li class="flex items-center gap-3 py-3 text-sm">
                        <x-icon name="file-text" :size="18" class="text-emerald-600" />
                        <span class="min-w-0 flex-1"><span class="block font-medium">{{ $it->exam->name }}</span><span class="text-xs text-muted">Orden {{ $it->order->code }} · {{ $it->published_at?->format('d/m/Y') }}</span></span>
                        <a href="{{ route('portal.results.file', [$it, 'ver']) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">Ver</a>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-muted">Aún no hay resultados publicados.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="card mt-6 p-6" aria-labelledby="h-not">
        <div class="flex items-center justify-between"><h2 id="h-not" class="font-display font-semibold">Avisos recientes</h2><a href="{{ route('portal.notifications') }}" class="text-sm font-medium text-accent">Ver todos</a></div>
        <ul class="mt-3 divide-y divide-line">
            @forelse($notifications as $n)
                <li class="flex items-start gap-3 py-3 text-sm"><x-icon :name="\App\Notifications\PortalNotice::KINDS[$n->data['kind'] ?? 'admin'] ?? 'bell'" :size="18" class="mt-0.5 text-accent" />
                    <span class="flex-1"><span @class(['block', 'font-semibold' => ! $n->read_at])>{{ $n->data['title'] ?? '' }}</span><span class="text-muted">{{ $n->data['message'] ?? '' }}</span></span>
                    <span class="text-xs text-muted">{{ $n->created_at->diffForHumans() }}</span></li>
            @empty
                <li class="py-6 text-center text-sm text-muted">Sin avisos.</li>
            @endforelse
        </ul>
    </section>
</x-portal.shell>
