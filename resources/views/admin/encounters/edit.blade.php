<x-layouts.admin :title="$encounterId ? 'Atención médica' : 'Nueva atención'" :meta="$meta">
    <x-slot:actions>
        <a href="{{ route('admin.patients.show', ['patient' => $patientId, 'pestana' => 'clinico']) }}" class="btn-ghost btn-sm"><x-icon name="file-heart" :size="15" /> Historial del paciente</a>
    </x-slot:actions>
    <livewire:admin.encounter-editor :patient-id="$patientId" :encounter-id="$encounterId" :appointment-id="$appointmentId" />
</x-layouts.admin>
