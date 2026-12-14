<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\ContactMessage;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Bandeja de mensajes del formulario de contacto — módulo FUNCIONAL. */
class MessageManager extends Component
{
    use AuthorizesModule, WithPagination;

    protected function moduleKey(): string
    {
        return 'mensajes';
    }

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = 'inbox';

    public ?int $selectedId = null;

    public ?int $confirmingDelete = null;

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status'])) {
            $this->resetPage();
        }
    }

    public function open(int $id): void
    {
        $m = ContactMessage::findOrFail($id);
        if ($m->status === 'new') {
            $m->update(['status' => 'read', 'read_at' => now()]);
        }
        $this->selectedId = $m->id;
    }

    public function close(): void
    {
        $this->selectedId = null;
    }

    public function setStatus(int $id, string $status): void
    {
        abort_unless(array_key_exists($status, ContactMessage::STATUSES), 400);
        ContactMessage::findOrFail($id)->update(['status' => $status]);
        $this->dispatch('toast', message: $status === 'archived' ? 'Mensaje archivado.' : 'Cambio guardado.');
    }

    public function delete(): void
    {
        if ($this->confirmingDelete) {
            if ($m = ContactMessage::find($this->confirmingDelete)) {
                $m->delete();
                \App\Models\AuditLog::record('deleted', $m, 'Mensaje de contacto');
            }
            if ($this->selectedId === $this->confirmingDelete) {
                $this->selectedId = null;
            }
            $this->confirmingDelete = null;
            $this->dispatch('toast', message: 'Mensaje eliminado.');
        }
    }

    public function render()
    {
        return view('livewire.admin.message-manager', [
            'items' => ContactMessage::query()
                ->when($this->status === 'inbox', fn ($q) => $q->where('status', '!=', 'archived'))
                ->when($this->status === 'archived', fn ($q) => $q->where('status', 'archived'))
                ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                    ->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('email', 'like', '%'.$this->search.'%')
                    ->orWhere('subject', 'like', '%'.$this->search.'%')))
                ->latest()->paginate(12),
            'unread' => ContactMessage::where('status', 'new')->count(),
            'statuses' => ContactMessage::STATUSES,
            'selected' => $this->selectedId ? ContactMessage::find($this->selectedId) : null,
        ]);
    }
}
