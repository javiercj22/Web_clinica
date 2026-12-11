@php($steps = \App\Livewire\AppointmentWizard::STEPS)
<div class="mx-auto mt-8 max-w-6xl">
    {{-- Aviso de demostración: siempre visible --}}
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-amber-300/60 bg-amber-50 px-5 py-4 text-sm text-amber-950 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-100" role="note">
        <x-icon name="flask-round" :size="18" class="mt-0.5" />
        <p><strong>Modo demostración.</strong> Este asistente muestra el flujo previsto: no registra citas reales, no guarda tus datos y los horarios son simulados.</p>
    </div>

    <div class="card grid overflow-hidden lg:grid-cols-[280px_1fr]">
        {{-- Progreso --}}
        <aside class="border-b border-line bg-surface-2/60 p-5 lg:border-b-0 lg:border-r lg:p-8">
            <div class="lg:hidden">
                <div class="flex items-center justify-between text-xs font-medium text-muted"><span>Paso {{ min($step, 6) }} de 6</span><span>{{ $steps[min($step, 6) - 1] }}</span></div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-line"><div class="h-full rounded-full bg-brand-500 transition-all duration-500" style="width: {{ $submitted ? 100 : ($step / 6) * 100 }}%"></div></div>
            </div>
            <ol class="hidden space-y-1 lg:block">
                @foreach($steps as $i => $label)
                    @php($n = $i + 1)
                    <li>
                        <button type="button" wire:click="goTo({{ $n }})" @disabled($n >= $step || $submitted)
                                class="group flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-sm transition enabled:hover:bg-surface">
                            <span @class([
                                'grid size-8 shrink-0 place-items-center rounded-full border text-xs font-semibold transition',
                                'border-brand-600 bg-brand-600 text-white dark:border-brand-500 dark:bg-brand-500 dark:text-navy-950' => $n < $step || $submitted,
                                'border-brand-500 text-accent ring-4 ring-brand-500/15' => $n === $step && ! $submitted,
                                'border-line text-muted' => $n > $step && ! $submitted,
                            ])>
                                @if($n < $step || $submitted)<x-icon name="check" :size="14" />@else{{ $n }}@endif
                            </span>
                            <span class="{{ $n === $step && ! $submitted ? 'font-semibold text-ink' : 'text-muted' }}">{{ $label }}</span>
                        </button>
                    </li>
                @endforeach
            </ol>

            @if($specialty && ! $submitted)
                <div class="mt-8 hidden space-y-3 border-t border-line pt-6 text-sm lg:block">
                    <p class="text-xs font-semibold uppercase tracking-wider text-muted">Tu selección</p>
                    <p class="flex items-center gap-2"><x-icon :name="$specialty->icon" :size="16" class="text-accent" /> {{ $specialty->name }}</p>
                    @if($professionalId !== null)<p class="flex items-center gap-2"><x-icon name="user-round" :size="16" class="text-accent" /> {{ $professional?->name ?? 'Sin preferencia' }}</p>@endif
                    @if($date)<p class="flex items-center gap-2"><x-icon name="calendar-days" :size="16" class="text-accent" /> {{ \Carbon\Carbon::parse($date)->isoFormat('ddd D [de] MMMM') }}</p>@endif
                    @if($time)<p class="flex items-center gap-2"><x-icon name="clock" :size="16" class="text-accent" /> {{ $time }}</p>@endif
                </div>
            @endif
        </aside>

        {{-- Contenido del paso --}}
        <div class="relative min-h-[520px] p-5 sm:p-8 lg:p-10">
            <div wire:loading.flex class="absolute inset-0 z-10 items-center justify-center bg-surface/60 backdrop-blur-[2px]">
                <span class="size-8 animate-spin rounded-full border-[3px] border-brand-200 border-t-brand-600"></span>
            </div>

            @if($submitted)
                <div class="mx-auto flex max-w-md flex-col items-center py-10 text-center" x-data x-init="$el.classList.add('is-visible')">
                    <span class="relative grid size-20 place-items-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300">
                        <span class="absolute inset-0 animate-ping rounded-full bg-emerald-400/30"></span><x-icon name="check" :size="36" class="relative" />
                    </span>
                    <h2 class="mt-6 text-2xl font-semibold">Solicitud de demostración enviada</h2>
                    <p class="mt-3 text-muted">En la versión final, tu solicitud quedará <strong class="text-ink">pendiente</strong> hasta que el personal del centro verifique la disponibilidad y te contacte para confirmarla.</p>
                    <div class="mt-6 w-full rounded-2xl border border-dashed border-line bg-page p-4 text-sm">
                        <p class="text-muted">Referencia de ejemplo</p><p class="font-mono text-lg font-semibold tracking-wider">{{ $reference }}</p>
                        <p class="mt-2 text-xs text-muted">No se ha creado ninguna cita y no se guardó ningún dato.</p>
                    </div>
                    <div class="mt-8 flex flex-wrap justify-center gap-3">
                        <button type="button" wire:click="restart" class="btn-ghost"><x-icon name="rotate-ccw" :size="16" /> Probar de nuevo</button>
                        <a href="{{ route('home') }}" class="btn-primary">Volver al inicio</a>
                    </div>
                </div>

            @elseif($step === 1)
                <h2 class="text-2xl font-semibold">¿Qué especialidad necesitas?</h2>
                <p class="mt-1 text-sm text-muted">Selecciona el servicio para tu consulta.</p>
                <div x-data="{ q: '' }">
                    <label class="mt-6 flex items-center gap-2 rounded-2xl border border-line bg-surface px-4 py-3"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar</span><input x-model="q" type="search" placeholder="Buscar especialidad" class="w-full bg-transparent text-sm focus:outline-none"></label>
                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                        @foreach($this->specialties as $s)
                            <button type="button" wire:click="selectSpecialty({{ $s->id }})" wire:key="s{{ $s->id }}"
                                    x-show="'{{ Str::lower(Str::ascii($s->name)) }}'.includes(q.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,''))"
                                    @class(['group flex items-center gap-4 rounded-2xl border p-4 text-left transition hover:border-brand-500 hover:bg-surface-2', 'border-brand-500 bg-surface-2' => $specialtyId === $s->id, 'border-line' => $specialtyId !== $s->id])>
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-surface-2 text-accent transition group-hover:bg-brand-600 group-hover:text-white"><x-icon :name="$s->icon" :size="20" /></span>
                                <span class="min-w-0"><span class="block font-display text-[15px] font-semibold">{{ $s->name }}</span><span class="block truncate text-xs text-muted">{{ $s->summary }}</span></span>
                            </button>
                        @endforeach
                    </div>
                </div>

            @elseif($step === 2)
                <h2 class="text-2xl font-semibold">Elige a tu profesional</h2>
                <p class="mt-1 text-sm text-muted">Puedes escoger un profesional o dejar que el centro te asigne uno.</p>
                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                    @foreach($this->professionals as $p)
                        <button type="button" wire:click="selectProfessional({{ $p->id }})" wire:key="p{{ $p->id }}" class="flex items-center gap-4 rounded-2xl border border-line p-4 text-left transition hover:border-brand-500 hover:bg-surface-2">
                            <img src="{{ asset($p->photo) }}" alt="" class="size-16 rounded-2xl object-cover">
                            <span><span class="block font-display font-semibold">{{ $p->name }}</span><span class="block text-xs text-muted">{{ $p->title }}</span>@if($p->is_demo)<x-demo-tag label="Demo" class="mt-1.5" />@endif</span>
                        </button>
                    @endforeach
                    <button type="button" wire:click="selectProfessional(0)" class="flex items-center gap-4 rounded-2xl border border-dashed border-line p-4 text-left transition hover:border-brand-500 hover:bg-surface-2">
                        <span class="grid size-16 place-items-center rounded-2xl bg-surface-2 text-accent"><x-icon name="shuffle" :size="22" /></span>
                        <span><span class="block font-display font-semibold">Sin preferencia</span><span class="block text-xs text-muted">El centro asignará el profesional disponible</span></span>
                    </button>
                </div>

            @elseif($step === 3)
                <h2 class="text-2xl font-semibold">¿Qué día prefieres?</h2>
                <p class="mt-1 text-sm text-muted">Fechas de las próximas semanas (domingos no disponibles en esta demostración).</p>
                <div class="mt-6 grid grid-cols-3 gap-2.5 sm:grid-cols-5 lg:grid-cols-7">
                    @foreach($this->days as $d)
                        @php($v = $d->toDateString())
                        <button type="button" wire:click="selectDate('{{ $v }}')" wire:key="d{{ $v }}"
                                @class(['flex flex-col items-center rounded-2xl border px-2 py-3 transition hover:border-brand-500', 'border-brand-600 bg-brand-600 text-white dark:bg-brand-500 dark:text-navy-950' => $date === $v, 'border-line' => $date !== $v])>
                            <span class="text-[11px] font-medium uppercase {{ $date === $v ? 'opacity-80' : 'text-muted' }}">{{ $d->isoFormat('ddd') }}</span>
                            <span class="font-display text-2xl font-semibold leading-tight">{{ $d->day }}</span>
                            <span class="text-[11px] {{ $date === $v ? 'opacity-80' : 'text-muted' }}">{{ $d->isoFormat('MMM') }}</span>
                        </button>
                    @endforeach
                </div>

            @elseif($step === 4)
                <h2 class="text-2xl font-semibold">Selecciona un horario</h2>
                <p class="mt-1 text-sm text-muted">{{ \Carbon\Carbon::parse($date)->isoFormat('dddd D [de] MMMM') }} · horarios simulados</p>
                @foreach(['Mañana' => fn ($t) => $t < '12:00', 'Tarde' => fn ($t) => $t >= '12:00'] as $label => $filter)
                    <h3 class="mt-6 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-muted"><x-icon :name="$label === 'Mañana' ? 'sunrise' : 'sunset'" :size="15" /> {{ $label }}</h3>
                    <div class="mt-3 grid grid-cols-3 gap-2.5 sm:grid-cols-4 lg:grid-cols-6">
                        @foreach(array_filter($this->slots, $filter, ARRAY_FILTER_USE_KEY) as $t => $free)
                            <button type="button" wire:click="selectTime('{{ $t }}')" @disabled(! $free) wire:key="t{{ $t }}"
                                    @class(['rounded-xl border py-2.5 text-sm font-medium transition', 'border-line hover:border-brand-500 hover:text-accent' => $free && $time !== $t, 'border-brand-600 bg-brand-600 text-white' => $time === $t, 'cursor-not-allowed border-transparent bg-page text-muted/50 line-through' => ! $free])>{{ $t }}</button>
                        @endforeach
                    </div>
                @endforeach

            @elseif($step === 5)
                <h2 class="text-2xl font-semibold">Tus datos de contacto</h2>
                <p class="mt-1 text-sm text-muted">Sólo lo necesario para contactarte. No incluyas información médica.</p>
                <form wire:submit="review" class="mt-6 grid gap-5 sm:grid-cols-2" novalidate>
                    <div class="sm:col-span-2"><label for="w-name" class="field-label">Nombre completo</label><input id="w-name" wire:model.blur="name" class="field" autocomplete="off" placeholder="Ej.: Nombre de prueba">@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label for="w-phone" class="field-label">Teléfono / WhatsApp</label><input id="w-phone" wire:model.blur="phone" type="tel" inputmode="tel" class="field" autocomplete="off" placeholder="09XXXXXXXX">@error('phone')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label for="w-email" class="field-label">Correo <span class="font-normal text-muted">(opcional)</span></label><input id="w-email" wire:model.blur="email" type="email" class="field" autocomplete="off" placeholder="correo@ejemplo.com">@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-2"><label for="w-notes" class="field-label">Comentario <span class="font-normal text-muted">(opcional)</span></label><textarea id="w-notes" wire:model.blur="notes" rows="3" maxlength="300" class="field resize-none" placeholder="Ej.: prefiero que me llamen por la tarde"></textarea>@error('notes')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <label class="flex items-start gap-3 text-sm text-muted sm:col-span-2"><input type="checkbox" wire:model="consent" class="mt-0.5 size-4 rounded accent-brand-600"> <span>Acepto el <a href="{{ route('privacy') }}" target="_blank" class="font-medium text-accent underline">aviso de privacidad</a> y el uso de mis datos para gestionar la solicitud.</span></label>
                    @error('consent')<p class="field-error -mt-3 sm:col-span-2">{{ $message }}</p>@enderror
                    <div class="flex justify-between gap-3 sm:col-span-2"><button type="button" wire:click="back" class="btn-ghost"><x-icon name="arrow-left" :size="16" /> Atrás</button><button type="submit" class="btn-primary">Revisar solicitud <x-icon name="arrow-right" :size="16" /></button></div>
                </form>

            @elseif($step === 6)
                <h2 class="text-2xl font-semibold">Revisa tu solicitud</h2>
                <p class="mt-1 text-sm text-muted">Confirma que la información es correcta.</p>
                <dl class="mt-6 divide-y divide-line rounded-2xl border border-line">
                    @foreach([
                        ['Especialidad', $specialty?->name, 1],
                        ['Profesional', $professional?->name ?? 'Sin preferencia', 2],
                        ['Fecha', \Carbon\Carbon::parse($date)->isoFormat('dddd D [de] MMMM [de] YYYY'), 3],
                        ['Horario', $time, 4],
                        ['Contacto', $name.' · '.$phone.($email ? ' · '.$email : ''), 5],
                    ] as [$label, $value, $target])
                        <div class="flex items-center justify-between gap-4 px-5 py-4">
                            <dt class="text-sm text-muted">{{ $label }}</dt>
                            <dd class="flex items-center gap-3 text-right text-sm font-medium">{{ $value }} <button type="button" wire:click="goTo({{ $target }})" class="text-accent" aria-label="Editar {{ $label }}"><x-icon name="pencil" :size="15" /></button></dd>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-4 flex items-start gap-2 rounded-2xl bg-surface-2 p-4 text-xs text-muted"><x-icon name="info" :size="15" class="mt-px text-accent" /> Una solicitud no equivale a una cita confirmada. El centro verificará la disponibilidad y te contactará.</p>
                <div class="mt-8 flex justify-between gap-3"><button type="button" wire:click="back" class="btn-ghost"><x-icon name="arrow-left" :size="16" /> Atrás</button><button type="button" wire:click="submit" class="btn-primary"><x-icon name="send" :size="16" /> Enviar solicitud (demo)</button></div>
            @endif

            @if(! $submitted && in_array($step, [2, 3, 4]))
                <div class="mt-8 border-t border-line pt-6"><button type="button" wire:click="back" class="btn-ghost"><x-icon name="arrow-left" :size="16" /> Atrás</button></div>
            @endif
        </div>
    </div>
</div>
