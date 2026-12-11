<?php

/*
| Módulos del panel administrativo.
| status:  'live'    = funcionalidad real conectada a la base de datos.
|          'preview' = interfaz demostrativa (datos de ejemplo, sin guardar).
*/
return [
    'modules' => [
        'especialidades' => ['label' => 'Especialidades', 'icon' => 'stethoscope', 'group' => 'Contenido médico', 'status' => 'live'],
        'servicios' => ['label' => 'Servicios', 'icon' => 'clipboard-list', 'group' => 'Contenido médico', 'status' => 'preview'],
        'profesionales' => ['label' => 'Profesionales', 'icon' => 'users-round', 'group' => 'Contenido médico', 'status' => 'preview'],
        'horarios' => ['label' => 'Horarios', 'icon' => 'calendar-clock', 'group' => 'Agenda', 'status' => 'preview'],
        'citas' => ['label' => 'Citas médicas', 'icon' => 'calendar-check', 'group' => 'Agenda', 'status' => 'preview'],
        'pacientes' => ['label' => 'Pacientes', 'icon' => 'contact-round', 'group' => 'Gestión clínica', 'status' => 'preview'],
        'atenciones' => ['label' => 'Atenciones médicas', 'icon' => 'clipboard-plus', 'group' => 'Gestión clínica', 'status' => 'preview'],
        'reportes' => ['label' => 'Reportes sanitarios', 'icon' => 'chart-column', 'group' => 'Gestión clínica', 'status' => 'preview'],
        'pras' => ['label' => 'PRAS · MSP Ecuador', 'icon' => 'network', 'group' => 'Interoperabilidad sanitaria', 'status' => 'preview'],
        'arquitectura' => ['label' => 'Arquitectura y estándares', 'icon' => 'blocks', 'group' => 'Interoperabilidad sanitaria', 'status' => 'preview'],
        'promociones' => ['label' => 'Promociones y campañas', 'icon' => 'megaphone', 'group' => 'Comunicación', 'status' => 'preview'],
        'blog' => ['label' => 'Blog', 'icon' => 'newspaper', 'group' => 'Comunicación', 'status' => 'preview'],
        'galeria' => ['label' => 'Galería', 'icon' => 'images', 'group' => 'Comunicación', 'status' => 'preview'],
        'preguntas' => ['label' => 'Preguntas frecuentes', 'icon' => 'circle-help', 'group' => 'Comunicación', 'status' => 'preview'],
        'mensajes' => ['label' => 'Mensajes de contacto', 'icon' => 'inbox', 'group' => 'Comunicación', 'status' => 'preview'],
        'usuarios' => ['label' => 'Usuarios', 'icon' => 'users', 'group' => 'Administración', 'status' => 'preview'],
        'roles' => ['label' => 'Roles y permisos', 'icon' => 'key-round', 'group' => 'Administración', 'status' => 'preview'],
        'configuracion' => ['label' => 'Configuración institucional', 'icon' => 'settings', 'group' => 'Administración', 'status' => 'preview'],
        'personalizacion' => ['label' => 'Personalización visual', 'icon' => 'palette', 'group' => 'Administración', 'status' => 'preview'],
    ],
];
