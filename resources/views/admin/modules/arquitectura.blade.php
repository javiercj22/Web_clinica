<x-layouts.admin :title="$meta['label']" :meta="$meta">
    <h2 class="mb-5 font-display text-xl font-semibold">Entornos y límites de acceso</h2>
    <div class="grid gap-5 lg:grid-cols-3">
        @foreach([
            ['Web institucional','Contenido publicado, servicios, horarios, solicitudes de cita y contacto.'],
            ['Panel del personal','Usuarios, permisos y verificación en dos pasos. El historial requiere una relación asistencial.'],
            ['Portal del paciente','Cuenta independiente. Acceso propio o mediante representación verificada y vigente.']
        ] as [$title,$text])
            <section class="card p-6"><h3 class="font-semibold text-accent">{{ $title }}</h3><p class="mt-3 text-sm">{{ $text }}</p></section>
        @endforeach
    </div>
    <section class="card mt-6 divide-y divide-line px-6">
        @foreach([
            'Laravel 12 · Livewire 3'=>'Rutas y middleware separados. Autorización por módulo, acción y registro en el servidor.',
            'Gestión médica'=>'Paciente → cita → atención → revisiones. Campos clínicos cifrados y registro de accesos.',
            'Laboratorio'=>'Orden → exámenes → muestras e informes versionados → validación → publicación.',
            'Almacenamiento privado'=>'El servidor verifica permisos antes de entregar cada documento y registra el acceso.',
            'Análisis'=>'Reportes agregados por período y estado. Descargas PDF y Excel según el rol.',
            'Avisos'=>'Cola de notificaciones para el portal y el correo. Recordatorios mediante el planificador.'
        ] as $title=>$text)
            <div class="grid gap-2 py-5 md:grid-cols-3"><h3 class="font-semibold">{{ $title }}</h3><p class="text-sm text-muted md:col-span-2">{{ $text }}</p></div>
        @endforeach
    </section>
</x-layouts.admin>
