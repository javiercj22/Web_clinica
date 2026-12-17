<div class="grid gap-6 lg:grid-cols-2">
    <section class="card p-6" aria-labelledby="h-portal">
        <h3 id="h-portal" class="font-display font-semibold">Acceso al portal del paciente</h3>
        <p class="mt-1 text-sm text-muted">El paciente consulta sus citas y resultados publicados. La invitación sólo se envía con la identidad verificada y al correo registrado; para activarla debe confirmar su documento y fecha de nacimiento.</p>
        <dl class="mt-4 space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-muted">Identidad verificada</dt><dd>{{ $p->identity_verified_at ? 'Sí · '.$p->identity_verified_at->format('d/m/Y') : 'No' }}</dd></div>
            <div class="flex justify-between"><dt class="text-muted">Correo registrado</dt><dd>{{ $p->email ?? '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-muted">Estado de la cuenta</dt><dd>
                @if(! $portalAccount) Sin invitar
                @elseif($portalAccount->activated_at) <span class="font-medium {{ $portalAccount->is_active ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600' }}">{{ $portalAccount->is_active ? 'Activa' : 'Suspendida' }}</span> · último ingreso {{ $portalAccount->last_login_at?->format('d/m/Y') ?? '—' }}
                @elseif($portalAccount->activation_expires_at?->isFuture()) Invitación enviada · vence {{ $portalAccount->activation_expires_at->format('d/m H:i') }}
                @else Invitación vencida @endif
            </dd></div>
        </dl>
        <div class="mt-5 flex flex-wrap gap-2">
            @if(! $portalAccount?->activated_at)
                <button type="button" wire:click="invitePortal" @disabled(! $p->identity_verified_at || ! $p->email) class="btn-primary btn-sm"><x-icon name="send" :size="15" /> {{ $portalAccount ? 'Reenviar invitación' : 'Enviar invitación' }}</button>
            @else
                <button type="button" wire:click="togglePortal" wire:confirm="¿{{ $portalAccount->is_active ? 'Suspender' : 'Habilitar' }} el acceso al portal?" class="btn-ghost btn-sm">{{ $portalAccount->is_active ? 'Suspender acceso' : 'Habilitar acceso' }}</button>
            @endif
        </div>
        @if(! $p->identity_verified_at || ! $p->email)<p class="mt-3 text-xs text-amber-700 dark:text-amber-300">Verifica la identidad con el documento original y registra el correo en «Editar paciente».</p>@endif
        @if($portalAccount?->isUsable())
            <form wire:submit="sendNotice" wire:confirm="¿Enviar al paciente y a sus representantes verificados?" class="mt-6 border-t border-line pt-5">
                <label for="noticeText" class="field-label">Aviso administrativo</label>
                <p class="mb-3 text-xs text-muted">Lo verán el paciente y sus representantes verificados en el portal. Evita incluir información clínica. El correo solo anuncia la novedad.</p>
                <textarea id="noticeText" required minlength="5" maxlength="500" wire:model="noticeText" class="field" rows="3"></textarea>
                @error('noticeText')<p role="alert" class="field-error">{{ $message }}</p>@enderror
                <button class="btn-primary btn-sm mt-3" wire:loading.attr="disabled">Enviar aviso</button>
            </form>
        @endif
    </section>

    <section class="card p-6" aria-labelledby="h-guard">
        <h3 id="h-guard" class="font-display font-semibold">Representación legal</h3>
        <p class="mt-1 text-sm text-muted">Un representante verificado (por ejemplo, madre o tutor de un menor) puede consultar desde su propio portal la información de esta persona.</p>
        <ul class="mt-4 space-y-2 text-sm">
            @forelse($guardians as $g)
                <li class="flex items-center justify-between gap-3 rounded-xl bg-page px-3 py-2">
                    <span><span class="font-medium">{{ $g->guardian->fullName() }}</span> · {{ \App\Models\PatientGuardian::RELATIONSHIPS[$g->relationship] ?? $g->relationship }}<span class="block text-xs text-muted">Respaldo: {{ $g->evidence }} · {{ $g->revoked_at ? 'Revocada el '.$g->revoked_at->format('d/m/Y') : 'Verificada el '.$g->verified_at?->format('d/m/Y') }}</span></span>
                    @unless($g->revoked_at)<button type="button" wire:click="revokeGuardian({{ $g->id }})" wire:confirm="¿Revocar esta representación?" class="text-xs text-rose-600 hover:underline">Revocar</button>@endunless
                </li>
            @empty
                <li class="text-muted">Sin representantes registrados.</li>
            @endforelse
        </ul>
        @if($wards->isNotEmpty())<p class="mt-3 text-xs text-muted">Representa a: {{ $wards->map(fn ($w) => $w->ward->fullName())->implode(', ') }}.</p>@endif
        <form wire:submit="addGuardian" class="mt-5 space-y-3 rounded-2xl border border-dashed border-line p-4">
            <p class="text-sm font-medium">Agregar representante</p>
            @if($guardian['patient_id'])
                <p class="text-sm">Seleccionado: <strong>{{ \App\Models\Patient::find($guardian['patient_id'])?->fullName() }}</strong> <button type="button" wire:click="$set('guardian.patient_id', null)" class="text-xs text-accent">cambiar</button></p>
            @else
                <input type="search" wire:model.live.debounce.300ms="guardianSearch" placeholder="Buscar al representante (debe estar registrado)…" class="field !py-2" aria-label="Buscar representante">
                <ul class="space-y-1">@foreach($guardianMatches as $m)<li><button type="button" wire:click="$set('guardian.patient_id', {{ $m->id }})" class="w-full rounded-xl px-3 py-1.5 text-left text-sm hover:bg-surface-2"><span class="font-mono text-xs text-muted">{{ $m->record_number }}</span> {{ $m->fullName() }}</button></li>@endforeach</ul>
            @endif
            @error('guardian.patient_id')<p class="field-error">{{ $message }}</p>@enderror
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label for="g-rel" class="field-label">Relación</label><select id="g-rel" wire:model="guardian.relationship" class="field">@foreach(\App\Models\PatientGuardian::RELATIONSHIPS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                <div><label for="g-ev" class="field-label">Documento verificado</label><input id="g-ev" wire:model="guardian.evidence" class="field" maxlength="200" placeholder="Partida de nacimiento N.º…">@error('guardian.evidence')<p class="field-error">{{ $message }}</p>@enderror</div>
            </div>
            <button class="btn-ghost btn-sm"><x-icon name="user-check" :size="15" /> Registrar representación verificada</button>
        </form>
    </section>
</div>
