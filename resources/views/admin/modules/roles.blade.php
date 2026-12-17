@php
    $actions = ['login' => 'Inicio de sesión', 'logout' => 'Cierre de sesión', 'login_failed' => 'Acceso fallido', 'created' => 'Creó', 'updated' => 'Editó', 'deleted' => 'Eliminó', 'toggled' => 'Cambió estado',
                'status:confirmed' => 'Confirmó cita', 'status:rescheduled' => 'Reprogramó cita', 'status:cancelled' => 'Canceló cita'];
    $subjects = ['Specialty' => 'Especialidad', 'Professional' => 'Profesional', 'Promotion' => 'Campaña', 'Post' => 'Artículo', 'Faq' => 'Pregunta', 'GalleryImage' => 'Fotografía', 'User' => 'Usuario', 'AppointmentRequest' => 'Cita', 'ContactMessage' => 'Mensaje'];
@endphp
<x-layouts.admin :title="$meta['label']" :meta="$meta">
    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-300/60 bg-emerald-50 px-5 py-4 text-sm text-emerald-950 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-100">
        <x-icon name="shield-check" :size="18" class="mt-0.5" />
        <p><strong>Permisos aplicados en el servidor.</strong> Esta matriz es la que se usa para autorizar cada página y cada acción del panel. Para cambiarla, ajusta <code class="rounded bg-black/5 px-1 dark:bg-white/10">config/admin.php</code> (requiere despliegue).</p>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach($roles as $key => $r)
            <div class="card p-5">
                <div class="flex items-start justify-between gap-3"><h2 class="font-display text-lg font-semibold">{{ $r['label'] }}</h2><span class="rounded-full bg-surface-2 px-2.5 py-1 text-xs font-semibold">{{ $counts[$key] ?? 0 }} {{ ($counts[$key] ?? 0) === 1 ? 'usuario' : 'usuarios' }}</span></div>
                <p class="mt-2 text-sm text-muted">{{ $r['description'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="p-6 pb-4"><h2 class="font-display font-semibold">Matriz de acceso</h2><p class="text-xs text-muted">El dashboard está disponible para todos los roles, con datos según sus permisos. Abreviaturas: Vis(ualizar), Reg(istrar), Mod(ificar), Eli(minar), Val(idar), Pub(licar), Des(cargar), Inv(itar al portal), Adm(inistrar). Además, el historial clínico sólo se muestra a médicos con relación asistencial con el paciente.</p></div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-sm">
                <thead class="border-y border-line bg-page text-left text-xs uppercase tracking-wider text-muted"><tr><th class="px-6 py-3 font-medium">Módulo</th>@foreach($roles as $r)<th class="px-6 py-3 text-center font-medium">{{ $r['label'] }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-line">
                    @foreach(collect($modules)->put('historial', ['label' => 'Historial clínico', 'icon' => 'file-heart', 'group' => 'Gestión clínica'])->groupBy('group', true) as $group => $items)
                        <tr class="bg-surface-2/50"><th colspan="{{ count($roles) + 1 }}" class="px-6 py-2 text-left text-[11px] font-semibold uppercase tracking-wider text-muted">{{ $group }}</th></tr>
                        @foreach($items as $mk => $m)
                            <tr>
                                <td class="px-6 py-2.5"><span class="flex items-center gap-2"><x-icon :name="$m['icon']" :size="15" class="text-muted" />{{ $m['label'] }}</span></td>
                                @foreach($roles as $r)
                                    @php($acts = $r['permissions'][$mk] ?? [])
                                    <td class="px-3 py-2.5 text-center">@if($acts)<span class="inline-flex flex-wrap justify-center gap-0.5" title="{{ collect($acts)->map(fn ($a) => config('admin.actions.'.$a))->implode(', ') }}">@foreach($acts as $a)<span class="rounded bg-emerald-100 px-1 text-[10px] font-semibold text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300">{{ mb_substr(config('admin.actions.'.$a), 0, 3) }}</span>@endforeach</span><span class="sr-only">{{ collect($acts)->map(fn ($a) => config('admin.actions.'.$a))->implode(', ') }}</span>@else<span class="text-muted/50" aria-hidden="true">—</span><span class="sr-only">Sin acceso</span>@endif</td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="p-6 pb-4"><h2 class="font-display font-semibold">Bitácora de actividad</h2><p class="text-xs text-muted">Últimas 40 acciones del panel. No registra datos de pacientes, sólo la acción y el registro afectado.</p></div>
        <ul class="divide-y divide-line border-t border-line">
            @forelse($logs as $log)
                <li class="flex flex-wrap items-center gap-x-4 gap-y-1 px-6 py-3 text-sm">
                    <span @class(['inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold', 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300' => in_array($log->action, ['deleted', 'login_failed', 'status:cancelled']), 'bg-surface-2 text-ink' => ! in_array($log->action, ['deleted', 'login_failed', 'status:cancelled'])])>{{ $actions[$log->action] ?? $log->action }}</span>
                    <span class="min-w-0 flex-1 truncate">@if($log->subject_type && ! in_array($log->action, ['login', 'logout', 'login_failed']))<span class="text-muted">{{ $subjects[$log->subject_type] ?? $log->subject_type }}:</span> @endif{{ $log->description }}</span>
                    <span class="text-xs text-muted">{{ $log->user?->name ?? 'Sistema / desconocido' }} · {{ $log->created_at?->diffForHumans() }}@if($log->ip) · {{ $log->ip }}@endif</span>
                </li>
            @empty
                <li class="px-6 py-12 text-center text-sm text-muted">Aún no hay actividad registrada.</li>
            @endforelse
        </ul>
    </div>
</x-layouts.admin>
