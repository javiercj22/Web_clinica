@php
    $sections = [
        'reason' => ['Motivo de consulta', 3, true],
        'relevant_history' => ['Antecedentes relevantes para esta atención', 3, false],
        'observations' => ['Observaciones y examen físico', 5, false],
        'diagnosis' => ['Diagnóstico (registrado por el profesional)', 3, false],
        'treatment' => ['Tratamiento', 4, false],
        'indications' => ['Indicaciones al paciente', 4, false],
    ];
@endphp
<div x-data="{ toast: null, t: null }" @toast.window="toast = $event.detail.message; clearTimeout(t); t = setTimeout(() => toast = null, 3200)">
    <div x-show="toast" x-cloak x-transition class="fixed bottom-6 right-6 z-[70] flex items-center gap-3 rounded-2xl bg-navy px-5 py-3.5 text-sm text-white shadow-2xl dark:bg-surface-2" role="status" aria-live="polite">
        <x-icon name="circle-check" :size="18" class="text-emerald-400" /><span x-text="toast"></span>
    </div>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        <form wire:submit="{{ $amending ? 'amend' : 'saveDraft' }}" class="space-y-6">
            @if($amending)
                <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-950 dark:border-amber-400/30 dark:bg-amber-400/10 dark:text-amber-100">
                    <p class="flex items-center gap-2 font-semibold"><x-icon name="file-pen-line" :size="16" /> Corrección de una atención cerrada</p>
                    <p class="mt-1">La versión actual se conservará íntegra en el historial de cambios. Indica el motivo de la corrección.</p>
                    <label for="amend-reason" class="field-label mt-3">Motivo de la corrección</label>
                    <textarea id="amend-reason" wire:model="amendReason" rows="2" maxlength="500" class="field" @error('amendReason') aria-invalid="true" aria-describedby="amend-err" @enderror></textarea>
                    @error('amendReason')<p id="amend-err" class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endif

            @if($needsJustification)
                <div class="rounded-2xl border border-rose-300 bg-rose-50 p-5 text-sm text-rose-950 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-100">
                    <p class="flex items-center gap-2 font-semibold"><x-icon name="shield-alert" :size="16" /> Acceso excepcional</p>
                    <p class="mt-1">No tienes una cita ni una atención previa con este paciente. Para abrir su atención (y acceder a su historial) indica el motivo. Quedará registrado y será revisado por la administración.</p>
                    <label for="justification" class="field-label mt-3">Justificación</label>
                    <textarea id="justification" wire:model="justification" rows="2" maxlength="500" class="field" placeholder="Ej.: paciente sin cita atendido por urgencia en consulta" @error('justification') aria-invalid="true" aria-describedby="just-err" @enderror></textarea>
                    @error('justification')<p id="just-err" class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endif

            <section class="card p-6" aria-labelledby="s-when">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 id="s-when" class="font-display font-semibold">Datos de la atención</h2>
                        <p class="text-xs text-muted">{{ $e?->code ?? 'Nueva' }} · {{ $e?->professional?->name ?? auth()->user()->professional?->name }} · {{ $e?->specialty?->name ?? auth()->user()->professional?->specialty?->name }}</p>
                    </div>
                    <div class="w-full sm:w-64">
                        <label for="f-attended" class="field-label">Fecha y hora</label>
                        @if($editable)<input id="f-attended" type="datetime-local" wire:model="form.attended_at" class="field">@error('form.attended_at')<p class="field-error">{{ $message }}</p>@enderror
                        @else<p class="font-medium">{{ \Carbon\Carbon::parse($form['attended_at'])->format('d/m/Y H:i') }}</p>@endif
                    </div>
                </div>
                @if($appointment)<p class="mt-3 inline-flex items-center gap-2 rounded-full bg-surface-2 px-3 py-1 text-xs"><x-icon name="calendar-check" :size="13" /> Cita {{ $appointment->reference }} · {{ $appointment->preferred_date->format('d/m/Y') }} {{ $appointment->preferred_time }}</p>@endif
            </section>

            <section class="card p-6" aria-labelledby="s-vitals">
                <h2 id="s-vitals" class="font-display font-semibold">Signos vitales</h2>
                <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach(\App\Models\MedicalEncounter::VITALS as $k => [$label, $unit, $min, $max])
                        <div>
                            <label for="v-{{ $k }}" class="field-label">{{ $label }} <span class="font-normal text-muted">({{ $unit }})</span></label>
                            @if($editable)
                                <input id="v-{{ $k }}" type="number" step="any" min="{{ $min }}" max="{{ $max }}" inputmode="decimal" wire:model="form.vitals.{{ $k }}" class="field !py-2" @error("form.vitals.$k") aria-invalid="true" @enderror>
                                @error("form.vitals.$k")<p class="field-error">{{ $message }}</p>@enderror
                            @else
                                <p class="font-medium">{{ ($form['vitals'][$k] ?? '') !== '' ? $form['vitals'][$k].' '.$unit : '—' }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
                @if($e?->bmi())<p class="mt-4 text-xs text-muted">IMC calculado: <strong class="text-ink">{{ $e->bmi() }}</strong> kg/m² (cálculo aritmético a partir de peso y talla).</p>@endif
            </section>

            <section class="card space-y-5 p-6" aria-labelledby="s-notes">
                <h2 id="s-notes" class="font-display font-semibold">Registro clínico</h2>
                @foreach($sections as $k => [$label, $rows, $required])
                    <div>
                        <label for="f-{{ $k }}" class="field-label">{{ $label }} @if($required)<span class="text-rose-600" aria-hidden="true">*</span>@endif</label>
                        @if($editable)
                            <textarea id="f-{{ $k }}" wire:model="form.{{ $k }}" rows="{{ $rows }}" class="field" maxlength="6000" @error("form.$k") aria-invalid="true" aria-describedby="err-{{ $k }}" @enderror></textarea>
                            @error("form.$k")<p id="err-{{ $k }}" class="field-error" role="alert">{{ $message }}</p>@enderror
                        @else
                            <p class="whitespace-pre-line rounded-xl bg-page px-4 py-3 text-sm">{{ $form[$k] ?: '—' }}</p>
                        @endif
                    </div>
                @endforeach
                <p class="text-xs text-muted">El sistema no sugiere diagnósticos ni tratamientos: todo el contenido clínico lo registra el profesional responsable.</p>
            </section>

            <section class="card p-6" aria-labelledby="s-follow">
                <h2 id="s-follow" class="font-display font-semibold">Seguimiento</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-[220px_minmax(0,1fr)]">
                    <div><label for="f-fu" class="field-label">Próximo control</label>
                        @if($editable)<input id="f-fu" type="date" wire:model="form.follow_up_date" class="field" min="{{ now()->toDateString() }}">@error('form.follow_up_date')<p class="field-error">{{ $message }}</p>@enderror
                        @else<p class="font-medium">{{ $form['follow_up_date'] ? \Carbon\Carbon::parse($form['follow_up_date'])->format('d/m/Y') : '—' }}</p>@endif</div>
                    <div><label for="f-fun" class="field-label">Notas de seguimiento</label>
                        @if($editable)<textarea id="f-fun" wire:model="form.follow_up_notes" rows="2" class="field" maxlength="2000"></textarea>
                        @else<p class="whitespace-pre-line text-sm">{{ $form['follow_up_notes'] ?: '—' }}</p>@endif</div>
                </div>
            </section>

            @if($e)@includeIf('livewire.admin.partials.encounter-lab', ['e' => $e])@endif
        </form>

        {{-- Lateral --}}
        <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
            <div class="card p-5">
                <p class="font-mono text-xs text-muted">{{ $patient->record_number }}</p>
                <p class="font-display font-semibold">{{ $patient->fullName() }}</p>
                <p class="text-xs text-muted">{{ $patient->age() }} años · {{ \App\Models\Patient::SEXES[$patient->sex] ?? '' }}</p>
                @if(filled($background['allergies'] ?? null))
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200"><p class="font-semibold">Alergias registradas</p><p class="mt-1 whitespace-pre-line">{{ $background['allergies'] }}</p></div>
                @endif
            </div>

            <div class="card p-5">
                <div class="flex items-center justify-between"><p class="text-sm font-semibold">Estado</p>
                    <span @class(['rounded-full px-2.5 py-1 text-[11px] font-semibold', 'bg-amber-100 text-amber-800 dark:bg-amber-400/15 dark:text-amber-300' => ! $e?->isClosed(), 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300' => $e?->isClosed()])>{{ $e?->isClosed() ? 'Cerrada · v'.$e->version : 'Borrador' }}</span></div>
                @if($e?->isClosed())<p class="mt-2 text-xs text-muted">Cerrada el {{ $e->closed_at->format('d/m/Y H:i') }}.</p>@endif
                <div class="mt-4 grid gap-2">
                    @if($amending)
                        <button type="button" wire:click="amend" class="btn-primary btn-sm" wire:loading.attr="disabled"><x-icon name="save" :size="15" /> Guardar corrección</button>
                        <button type="button" wire:click="cancelAmend" class="btn-ghost btn-sm">Descartar cambios</button>
                    @elseif($editable)
                        <button type="button" wire:click="saveDraft" class="btn-ghost btn-sm" wire:loading.attr="disabled"><x-icon name="save" :size="15" /> Guardar borrador</button>
                        <button type="button" wire:click="close" wire:confirm="Al cerrar la atención queda firmada: sólo podrá corregirse indicando un motivo. ¿Continuar?" class="btn-primary btn-sm" wire:loading.attr="disabled"><x-icon name="lock" :size="15" /> Cerrar atención</button>
                    @elseif($canAmend)
                        <button type="button" wire:click="startAmend" class="btn-ghost btn-sm"><x-icon name="file-pen-line" :size="15" /> Corregir</button>
                    @else
                        <p class="text-xs text-muted">Sólo lectura.</p>
                    @endif
                </div>
            </div>

            @if($e && $e->revisions->isNotEmpty())
                <div class="card p-5">
                    <p class="text-sm font-semibold">Historial de cambios</p>
                    <ol class="mt-3 space-y-3 text-xs">
                        @foreach($e->revisions as $r)
                            <li x-data="{ open: false }" class="rounded-xl bg-page p-3">
                                <p class="font-medium">Versión {{ $r->version }} → {{ $r->version + 1 }}</p>
                                <p class="text-muted">{{ $r->created_at->format('d/m/Y H:i') }} · {{ $r->user?->name }}</p>
                                <p class="mt-1">Motivo: {{ $r->reason }}</p>
                                <button type="button" @click="open = !open" class="mt-1 text-accent underline" :aria-expanded="open">Ver versión {{ $r->version }}</button>
                                <dl x-show="open" x-cloak class="mt-2 space-y-1 border-t border-line pt-2">
                                    @foreach(['reason' => 'Motivo', 'observations' => 'Observaciones', 'diagnosis' => 'Diagnóstico', 'treatment' => 'Tratamiento', 'indications' => 'Indicaciones'] as $k => $l)
                                        @if(filled($r->snapshot[$k] ?? null))<div><dt class="text-muted">{{ $l }}</dt><dd class="whitespace-pre-line">{{ $r->snapshot[$k] }}</dd></div>@endif
                                    @endforeach
                                </dl>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </aside>
    </div>
</div>
