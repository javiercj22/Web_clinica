{{-- Insignia de estado genérica. $map: array de estados con label/class; $value: clave. --}}
@php($s = $map[$value] ?? ['label' => $value, 'class' => 'bg-surface-2 text-muted'])
<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $s['class'] }}"><span class="size-1.5 rounded-full bg-current"></span>{{ $s['label'] }}</span>
