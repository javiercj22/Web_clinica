<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\Post;
use App\Models\Professional;
use App\Models\Promotion;
use App\Models\Specialty;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Contenido DEMOSTRATIVO del prototipo V0.1.
 * - Las áreas provienen del catálogo preliminar del documento maestro (pendiente de confirmación).
 * - No se inventan nombres de profesionales, precios, credenciales ni estadísticas.
 * - Todas las fotografías son ilustrativas (Unsplash) y NO corresponden al centro.
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $img = fn (string $n) => "images/demo/{$n}.jpg";

        $specialties = [
            ['Medicina general', 'medicina', 'stethoscope', 'medicina-general', 'Consulta de valoración, prevención y seguimiento para todas las edades.', true],
            ['Pediatría', 'medicina', 'baby', 'consulta', 'Acompañamiento del crecimiento y la salud de niñas, niños y adolescentes.', true],
            ['Emergencias', 'medicina', 'siren', 'sala-procedimientos', 'Atención de urgencias. Horario y cobertura 24 horas pendientes de confirmación.', false],
            ['Laboratorio clínico', 'diagnostico', 'flask-conical', 'laboratorio', 'Exámenes de laboratorio de apoyo al diagnóstico médico.', true],
            ['Odontología', 'odontologia', 'smile', 'odontologia', 'Cuidado integral de la salud bucal: prevención, diagnóstico y tratamiento.', true],
            ['Ortodoncia', 'odontologia', 'smile-plus', 'imagen-dental', 'Corrección de la posición dental y de la mordida.', false],
            ['Salud de la mujer', 'medicina', 'venus', 'consulta', 'Atención médica orientada a cada etapa de la vida de la mujer.', true],
            ['Salud mental', 'cuidado', 'brain', 'acompanamiento', 'Espacio de escucha y orientación profesional para el bienestar emocional.', true],
            ['Traumatología', 'medicina', 'bone', 'traumatologia', 'Valoración de lesiones de huesos, articulaciones y músculos.', true],
            ['Atención a domicilio', 'cuidado', 'house-plus', 'enfermeria', 'Servicios de salud en la comodidad del hogar, según disponibilidad.', false],
            ['Sueroterapia', 'cuidado', 'droplets', 'hospitalizacion', 'Terapias de hidratación bajo indicación y supervisión médica.', false],
            ['Farmacia', 'cuidado', 'pill', 'farmacia', 'Dispensación de medicamentos con orientación sobre su uso adecuado.', false],
            ['Salud del adulto mayor', 'medicina', 'hand-heart', 'adulto-mayor', 'Atención integral que promueve autonomía y calidad de vida.', true],
            ['Estudios de fertilidad', 'diagnostico', 'heart-pulse', 'laboratorio-analisis', 'Orientación y estudios iniciales para la planificación familiar.', false],
            ['Estética dental', 'odontologia', 'sparkles', 'odontologia-consultorio', 'Tratamientos para mejorar la armonía y apariencia de la sonrisa.', false],
            ['Enfermería', 'cuidado', 'syringe', 'enfermeria', 'Procedimientos de enfermería y cuidados con calidez profesional.', false],
        ];

        foreach ($specialties as $i => [$name, $cat, $icon, $image, $summary, $featured]) {
            Specialty::updateOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'category' => $cat,
                'icon' => $icon,
                'image' => $img($image),
                'summary' => $summary,
                'description' => "Texto demostrativo para {$name}. Aquí el centro describirá el alcance del servicio, a quién está dirigido, cómo prepararse para la consulta y los profesionales que lo atienden. El contenido definitivo se cargará desde el panel administrativo una vez confirmado.",
                'highlights' => ['Atención personalizada', 'Orientación clara antes y después de la consulta', 'Solicitud de cita en línea'],
                'is_featured' => $featured,
                'is_demo' => true,
                'sort' => $i,
            ]);
        }

        $ids = Specialty::pluck('id', 'slug');
        $pros = [
            ['profesional-01', 'medicina-general'],
            ['profesional-02', 'pediatria'],
            ['profesional-03', 'traumatologia'],
            ['profesional-04', 'salud-de-la-mujer'],
            ['equipo-medico', 'odontologia'],
            ['enfermeria', 'enfermeria'],
        ];
        foreach ($pros as $i => [$photo, $slug]) {
            Professional::updateOrCreate(['sort' => $i, 'is_demo' => true], [
                'specialty_id' => $ids[$slug],
                'name' => 'Profesional '.str_pad($i + 1, 2, '0', STR_PAD_LEFT),
                'title' => 'Nombre y credenciales por confirmar',
                'bio' => 'Perfil demostrativo. Aquí se presentará la formación, experiencia y enfoque de atención del profesional, con información verificada por el centro.',
                'photo' => $img($photo),
            ]);
        }

        $promos = [
            ['Chequeo preventivo familiar', 'medicina-general', 'consulta'],
            ['Jornada de salud bucal', 'odontologia', 'odontologia-consultorio'],
            ['Campaña de exámenes de laboratorio', 'laboratorio-clinico', 'muestras-laboratorio'],
        ];
        foreach ($promos as [$title, $slug, $image]) {
            Promotion::updateOrCreate(['title' => $title], [
                'specialty_id' => $ids[$slug],
                'summary' => 'Campaña de ejemplo para mostrar cómo se publicarán las promociones vigentes. Condiciones, precio y fechas por confirmar.',
                'image' => $img($image),
                'price' => null,
                'is_demo' => true,
            ]);
        }

        $posts = [
            ['¿Cada cuánto debo hacerme un chequeo médico?', 'Prevención', 'medicina-general'],
            ['Cuidado bucal en niños: hábitos que hacen la diferencia', 'Odontología', 'odontologia'],
            ['Cómo prepararte para tus exámenes de laboratorio', 'Diagnóstico', 'muestras-laboratorio'],
            ['Bienestar emocional: señales para pedir ayuda', 'Salud mental', 'acompanamiento'],
        ];
        foreach ($posts as $i => [$title, $cat, $image]) {
            Post::updateOrCreate(['slug' => Str::slug($title)], [
                'title' => $title,
                'category' => $cat,
                'excerpt' => 'Artículo demostrativo. El contenido final será redactado o revisado por profesionales del centro antes de publicarse.',
                'body' => "<p>Este es un artículo de demostración que muestra el formato de lectura del blog de salud.</p><p>El texto definitivo deberá ser elaborado o validado por un profesional de la salud del centro. La información publicada en el blog es orientativa y no reemplaza una consulta médica.</p><h2>Estructura sugerida</h2><p>Introducción, recomendaciones prácticas, cuándo acudir a consulta y fuentes de referencia.</p>",
                'image' => $img($image),
                'reading_minutes' => 3 + $i,
                'published_at' => now()->subDays(4 + $i * 6),
                'is_demo' => true,
            ]);
        }

        $faqs = [
            ['¿Necesito crear una cuenta para solicitar una cita?', 'No. La solicitud de cita se realiza completando un formulario breve, sin registro.'],
            ['¿La solicitud en línea confirma mi cita?', 'No. La solicitud queda pendiente hasta que el personal del centro verifique la disponibilidad y se comunique con usted para confirmarla.'],
            ['¿Qué datos se solicitan?', 'Únicamente datos de contacto para gestionar su solicitud. No se solicitan diagnósticos ni historia clínica a través de la web.'],
            ['¿Qué hago ante una emergencia?', 'Ante una emergencia, acuda al servicio de emergencias más cercano o llame al 911. Los canales de emergencia del centro se publicarán cuando sean confirmados.'],
            ['¿Cuáles son los horarios de atención?', 'Los horarios oficiales se publicarán próximamente en la sección de contacto.'],
        ];
        foreach ($faqs as $i => [$q, $a]) {
            Faq::updateOrCreate(['question' => $q], ['answer' => $a, 'sort' => $i]);
        }

        $gallery = [
            ['Recepción', 'Áreas comunes', 'recepcion'],
            ['Consultorio', 'Consultorios', 'consultorio'],
            ['Consultorio odontológico', 'Odontología', 'odontologia-consultorio'],
            ['Laboratorio', 'Diagnóstico', 'laboratorio-analisis'],
            ['Sala de procedimientos', 'Procedimientos', 'sala-procedimientos'],
            ['Área de observación', 'Hospitalización', 'hospitalizacion'],
            ['Tecnología de apoyo', 'Equipamiento', 'tecnologia'],
            ['Farmacia', 'Farmacia', 'farmacia'],
        ];
        foreach ($gallery as $i => [$title, $area, $image]) {
            GalleryImage::updateOrCreate(['title' => $title], ['area' => $area, 'image' => $img($image), 'sort' => $i]);
        }
    }
}
