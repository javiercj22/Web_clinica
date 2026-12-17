@php
    $I = \App\Models\LabOrderItem::class;
    $flow = ['registered', 'sample_received', 'processing', 'pending_validation', 'validated', 'published'];
    $registered = $o->items->where('status', 'registered');
@endphp
<div x-data="{ toast: null, t: null }" @toast.window="toast = $event.detail.message; clearTimeout(t); t = setTimeout(() => toast = null, 3200)">
    <div x-show="toast" x-cloak x-transition class="fixed bottom-6 right-6 z-[70] flex items-center gap-3 rounded-2xl bg-navy px-5 py-3.5 text-sm text-white shadow-2xl dark:bg-surface-2" role="status" aria-live="polite"><x-icon name="circle-check" :size="18" class="text-emerald-400" /><span x-text="toast"></span></div>

    {{-- Cabecera --}}
    <div class="card mb-6 grid gap-5 p-6 md:grid-cols-[minmax(0,1fr)_auto]">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ \App\Models\LabOrder::STATUSES[$o->status][1] }}">{{ \App\Models\LabOrder::STATUSES[$o->status][0] }}</span>
                @if($o->priority === 'urgent')<span class="rounded-full bg-rose-100 px-2.5 py-1 text-[11px] font-semibold text-rose-800 dark:bg-rose-500/15 dark:text-rose-300">Urgente</span>@endif
            </div>
            <p class="mt-3 font-display text-lg font-semibold">
                @if($can('pacientes', 'view'))<a href="{{ route('admin.patients.show', $o->patient) }}" class="hover:text-accent">{{ $o->patient->fullName() }}</a>@else{{ $o->patient->fullName() }}@endif
                <span class="font-mono text-xs font-normal text-muted">{{ $o->patient->record_number }}</span></p>
            <dl class="mt-2 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                <div><dt class="inline text-muted">Solicitada:</dt> <dd class="inline">{{ $o->requested_at->format('d/m/Y H:i') }}</dd></div>
                <div><dt class="inline text-muted">Entrega estimada:</dt> <dd class="inline">{{ $o->due_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
                <div><dt class="inline text-muted">Solicitante:</dt> <dd class="inline">{{ $o->professional?->name ?? 'Particular' }}</dd></div>
                <div><dt class="inline text-muted">Registró:</dt> <dd class="inline">{{ $o->creator?->name ?? '—' }}</dd></div>
            </dl>
            @if($canDocs && $o->notes)<p class="mt-3 rounded-xl bg-page px-4 py-2 text-sm"><span class="text-muted">Observaciones:</span> {{ $o->notes }}</p>@endif
        </div>
        <div class="flex flex-wrap items-start gap-2 md:justify-end">
            @foreach($o->items->groupBy('status') as $st => $list)<span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $I::STATUSES[$st][1] }}">{{ $list->count() }} · {{ $I::STATUSES[$st][0] }}</span>@endforeach
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        {{-- Exámenes --}}
        <div class="space-y-4">
            @foreach($o->items as $item)
                @php($step = array_search($item->status, $flow, true))
                @php($current = $item->documents->firstWhere('status', 'active'))
                <article class="card p-5" wire:key="item-{{ $item->id }}" aria-labelledby="it-{{ $item->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 id="it-{{ $item->id }}" class="font-semibold">{{ $item->exam->name }} <span class="font-mono text-xs font-normal text-muted">{{ $item->exam->code }}</span></h3>
                            <p class="text-xs text-muted">{{ $item->exam->sampleLabel() }}@if($item->sample) · Muestra {{ $item->sample->code }}@endif · Entrega {{ $item->due_at?->format('d/m H:i') }}</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $I::STATUSES[$item->status][1] }}"><x-icon :name="$I::STATUSES[$item->status][2]" :size="12" /> {{ $item->label() }}</span>
                    </div>

                    {{-- Progreso --}}
                    @if($item->status !== 'cancelled')
                        <ol class="mt-4 grid grid-cols-6 gap-1" aria-label="Progreso del examen">
                            @foreach($flow as $i => $st)
                                <li class="min-w-0"><span @class(['block h-1.5 rounded-full', 'bg-brand-500' => $step !== false && $i <= $step, 'bg-line' => $step === false || $i > $step])></span>
                                    <span @class(['mt-1 block truncate text-[10px]', 'font-semibold text-ink' => $i === $step, 'text-muted' => $i !== $step])>{{ $I::STATUSES[$st][0] }}</span></li>
                            @endforeach
                        </ol>
                    @else
                        <p class="mt-3 text-sm text-rose-700 dark:text-rose-300">Cancelado: {{ $item->cancel_reason }}</p>
                    @endif

                    {{-- Acciones según estado y permiso --}}
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if($item->status === 'sample_received' && $can('resultados', 'update'))
                            <button type="button" wire:click="startProcessing({{ $item->id }})" class="btn-primary btn-sm"><x-icon name="play" :size="14" /> Iniciar procesamiento</button>
                        @endif
                        @if(in_array($item->status, ['processing', 'pending_validation'], true) && $can('resultados', 'create'))
                            <button type="button" wire:click="openUpload({{ $item->id }})" class="btn-primary btn-sm"><x-icon name="upload" :size="14" /> {{ $current ? 'Reemplazar informe' : 'Cargar informe PDF' }}</button>
                        @endif
                        @if($item->status === 'pending_validation' && $can('resultados', 'validate'))
                            @if($distinct && $current?->uploaded_by === $me)
                                <span class="self-center text-xs text-muted">Lo cargaste tú: debe validarlo otra persona.</span>
                            @else
                                <button type="button" wire:click="validateItem({{ $item->id }}, {{ $current?->id ?? 0 }})" wire:confirm="¿Confirmas que revisaste el informe v{{ $current?->version }} y lo validas?" class="btn-navy btn-sm"><x-icon name="shield-check" :size="14" /> Validar</button>
                            @endif
                            <button type="button" wire:click="ask('rejectValidation', {{ $item->id }})" class="btn-ghost btn-sm">Devolver al laboratorio</button>
                        @endif
                        @if($item->status === 'validated' && $can('resultados', 'publish'))
                            <button type="button" wire:click="publish({{ $item->id }})" wire:confirm="Al publicar, el paciente podrá ver y descargar el informe en su portal. ¿Continuar?" class="btn-primary btn-sm"><x-icon name="send" :size="14" /> Publicar</button>
                        @endif
                        @if(in_array($item->status, ['validated', 'published'], true) && $can('resultados', 'create'))
                            <button type="button" wire:click="openUpload({{ $item->id }})" class="btn-ghost btn-sm"><x-icon name="file-pen-line" :size="14" /> Corregir (nueva versión)</button>
                        @endif
                        @if(in_array($item->status, ['validated', 'published'], true) && $can('resultados', 'publish'))
                            <button type="button" wire:click="ask('revoke', {{ $item->id }})" class="btn btn-sm border border-rose-200 text-rose-600 hover:bg-rose-50 dark:border-rose-500/30">Revocar</button>
                        @endif
                        @if(! in_array($item->status, ['published', 'cancelled'], true) && $can('ordenes', 'update'))
                            <button type="button" wire:click="ask('cancel', {{ $item->id }})" class="btn-ghost btn-sm text-rose-600">Cancelar examen</button>
                        @endif
                    </div>

                    {{-- Informes y versiones --}}
                    @if($canDocs && $item->documents->isNotEmpty())
                        <ul class="mt-4 divide-y divide-line rounded-2xl border border-line">
                            @foreach($item->documents as $d)
                                <li class="flex flex-wrap items-center gap-3 px-4 py-2.5 text-sm">
                                    <x-icon name="file-text" :size="16" @class(['text-accent' => $d->status === 'active', 'text-muted' => $d->status !== 'active']) />
                                    <span class="min-w-0 flex-1"><span class="font-medium">Versión {{ $d->version }}</span>
                                        <span @class(['ml-1 rounded-full px-2 py-0.5 text-[10px] font-semibold', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300' => $d->status === 'active', 'bg-surface-2 text-muted' => $d->status === 'superseded', 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300' => $d->status === 'revoked'])>{{ \App\Models\LabResultDocument::STATUSES[$d->status] }}</span>
                                        <span class="block text-xs text-muted">Emitido {{ $d->issued_at->format('d/m/Y') }} · {{ $d->uploader?->name }}@if($d->correction_reason) · Corrección: {{ $d->correction_reason }}@endif @if($d->revoke_reason) · {{ $d->revoke_reason }}@endif</span></span>
                                    <a href="{{ route('admin.documents.lab', [$d, 'ver']) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">Ver</a>
                                    @if($can('resultados', 'download'))<a href="{{ route('admin.documents.lab', [$d, 'descargar']) }}" class="btn-ghost btn-sm" aria-label="Descargar versión {{ $d->version }}"><x-icon name="download" :size="14" /></a>@endif
                                </li>
                            @endforeach
                        </ul>
                        @if($item->validator)<p class="mt-2 text-xs text-muted">Validado por {{ $item->validator->name }} el {{ $item->validated_at?->format('d/m/Y H:i') }}@if($item->published_at) · Publicado el {{ $item->published_at->format('d/m/Y H:i') }}@endif</p>@endif
                    @endif

                    <details class="mt-3 text-xs">
                        <summary class="cursor-pointer text-muted hover:text-ink">Historial de estados ({{ $item->history->count() }})</summary>
                        <ol class="mt-2 space-y-1.5 border-l border-line pl-4">
                            @foreach($item->history as $h)
                                <li><span class="font-medium">{{ $I::STATUSES[$h->to_status][0] ?? $h->to_status }}</span> · {{ $h->created_at->format('d/m/Y H:i') }} · {{ $h->user?->name ?? 'Sistema' }}@if($h->reason) · <span class="text-muted">{{ $h->reason }}</span>@endif</li>
                            @endforeach
                        </ol>
                    </details>
                </article>
            @endforeach
        </div>

        {{-- Muestras --}}
        <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
            @if($registered->isNotEmpty() && $can('muestras', 'create'))
                <form wire:submit="receiveSample" class="card space-y-3 p-5">
                    <h3 class="font-display font-semibold">Registrar recepción de muestra</h3>
                    <fieldset class="space-y-1"><legend class="field-label">Exámenes que usan esta muestra</legend>
                        @foreach($registered as $item)<label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="sampleItems" value="{{ $item->id }}" class="size-4 accent-brand-600"> {{ $item->exam->name }} <span class="text-xs text-muted">({{ $item->exam->sampleLabel() }})</span></label>@endforeach
                        @error('sampleItems')<p class="field-error">{{ $message }}</p>@enderror
                    </fieldset>
                    <div><label for="s-type" class="field-label">Tipo de muestra</label><select id="s-type" wire:model="sampleType" class="field"><option value="">Selecciona…</option>@foreach(\App\Models\LabExam::SAMPLE_TYPES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>@error('sampleType')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label for="s-notes" class="field-label">Observaciones <span class="font-normal text-muted">(opcional)</span></label><input id="s-notes" wire:model="sampleNotes" class="field" maxlength="500"></div>
                    <button class="btn-primary btn-sm w-full"><x-icon name="test-tube" :size="14" /> Registrar muestra</button>
                </form>
            @endif

            <section class="card p-5" aria-labelledby="h-samples">
                <h3 id="h-samples" class="font-display font-semibold">Muestras</h3>
                <ul class="mt-3 space-y-2">
                    @forelse($o->samples as $s)
                        <li class="rounded-xl border border-line p-3 text-sm">
                            <div class="flex items-center justify-between"><span class="font-mono text-xs font-semibold">{{ $s->code }}</span>
                                <span @class(['rounded-full px-2 py-0.5 text-[10px] font-semibold', 'bg-cyan-100 text-cyan-900 dark:bg-cyan-400/15 dark:text-cyan-300' => $s->status === 'received', 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300' => $s->status === 'rejected'])>{{ \App\Models\LabSample::STATUSES[$s->status] }}</span></div>
                            <p class="mt-1 text-xs text-muted">{{ \App\Models\LabExam::SAMPLE_TYPES[$s->sample_type] ?? $s->sample_type }} · {{ $s->received_at->format('d/m/Y H:i') }} · {{ $s->receiver?->name }}</p>
                            @if($s->rejection_reason)<p class="mt-1 text-xs text-rose-700 dark:text-rose-300">Motivo: {{ $s->rejection_reason }}</p>@endif
                            @if($s->status === 'received' && $can('muestras', 'update'))<button type="button" wire:click="ask('rejectSample', {{ $s->id }})" class="mt-2 text-xs text-rose-600 hover:underline">Rechazar muestra</button>@endif
                        </li>
                    @empty
                        <li class="text-sm text-muted">Aún no se recibe ninguna muestra.</li>
                    @endforelse
                </ul>
            </section>
        </aside>
    </div>

    {{-- Carga de informe --}}
    @if($uploadItem)
        @php($upItem = $o->items->firstWhere('id', $uploadItem))
        <div class="fixed inset-0 z-[60] grid place-items-center bg-navy-950/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="up-title" wire:click.self="$set('uploadItem', null)" x-data x-on:keydown.escape.window="$wire.set('uploadItem', null)">
            <form wire:submit="upload" class="w-full max-w-lg space-y-4 rounded-3xl bg-surface p-6 shadow-2xl" x-trap="true">
                <h2 id="up-title" class="text-lg font-semibold">Informe · {{ $upItem?->exam->name }}</h2>
                <p class="text-sm text-muted">Carga el informe PDF elaborado y firmado por el laboratorio. Quedará pendiente de validación y no será visible para el paciente hasta que se valide y publique.</p>
                <div><label for="up-file" class="field-label">Archivo PDF <span class="font-normal text-muted">(máx. 10 MB)</span></label><input id="up-file" type="file" wire:model="file" accept="application/pdf" class="field !py-2">
                    <div wire:loading wire:target="file" class="mt-1 text-xs text-muted">Cargando…</div>@error('file')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                <div><label for="up-date" class="field-label">Fecha de emisión</label><input id="up-date" type="date" wire:model="issuedAt" class="field" max="{{ now()->toDateString() }}">@error('issuedAt')<p class="field-error">{{ $message }}</p>@enderror</div>
                @if(in_array($upItem?->status, ['validated', 'published'], true))
                    <div><label for="up-reason" class="field-label">Motivo de la corrección</label><textarea id="up-reason" wire:model="correctionReason" rows="2" class="field" maxlength="500"></textarea>@error('correctionReason')<p class="field-error">{{ $message }}</p>@enderror
                        <p class="mt-1 text-xs text-muted">La versión actual queda sustituida (se conserva) y el resultado vuelve a validación.</p></div>
                @endif
                @error('status')<p class="field-error">{{ $message }}</p>@enderror
                <div class="flex justify-end gap-2"><button type="button" wire:click="$set('uploadItem', null)" class="btn-ghost btn-sm">Cancelar</button><button type="submit" class="btn-primary btn-sm" wire:loading.attr="disabled" wire:target="file,upload">Cargar informe</button></div>
            </form>
        </div>
    @endif

    {{-- Motivo obligatorio --}}
    @if($pending)
        @php($titles = ['cancel' => 'Cancelar examen', 'revoke' => 'Revocar resultado', 'rejectValidation' => 'Devolver al laboratorio', 'rejectSample' => 'Rechazar muestra'])
        <div class="fixed inset-0 z-[60] grid place-items-center bg-navy-950/60 p-4 backdrop-blur-sm" role="alertdialog" aria-modal="true" aria-labelledby="rs-title" wire:click.self="$set('pending', null)" x-data x-on:keydown.escape.window="$wire.set('pending', null)">
            <form wire:submit="confirmPending" class="w-full max-w-md space-y-4 rounded-3xl bg-surface p-6 shadow-2xl" x-trap="true">
                <h2 id="rs-title" class="text-lg font-semibold">{{ $titles[$pending[0]] }}</h2>
                <p class="text-sm text-muted">@if($pending[0] === 'revoke')El informe dejará de estar disponible para el paciente y el examen volverá a procesamiento. @elseif($pending[0] === 'rejectSample')Los exámenes de esta muestra volverán a «Registrado» hasta recibir una nueva. @else El cambio queda registrado con tu nombre, la fecha y el motivo. @endif</p>
                <div><label for="rs-reason" class="field-label">Motivo</label><textarea id="rs-reason" wire:model="reason" rows="3" maxlength="500" class="field" autofocus></textarea>@error('reason')<p class="field-error" role="alert">{{ $message }}</p>@enderror @error('status')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="flex justify-end gap-2"><button type="button" wire:click="$set('pending', null)" class="btn-ghost btn-sm">Volver</button><button type="submit" class="btn btn-sm bg-rose-600 text-white hover:bg-rose-700">Confirmar</button></div>
            </form>
        </div>
    @endif
</div>
