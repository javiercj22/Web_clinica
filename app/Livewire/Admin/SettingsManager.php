<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\AuthorizesModule;
use App\Models\AuditLog;
use App\Support\Settings;
use Livewire\Component;

/**
 * Configuración institucional — módulo FUNCIONAL. Datos de contacto, redes, horarios de atención
 * y aviso de emergencias. Un campo vacío se muestra en el sitio como "por confirmar".
 */
class SettingsManager extends Component
{
    use AuthorizesModule;

    public array $form = [];

    protected function moduleKey(): string
    {
        return 'configuracion';
    }

    public function mount(): void
    {
        $c = config('clinic');
        $this->form = [
            'name' => $c['name'], 'short_name' => $c['short_name'], 'tagline' => $c['tagline'] ?? '',
            'phone' => $c['contact']['phone'] ?? '', 'whatsapp' => $c['contact']['whatsapp'] ?? '', 'email' => $c['contact']['email'] ?? '',
            'address' => $c['contact']['address'] ?? '', 'city' => $c['contact']['city'] ?? '', 'maps_embed_url' => $c['contact']['maps_embed_url'] ?? '',
            'instagram' => $c['social']['instagram'] ?? '', 'facebook' => $c['social']['facebook'] ?? '',
            'hours' => array_values($c['hours'] ?? []),
            'emergency_24h' => (bool) ($c['emergency_24h'] ?? false),
            'notify_email' => $c['notifications']['email'] ?? '',
        ];
    }

    public function addHours(): void
    {
        if (count($this->form['hours']) < 6) {
            $this->form['hours'][] = ['days' => '', 'hours' => ''];
        }
    }

    public function removeHours(int $i): void
    {
        unset($this->form['hours'][$i]);
        $this->form['hours'] = array_values($this->form['hours']);
    }

    protected function rules(): array
    {
        return [
            'form.name' => ['required', 'string', 'max:160'],
            'form.short_name' => ['required', 'string', 'max:80'],
            'form.tagline' => ['nullable', 'string', 'max:120'],
            'form.phone' => ['nullable', 'regex:/^[0-9+\s()-]{7,20}$/'],
            'form.whatsapp' => ['nullable', 'regex:/^[0-9]{10,15}$/'],
            'form.email' => ['nullable', 'email', 'max:160'],
            'form.address' => ['nullable', 'string', 'max:200'],
            'form.city' => ['nullable', 'string', 'max:80'],
            // Sólo mapas incrustados de Google: se muestran en un iframe del sitio.
            'form.maps_embed_url' => ['nullable', 'url', 'max:1000', 'regex:#^https://www\.google\.com/maps/embed\?#'],
            'form.instagram' => ['nullable', 'url', 'max:255', 'regex:#^https://(www\.)?instagram\.com/#'],
            'form.facebook' => ['nullable', 'url', 'max:255', 'regex:#^https://(www\.|m\.)?facebook\.com/#'],
            'form.hours' => ['array', 'max:6'],
            'form.hours.*.days' => ['required', 'string', 'max:40'],
            'form.hours.*.hours' => ['required', 'string', 'max:40'],
            'form.emergency_24h' => ['boolean'],
            'form.notify_email' => ['nullable', 'email', 'max:160'],
        ];
    }

    protected function messages(): array
    {
        return [
            'form.whatsapp.regex' => 'Escribe sólo dígitos con código de país, por ejemplo 593991234567.',
            'form.maps_embed_url.regex' => 'Usa el enlace de «Insertar un mapa» de Google Maps (empieza por https://www.google.com/maps/embed?).',
            'form.instagram.regex' => 'Debe ser un enlace de instagram.com.',
            'form.facebook.regex' => 'Debe ser un enlace de facebook.com.',
        ];
    }

    protected function validationAttributes(): array
    {
        return ['form.name' => 'nombre institucional', 'form.short_name' => 'nombre corto', 'form.phone' => 'teléfono', 'form.email' => 'correo', 'form.notify_email' => 'correo para avisos', 'form.hours.*.days' => 'días', 'form.hours.*.hours' => 'horas'];
    }

    public function save(): void
    {
        $f = $this->validate()['form'];
        $n = fn ($v) => filled($v) ? trim($v) : null;

        Settings::save([
            'name' => trim($f['name']), 'short_name' => trim($f['short_name']), 'tagline' => $n($f['tagline']),
            'contact.phone' => $n($f['phone']), 'contact.whatsapp' => $n($f['whatsapp']), 'contact.email' => $n($f['email']),
            'contact.address' => $n($f['address']), 'contact.city' => $n($f['city']), 'contact.maps_embed_url' => $n($f['maps_embed_url']),
            'social.instagram' => $n($f['instagram']), 'social.facebook' => $n($f['facebook']),
            'hours' => array_values(array_map(fn ($h) => ['days' => trim($h['days']), 'hours' => trim($h['hours'])], $f['hours'] ?? [])),
            'emergency_24h' => (bool) $f['emergency_24h'],
            'notifications.email' => $n($f['notify_email']),
        ]);
        AuditLog::record('updated', null, 'Configuración institucional');
        $this->dispatch('toast', message: 'Configuración guardada. El sitio ya muestra los cambios.');
    }

    public function render()
    {
        return view('livewire.admin.settings-manager');
    }
}
