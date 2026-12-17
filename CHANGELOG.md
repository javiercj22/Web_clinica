# Registro de cambios

Formato: versiones por etapa de desarrollo. Todos los datos usados en pruebas y demostraciones son ficticios.

## [Sin publicar] — Demostración al cliente

- Datos clínicos y de laboratorio ficticios (`DemoClinicalSeeder`): 8 pacientes, citas en todos los estados
  (incluida una cita confirmada para hoy), atenciones cerradas, órdenes en cada etapa del laboratorio,
  informes PDF marcados «sin valor clínico» y una cuenta activa del portal.
- Cuentas de demostración por rol (médico, laboratorio, validación, recepción); sólo pueden iniciar sesión
  si se define `DEMO_STAFF_PASSWORD` en `.env`. El seeder no se ejecuta en producción.
- Dashboard: indicador «Profesionales activos» y período «Mes actual».
- Inicio personalizado del médico: saludo con su nombre, agenda del día con «Iniciar atención»,
  próxima cita, borradores, controles programados y resultados recientes de sus pacientes.
- Corrección: al ingresar al portal ya no se redirige a una página del panel guardada en la sesión.
- Corrección: el administrador inicial del seeder se crea como superadministrador.

## Fase 8 — Validación y documentación

- Prueba de restauración de copias de seguridad, exportación a Excel y buzón privado.
- Documentación: `docs/SISTEMA.md` (arquitectura, diagrama entidad-relación, matriz de permisos),
  `docs/VALIDACION.md` (resultados reales), `docs/DESPLIEGUE.md` y `README.md`.

## Fase 7 — Diseño, optimización y seguridad

- Integridad de documentos, avisos cifrados, respaldo privado cifrado (AES-256) y ajustes móviles.
- Cabeceras de seguridad también en peticiones de Livewire.

## Fase 6 — Reportes y notificaciones

- Reportes por rol (pacientes, citas, atenciones, profesional, especialidad, laboratorio, exámenes,
  resultados pendientes y publicados) con filtros y exportación a PDF y XLSX registrada en la bitácora.
- Actividad mensual en el dashboard según el perfil; buzón de avisos del portal y recordatorios de citas.
- Módulo «Arquitectura del sistema» actualizado con la estructura real.

## Fase 5 — Portal privado de pacientes

- Cuentas separadas del personal, activación por invitación con identidad verificada, recuperación de
  contraseña, cambio de correo verificado y cierre de sesiones en otros dispositivos.
- Resultados sólo propios (o de representados verificados) y sólo validados y publicados.

## Fase 4 — Laboratorio

- Catálogo, órdenes, muestras, flujo de 7 estados, informes PDF privados con versiones, validación por una
  persona distinta de quien carga, publicación, revocación y registro de accesos.

## Fase 3 — Atenciones e historial clínico

- Atenciones con contenido cifrado, cierre y correcciones con motivo y versión anterior conservada.
- Historial clínico sólo para médicos con relación asistencial; acceso excepcional justificado y auditado.

## Fase 2 — Pacientes

- Entidad central con N.º de historia, cédula validada, detección de duplicados y ficha con actividad.

## Fase 1 — Roles y seguridad

- 7 roles del personal con permisos por acción y verificación en dos pasos (TOTP) para perfiles privilegiados.

## Pendiente antes de producción

- Corregir 3 avisos del portal: límite de intentos por cuenta, tiempo de respuesta constante al iniciar
  sesión y controles adicionales al registrar representantes legales.
- Revisión jurídica y sanitaria; contenido institucional y fotografías definitivas; PRAS en una etapa futura.
