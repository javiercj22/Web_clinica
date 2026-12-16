<?php

/*
|--------------------------------------------------------------------------
| Datos institucionales del Centro de Especialidades Médicas Prado Gómez
|--------------------------------------------------------------------------
| Fuente única de verdad para la información pública del centro.
| REGLA: un valor null significa "pendiente de confirmación oficial" y la
| interfaz mostrará un marcador en lugar de inventar el dato.
| Los valores editados en el panel (Configuración institucional y Personalización)
| se guardan en la tabla settings y sobrescriben estos valores por defecto.
*/

return [

    'name' => 'Centro de Especialidades Médicas Prado Gómez',
    'short_name' => 'Centro Médico Prado Gómez',
    'tagline' => 'Tu salud en nuestras manos', // eslogan oficial del logotipo

    'contact' => [
        'phone' => env('CLINIC_PHONE'),          // p. ej. +593 ...
        'whatsapp' => env('CLINIC_WHATSAPP'),    // sólo dígitos con código de país: 5939XXXXXXXX
        'email' => env('CLINIC_EMAIL'),
        'address' => env('CLINIC_ADDRESS'),
        'city' => env('CLINIC_CITY'),
        'maps_embed_url' => env('CLINIC_MAPS_EMBED_URL'),
    ],

    // Horario por defecto para citas mientras un profesional no tenga horario propio en el panel.
    // Clave = día ISO (1 lunes … 7 domingo). Rangos [inicio, fin, minutos por cita]. PROPUESTA: confirmar con el centro.
    'default_schedule' => [
        1 => [['08:00', '12:00', 30], ['14:00', '17:30', 30]],
        2 => [['08:00', '12:00', 30], ['14:00', '17:30', 30]],
        3 => [['08:00', '12:00', 30], ['14:00', '17:30', 30]],
        4 => [['08:00', '12:00', 30], ['14:00', '17:30', 30]],
        5 => [['08:00', '12:00', 30], ['14:00', '17:30', 30]],
        6 => [['08:00', '12:00', 30]],
    ],
    // Indexación en buscadores: activar sólo al publicar oficialmente (SITE_INDEXABLE=true en .env).
    'seo' => [
        'indexable' => (bool) env('SITE_INDEXABLE', false),
        'image' => 'images/brand/icono-512.png',   // imagen al compartir en redes
    ],

    // Plazos de conservación de datos personales (meses). Pasado el plazo se anonimizan automáticamente
    // (comando clinic:purge-personal-data, programado a diario). PROPUESTA: validar con asesoría legal.
    'retention' => [
        'appointments_months' => 24,
        'messages_months' => 12,
    ],

    // Correo que recibe los avisos de nuevas citas y mensajes (vacío = correo de contacto).
    'notifications' => [
        'email' => env('CLINIC_NOTIFY_EMAIL'),
    ],

    // Horarios: lista de ['days' => ..., 'hours' => ...]. Vacío = por confirmar.
    'hours' => [],

    // La atención de emergencias 24 h aparece en Instagram pero NO está confirmada.
    // Mientras sea false, la web no la anuncia ni muestra contacto de emergencia.
    'emergency_24h' => (bool) env('CLINIC_EMERGENCY_24H', false),

    'social' => [
        // Perfil proporcionado por el cliente en el documento maestro.
        'instagram' => 'https://www.instagram.com/centrodespecilidadesmedicas_pg/',
        'facebook' => env('CLINIC_FACEBOOK'),
    ],

    // Textos y opciones del sitio (editables en «Personalización visual»).
    'site' => [
        'description' => 'Centro de Especialidades Médicas Prado Gómez: especialidades médicas, equipo profesional y solicitud de citas en línea.',
        'announcement' => null,   // aviso opcional en la barra superior
    ],
    'home' => [
        'badge' => 'Solicita tu cita en línea, sin registrarte',
        'title' => 'Tu salud merece la',
        'highlight' => 'mejor atención.',
        'lead' => 'Comprometidos con tu bienestar y el de toda tu familia. Especialidades médicas, odontología y diagnóstico en un mismo lugar.',
        'show_promotions' => true,
        'show_blog' => true,
    ],

    // Navegación pública principal.
    'nav' => [
        ['label' => 'Inicio', 'route' => 'home'],
        ['label' => 'Nosotros', 'route' => 'about'],
        ['label' => 'Especialidades', 'route' => 'specialties.index'],
        ['label' => 'Equipo médico', 'route' => 'team'],
        ['label' => 'Promociones', 'route' => 'promotions'],
        ['label' => 'Instalaciones', 'route' => 'facilities'],
        ['label' => 'Blog', 'route' => 'blog.index'],
        ['label' => 'Contacto', 'route' => 'contact'],
    ],

    'version' => 'Prototipo V0.1',
];
