{{-- Historial clínico: sólo se incluye si ClinicalAccess::canViewClinical() lo permite (comprobado en el componente). --}}
<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
    <div class="space-y-6">
        <section class="card p-6" aria-labelledby="h-timeline">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 id="h-timeline" class="font-display font-semibold">Atenciones</h3>
                @if($canStart)<a href="{{ route('admin.encounters.create', $p) }}" class="btn-primary btn-sm"><x-icon name="stethoscope" :size="15" /> Nueva atención</a>@endif
            </div>
            <ol class="relative mt-6 space-y-6 border-l border-line pl-6">
                @forelse($encounters as $e)
                    <li class="relative">
                        <span @class(['absolute -left-[31px] top-1 grid size-4 place-items-center rounded-full ring-4 ring-surface', 'bg-brand-500' => $e->isClosed(), 'bg-amber-400' => ! $e->isClosed()])></span>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <p class="font-medium">{{ $e->attended_at->timezone('America/Guayaquil')->isoFormat('D MMM YYYY · HH:mm') }}</p>
                            <a href="{{ route('admin.encounters.show', $e) }}" class="text-xs font-medium text-accent hover:underline">{{ $e->code }} · abrir</a>
                        </div>
                        <p class="text-xs text-muted">{{ $e->professional?->name }} · {{ $e->specialty?->name }} · {{ $e->isClosed() ? 'Cerrada' : 'Borrador' }}@if($e->version > 1) · corregida (v{{ $e->version }})@endif</p>
                        <div class="mt-2 space-y-1 rounded-xl bg-page p-3 text-sm">
                            <p><span class="text-muted">Motivo:</span> {{ \Illuminate\Support\Str::limit($e->reason, 220) }}</p>
                            @if($e->diagnosis)<p><span class="text-muted">Diagnóstico:</span> {{ \Illuminate\Support\Str::limit($e->diagnosis, 220) }}</p>@endif
                            @if($e->treatment)<p><span class="text-muted">Tratamiento:</span> {{ \Illuminate\Support\Str::limit($e->treatment, 220) }}</p>@endif
                            @if($e->follow_up_date)<p class="text-xs"><x-icon name="calendar-clock" :size="12" class="inline" /> Control previsto: {{ $e->follow_up_date->format('d/m/Y') }}</p>@endif
                        </div>
                    </li>
                @empty
                    <li class="text-sm text-muted">Sin atenciones registradas.</li>
                @endforelse
            </ol>
        </section>

        @includeIf('livewire.admin.partials.patient-lab-results')

        <section class="card p-6" aria-labelledby="h-docs">
            <h3 id="h-docs" class="font-display font-semibold">Documentos clínicos</h3>
            <p class="text-xs text-muted">Se guardan en almacenamiento privado; cada visualización y descarga queda registrada.</p>
            <ul class="mt-4 divide-y divide-line">
                @forelse($documents as $d)
                    <li class="flex flex-wrap items-center gap-3 py-3 text-sm">
                        <x-icon :name="$d->mime === 'application/pdf' ? 'file-text' : 'file-image'" :size="18" class="text-accent" />
                        <span class="min-w-0 flex-1"><span class="block font-medium">{{ $d->title }}</span><span class="text-xs text-muted">{{ \App\Models\PatientDocument::CATEGORIES[$d->category] ?? $d->category }} · {{ $d->created_at->format('d/m/Y') }} · {{ number_format($d->size / 1024, 0) }} KB · {{ $d->uploader?->name }}</span></span>
                        @if($canWrite)
                            <button type="button" wire:click="toggleDocumentVisibility({{ $d->id }})" class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $d->visible_to_patient ? 'bg-sky-100 text-sky-800 dark:bg-sky-400/15 dark:text-sky-300' : 'bg-surface-2 text-muted' }}" title="Cambiar visibilidad en el portal">{{ $d->visible_to_patient ? 'Visible en portal' : 'Sólo personal' }}</button>
                        @endif
                        <a href="{{ route('admin.documents.patient', [$d, 'ver']) }}" target="_blank" rel="noopener" class="btn-ghost btn-sm">Ver</a>
                        <a href="{{ route('admin.documents.patient', [$d, 'descargar']) }}" class="btn-ghost btn-sm" aria-label="Descargar {{ $d->title }}"><x-icon name="download" :size="14" /></a>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-muted">Sin documentos.</li>
                @endforelse
            </ul>
            @if($canWrite)
                <form wire:submit="uploadDocument" class="mt-4 grid gap-3 rounded-2xl border border-dashed border-line p-4 sm:grid-cols-2">
                    <div class="sm:col-span-2"><label for="doc-file" class="field-label">Archivo <span class="font-normal text-muted">(PDF, JPG o PNG, máx. 10 MB)</span></label>
                        <input id="doc-file" type="file" wire:model="upload" accept="application/pdf,image/jpeg,image/png" class="field !py-2">
                        <div wire:loading wire:target="upload" class="mt-1 text-xs text-muted">Cargando archivo…</div>
                        @error('upload')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                    <div><label for="doc-title" class="field-label">Título</label><input id="doc-title" wire:model="doc.title" class="field" maxlength="160">@error('doc.title')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label for="doc-cat" class="field-label">Tipo</label><select id="doc-cat" wire:model="doc.category" class="field">@foreach(\App\Models\PatientDocument::CATEGORIES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" wire:model="doc.visible_to_patient" class="size-4 accent-brand-600"> Habilitar para el paciente en su portal</label>
                    <div class="sm:col-span-2"><button type="submit" class="btn-primary btn-sm" wire:loading.attr="disabled" wire:target="upload,uploadDocument"><x-icon name="upload" :size="15" /> Guardar documento</button></div>
                </form>
            @endif
        </section>
    </div>

    <aside class="space-y-6">
        <section class="card p-6" aria-labelledby="h-bg">
            <div class="flex items-center justify-between"><h3 id="h-bg" class="font-display font-semibold">Antecedentes</h3>
                @if($canWrite && ! $editingBackground)<button type="button" wire:click="editBackground" class="text-xs font-medium text-accent">Editar</button>@endif</div>
            @if($editingBackground)
                <form wire:submit="saveBackground" class="mt-4 space-y-3">
                    @foreach(\App\Models\Patient::BACKGROUND as $k => $l)
                        <div><label for="bg-{{ $k }}" class="field-label">{{ $l }}</label><textarea id="bg-{{ $k }}" wire:model="background.{{ $k }}" rows="2" maxlength="2000" class="field"></textarea></div>
                    @endforeach
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('editingBackground', false)" class="btn-ghost btn-sm">Cancelar</button><button class="btn-primary btn-sm">Guardar</button></div>
                </form>
            @else
                <dl class="mt-4 space-y-3 text-sm">
                    @foreach(\App\Models\Patient::BACKGROUND as $k => $l)
                        <div @class(['rounded-xl p-3', 'border border-rose-200 bg-rose-50 dark:border-rose-500/30 dark:bg-rose-500/10' => $k === 'allergies' && filled(($p->medical_background ?? [])[$k] ?? null), 'bg-page' => ! ($k === 'allergies' && filled(($p->medical_background ?? [])[$k] ?? null))])>
                            <dt class="text-xs text-muted">{{ $l }}</dt><dd class="mt-0.5 whitespace-pre-line">{{ ($p->medical_background ?? [])[$k] ?? 'Sin registrar' }}</dd></div>
                    @endforeach
                </dl>
            @endif
        </section>
    </aside>
</div>
