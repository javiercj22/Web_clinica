<?php

namespace App\Livewire;

use App\Models\ContactMessage;
use App\Support\Notifier;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/** Formulario de contacto: guarda el mensaje para gestionarlo desde el panel. */
class ContactForm extends Component
{
    public string $name = '';

    public string $email = '';

    public string $subject = '';

    public string $message = '';

    /** Campo trampa anti-spam: oculto para personas. */
    public string $website = '';

    public bool $sent = false;

    public function send(): void
    {
        $data = $this->validate([
            'name' => 'required|string|min:3|max:120',
            'email' => 'required|email|max:160',
            'subject' => 'required|string|max:120',
            'message' => 'required|string|min:10|max:1500',
        ], [], ['name' => 'nombre', 'email' => 'correo', 'subject' => 'asunto', 'message' => 'mensaje']);

        $key = 'contact:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages(['message' => 'Has enviado varios mensajes seguidos. Intenta nuevamente en unos minutos.']);
        }
        RateLimiter::hit($key, 600);

        if ($this->website === '') {
            Notifier::newContactMessage(ContactMessage::create(array_map('trim', $data)));
        }

        $this->reset('name', 'email', 'subject', 'message', 'website');
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.contact-form');
    }
}
