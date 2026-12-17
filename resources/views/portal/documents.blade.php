<x-portal.shell title="Documentos" :account="$account" :patient="$patient" :people="$people" :unread="$unread">
    <div class="card overflow-hidden">
        <h2 class="border-b border-line p-5 font-display font-semibold">Documentos habilitados por el centro</h2>
        <ul class="divide-y divide-line">
            @forelse($documents as $d)
                <li class="flex flex-wrap items-center gap-3 px-5 py-4 text-sm">
                    <x-icon :name="$d->mime === 'application/pdf' ? 'file-text' : 'file-image'" :size="18" class="text-accent" />
                    <span class="min-w-0 flex-1"><span class="block font-medium">{{ $d->title }}</span><span class="text-xs text-muted">{{ \App\Models\PatientDocument::CATEGORIES[$d->category] ?? '' }} · {{ $d->created_at->format('d/m/Y') }}</span></span>
                    <a href="{{ route('portal.documents.file', [$d, 'ver']) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">Ver</a>
                    <a href="{{ route('portal.documents.file', [$d, 'descargar']) }}" class="btn-ghost btn-sm" aria-label="Descargar {{ $d->title }}"><x-icon name="download" :size="14" /></a>
                </li>
            @empty
                <li class="px-5 py-12 text-center text-sm text-muted">No hay documentos habilitados.</li>
            @endforelse
        </ul>
    </div>
</x-portal.shell>
