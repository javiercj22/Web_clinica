<x-admin.shell note="El horario semanal y los bloqueos definen los días y horas que el sitio ofrece para solicitar cita. Sin horario propio, el profesional usa el horario del centro.">
    <div class="grid gap-6 xl:grid-cols-[280px_minmax(0,1fr)]">
        {{-- Profesionales --}}
        <nav class="card self-start p-3" aria-label="Profesionales">
            <p class="px-3 pb-2 pt-1 text-xs font-semibold uppercase tracking-wider text-muted">Profesionales</p>
            <ul class="space-y-1">
                @forelse($professionals as $p)
                    <li><button type="button" wire:click="selectProfessional({{ $p->id }})" @if($p->id === $professionalId) aria-current="true" @endif
                                @class(['flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition', 'bg-brand-50 dark:bg-brand-400/10' => $p->id === $professionalId, 'hover:bg-surface-2' => $p->id !== $professionalId])>
                        <img src="{{ asset($p->photo) }}" alt="" class="size-9 rounded-full object-cover">
                        <span class="min-w-0 flex-1"><span class="block truncate text-sm font-medium">{{ $p->name }}</span><span class="block truncate text-xs text-muted">{{ $p->specialty?->name ?? 'Sin especialidad' }}</span></span>
                        @if($p->schedules_count)<span class="size-2 rounded-full bg-emerald-500" title="Horario propio"></span>@else<span class="size-2 rounded-full bg-line" title="Usa horario del centro"></span>@endif
                    </button></li>
                @empty
                    <li class="px-3 py-6 text-sm text-muted">Registra profesionales primero.</li>
                @endforelse
            </ul>
        </nav>

        @if($pro)
            <div class="min-w-0 space-y-6">
                {{-- Semana --}}
                <form wire:submit="save" class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line p-5">
                        <div><h2 class="font-display text-lg font-semibold">{{ $pro->name }}</h2>
                            <p class="text-xs text-muted">{{ $pro->specialty?->name }} · @if($usesDefault)<span class="font-medium text-amber-700 dark:text-amber-300">usando el horario del centro</span>@else<span class="font-medium text-emerald-700 dark:text-emerald-300">horario propio</span>@endif @unless($pro->is_active)· <span class="text-rose-600">no publicado</span>@endunless</p></div>
                        <div class="flex gap-2">
                            @unless($usesDefault)<button type="button" wire:click="useDefault" wire:confirm="¿Volver al horario del centro? Se borrará el horario propio." class="btn-ghost btn-sm">Usar horario del centro</button>@endunless
                            <button type="submit" class="btn-primary btn-sm" wire:loading.attr="disabled" wire:target="save"><x-icon name="save" :size="15" /> Guardar horario</button>
                        </div>
                    </div>
                    <ul class="divide-y divide-line">
                        @foreach($weekdays as $wd => $label)
                            <li class="grid gap-3 p-4 sm:grid-cols-[120px_minmax(0,1fr)] sm:items-start" wire:key="wd-{{ $wd }}">
                                <div class="flex items-center justify-between sm:block"><p class="pt-2 text-sm font-semibold">{{ $label }}</p>
                                    @if(! empty($week[$wd]) && $wd <= 5)<button type="button" wire:click="copyToWeekdays({{ $wd }})" class="text-[11px] font-medium text-accent hover:underline">Copiar a lun–vie</button>@endif</div>
                                <div class="space-y-2">
                                    @forelse($week[$wd] ?? [] as $i => $r)
                                        <div class="flex flex-wrap items-center gap-2" wire:key="r-{{ $wd }}-{{ $i }}">
                                            <label class="sr-only" for="s{{ $wd }}-{{ $i }}">Inicio {{ $label }}</label><input id="s{{ $wd }}-{{ $i }}" type="time" step="300" wire:model="week.{{ $wd }}.{{ $i }}.start" class="field !w-32 !py-2">
                                            <span class="text-muted">a</span>
                                            <label class="sr-only" for="e{{ $wd }}-{{ $i }}">Fin {{ $label }}</label><input id="e{{ $wd }}-{{ $i }}" type="time" step="300" wire:model="week.{{ $wd }}.{{ $i }}.end" class="field !w-32 !py-2">
                                            <label class="sr-only" for="m{{ $wd }}-{{ $i }}">Minutos por cita</label>
                                            <select id="m{{ $wd }}-{{ $i }}" wire:model="week.{{ $wd }}.{{ $i }}.step" class="field !w-28 !py-2">@foreach([10, 15, 20, 30, 40, 45, 60] as $m)<option value="{{ $m }}">{{ $m }} min</option>@endforeach</select>
                                            <button type="button" wire:click="removeRange({{ $wd }}, {{ $i }})" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10" aria-label="Quitar rango de {{ $label }}"><x-icon name="x" :size="15" /></button>
                                        </div>
                                    @empty
                                        <p class="pt-2 text-sm text-muted">Sin atención</p>
                                    @endforelse
                                    <button type="button" wire:click="addRange({{ $wd }})" class="inline-flex items-center gap-1 text-xs font-medium text-accent hover:underline"><x-icon name="plus" :size="13" /> Agregar rango</button>
                                    @error("week.$wd")<p class="field-error">{{ $message }}</p>@enderror
                                    @foreach(['start', 'end', 'step'] as $k)@foreach($week[$wd] ?? [] as $i => $r)@error("week.$wd.$i.$k")<p class="field-error">{{ $message }}</p>@enderror @endforeach @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </form>

                <div class="grid gap-6 lg:grid-cols-2">
                    {{-- Vista previa --}}
                    <div class="card p-5">
                        <h2 class="font-display font-semibold">Próximos 7 días</h2><p class="text-xs text-muted">Horarios que verá el paciente (incluye bloqueos, antes de descontar citas)</p>
                        <ul class="mt-4 space-y-2">
                            @foreach($preview as $d)
                                <li class="flex items-center justify-between rounded-xl bg-page px-3 py-2 text-sm"><span class="capitalize">{{ $d['day']->isoFormat('ddd D MMM') }}</span>
                                    @if($d['slots'])<span class="font-medium">{{ $d['slots'] }} horarios</span>@else<span class="text-muted">Sin atención</span>@endif</li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Bloqueos --}}
                    <div class="card p-5">
                        <h2 class="font-display font-semibold">Bloqueos y feriados</h2><p class="text-xs text-muted">Días sin atención de este profesional o de todo el centro</p>
                        <ul class="mt-4 space-y-2">
                            @forelse($blocks as $b)
                                <li class="flex items-center gap-3 rounded-xl bg-page px-3 py-2 text-sm" wire:key="blk-{{ $b->id }}">
                                    <x-icon :name="$b->professional_id ? 'user-x' : 'building'" :size="16" class="text-muted" />
                                    <span class="min-w-0 flex-1"><span class="block font-medium">{{ $b->starts_on->isoFormat('D MMM') }}@unless($b->starts_on->eq($b->ends_on)) – {{ $b->ends_on->isoFormat('D MMM') }}@endunless</span><span class="block truncate text-xs text-muted">{{ $b->professional_id ? 'Profesional' : 'Todo el centro' }}@if($b->reason) · {{ $b->reason }}@endif</span></span>
                                    <button type="button" wire:click="removeBlock({{ $b->id }})" wire:confirm="¿Eliminar este bloqueo?" class="grid size-8 place-items-center rounded-lg text-muted hover:text-rose-600" aria-label="Eliminar bloqueo"><x-icon name="trash-2" :size="15" /></button>
                                </li>
                            @empty
                                <li class="text-sm text-muted">No hay bloqueos próximos.</li>
                            @endforelse
                        </ul>
                        <form wire:submit="addBlock" class="mt-4 space-y-3 border-t border-line pt-4">
                            <div class="flex gap-4 text-sm" role="radiogroup" aria-label="Alcance">
                                <label class="flex items-center gap-2"><input type="radio" wire:model="block.scope" value="professional" class="accent-brand-600"> Este profesional</label>
                                <label class="flex items-center gap-2"><input type="radio" wire:model="block.scope" value="center" class="accent-brand-600"> Todo el centro</label>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div><label for="b-from" class="field-label">Desde</label><input id="b-from" type="date" wire:model="block.starts_on" class="field">@error('block.starts_on')<p class="field-error">{{ $message }}</p>@enderror</div>
                                <div><label for="b-to" class="field-label">Hasta</label><input id="b-to" type="date" wire:model="block.ends_on" class="field">@error('block.ends_on')<p class="field-error">{{ $message }}</p>@enderror</div>
                            </div>
                            <div><label for="b-reason" class="field-label">Motivo <span class="font-normal text-muted">(opcional)</span></label><input id="b-reason" wire:model="block.reason" maxlength="120" class="field" placeholder="Ej.: Vacaciones, feriado nacional"></div>
                            <button type="submit" class="btn-ghost btn-sm w-full"><x-icon name="calendar-x" :size="15" /> Agregar bloqueo</button>
                        </form>
                    </div>
                </div>
            </div>
        @else
            <div class="card grid place-items-center py-20 text-sm text-muted">Selecciona un profesional.</div>
        @endif
    </div>
</x-admin.shell>
