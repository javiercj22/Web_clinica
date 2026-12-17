<x-portal.shell title="Resultados en línea" :account="$account" :patient="$patient" :people="$people" :unread="$unread">
    <div class="mb-6 flex flex-wrap gap-3 text-xs">
        @foreach(['published' => 'Disponible: puedes verlo y descargarlo', 'processing' => 'En procesamiento en el laboratorio', 'registered' => 'Pendiente de toma o recepción de muestra'] as $st => $l)
            <span class="inline-flex items-center gap-2">@include('portal.partials.status', ['status' => $st]) <span class="text-muted">{{ $l }}</span></span>
        @endforeach
    </div>
    <div class="space-y-4">
        @forelse($orders as $o)
            <article class="card overflow-hidden" aria-labelledby="o-{{ $o->id }}">
                <header class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-page px-5 py-3">
                    <h2 id="o-{{ $o->id }}" class="font-mono text-sm font-semibold">Orden {{ $o->code }}</h2>
                    <p class="text-xs text-muted">Solicitada el {{ $o->requested_at->format('d/m/Y') }}</p>
                </header>
                <ul class="divide-y divide-line">
                    @foreach($o->items as $it)
                        <li class="flex flex-wrap items-center gap-3 px-5 py-4 text-sm">
                            <span class="min-w-0 flex-1"><span class="block font-medium">{{ $it->exam->name }}</span>
                                <span class="text-xs text-muted">@if($it->status === 'published' && $it->currentDocument)Emitido el {{ $it->currentDocument->issued_at->format('d/m/Y') }}@elseif($it->status === 'registered' && $it->exam->preparation)Preparación: {{ $it->exam->preparation }}@else Entrega estimada: {{ $it->due_at?->format('d/m/Y') }} @endif</span></span>
                            @include('portal.partials.status', ['status' => $it->status])
                            @if($it->status === 'published' && $it->currentDocument)
                                <a href="{{ route('portal.results.file', [$it, 'ver']) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm"><x-icon name="eye" :size="14" /> Ver</a>
                                <a href="{{ route('portal.results.file', [$it, 'descargar']) }}" class="btn-primary btn-sm"><x-icon name="download" :size="14" /> PDF</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </article>
        @empty
            <div class="card px-6 py-16 text-center"><x-icon name="file-search" :size="28" class="mx-auto text-muted" /><p class="mt-3 font-medium">Sin exámenes registrados</p><p class="text-sm text-muted">Cuando el centro registre una orden a tu nombre, la verás aquí.</p></div>
        @endforelse
    </div>
    <div class="mt-6">{{ $orders->links() }}</div>
    <p class="mt-6 rounded-2xl bg-page p-4 text-xs text-muted">Los informes se publican después de la validación del profesional responsable del laboratorio. Ante cualquier duda sobre tus resultados, consulta con tu médico.</p>
</x-portal.shell>
