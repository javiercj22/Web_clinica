<x-layouts.admin :title="$patient->fullName()" :meta="$meta">
    <x-slot:actions>
        <a href="{{ route('admin.module', 'pacientes') }}" class="btn-ghost btn-sm"><x-icon name="arrow-left" :size="15" /> Pacientes</a>
    </x-slot:actions>
    <livewire:admin.patient-show :patient-id="$patient->id" />
</x-layouts.admin>
