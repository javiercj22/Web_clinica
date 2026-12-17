<x-admin.shell note="Cada usuario accede sólo a los módulos de su rol. Una cuenta desactivada pierde el acceso de inmediato, incluso con la sesión abierta.">
    <div class="card overflow-hidden">
        <x-admin.toolbar placeholder="Nombre o correo…" :filters="['' => 'Todos los roles'] + $allRoles" button="Nuevo usuario" />
        <x-admin.table :head="['Usuario', 'Rol', 'Último acceso', 'Activo', '']">
            @forelse($items as $u)
                <tr wire:key="usr-{{ $u->id }}" class="transition hover:bg-page/60">
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-brand-700 text-sm font-semibold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                            <div class="min-w-0"><p class="flex items-center gap-2 font-medium">{{ $u->name }} @if($u->id === $me)<span class="rounded-full bg-surface-2 px-2 py-0.5 text-[10px] font-semibold text-muted">Tú</span>@endif</p><p class="truncate text-xs text-muted">{{ $u->email }}</p></div>
                        </div>
                    </td>
                    <td class="px-5 py-3"><span @class(['inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold', 'bg-navy text-white dark:bg-brand-500 dark:text-navy-950' => $u->isAdmin(), 'bg-surface-2 text-ink' => ! $u->isAdmin()])>{{ $u->roleLabel() }}</span>
                        @if($u->hasTwoFactorEnabled())<span class="ml-1 inline-flex items-center gap-1 text-[11px] text-emerald-700 dark:text-emerald-300" title="Verificación en dos pasos activa"><x-icon name="shield-check" :size="13" /> 2FA</span>@elseif($u->requiresTwoFactor())<span class="ml-1 text-[11px] text-amber-700 dark:text-amber-300">2FA pendiente</span>@endif</td>
                    <td class="px-5 py-3 text-xs text-muted" title="{{ $u->last_login_at }}">{{ $u->last_login_at?->diffForHumans() ?? 'Nunca' }}</td>
                    <td class="px-5 py-3">@if($u->id === $me)<span class="text-xs text-muted">—</span>@else<x-admin.switch :id="$u->id" :on="$u->is_active" :label="'Cuenta activa: '.$u->name" />@endif</td>
                    <td class="px-5 py-3 text-right">
                        @if($u->id === $me)
                            <button type="button" wire:click="edit({{ $u->id }})" class="grid size-8 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-accent" aria-label="Editar mi cuenta"><x-icon name="pencil" :size="15" /></button>
                        @else
                            <x-admin.row-actions :id="$u->id" :label="$u->name">
                                @if($isSuper && $u->hasTwoFactorEnabled())<button type="button" wire:click="resetTwoFactor({{ $u->id }})" wire:confirm="¿Restablecer la verificación en dos pasos de esta cuenta? Deberá configurarla de nuevo." class="grid size-8 place-items-center rounded-lg text-muted hover:bg-surface-2 hover:text-accent" aria-label="Restablecer verificación de {{ $u->name }}"><x-icon name="shield-off" :size="15" /></button>@endif
                            </x-admin.row-actions>
                        @endif
                    </td>
                </tr>
            @empty
                <x-admin.empty-row :cols="5" />
            @endforelse
        </x-admin.table>
        @if($items->hasPages())<div class="border-t border-line px-5 py-3">{{ $items->links() }}</div>@endif
    </div>

    @if($showForm)
        <x-admin.drawer :title="$editingId ? 'Editar usuario' : 'Nuevo usuario'">
            <x-admin.field name="name" label="Nombre completo" maxlength="120" autocomplete="off" />
            <x-admin.field name="email" label="Correo electrónico" type="email" maxlength="190" autocomplete="off" />
            <div>
                <span class="field-label">Rol</span>
                <div class="space-y-2" role="radiogroup" aria-label="Rol">
                    @foreach(collect(config('admin.roles'))->only(array_keys($roles)) as $key => $r)
                        <label @class(['flex cursor-pointer items-start gap-3 rounded-2xl border p-4 transition', 'border-brand-500 bg-brand-50/60 dark:bg-brand-400/10' => ($form['role'] ?? '') === $key, 'border-line hover:border-brand-300' => ($form['role'] ?? '') !== $key, 'pointer-events-none opacity-60' => $editingId === $me])>
                            <input type="radio" wire:model.live="form.role" value="{{ $key }}" class="mt-1 accent-brand-600" @disabled($editingId === $me)>
                            <span><span class="block text-sm font-semibold">{{ $r['label'] }}</span><span class="block text-xs text-muted">{{ $r['description'] }}</span></span>
                        </label>
                    @endforeach
                </div>
                @error('form.role')<p class="field-error">{{ $message }}</p>@enderror
                @if($editingId === $me)<p class="mt-2 text-xs text-muted">No puedes cambiar tu propio rol.</p>@endif
            </div>
            @if(($form['role'] ?? '') === 'medico')
                <x-admin.field name="professional_id" label="Ficha de profesional vinculada" hint="define su agenda y sus pacientes" :options="['' => 'Selecciona…'] + $professionals" />
            @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.field name="password" :label="$editingId ? 'Nueva contraseña' : 'Contraseña'" :hint="$editingId ? 'vacío = no cambiar' : 'mín. 10, letras y números'" type="password" autocomplete="new-password" />
                <x-admin.field name="password_confirmation" label="Confirmar contraseña" type="password" autocomplete="new-password" />
            </div>
            @if($editingId !== $me)
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="form.is_active" class="size-4 accent-brand-600"> Cuenta activa</label>
            @endif
            <p class="rounded-2xl bg-surface-2 p-4 text-xs text-muted"><x-icon name="shield-check" :size="14" class="mr-1 text-accent" /> Entrega la contraseña inicial por un canal seguro y pide al usuario que la cambie.</p>
        </x-admin.drawer>
    @endif
    @if($confirmingDelete)<x-admin.confirm-delete title="¿Eliminar usuario?" text="Pierde el acceso de inmediato. Su historial en la bitácora se conserva. Si es temporal, mejor desactiva la cuenta." />@endif
</x-admin.shell>
