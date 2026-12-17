<x-layouts.admin :title="'Orden '.$code" :meta="$meta">
    <x-slot:actions><a href="{{ route('admin.module', 'ordenes') }}" class="btn-ghost btn-sm"><x-icon name="arrow-left" :size="15" /> Órdenes</a></x-slot:actions>
    <livewire:admin.lab-order-show :order-id="$orderId" />
</x-layouts.admin>
