<x-portal.shell title="Avisos" :account="$account" :patient="$patient" :people="$people" :unread="$unread">
    <div class="card overflow-hidden">
        <ul class="divide-y divide-line">
            @forelse($list as $n)
                <li class="flex items-start gap-4 px-5 py-4 text-sm">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-50 text-accent dark:bg-brand-400/10"><x-icon :name="\App\Notifications\PortalNotice::KINDS[$n->data['kind'] ?? 'admin'] ?? 'bell'" :size="16" /></span>
                    <span class="flex-1"><span @class(['block', 'font-semibold' => ! $n->read_at])>{{ $n->data['title'] ?? '' }}</span><span class="text-muted">{{ $n->data['message'] ?? '' }}</span>
                        @if(! empty($n->data['url']) && str_starts_with($n->data['url'], url('/portal')))<a href="{{ $n->data['url'] }}" class="mt-1 block text-xs font-medium text-accent">Ver</a>@endif</span>
                    <span class="text-xs text-muted">{{ $n->created_at->format('d/m/Y H:i') }}</span>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-sm text-muted">No tienes avisos.</li>
            @endforelse
        </ul>
    </div>
    <div class="mt-4">{{ $list->links() }}</div>
</x-portal.shell>
