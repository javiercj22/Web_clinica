<?php

namespace App\Livewire;

use Livewire\Component;

/** Formulario de contacto — DEMOSTRACIÓN: valida pero no almacena ni envía. */
class ContactForm extends Component
{
    public string $name = '';

    public string $email = '';

    public string $subject = '';

    public string $message = '';

    public bool $sent = false;

    public function send(): void
    {
        $this->validate([
            'name' => 'required|string|min:3|max:120',
            'email' => 'required|email|max:160',
            'subject' => 'required|string|max:120',
            'message' => 'required|string|min:10|max:1500',
        ], [], ['name' => 'nombre', 'email' => 'correo', 'subject' => 'asunto', 'message' => 'mensaje']);

        $this->reset('name', 'email', 'subject', 'message');
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.contact-form');
    }
}
