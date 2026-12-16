# Guía de puesta en producción

Centro de Especialidades Médicas Prado Gómez: sitio público y panel administrativo (Laravel 12, Livewire 3).

## 1. Requisitos del servidor

- PHP 8.2 o superior con las extensiones `pdo_mysql` (o `pdo_sqlite`), `mbstring`, `openssl`, `gd` (con WebP), `zip`, `intl` y `fileinfo`.
- Composer 2 y Node.js 20 o superior (solo para compilar los recursos).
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
php artisan db:seed --force       # crea el administrador inicial (y contenido de ejemplo)
php artisan storage:link
php artisan optimize              # cachea configuración, rutas y vistas
```

Después de cada actualización del código: `git pull`, `composer install --no-dev -o`, `npm ci && npm run build`, `php artisan migrate --force` y `php artisan optimize`.

> El contenido de ejemplo (profesionales, especialidades, promociones) debe reemplazarse por el real desde el panel antes de publicar.

## 4. Tareas en segundo plano

**Cron** (cada minuto), que ejecuta la limpieza de datos antiguos (03:15) y la copia de seguridad (02:30):

```
* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

**Cola de correos** (proceso permanente, reiniciado tras cada despliegue con `php artisan queue:restart`):

```
php artisan queue:work --tries=3 --max-time=3600
```

Sin este proceso los avisos por correo se quedan en espera y no se envían.

## 5. Copias de seguridad

- `php artisan clinic:backup` crea `storage/app/private/backups/respaldo-FECHA.zip` con la base de datos y las imágenes subidas. Conserva las últimas 14.
- **Copia esos archivos fuera del servidor** (almacenamiento del proveedor, otro servidor o la nube). Una copia que sólo existe en el mismo servidor no protege ante su pérdida.
- Prueba la restauración al menos una vez antes de publicar.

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

Los módulos clínicos (Pacientes, Atenciones, Reportes sanitarios, PRAS/MSP y Arquitectura) siguen en modo demostración. Según el informe de avance, no deben activarse con datos clínicos reales ni conectarse al MSP hasta validar los requisitos técnicos, legales y clínicos y aprobar su alcance.
