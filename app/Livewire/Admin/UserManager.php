<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Livewire\Admin\Concerns\ManagesRecords;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Usuarios del panel — módulo FUNCIONAL (sólo administradores).
 * Salvaguardas: nadie puede cambiar su propio rol, desactivarse ni eliminarse,
 * y siempre debe quedar al menos un administrador activo.
 */
class UserManager extends Component
{
    use AuthorizesModule, WithPagination;
    use ManagesRecords {
        save as protected saveRecord;
        toggle as protected toggleRecord;
        delete as protected deleteRecord;
    }

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'rol')]
    public string $filter = '';

    protected function moduleKey(): string
    {
        return 'usuarios';
    }

    protected function model(): string
    {
        return User::class;
    }

    protected function fields(): array
    {
        return ['name', 'email', 'role', 'is_active', 'password'];
    }

    protected function defaults(): array
    {
        return ['name' => '', 'email' => '', 'role' => 'editor', 'is_active' => true, 'password' => '', 'password_confirmation' => ''];
    }

    protected function fromRecord(Model $record): array
    {
        return $record->only(['name', 'email', 'role', 'is_active']) + ['password' => '', 'password_confirmation' => ''];
    }

    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'min:3', 'max:120'],
            'form.email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($this->editingId)],
            'form.role' => ['required', Rule::in(array_keys(config('admin.roles')))],
            'form.is_active' => ['boolean'],
            'form.password' => [$this->editingId ? 'nullable' : 'required', 'confirmed', Password::min(10)->letters()->numbers()],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['form.name' => 'nombre', 'form.email' => 'correo', 'form.role' => 'rol', 'form.password' => 'contraseña'];
    }

    protected function describe(Model $record): string
    {
        return $record->email.' · '.$record->roleLabel();
    }

    protected function prepare(array $data, ?Model $record): array
    {
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        $data['email'] = mb_strtolower(trim($data['email']));

        return $data;
    }

    public function save(): void
    {
        if ($this->editingId && $error = $this->guardError(User::findOrFail($this->editingId), $this->form['role'] ?? null, (bool) ($this->form['is_active'] ?? true))) {
            $this->addError('form.role', $error);

            return;
        }
        $this->saveRecord();
        $this->form['password'] = $this->form['password_confirmation'] = '';
    }

    public function toggle(int $id, string $field): void
    {
        abort_unless($field === 'is_active', 400);
        $user = User::findOrFail($id);
        if ($error = $this->guardError($user, $user->role, ! $user->is_active)) {
            $this->dispatch('toast', message: $error);

            return;
        }
        $this->toggleRecord($id, $field);
    }

    public function delete(): void
    {
        $user = User::find($this->confirmingDelete);
        if ($user && $error = $this->guardError($user, null, false)) {
            $this->confirmingDelete = null;
            $this->dispatch('toast', message: $error);

            return;
        }
        $this->deleteRecord();
    }

    /** Impide perder el propio acceso o dejar el panel sin administradores activos. */
    private function guardError(User $user, ?string $newRole, bool $newActive): ?string
    {
        if ($user->is(auth()->user()) && ($newRole !== $user->role || ! $newActive)) {
            return 'No puedes cambiar tu propio rol, desactivarte ni eliminar tu cuenta.';
        }
        $losesAdmin = $user->isAdmin() && $user->is_active && ($newRole !== 'admin' || ! $newActive);
        if ($losesAdmin && User::activeAdmins()->count() <= 1) {
            return 'Debe quedar al menos un administrador activo.';
        }

        return null;
    }

    public function render()
    {
        return view('livewire.admin.user-manager', [
            'items' => User::query()
                ->when($this->search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$this->search.'%')->orWhere('email', 'like', '%'.$this->search.'%')))
                ->when($this->filter, fn ($q) => $q->where('role', $this->filter))
                ->orderBy('name')->paginate(15),
            'roles' => collect(config('admin.roles'))->map(fn ($r) => $r['label'])->all(),
            'me' => auth()->id(),
        ]);
    }
}
