<?php

return [
    'backup_password' => env('CLINIC_BACKUP_PASSWORD'),

    // Verificación en dos pasos obligatoria para los roles marcados con 'two_factor' => true en config/admin.php.
    // Sólo debe desactivarse en desarrollo local o en pruebas automatizadas.
    'two_factor' => [
        'enforced' => (bool) env('TWO_FACTOR_ENFORCED', true),
        'issuer' => env('TWO_FACTOR_ISSUER', 'Centro Médico Prado Gómez'),
    ],

    // Documentos clínicos (informes de laboratorio y documentos del paciente).
    'documents' => [
        'disk' => 'local',            // privado: storage/app/private (nunca accesible por URL directa)
        'max_kb' => 10240,            // 10 MB
    ],

    // Laboratorio: la persona que carga el informe no puede validarlo (principio de los cuatro ojos).
    'lab' => [
        'distinct_validator' => (bool) env('LAB_DISTINCT_VALIDATOR', true),
    ],
];
