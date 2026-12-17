# Registro de cambios y validación local

**Corte del 17 de diciembre de 2026.** Rama main. Base de partida 1858a8e, fase 5. Entorno Windows con PHP 8.2.12, Laravel 12.77.0, Node 24.14.1 y SQLite. Los ensayos funcionales usan cuentas y documentos ficticios.

## Cambios

| Fase | Entrega |
|---|---|
| 1 a 5, preexistentes | Roles, segundo factor, pacientes, atenciones, revisiones, laboratorio y portal privado |
| 6 · 4517423 | Nueve reportes con filtros y exportaciones PDF y XLSX. Vista de arquitectura actualizada |
| 6 · 87a87e9 | Indicadores por perfil y mes, avisos administrativos, correo genérico y recordatorios por horario. Migración aditiva de reminded_slot e índice por fecha y estado |
| 7 · 684a1d6 | Integridad de documentos, privacidad de respuestas y colas, respaldo de archivos privados, aislamiento de la prueba de copia, actualización de Guzzle y ajustes móviles |
| 8 | Restauración SQLite de prueba, lectura de XLSX, buzón interno, etiquetas de auditoría, recuperación sin correo en la URL y documentación |

## Evidencia

| Comprobación | Resultado observado |
|---|---|
| PHPUnit inicial | 118 pruebas y 850 aserciones aprobadas |
| PHPUnit final | 125 pruebas y 1.011 aserciones aprobadas en 37,133 segundos |
| Migración | Simulación de ALTER TABLE e índice seguida de ejecución en SQLite local. 13 migraciones aplicadas |
| Frontend | npm run build completado. Se regeneraron iconos y recursos de Vite |
| Dependencias | Composer detectó un aviso de Guzzle. Tras actualizar Guzzle a 7.19.1 y PSR-7 a 2.13.8, composer audit --locked y npm audit sin avisos en esta ejecución |
| Exportación | Respuesta PDF descargable con cabecera de archivo PDF. XLSX leído con PhpSpreadsheet y verificación de estado, cantidad y total |
| Avisos | Buzón, lectura, aislamiento por destinatario, suspensión, correo genérico, repetición del planificador, cancelación y cambio de hora |
| Seguridad | Permisos por rol, segundo factor, sesiones, intentos de acceso entre pacientes, documentos ocultos, archivo alterado, publicación y revocación |
| Respaldo | ZIP AES-256 con imágenes, PDF de paciente y laboratorio ficticios. Se comprobó que la lectura sin clave falla. Se extrajo una SQLite de prueba y se verificaron PRAGMA integrity_check y un registro de control |
| Navegador | Edge en modo sin interfaz, con base temporal y solicitudes externas bloqueadas. Inicio, agendar cita, dashboard, reportes, pacientes, órdenes, resultados internos, portal, resultados y documentos del paciente. A 360, 768 y 1440 px las diez páginas dieron HTTP 200 sin desbordamiento horizontal de la página tras corregir 6 px en el dashboard |
| Servidor local | Inicio accesible. Las rutas protegidas de reportes y resultados redirigen al acceso correspondiente sin sesión |

La primera ejecución de la prueba heredada BackupTest usó la carpeta local de respaldos con retención de una copia. La prueba eliminaba su copia al terminar. No se dispone de un inventario previo para confirmar si había respaldos anteriores. La prueba actual usa discos simulados y SQLite en memoria.

## Alcance pendiente

- Validar contenido institucional definitivo, fotografías, permisos efectivos y criterios de aceptación con el personal.
- Realizar revisión jurídica y sanitaria en Ecuador antes de tratar información real. Revisar privacidad, retención, acceso excepcional, representantes y manejo de incidentes. No se acredita certificación ni aprobación regulatoria.
- Probar MySQL y mysqldump si se elige ese motor, SMTP autorizado, operación continua de cola y cron, carga concurrente y recuperación integral en infraestructura objetivo. El correo local sigue en modo log.
- Completar validación de accesibilidad con lectores de pantalla y dispositivos físicos. La comprobación de anchos no cubre todas las interacciones.
- PRAS sigue deshabilitado. No se habilitaron servicios gubernamentales, equipos automáticos de laboratorio, WhatsApp ni un despliegue en producción.
