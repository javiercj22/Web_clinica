# Guía técnica y de uso

## Arquitectura

El sitio, el panel y el portal comparten una aplicación Laravel. Las rutas se definen en `routes/web.php`. Blade y Livewire presentan los módulos. El personal utiliza la guardia web y las cuentas del portal utilizan patient. Los middleware revisan la sesión y el estado de la cuenta. El panel aplica las acciones de `config/admin.php` con Gates y validación de cada operación de Livewire. ClinicalAccess y los filtros visibleTo delimitan los registros.

Los modelos Eloquent y migraciones versionadas bajo database/migrations definen la persistencia. DocumentStore guarda los archivos en el disco local privado y coteja la huella SHA-256 antes de devolverlos. El enlace público de almacenamiento solo apunta a storage/app/public. El historial de actividad y document_access_logs permiten rastrear operaciones y accesos. Mantener el almacenamiento privado cifrado también a nivel de volumen.

## Relaciones principales

```mermaid
erDiagram
    specialties ||--o{ professionals : agrupa
    professionals ||--o{ professional_schedules : atiende
    professionals o|--o{ users : perfil
    professionals o|--o{ appointment_requests : recibe
    patients o|--o{ appointment_requests : vincula
    appointment_requests ||--o{ appointment_status_changes : cambios
    patients ||--o{ medical_encounters : recibe
    appointment_requests o|--o{ medical_encounters : origina
    professionals ||--o{ medical_encounters : atiende
    medical_encounters ||--o{ encounter_revisions : revisiones
    patients ||--o{ patient_documents : documentos
    medical_encounters o|--o{ lab_orders : solicita
    patients ||--o{ lab_orders : ordenes
    lab_orders ||--|{ lab_order_items : incluye
    lab_exams ||--o{ lab_order_items : define
    lab_orders ||--o{ lab_samples : muestras
    lab_samples o|--o{ lab_order_items : asignacion
    lab_order_items ||--o{ lab_result_documents : versiones
    lab_order_items ||--o{ lab_status_changes : estados
    patients ||--o| patient_accounts : cuenta
    patients ||--o{ patient_guardians : representado
    patients ||--o{ patient_guardians : representante
    patient_accounts ||--o{ notifications : recibe
    users o|--o{ audit_logs : personal
    patient_accounts o|--o{ audit_logs : portal
    patients o|--o{ document_access_logs : accesos
```

## Matriz operativa

| Perfil | Ámbito | Reportes | Segundo factor obligatorio |
|---|---|---|---|
| Superadministrador | Administración, usuarios, configuración, roles, auditoría y arquitectura. Acceso administrativo a pacientes y laboratorio | Nueve, con descargas | Sí |
| Administrador | Operación, usuarios con restricciones, contenido, citas, pacientes y catálogo | Nueve, con descargas | Sí |
| Médico | Citas propias, pacientes, historial con relación asistencial, atenciones y órdenes | Ocho, de su ámbito y sin exportación | Sí |
| Laboratorio | Catálogo, órdenes, muestras, procesamiento y carga de PDF | Cuatro de laboratorio con descargas | Sí |
| Validador | Revisión, validación, publicación y revocación de informes | Cuatro de laboratorio con descargas | Sí |
| Recepción | Agenda, mensajes, datos administrativos, invitaciones y creación de órdenes | Sin acceso | No |
| Editor | Contenido médico e institucional | Sin acceso | No |
| Paciente | Portal propio y representados con autorización vigente | Solo documentos y resultados habilitados | No |

La administración consulta estadísticas agregadas sin obtener permiso automático para leer el historial ni los PDF. La descarga de reportes y la de documentos tienen permisos distintos. La ficha de un paciente permite revisar la relación asistencial, y la apertura excepcional de atención exige justificación registrada. El panel de arquitectura es exclusivo del superadministrador.

## Flujos

1. La web publica contenidos, especialidades, profesionales y servicios. La agenda recoge solicitudes con disponibilidad y el contacto conserva mensajes. Recepción revisa, confirma o reprograma y vincula la solicitud con la ficha correcta.
2. Pacientes centraliza identificación, duplicados, estado, contacto y actividad. Las atenciones se guardan como borrador y se cierran. Las correcciones conservan revisiones. El profesional registra los datos clínicos.
3. Laboratorio crea una orden con exámenes. Cada ítem pasa de registrado a muestra recibida, procesamiento, pendiente de validación, validado y publicado. LabWorkflow controla cancelación, rechazo, revocación y corrección. Una nueva versión necesita validación independiente.
4. El paciente activa la cuenta mediante la invitación y los datos de verificación. Puede consultar citas, exámenes, documentos y avisos, actualizar su perfil de acceso y cerrar otras sesiones. La descarga de un resultado exige titularidad o representación autorizada, publicación, validación e informe vigente.
5. Para avisos administrativos, abrir la ficha, seleccionar Portal y representantes e introducir un mensaje sin datos clínicos. Lo reciben las cuentas habilitadas del paciente y sus representantes verificados. La acción requiere permiso de invitación.

## Indicadores y reportes

DashboardActivity agrupa en SQL la actividad de 3, 6 o 12 meses naturales incluido el actual. Pacientes muestra el total histórico y profesionales el total activo. Programadas suma confirmadas y reprogramadas. El laboratorio refleja el estado actual de los exámenes solicitados en el período. Las tarjetas de visitas y solicitudes recibidas usan su propia ventana de 30 días. La serie semanal usa la recepción de la solicitud.

ActivityReport comparte la consulta de pantalla y descarga. Seleccionar tipo, ajustar fechas inclusivas y filtros aplicables, y pulsar Aplicar filtros. PDF utiliza Dompdf y Excel utiliza PhpSpreadsheet con texto explícito para evitar fórmulas procedentes de nombres. El servidor limita el intervalo a 12 meses, la salida a 2.000 grupos y las descargas a diez por minuto. Reducir el intervalo si se alcanza el límite.

| Reporte | Qué cuenta y fecha utilizada |
|---|---|
| Pacientes | Altas por estado y mes de registro |
| Citas | Solicitudes por estado y fecha agendada |
| Atenciones, por profesional, por especialidad | Atenciones cerradas por fecha de atención y agrupación seleccionada |
| Laboratorio | Órdenes por fecha de solicitud y estado |
| Exámenes | Ítems por examen, estado y fecha de solicitud |
| Pendientes | Ítems solicitados sin publicar, excluyendo cancelados, incluidos los validados sin publicar |
| Publicados | Ítems actualmente publicados por fecha de publicación |

En laboratorio, la especialidad es la del profesional solicitante. Un médico consulta en reportes las órdenes registradas por él a su propio nombre. Las cifras son agregados del estado vigente, no una reconstrucción histórica de cada transición.

## Notificaciones

PatientNotifier selecciona cuentas activas. PortalNotice verifica otra vez la cuenta y la relación al entregar. Los avisos internos se almacenan en notifications. Los correos de novedades son genéricos. La activación y recuperación usan enlaces personales con vencimiento. Las solicitudes sin ficha vinculada reciben únicamente un aviso genérico si tienen correo.

El planificador evalúa cada hora entre las 08:00 y las 19:00 las citas confirmadas y reprogramadas de mañana. El identificador de paciente, fecha y hora en reminded_slot evita repetir la misma ejecución por cita. El proceso revisa el horario antes de entregar. Revisar fallos de cola, ya que una marca de encolado no garantiza entrega. No se ha activado WhatsApp ni un proveedor externo.
