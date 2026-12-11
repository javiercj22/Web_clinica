# Centro Médico PG — Plataforma web institucional

**Prototipo V0.1** de la plataforma del Centro de Especialidades Médicas PG.
Documento maestro del alcance: `Propuesta_Web_Centro_Medico_PG_V1.0`.
Idioma: es-EC · Zona horaria: America/Guayaquil.

> Este prototipo es la base de la plataforma definitiva (no es una maqueta desechable).
> No debe desplegarse públicamente sin autorización (las páginas llevan `noindex`).

## Tecnologías
Laravel 12 · PHP 8.2 · Blade · Livewire 3 (incluye Alpine.js) · Tailwind CSS 4 · Vite 7 · Lucide · Chart.js 4 · MySQL (SQLite en desarrollo local) · Poppins + Inter (autoalojadas con @fontsource).

## Instalación
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# Defina ADMIN_EMAIL y ADMIN_PASSWORD en .env (obligatorio para el seeder)
php artisan migrate --seed
php artisan storage:link
npm run build        # o: npm run dev
php artisan serve
```
- Sitio público: http://127.0.0.1:8000
- Panel: http://127.0.0.1:8000/admin (credenciales del `.env`)

**MySQL:** en `.env` cambie `DB_CONNECTION=mysql` y descomente `DB_HOST/DB_PORT/DB_DATABASE=centro_medico_pg/DB_USERNAME/DB_PASSWORD`, cree la base y ejecute `php artisan migrate --seed`.

## Estructura
```
config/clinic.php            Datos institucionales (null = "Por confirmar")
config/admin.php             Módulos del panel y su estado (live / preview)
app/Http/Controllers/        Páginas públicas (Page, Specialty, Blog)
app/Http/Controllers/Admin/  Auth, Dashboard, ModuleController
app/Livewire/                AppointmentWizard, ContactForm, Admin/SpecialtyManager
app/Models/                  Specialty, Professional, Promotion, Post, Faq, GalleryImage
app/Support/DemoData.php     Datos ficticios para interfaces sin datos reales
app/Support/ClinicalDemo.php Pacientes, atenciones, reportes y PRAS ficticios (en memoria, nunca en BD)
app/Interoperability/        Contrato HealthRecordGateway, DisabledGateway, EncounterMapper (borrador)
config/interoperability.php  Estado PRAS (deshabilitado, sin endpoint ni credenciales)
database/seeders/            DemoContentSeeder (contenido demostrativo, is_demo = true)
resources/css/app.css        Sistema de diseño: paleta, tokens claro/oscuro, componentes
resources/views/components/  Componentes reutilizables (layouts, site/*, icon, logo…)
resources/views/public/      Páginas del sitio
resources/views/admin/       Panel (dashboard, módulos, login)
public/images/demo/          Fotografías ILUSTRATIVAS (Unsplash) — reemplazar
```

## Estado de funcionalidades
**Implementado (funcional)**
- Sitio público completo: inicio, nosotros, especialidades (listado con filtro/búsqueda y detalle), equipo, promociones (con vigencia por fechas), instalaciones (galería con visor), blog, contacto, privacidad.
- Contenido servido desde base de datos.
- Modo claro/oscuro persistente, diseño responsive, menú móvil, accesibilidad básica (skip-link, foco visible, ARIA, `prefers-reduced-motion`).
- Autenticación del panel (rutas protegidas, CSRF, límite de 5 intentos/min, regeneración de sesión).
- **Módulo Especialidades**: crear, editar, publicar/ocultar, destacar, eliminar, búsqueda, filtro, paginación y carga de imagen validada (JPG/PNG/WEBP ≤ 2 MB).
- Dashboard: conteo real del contenido publicado.

**Demostrativo (identificado en la interfaz)**
- Asistente de cita de 6 pasos: valida, pero **no guarda datos ni crea citas**; horarios simulados.
- Formulario de contacto: valida, no guarda ni envía.
- Indicadores y gráficos del dashboard, citas, horarios, mensajes, roles, configuración y personalización: datos de ejemplo.
- Profesionales, campañas, artículos y fotografías: contenido demostrativo etiquetado.
- Logotipo provisional.

**Pendiente (Etapa 6)**
- Persistencia de solicitudes (`appointment_requests` ya migrada), disponibilidad real, conflictos de agenda, notificaciones.
- CRUD del resto de módulos (seguir el patrón de `SpecialtyManager`), roles y permisos, configuración editable desde el panel.
- Analítica de visitas, sitemap/SEO, sanitización del editor de blog, aviso de privacidad legal.

## Gestión clínica e interoperabilidad sanitaria (propuesta · V0.2)
Ampliación **demostrativa** para mostrar cómo podría crecer la plataforma. Nada de esta sección guarda información clínica ni se conecta a sistemas externos. El sistema **no está certificado, homologado ni autorizado por el Ministerio de Salud Pública**.

| Módulo (panel) | Qué muestra | Limitaciones |
|---|---|---|
| **Pacientes** `/admin/pacientes` | Listado con buscador, filtros por estado, especialidad y edad; ficha con resumen, historial de atenciones y citas, y pestaña de acceso y privacidad. | 14 pacientes ficticios ("Paciente demo NN"). Identificación y contacto ocultos. Sin alta ni edición. |
| **Atenciones médicas** `/admin/atenciones` | Listado filtrable, detalle (signos vitales, CIE-10) y formulario de 3 pasos con todos los campos preliminares y buscador CIE-10. | Los campos son una **propuesta conceptual** a validar con los médicos y las especificaciones oficiales. El guardado está deshabilitado. No es una historia clínica electrónica. El catálogo CIE-10 es un extracto de ejemplo. |
| **Reportes sanitarios** `/admin/reportes` | KPIs, atenciones por periodo, especialidad, profesional y tipo, reportes pendientes e historial. | Cifras de ejemplo. Los filtros son ilustrativos y la exportación está deshabilitada. |
| **PRAS · MSP Ecuador** `/admin/pras` | Estado de integración, información general, requisitos, configuración futura (bloqueada), cola local, procesados, sincronización, errores, actividad, seguridad y privacidad. | Estado fijo: **"Pendiente de autorización y configuración oficial"**. 0 registros enviados. Sin historial de sincronización. Nunca se simula una conexión exitosa. |
| **Arquitectura y estándares** `/admin/arquitectura` | Diagrama de capas, referencias (HL7, FHIR, CIE-10, HCE, normativa MSP, LOPDP), vista previa del mapeo y hoja de ruta. | Las referencias son material de análisis, no compromisos de cumplimiento. |

**Arquitectura preparada**
- `HealthRecordGateway` es el contrato que debe cumplir cualquier conector futuro. Se resuelve desde `config/interoperability.php`.
- `DisabledGateway` es el único conector existente. No hace conexiones de red y rechaza todo envío con el mensaje de estado pendiente. La prueba `InteroperabilityTest` lo verifica bloqueando cualquier petición HTTP.
- `EncounterMapper` genera un borrador local con nombres provisionales inspirados en FHIR. **No es el formato oficial del PRAS** y nunca se transmite.
- Para integrar de verdad hacen falta, en este orden: documentación técnica oficial, autorización del MSP, el código del establecimiento, la validación clínica de los campos y una evaluación de protección de datos. Solo entonces se crearía un conector real con credenciales en variables de entorno.

**Seguridad contemplada en el diseño:** acceso solo con sesión, roles propuestos (Profesional médico, Responsable de interoperabilidad, Auditor), separación entre datos administrativos y clínicos, minimización de datos, registro de actividad y confidencialidad. En esta etapa los roles y el registro de actividad son visuales: aún no se aplican permisos por rol ni se persiste una bitácora.

## Información pendiente del centro
Logotipo oficial, catálogo de especialidades, profesionales y credenciales, dirección, teléfonos, WhatsApp, correo, horarios, confirmación de emergencias 24 h, Facebook, ubicación en Google Maps, fotografías autorizadas, textos institucionales, precios y campañas.
Se cargan en `.env` (`CLINIC_PHONE`, `CLINIC_WHATSAPP`, `CLINIC_EMAIL`, `CLINIC_ADDRESS`, `CLINIC_CITY`, `CLINIC_MAPS_EMBED_URL`, `CLINIC_FACEBOOK`, `CLINIC_EMERGENCY_24H`) y `config/clinic.php`. Mientras falten, la interfaz muestra "Por confirmar" y el botón de WhatsApp no enlaza a ningún número.

## Registro de decisiones técnicas
| Decisión | Motivo |
|---|---|
| Laravel 12 + Livewire 3 | Estables y compatibles con PHP 8.2 del entorno. |
| Tailwind 4 con tokens CSS (`--page`, `--ink`, `--accent`…) | El modo oscuro cambia variables, no clases duplicadas; paleta centralizada. |
| `#007C91` como acento de texto en modo claro | `#009CAF` no alcanza contraste AA sobre blanco para texto pequeño. |
| SQLite en local | El servicio MySQL de XAMPP no estaba activo; el esquema es compatible con MySQL. |
| Datos institucionales en `config/clinic.php` | Fuente única; migrará a tabla editable en Etapa 6. |
| Campo `is_demo` en el contenido | Distinguir siempre contenido demostrativo del oficial. |
| Fotografías Unsplash descargadas localmente | Licencia libre, funcionan sin conexión, fáciles de reemplazar. |
| Iconos de marca como SVG propio | Lucide no incluye logotipos de redes sociales. |
| Chart.js con importación dinámica | No pesa en el sitio público. |
| Datos clínicos ficticios generados en memoria (`ClinicalDemo`) | No se crean tablas clínicas ni se almacena información sensible antes de validar el modelo. |
| Conector PRAS por contrato + `DisabledGateway` | Permite sustituir el conector sin tocar los módulos; imposible enviar datos por accidente. |
| Sin endpoints ni formatos PRAS en el código | No existe documentación oficial disponible; inventarlos sería engañoso. |
| `MutationObserver` para íconos Lucide | Renderiza los íconos que Alpine inserta dinámicamente (listas filtradas, fichas). |
