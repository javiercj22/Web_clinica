<?php

/*
|--------------------------------------------------------------------------
| Datos institucionales del Centro de Especialidades Médicas Prado Gómez
|--------------------------------------------------------------------------
| Fuente única de verdad para la información pública del centro.
| REGLA: un valor null significa "pendiente de confirmación oficial" y la
| interfaz mostrará un marcador en lugar de inventar el dato.
| En la Etapa 6 estos valores pasarán a la tabla de configuración editable
| desde el panel (módulo "Configuración institucional").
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
