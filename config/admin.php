<?php

/*
| Módulos del panel administrativo.
| status:  'live'     = funcionalidad real conectada a la base de datos.
|          'preview'  = interfaz demostrativa (datos de ejemplo, sin guardar).
|          'reserved' = reservado para una etapa futura (no operativo).
*/

// Acciones posibles sobre un módulo (principio de mínimo privilegio: cada rol recibe sólo las que necesita).
$all = ['view', 'create', 'update', 'delete', 'manage', 'download'];
$content = ['view', 'create', 'update', 'delete'];

return [
    'actions' => [
        'view' => 'Visualizar',
        'create' => 'Registrar',
        'update' => 'Modificar',
        'delete' => 'Eliminar',
        'validate' => 'Validar',
        'publish' => 'Publicar',
        'download' => 'Descargar',
        'invite' => 'Invitar al portal',
        'manage' => 'Administrar',
    ],

    /*
    | Roles y permisos: módulo => acciones permitidas.
    | El control se aplica en el servidor: rutas (Gate "module"/"perm"), cada acción de Livewire
    | y políticas por registro (p. ej. un médico sólo ve el historial de sus pacientes).
    | La información clínica NO se concede a los perfiles administrativos.
    */
    'roles' => [
        'superadmin' => [
            'label' => 'Superadministrador',
            'description' => 'Gestión total del sistema, usuarios, seguridad y configuración. Sin acceso automático a la información clínica.',
            'two_factor' => true,
            'permissions' => [
                'especialidades' => $content, 'servicios' => $content, 'profesionales' => $content,
                'horarios' => $content, 'citas' => $all, 'mensajes' => $all,
                'pacientes' => ['view', 'create', 'update', 'delete', 'invite', 'manage'],
                'ordenes' => ['view'], 'muestras' => ['view'], 'resultados' => ['view'], 'examenes' => $all,
                'reportes' => ['view', 'download'],
                'promociones' => $content, 'blog' => $content, 'galeria' => $content, 'preguntas' => $content,
                'usuarios' => $all, 'roles' => ['view', 'manage'], 'configuracion' => $all, 'personalizacion' => $all,
                'arquitectura' => ['view'], 'pras' => ['view'],
            ],
        ],
        'admin' => [
            'label' => 'Administrador',
            'description' => 'Gestión operativa: contenido, agenda, datos administrativos de pacientes, catálogo de laboratorio, reportes y usuarios (excepto superadministradores).',
            'two_factor' => true,
            'permissions' => [
                'especialidades' => $content, 'servicios' => $content, 'profesionales' => $content,
                'horarios' => $content, 'citas' => $all, 'mensajes' => $all,
                'pacientes' => ['view', 'create', 'update', 'invite'],
                'ordenes' => ['view'], 'muestras' => ['view'], 'resultados' => ['view'], 'examenes' => $all,
                'reportes' => ['view', 'download'],
                'promociones' => $content, 'blog' => $content, 'galeria' => $content, 'preguntas' => $content,
                'usuarios' => $all, 'roles' => ['view'], 'configuracion' => $all, 'personalizacion' => $all,
            ],
        ],
        'medico' => [
            'label' => 'Médico',
            'description' => 'Atiende pacientes: registra atenciones, consulta el historial clínico de sus pacientes, solicita exámenes y revisa sus resultados.',
            'two_factor' => true,
            'permissions' => [
                'citas' => ['view'],
                'pacientes' => ['view', 'create', 'update'],
                'atenciones' => ['view', 'create', 'update'],
                'historial' => ['view'],
                'ordenes' => ['view', 'create'],
                'resultados' => ['view', 'download'],
                'examenes' => ['view'],
                'reportes' => ['view'],
            ],
        ],
        'laboratorio' => [
            'label' => 'Profesional de laboratorio',
            'description' => 'Recibe muestras, procesa órdenes y carga los informes PDF. No valida ni publica.',
            'two_factor' => true,
            'permissions' => [
                'pacientes' => ['view'],
                'ordenes' => ['view', 'create', 'update'],
                'muestras' => ['view', 'create', 'update'],
                'resultados' => ['view', 'create', 'update', 'download'],
                'examenes' => ['view', 'create', 'update', 'manage'],
                'reportes' => ['view', 'download'],
            ],
        ],
        'validador' => [
            'label' => 'Responsable de validación',
            'description' => 'Valida, publica, corrige y revoca los resultados de laboratorio.',
            'two_factor' => true,
            'permissions' => [
                'pacientes' => ['view'],
                'ordenes' => ['view'],
                'muestras' => ['view'],
                'resultados' => ['view', 'validate', 'publish', 'download'],
                'examenes' => ['view'],
                'reportes' => ['view', 'download'],
            ],
        ],
        'recepcion' => [
            'label' => 'Recepción',
            'description' => 'Gestiona citas, horarios, mensajes, registro administrativo de pacientes, invitaciones al portal y órdenes de laboratorio.',
            'two_factor' => false,
            'permissions' => [
                'citas' => $all, 'horarios' => $content, 'mensajes' => $all,
                'pacientes' => ['view', 'create', 'update', 'invite'],
                'ordenes' => ['view', 'create'],
                'examenes' => ['view'],
            ],
        ],
        'editor' => [
            'label' => 'Editor de contenido',
            'description' => 'Publica especialidades, profesionales, campañas, blog, galería y preguntas frecuentes. Sin acceso a datos de pacientes.',
            'two_factor' => false,
            'permissions' => [
                'especialidades' => $content, 'servicios' => $content, 'profesionales' => $content,
                'promociones' => $content, 'blog' => $content, 'galeria' => $content, 'preguntas' => $content,
            ],
        ],
    ],

    'modules' => [
        'especialidades' => ['label' => 'Especialidades', 'icon' => 'stethoscope', 'group' => 'Contenido médico', 'status' => 'live'],
        'servicios' => ['label' => 'Servicios', 'icon' => 'clipboard-list', 'group' => 'Contenido médico', 'status' => 'live'],
        'profesionales' => ['label' => 'Profesionales', 'icon' => 'users-round', 'group' => 'Contenido médico', 'status' => 'live'],
        'horarios' => ['label' => 'Horarios', 'icon' => 'calendar-clock', 'group' => 'Agenda', 'status' => 'live'],
        'citas' => ['label' => 'Citas médicas', 'icon' => 'calendar-check', 'group' => 'Agenda', 'status' => 'live'],
        'pacientes' => ['label' => 'Pacientes', 'icon' => 'contact-round', 'group' => 'Gestión clínica', 'status' => 'live'],
        'atenciones' => ['label' => 'Atenciones médicas', 'icon' => 'clipboard-plus', 'group' => 'Gestión clínica', 'status' => 'live'],
        'ordenes' => ['label' => 'Órdenes de laboratorio', 'icon' => 'flask-conical', 'group' => 'Laboratorio', 'status' => 'live'],
        'muestras' => ['label' => 'Muestras', 'icon' => 'test-tube', 'group' => 'Laboratorio', 'status' => 'live'],
        'resultados' => ['label' => 'Resultados', 'icon' => 'file-check-2', 'group' => 'Laboratorio', 'status' => 'live'],
        'examenes' => ['label' => 'Catálogo de exámenes', 'icon' => 'list-checks', 'group' => 'Laboratorio', 'status' => 'live'],
        'reportes' => ['label' => 'Reportes', 'icon' => 'chart-column', 'group' => 'Análisis', 'status' => 'live'],
        'promociones' => ['label' => 'Promociones y campañas', 'icon' => 'megaphone', 'group' => 'Comunicación', 'status' => 'live'],
        'blog' => ['label' => 'Blog', 'icon' => 'newspaper', 'group' => 'Comunicación', 'status' => 'live'],
        'galeria' => ['label' => 'Galería', 'icon' => 'images', 'group' => 'Comunicación', 'status' => 'live'],
        'preguntas' => ['label' => 'Preguntas frecuentes', 'icon' => 'circle-help', 'group' => 'Comunicación', 'status' => 'live'],
        'mensajes' => ['label' => 'Mensajes de contacto', 'icon' => 'inbox', 'group' => 'Comunicación', 'status' => 'live'],
        'usuarios' => ['label' => 'Usuarios', 'icon' => 'users', 'group' => 'Administración', 'status' => 'live'],
        'roles' => ['label' => 'Roles y auditoría', 'icon' => 'key-round', 'group' => 'Administración', 'status' => 'live'],
        'configuracion' => ['label' => 'Configuración institucional', 'icon' => 'settings', 'group' => 'Administración', 'status' => 'live'],
        'personalizacion' => ['label' => 'Personalización visual', 'icon' => 'palette', 'group' => 'Administración', 'status' => 'live'],
        'arquitectura' => ['label' => 'Arquitectura del sistema', 'icon' => 'blocks', 'group' => 'Sistema', 'status' => 'live'],
        // PRAS: fuera del alcance de esta etapa (a la espera de información oficial del MSP). Prototipo conservado sin cambios.
        'pras' => ['label' => 'PRAS · MSP Ecuador', 'icon' => 'network', 'group' => 'Sistema', 'status' => 'reserved'],
    ],

    // Permisos internos que no son un módulo del menú (se acceden desde la ficha del paciente).
    'hidden_modules' => ['historial'],
];
