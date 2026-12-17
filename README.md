# Centro de Especialidades Médicas Prado Gómez

Plataforma Laravel 12, PHP 8.2, Blade, Livewire 3, Tailwind CSS 4, Vite 7 y Chart.js. El entorno local usa SQLite y la zona America/Guayaquil. Trabajar con datos ficticios hasta completar la revisión clínica, jurídica y técnica. PRAS permanece reservado y deshabilitado.

| Entorno | Acceso local |
|---|---|
| Web institucional | [Inicio](http://127.0.0.1:8000/) · [Citas](http://127.0.0.1:8000/agendar-cita) |
| Personal | [Ingresar](http://127.0.0.1:8000/admin/login) · [Dashboard](http://127.0.0.1:8000/admin) · [Reportes](http://127.0.0.1:8000/admin/reportes) |
| Pacientes | [Ingresar](http://127.0.0.1:8000/portal/ingresar) · [Resultados](http://127.0.0.1:8000/portal/resultados) |

## Actualizar una instalación existente

Preservar el archivo de entorno, la clave de Laravel, los archivos privados y la base actual. Verificar el respaldo antes de migrar. Omitir el seeder en instalaciones existentes, pues puede cambiar el rol y la contraseña del administrador.

```powershell
composer install
npm.cmd ci
php artisan migrate:status
php artisan migrate
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8000
```

## Primera instalación local con datos ficticios

Requiere Composer 2, Node 22.12+ y las extensiones de [despliegue](docs/DESPLIEGUE.md). Desde una copia nueva, ejecutar en PowerShell lo siguiente.

```powershell
composer install
npm.cmd ci
Copy-Item .env.example .env
New-Item database/database.sqlite -ItemType File
php artisan key:generate
```

Configurar en privado ADMIN_EMAIL y ADMIN_PASSWORD en .env, además de APP_URL con el puerto correcto. Mantener DB_CONNECTION=sqlite y MAIL_MAILER=log en desarrollo. El registro de correo local puede incluir enlaces de activación. Restringir el acceso y usar solo cuentas ficticias.

```powershell
php artisan migrate --seed
php artisan storage:link
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8000
```

El seeder crea un administrador y contenido de demostración. Los roles privilegiados configuran el segundo factor al entrar. La invitación al portal se inicia desde Pacientes → ficha → Portal y representantes, tras verificar identidad y correo.

### Datos de demostración clínicos y de laboratorio (ficticios)

```bash
php artisan db:seed --class=DemoClinicalSeeder
```

Carga 8 pacientes ficticios, citas en todos los estados (una confirmada para hoy), atenciones cerradas, órdenes en cada etapa del laboratorio con informes PDF «sin valor clínico» y una cuenta activa del portal. No se ejecuta en producción ni duplica datos. Para poder entrar con las cuentas de demostración, define `DEMO_STAFF_PASSWORD` en `.env` antes de ejecutarlo:

| Cuenta | Rol |
|---|---|
| demo.medico@centromedicopg.test | Médico (agenda, atenciones, historial) |
| demo.laboratorio@centromedicopg.test | Laboratorio (muestras, carga de informes) |
| demo.validador@centromedicopg.test | Validación (validar y publicar) |
| demo.recepcion@centromedicopg.test | Recepción (citas, pacientes, órdenes) |
| paciente1@ejemplo.test | Portal del paciente |

## Operación y pruebas

- En otra terminal, iniciar `php artisan queue:work --tries=3` para procesar los avisos. En desarrollo, MAIL_MAILER=log evita el envío por SMTP.
- Para probar solo los recordatorios con datos ficticios, usar `php artisan clinic:reminders`. El planificador completo también ejecuta la política de borrado y respaldos. Revisarla antes de habilitarlo.
- Ejecutar `php vendor/bin/phpunit` para las pruebas con SQLite en memoria. Comprobar dependencias con `composer audit --locked` y `npm.cmd audit`.
- [Arquitectura, relaciones, módulos y permisos](docs/SISTEMA.md)
- [Registro de cambios, pruebas y pendientes](docs/VALIDACION.md)
- [Entorno de producción, respaldo y recuperación](docs/DESPLIEGUE.md)
