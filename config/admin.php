<?php

/*
| Módulos del panel administrativo.
| status:  'live'    = funcionalidad real conectada a la base de datos.
|          'preview' = interfaz demostrativa (datos de ejemplo, sin guardar).
*/
return [
    /*
    | Roles y permisos. 'modules' = '*' (todos) o lista de claves de módulo.
    | El control se aplica en el servidor: rutas (Gate "module") y cada acción de Livewire.
    */
    'roles' => [
        'admin' => [
            'label' => 'Administrador',
            'description' => 'Acceso total: contenido, agenda, usuarios, configuración y módulos clínicos en preparación.',
            'modules' => '*',
        ],
        'recepcion' => [
            'label' => 'Recepción',
            'description' => 'Gestiona solicitudes de cita, horarios y mensajes de contacto.',
            'modules' => ['citas', 'horarios', 'mensajes'],
        ],
        'editor' => [
            'label' => 'Editor de contenido',
            'description' => 'Publica especialidades, profesionales, campañas, blog, galería y preguntas frecuentes. Sin acceso a datos de pacientes.',
            'modules' => ['especialidades', 'servicios', 'profesionales', 'promociones', 'blog', 'galeria', 'preguntas'],
        ],
    ],
    'modules' => [
        'especialidades' => ['label' => 'Especialidades', 'icon' => 'stethoscope', 'group' => 'Contenido médico', 'status' => 'live'],
        'servicios' => ['label' => 'Servicios', 'icon' => 'clipboard-list', 'group' => 'Contenido médico', 'status' => 'preview'],
        'profesionales' => ['label' => 'Profesionales', 'icon' => 'users-round', 'group' => 'Contenido médico', 'status' => 'live'],
        'horarios' => ['label' => 'Horarios', 'icon' => 'calendar-clock', 'group' => 'Agenda', 'status' => 'preview'],
        'citas' => ['label' => 'Citas médicas', 'icon' => 'calendar-check', 'group' => 'Agenda', 'status' => 'live'],
        'pacientes' => ['label' => 'Pacientes', 'icon' => 'contact-round', 'group' => 'Gestión clínica', 'status' => 'preview'],
        'atenciones' => ['label' => 'Atenciones médicas', 'icon' => 'clipboard-plus', 'group' => 'Gestión clínica', 'status' => 'preview'],
        'reportes' => ['label' => 'Reportes sanitarios', 'icon' => 'chart-column', 'group' => 'Gestión clínica', 'status' => 'preview'],
        'pras' => ['label' => 'PRAS · MSP Ecuador', 'icon' => 'network', 'group' => 'Interoperabilidad sanitaria', 'status' => 'preview'],
        'arquitectura' => ['label' => 'Arquitectura y estándares', 'icon' => 'blocks', 'group' => 'Interoperabilidad sanitaria', 'status' => 'preview'],
        'promociones' => ['label' => 'Promociones y campañas', 'icon' => 'megaphone', 'group' => 'Comunicación', 'status' => 'live'],
        'blog' => ['label' => 'Blog', 'icon' => 'newspaper', 'group' => 'Comunicación', 'status' => 'live'],
        'galeria' => ['label' => 'Galería', 'icon' => 'images', 'group' => 'Comunicación', 'status' => 'live'],
        'preguntas' => ['label' => 'Preguntas frecuentes', 'icon' => 'circle-help', 'group' => 'Comunicación', 'status' => 'live'],
        'mensajes' => ['label' => 'Mensajes de contacto', 'icon' => 'inbox', 'group' => 'Comunicación', 'status' => 'live'],
        'usuarios' => ['label' => 'Usuarios', 'icon' => 'users', 'group' => 'Administración', 'status' => 'live'],
        'roles' => ['label' => 'Roles y permisos', 'icon' => 'key-round', 'group' => 'Administración', 'status' => 'live'],
        'configuracion' => ['label' => 'Configuración institucional', 'icon' => 'settings', 'group' => 'Administración', 'status' => 'preview'],
        'personalizacion' => ['label' => 'Personalización visual', 'icon' => 'palette', 'group' => 'Administración', 'status' => 'preview'],
    ],
];
