# Guía de puesta en producción

El sitio institucional, el panel del personal y el portal de pacientes comparten una instalación de Laravel 12 y Livewire 3. Esta guía prepara un despliegue futuro sujeto a autorización.

## 1. Requisitos del servidor

- PHP 8.2 o superior con las extensiones `pdo_mysql` (o `pdo_sqlite`), `mbstring`, `openssl`, `gd` (con WebP), `zip`, `intl` y `fileinfo`.
- Composer 2 y Node.js 22.12 o superior para compilar los recursos. Verificar extensiones con `composer check-platform-reqs`. El respaldo requiere ZipArchive con cifrado AES-256.
- MySQL 8 / MariaDB 10.6, o SQLite para un sitio pequeño.
- Certificado HTTPS (Let's Encrypt u otro). **El sitio no debe publicarse sin HTTPS.**
- Acceso a `cron` y a un proceso permanente (Supervisor, systemd o el que ofrezca el hosting) para la cola de correos.

## 2. Archivo `.env` de producción

Copia `.env.example` a `.env` y cambia, como mínimo:

| Variable | Valor en producción |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (nunca `true`: mostraría datos internos) |
| `APP_URL` | `https://dominio-del-centro` |
| `APP_KEY` | generar con `php artisan key:generate` |
| `DB_*` | datos de la base de datos de producción |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_ENCRYPT` | `true` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | proveedor de correo real (SMTP, Amazon SES, Postmark…) |
| `MAIL_FROM_ADDRESS` | un correo del dominio del centro (p. ej. `citas@dominio`) |
| `QUEUE_CONNECTION` | `database` |
| `TWO_FACTOR_ENFORCED`, `LAB_DISTINCT_VALIDATOR` | Ambas en `true` |
| `CLINIC_BACKUP_PASSWORD` | Clave aleatoria independiente de 20 o más caracteres, custodiada fuera del servidor |
| `APP_TIMEZONE` | `America/Guayaquil` |
| `CLINIC_NOTIFY_EMAIL` | correo que recibe los avisos de citas y mensajes (también editable en el panel) |
| `SITE_INDEXABLE` | `false` hasta la publicación oficial; `true` para aparecer en Google |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | cuenta del primer administrador (contraseña de al menos 10 caracteres con letras y números) |

El archivo `.env` nunca se sube a git.

## 3. Instalación

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate          # sólo la primera vez
php artisan migrate --force
php artisan storage:link
php artisan optimize              # cachea configuración, rutas y vistas
```

Después de cada actualización del código: `git pull`, `composer install --no-dev -o`, `npm ci && npm run build`, `php artisan migrate --force` y `php artisan optimize`.

El servidor web debe apuntar solo a public/. Provisionar la primera cuenta privilegiada en un entorno controlado, sin importar contenido de demostración. Evitar el seeder general en producción. Conservar APP_KEY y las claves de cada generación de respaldos en un gestor de secretos independiente. No regenerar APP_KEY al actualizar ni al recuperar.

## 4. Tareas en segundo plano

El planificador ejecuta la copia a las 02:30, la limpieza a las 03:15 y los recordatorios cada hora entre las 08:00 y las 19:00. Antes de configurar cron, aprobar la conservación y comprobar el alcance con `php artisan clinic:purge-personal-data --dry-run`. La limpieza elimina mensajes antiguos y anonimiza campos de solicitudes, pero conserva la relación con la ficha.

```
* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

**Cola de correos** (proceso permanente, reiniciado tras cada despliegue con `php artisan queue:restart`):

```
php artisan queue:work --tries=3 --max-time=3600
```

Sin este proceso quedan en espera los avisos internos y los correos. Supervisar la cola y `php artisan queue:failed`. No habilitar entrega externa sin verificar el dominio y el proveedor. Evitar registrar cuerpos de correo, tokens de activación y recuperación o parámetros privados en los logs del servidor.

## 5. Copias de seguridad

- `php artisan clinic:backup` crea `storage/app/private/backups/respaldo-FECHA.zip` con la base, imágenes públicas, documentos de pacientes e informes. Conserva las últimas 14 copias de manera predeterminada. En producción rechaza la ejecución sin clave. En local, sin clave, el ZIP queda sin cifrar. Los nombres de entrada pueden ser visibles incluso con cifrado. Proteger el directorio, el volumen y los archivos temporales. MySQL requiere mysqldump.
- **Copia esos archivos fuera del servidor** (almacenamiento del proveedor, otro servidor o la nube). Una copia que sólo existe en el mismo servidor no protege ante su pérdida.

### Recuperación en un entorno aislado

1. Detener escrituras, tareas y salidas de correo en el entorno de recuperación. Conservar intacto el origen y verificar la copia con la clave correspondiente.
2. Extraer en una carpeta privada temporal. Restaurar db-*.sqlite en una base nueva o importar db-*.sql en un esquema vacío. Comprobar la integridad y las relaciones.
3. Copiar uploads/ a storage/app/public/ y private/ a storage/app/private/. Restablecer permisos mínimos y configurar la APP_KEY original.
4. Instalar la misma revisión del código, revisar `php artisan migrate:status` y validar recuentos, acceso por roles, descifrado e integridad de documentos. Revisar las colas y sesiones restauradas antes de habilitar el servicio.
5. Registrar duración y evidencia de recuperación. Cambiar de entorno solo tras comprobar los resultados y contar con autorización.

## 6. Comprobaciones

- `https://dominio/up` debe responder 200 (monitorización de disponibilidad).
- `composer audit` y `npm audit` sin vulnerabilidades antes de cada publicación.
- `php artisan test` en verde.

## 7. Lista de publicación

- [ ] Datos de contacto, horarios y mapa cargados en **Configuración**.
- [ ] Horario de atención para citas confirmado en **Horarios** (el actual es una propuesta).
- [ ] Profesionales, fotos, especialidades, servicios y precios reales; contenido de ejemplo retirado.
- [ ] Aviso de privacidad y plazos de conservación validados por la asesoría legal.
- [ ] Decisión sobre el anuncio de emergencias 24 h.
- [ ] Correo de avisos configurado y probado (enviar una cita de prueba y borrarla).
- [ ] Contraseña del administrador cambiada y cuentas del personal creadas con su rol.
- [ ] `APP_DEBUG=false`, HTTPS activo, cron y cola en marcha, copia de seguridad fuera del servidor.
- [ ] `SITE_INDEXABLE=true` y envío de `https://dominio/sitemap.xml` a Google Search Console.

## 8. Fuera del alcance actual

PRAS sigue reservado. Antes de utilizar datos reales se requiere revisión jurídica y sanitaria en Ecuador, evaluación de riesgos, pruebas del proveedor de correo y simulacro de recuperación en la infraestructura seleccionada. Consultar [validación y pendientes](VALIDACION.md).
