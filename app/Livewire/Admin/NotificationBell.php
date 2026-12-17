<?php

namespace App\Livewire\Admin;

use App\Models\AppointmentRequest;
use App\Models\ContactMessage;
use App\Support\Availability;
use Carbon\CarbonImmutable;
use Livewire\Component;

/** Campana del panel: pendientes reales según los permisos del usuario. Se actualiza cada minuto. */
class NotificationBell extends Component
{
    public function items(): array
    {
        $user = auth()->user();
        $items = [];
        $today = CarbonImmutable::now(Availability::TZ)->toDateString();

        if ($user?->canAccessModule('citas')) {
            if ($n = AppointmentRequest::visibleTo($user)->where('status', 'pending')->count()) {
                $items[] = ['icon' => 'calendar-clock', 'text' => $n === 1 ? '1 solicitud de cita por confirmar' : "$n solicitudes de cita por confirmar", 'url' => route('admin.module', ['module' => 'citas', 'status' => 'pending']), 'tone' => 'amber'];
            }
            if ($n = AppointmentRequest::visibleTo($user)->whereIn('status', ['confirmed', 'rescheduled'])->whereDate('preferred_date', $today)->count()) {
                $items[] = ['icon' => 'calendar-check', 'text' => $n === 1 ? '1 cita para hoy' : "$n citas para hoy", 'url' => route('admin.module', ['module' => 'citas']), 'tone' => 'emerald'];
            }
        }
        if ($user?->canAccessModule('mensajes') && ($n = ContactMessage::where('status', 'new')->count())) {
            $items[] = ['icon' => 'mail', 'text' => $n === 1 ? '1 mensaje sin leer' : "$n mensajes sin leer", 'url' => route('admin.module', ['module' => 'mensajes']), 'tone' => 'sky'];
        }

        return $items;
    }

    public function render()
    {
        return view('livewire.admin.notification-bell', ['items' => $this->items()]);
    }
}
