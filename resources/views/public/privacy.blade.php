@php
    $c = config('clinic');
    $email = $c['contact']['email'];
    $months = $c['retention'];
    $sections = [
        ['responsable', 'Responsable del tratamiento'],
        ['datos', 'Qué datos recopilamos'],
        ['finalidad', 'Para qué los usamos'],
        ['base', 'Base legal'],
        ['destinatarios', 'Con quién se comparten'],
        ['conservacion', 'Cuánto tiempo los conservamos'],
        ['derechos', 'Tus derechos'],
        ['seguridad', 'Seguridad'],
        ['cookies', 'Cookies'],
        ['cambios', 'Cambios a este aviso'],
    ];
@endphp
<x-layouts.public title="Aviso de privacidad" description="Cómo trata el {{ $c['name'] }} los datos personales recibidos a través de su sitio web, conforme a la Ley Orgánica de Protección de Datos Personales del Ecuador.">
    <x-page-hero eyebrow="Privacidad" title="Aviso de privacidad" lead="Cómo tratamos los datos que nos envías por este sitio web, conforme a la Ley Orgánica de Protección de Datos Personales del Ecuador (LOPDP)." />

    <div class="container-x grid gap-12 py-16 lg:grid-cols-[220px_minmax(0,1fr)]">
        <nav aria-label="Contenido del aviso" class="hidden lg:block">
            <ol class="sticky top-28 space-y-2 border-l border-line text-sm">
                @foreach($sections as [$id, $label])
                    <li><a href="#{{ $id }}" class="-ml-px block border-l-2 border-transparent pl-4 text-muted transition hover:border-brand-500 hover:text-ink">{{ $label }}</a></li>
                @endforeach
            </ol>
        </nav>

        <article class="prose-content max-w-3xl">
            <div class="not-prose mb-10 flex gap-3 rounded-2xl border border-amber-300/60 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-400/30 dark:bg-amber-400/10 dark:text-amber-200" role="note">
                <x-icon name="scale" :size="18" class="mt-0.5 shrink-0" />
                <p><strong>Borrador para validación legal.</strong> Este texto refleja el funcionamiento real del sitio, pero debe ser revisado por la asesoría legal del centro antes de su publicación oficial. Última actualización: 16 de diciembre de 2026.</p>
            </div>

            <p>En este sitio <strong>no solicitamos diagnósticos, síntomas, historias clínicas ni ningún dato de salud</strong>. Sólo pedimos los datos de contacto necesarios para responder tu solicitud de cita o tu mensaje.</p>

            <h2 id="responsable">1. Responsable del tratamiento</h2>
            <p>{{ $c['name'] }}@if($c['contact']['address']), con domicilio en {{ $c['contact']['address'] }}@if($c['contact']['city']), {{ $c['contact']['city'] }}@endif @endif. Contacto para asuntos de privacidad: @if($email)<a href="mailto:{{ $email }}">{{ $email }}</a>@else<x-pending label="correo por confirmar" />@endif.</p>

            <h2 id="datos">2. Qué datos recopilamos</h2>
            <ul>
                <li><strong>Solicitud de cita:</strong> nombre y apellido, teléfono, correo electrónico (opcional), especialidad, servicio, profesional, fecha y hora preferidas, y la fecha en que aceptaste este aviso.</li>
                <li><strong>Formulario de contacto:</strong> nombre, correo electrónico, asunto y mensaje.</li>
                <li><strong>Datos técnicos:</strong> la dirección IP se usa de forma temporal para limitar envíos abusivos; no se guarda junto a tu solicitud.</li>
            </ul>
            <p>Te pedimos no incluir información médica en el mensaje de contacto.</p>

            <h2 id="finalidad">3. Para qué los usamos</h2>
            <ul>
                <li>Gestionar tu solicitud de cita: contactarte para confirmarla, reprogramarla o cancelarla.</li>
                <li>Enviarte por correo, si lo proporcionaste, la confirmación de recepción y los cambios de estado de tu cita.</li>
                <li>Responder tus consultas.</li>
                <li>Elaborar estadísticas internas sin datos personales (por ejemplo, número de solicitudes por especialidad).</li>
            </ul>
            <p>No usamos tus datos para publicidad, no los vendemos y no tomamos decisiones automatizadas sobre ti.</p>

            <h2 id="base">4. Base legal</h2>
            <p>Tu <strong>consentimiento</strong>, que otorgas al marcar la casilla del formulario de citas o al enviar el formulario de contacto, y la necesidad de atender la solicitud que nos haces. Puedes retirar tu consentimiento en cualquier momento escribiéndonos; esto no afecta al tratamiento realizado antes.</p>

            <h2 id="destinatarios">5. Con quién se comparten</h2>
            <p>Tus datos sólo los consulta el personal autorizado del centro, cada uno según su función. No se ceden a terceros. Los proveedores de alojamiento web y de envío de correo actúan como encargados del tratamiento, únicamente para prestar ese servicio y con obligación de confidencialidad.</p>
            <p>Los avisos internos que recibe el centro por correo no incluyen tus datos personales: sólo un código y un enlace al panel protegido.</p>

            <h2 id="conservacion">6. Cuánto tiempo los conservamos</h2>
            <ul>
                <li><strong>Solicitudes de cita:</strong> {{ $months['appointments_months'] }} meses desde su recepción. Después se anonimizan automáticamente: se borran nombre, teléfono y correo y sólo queda el dato estadístico.</li>
                <li><strong>Mensajes de contacto:</strong> {{ $months['messages_months'] }} meses desde su recepción. Después se eliminan automáticamente.</li>
            </ul>

            <h2 id="derechos">7. Tus derechos</h2>
            <p>Conforme a la LOPDP puedes ejercer los derechos de <strong>acceso, rectificación y actualización, eliminación, oposición, portabilidad y suspensión del tratamiento</strong>. Escríbenos @if($email)a <a href="mailto:{{ $email }}">{{ $email }}</a> @endif indicando tu nombre, el código de tu solicitud si lo tienes y el derecho que deseas ejercer. Responderemos en un máximo de 15 días. Si no estás conforme con la respuesta, puedes acudir a la Superintendencia de Protección de Datos Personales.</p>

            <h2 id="seguridad">8. Seguridad</h2>
            <p>El sitio usa conexión cifrada (HTTPS). El panel administrativo exige usuario y contraseña, limita los intentos de acceso, asigna permisos por rol y registra cada acción del personal en una bitácora.</p>

            <h2 id="cookies">9. Cookies</h2>
            <p>Sólo usamos cookies técnicas imprescindibles para el funcionamiento del sitio (sesión y protección de formularios) y una preferencia local para el modo claro u oscuro. No usamos cookies publicitarias ni de seguimiento. Para conocer qué páginas se visitan llevamos un contador anónimo por página y día, sin cookies ni direcciones IP; si tu navegador envía la señal «No rastrear», ni siquiera se cuenta tu visita.</p>

            <h2 id="cambios">10. Cambios a este aviso</h2>
            <p>Si modificamos este aviso, publicaremos la nueva versión en esta página con su fecha de actualización.</p>
        </article>
    </div>
</x-layouts.public>
