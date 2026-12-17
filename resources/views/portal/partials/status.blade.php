@php([$label, $tone] = \App\Http\Controllers\Portal\PortalController::publicStatus($status))
<span @class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold',
    'bg-emerald-100 text-emerald-900 dark:bg-emerald-400/15 dark:text-emerald-300' => $tone === 'available',
    'bg-sky-100 text-sky-900 dark:bg-sky-400/15 dark:text-sky-300' => $tone === 'processing',
    'bg-amber-100 text-amber-900 dark:bg-amber-400/15 dark:text-amber-300' => $tone === 'pending',
    'bg-surface-2 text-muted' => $tone === 'cancelled'])>
    <x-icon :name="['available' => 'circle-check', 'processing' => 'loader', 'pending' => 'hourglass', 'cancelled' => 'circle-x'][$tone]" :size="12" /> {{ $label }}
</span>
