<?php

/*
| Interoperabilidad sanitaria · ESTRUCTURA PREPARATORIA
|
| Ninguna integración está activa. No existen endpoints, credenciales ni
| especificaciones oficiales cargadas. La conexión con PRAS (MSP Ecuador)
| sólo podrá desarrollarse con documentación técnica oficial, autorización
| expresa y requerimientos confirmados del establecimiento.
|
| No agregar URLs o credenciales "de prueba" inventadas.
*/
return [
    'pras' => [
        'enabled' => false,                        // Bloqueado por diseño en esta etapa.
        'status' => 'pending_authorization',
        'status_label' => 'Pendiente de autorización y configuración oficial',
        'endpoint' => null,                        // Pendiente: documentación oficial del MSP.
        'establishment_code' => null,              // Pendiente: código oficial del establecimiento.
        'auth_method' => null,                     // Pendiente: mecanismo definido por el MSP.
        'standard' => null,                        // Pendiente: formato oficial (por confirmar).
    ],

    'gateway' => \App\Interoperability\Gateways\DisabledGateway::class,
];
