<x-admin.shell note="Registro central de pacientes. Usa sólo datos ficticios hasta que el centro apruebe el uso de información real. Los datos clínicos se consultan desde el historial, con acceso restringido.">
    <div class="card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line p-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-col gap-3 sm:flex-row">
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2 sm:w-80"><x-icon name="search" :size="16" class="text-muted" /><span class="sr-only">Buscar paciente</span>
                    <input wire:model.live.debounce.300ms="search" type="search" placeholder="Nombre, documento o N.º de historia…" class="w-full bg-transparent text-sm focus:outline-none" maxlength="80"></label>
                <label class="flex items-center gap-2 rounded-xl border border-line bg-page px-3 py-2"><x-icon name="filter" :size="16" class="text-muted" /><span class="sr-only">Estado</span>
                    <select wire:model.live="filter" class="bg-transparent text-sm focus:outline-none"><option value="">Todos</option>@foreach(\App\Models\Patient::STATUSES as $k => $l)<option value="{{ $k }}">{{ $l }}s</option>@endforeach</select></label>
            </div>
            @if($can('create'))<button type="button" wire:click="create" class="btn-primary btn-sm"><x-icon name="user-plus" :size="15" /> Nuevo paciente</button>@endif
        </div>
        <x-admin.table :head="['Paciente', 'Documento', 'Edad', 'Contacto', 'Citas', 'Estado', '']" min="860px">
            @forelse($items as $p)
                <tr wire:key="pat-{{ $p->id }}" class="transition hover:bg-page/60">
                    <td class="px-5 py-3">
                        <a href="{{ route('admin.patients.show', $p) }}" class="group flex items-center gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-50 text-sm font-semibold text-accent dark:bg-brand-400/10" aria-hidden="true">{{ mb_strtoupper(mb_substr($p->first_name, 0, 1).mb_substr($p->last_name, 0, 1)) }}</span>
                            <span class="min-w-0"><span class="block font-medium group-hover:text-accent">{{ $p->last_name }}, {{ $p->first_name }}</span><span class="block font-mono text-xs text-muted">{{ $p->record_number }}</span></span>
                        </a>
                    </td>
                    <td class="px-5 py-3 text-muted"><span class="text-xs">{{ \App\Models\Patient::ID_TYPES[$p->id_type] ?? $p->id_type }}</span><br><span class="font-mono">{{ $p->maskedId() }}</span>
                        @if($p->identity_verified_at)<x-icon name="badge-check" :size="14" class="ml-1 inline text-emerald-600" /><span class="sr-only">Identidad verificada</span>@endif</td>
                    <td class="px-5 py-3 text-muted">{{ $p->age() }} años</td>
                    <td class="px-5 py-3 text-xs text-muted">{{ $p->phone ?? '—' }}<br>{{ $p->email ?? '' }}</td>
                    <td class="px-5 py-3 text-muted">{{ $p->appointments_count }}</td>
                    <td class="px-5 py-3"><span @class(['rounded-full px-2.5 py-1 text-[11px] font-semibold', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300' => $p->status === 'active', 'bg-surface-2 text-muted' => $p->status !== 'active'])>{{ \App\Models\Patient::STATUSES[$p->status] }}</span></td>
                    <td class="px-5 py-3 text-right">
                        <div class="inline-flex gap-1">
                            <a href="{{ route('admin.patients.show', $p) }}" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-accent" aria-label="Abrir ficha de {{ $p->record_number }}"><x-icon name="folder-open" :size="15" /></a>
                            @if($can('update'))<button type="button" wire:click="edit({{ $p->id }})" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-accent" aria-label="Editar {{ $p->record_number }}"><x-icon name="pencil" :size="15" /></button>@endif
                            @if($can('delete'))<button type="button" wire:click="$set('confirmingDelete', {{ $p->id }})" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-500/10" aria-label="Eliminar {{ $p->record_number }}"><x-icon name="trash-2" :size="15" /></button>@endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-16 text-center"><x-icon name="contact-round" :size="28" class="mx-auto text-muted" /><p class="mt-3 font-medium">{{ $search ? 'Sin resultados' : 'Aún no hay pacientes registrados' }}</p><p class="text-sm text-muted">{{ $search ? 'Prueba con el documento o el N.º de historia.' : 'Registra el primero con «Nuevo paciente».' }}</p></td></tr>
            @endforelse
        </x-admin.table>
        @if($items->hasPages())<div class="border-t border-line px-5 py-3">{{ $items->links() }}</div>@endif
    </div>

    @if($showForm)
        <x-admin.drawer :title="$editingId ? 'Editar paciente' : 'Nuevo paciente'" wide>
            @if($duplicates)
                <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-400/30 dark:bg-amber-400/10 dark:text-amber-100" role="alert">
                    <p class="flex items-center gap-2 font-semibold"><x-icon name="triangle-alert" :size="16" /> Posible paciente duplicado</p>
                    <p class="mt-1">Coinciden el nombre y la fecha de nacimiento, el teléfono o el correo con:</p>
                    <ul class="mt-2 space-y-1">@foreach($duplicates as $d)<li><a href="{{ route('admin.patients.show', $d['id']) }}" target="_blank" class="font-medium underline">{{ $d['record'] }} · {{ $d['name'] }}</a> · {{ $d['birth'] }} · {{ $d['doc'] }}</li>@endforeach</ul>
                    <label class="mt-3 flex items-start gap-2"><input type="checkbox" wire:model.live="confirmNotDuplicate" class="mt-0.5 size-4 accent-amber-600"> Comprobé que es una persona distinta y quiero guardar igualmente.</label>
                </div>
            @endif
            <fieldset class="space-y-4"><legend class="mb-2 text-xs font-semibold uppercase tracking-wider text-muted">Identificación</legend>
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-admin.field name="id_type" label="Tipo de documento" :options="\App\Models\Patient::ID_TYPES" />
                    <x-admin.field name="id_number" label="Número" class="sm:col-span-2" maxlength="20" autocomplete="off" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-admin.field name="first_name" label="Nombres" maxlength="80" autocomplete="off" />
                    <x-admin.field name="last_name" label="Apellidos" maxlength="80" autocomplete="off" />
                    <x-admin.field name="birth_date" label="Fecha de nacimiento" type="date" :max="now()->toDateString()" />
                    <x-admin.field name="sex" label="Sexo" :options="['' => 'Selecciona…'] + \App\Models\Patient::SEXES" />
                </div>
                <label class="flex items-start gap-2 rounded-xl bg-page p-3 text-sm"><input type="checkbox" wire:model="form.identity_verified" class="mt-0.5 size-4 accent-brand-600"> <span>Identidad verificada con documento original<span class="block text-xs text-muted">Necesario para habilitar el portal del paciente.</span></span></label>
            </fieldset>
            <fieldset class="space-y-4"><legend class="mb-2 text-xs font-semibold uppercase tracking-wider text-muted">Contacto</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-admin.field name="phone" label="Teléfono" type="tel" maxlength="20" />
                    <x-admin.field name="email" label="Correo" type="email" maxlength="160" />
                    <x-admin.field name="address" label="Dirección" class="sm:col-span-2" maxlength="200" />
                    <x-admin.field name="city" label="Ciudad" maxlength="80" />
                    <x-admin.field name="status" label="Estado" :options="\App\Models\Patient::STATUSES" />
                    <x-admin.field name="emergency_name" label="Contacto de emergencia" hint="opcional" maxlength="120" />
                    <x-admin.field name="emergency_phone" label="Teléfono de emergencia" type="tel" maxlength="20" />
                </div>
                <x-admin.field name="admin_notes" label="Notas administrativas" hint="no clínicas, máx. 1000" :rows="2" maxlength="1000" />
            </fieldset>
        </x-admin.drawer>
    @endif
    @if($confirmingDelete)<x-admin.confirm-delete title="¿Eliminar paciente?" text="Sólo es posible si fue registrado por error y no tiene ninguna actividad. En otro caso, márcalo como inactivo." />@endif
</x-admin.shell>
