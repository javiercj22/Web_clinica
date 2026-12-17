<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Almacenamiento de documentos clínicos en el disco PRIVADO (storage/app/private), nunca en public/.
 * Verifica el contenido real del archivo (no sólo la extensión), calcula su huella SHA-256 y
 * rechaza PDF con contenido activo (JavaScript, acciones automáticas o archivos incrustados).
 */
class DocumentStore
{
    public const PDF = ['application/pdf'];

    public const PDF_OR_IMAGE = ['application/pdf', 'image/jpeg', 'image/png'];

    /** Reglas de validación de Laravel para la carga. */
    public static function rules(bool $imagesAllowed = false): array
    {
        return ['required', 'file', 'max:'.config('security.documents.max_kb', 10240), $imagesAllowed ? 'mimes:pdf,jpg,jpeg,png' : 'mimes:pdf'];
    }

    /** @return array{path:string, mime:string, size:int, sha256:string, original_name:string} */
    public static function store(UploadedFile $file, string $folder, array $allowed = self::PDF, string $field = 'file'): array
    {
        $bytes = (string) file_get_contents($file->getRealPath());
        $mime = self::sniff($bytes);
        if (! $mime || ! in_array($mime, $allowed, true)) {
            throw ValidationException::withMessages([$field => 'El archivo no es un '.($allowed === self::PDF ? 'PDF' : 'PDF o imagen').' válido.']);
        }
        if ($mime === 'application/pdf' && self::pdfHasActiveContent($bytes)) {
            throw ValidationException::withMessages([$field => 'El PDF contiene elementos activos (scripts o archivos incrustados) y no se admite. Expórtalo de nuevo como PDF estándar.']);
        }
        $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$mime];
        $path = trim($folder, '/').'/'.now()->format('Y/m').'/'.Str::uuid().'.'.$ext;
        if (! Storage::disk(config('security.documents.disk', 'local'))->put($path, $bytes)) {
            throw ValidationException::withMessages([$field => 'No se pudo guardar el archivo privado. Vuelve a intentarlo.']);
        }

        return [
            'path' => $path,
            'mime' => $mime,
            'size' => strlen($bytes),
            'sha256' => hash('sha256', $bytes),
            'original_name' => Str::limit(preg_replace('/[^\w.\- ()áéíóúñÁÉÍÓÚÑ]/u', '_', $file->getClientOriginalName()), 190, ''),
        ];
    }

    public const INFLATE_LIMIT = 20_000_000;   // bytes descomprimidos en total (protección contra «bombas» de compresión)

    /**
     * Busca contenido activo en el PDF: en el texto plano, en los nombres con escapes hexadecimales (#4A → J)
     * y dentro de los flujos comprimidos (FlateDecode, incluidos los object streams). Es una defensa en
     * profundidad: los informes sólo los carga personal autenticado y se sirven con cabeceras restrictivas.
     */
    public static function pdfHasActiveContent(string $bytes): bool
    {
        if (self::scanForActive($bytes)) {
            return true;
        }
        if (! preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $bytes, $m)) {
            return false;
        }
        $budget = self::INFLATE_LIMIT;
        foreach (array_slice($m[1], 0, 500) as $raw) {
            $inflated = self::inflateCapped($raw, $budget);
            if ($inflated === null) {
                return true;   // excede el límite: se rechaza por precaución
            }
            if ($inflated !== '' && self::scanForActive($inflated)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Descompresión incremental con tope global. Devuelve null si se supera el presupuesto (se rechaza),
     * o lo descomprimido (también la parte obtenida antes de un error, que igualmente se analiza).
     * El presupuesto se descuenta en cada bloque, incluidos los intentos fallidos.
     */
    private static function inflateCapped(string $raw, int &$budget): ?string
    {
        $best = '';
        foreach ([ZLIB_ENCODING_DEFLATE, ZLIB_ENCODING_RAW] as $encoding) {
            $ctx = @inflate_init($encoding);
            if (! $ctx) {
                continue;
            }
            $out = '';
            $failed = false;
            foreach (str_split($raw, 1024) as $piece) {
                $chunk = @inflate_add($ctx, $piece, ZLIB_SYNC_FLUSH);
                if ($chunk === false) {
                    $failed = true;
                    break;
                }
                $out .= $chunk;
                $budget -= strlen($chunk);
                if ($budget < 0) {
                    return null;
                }
            }
            // Se analiza la salida de TODOS los intentos (completos o parciales), no sólo la más larga.
            $best .= $out."\n";
            if (! $failed && $out !== '') {
                break;
            }
        }

        return $best;
    }

    private static function scanForActive(string $chunk): bool
    {
        $decoded = preg_replace_callback('/#([0-9A-Fa-f]{2})/', fn ($h) => chr(hexdec($h[1])), $chunk);

        return (bool) preg_match('#/\s*(JavaScript|JS|Launch|EmbeddedFile|EmbeddedFiles|OpenAction|AA|RichMedia|XFA|SubmitForm|ImportData|GoToR|GoToE)\b#i', (string) $decoded);
    }

    /** Tipo real por los primeros bytes (firma del archivo). */
    public static function sniff(string $bytes): ?string
    {
        return match (true) {
            str_starts_with($bytes, '%PDF-') => 'application/pdf',
            str_starts_with($bytes, "\xFF\xD8\xFF") => 'image/jpeg',
            str_starts_with($bytes, "\x89PNG\r\n\x1A\n") => 'image/png',
            default => null,
        };
    }

    /** Respuesta segura para ver (inline) o descargar un documento privado. */
    public static function response(string $path, string $mime, string $downloadName, bool $inline, string $sha256)
    {
        $disk = Storage::disk(config('security.documents.disk', 'local'));
        abort_unless($disk->exists($path), 404);

        $bytes = $disk->get($path);
        abort_unless(is_string($bytes) && hash_equals($sha256, hash('sha256', $bytes)), 409, 'No se pudo verificar la integridad del documento.');

        return response($bytes, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.addcslashes(Str::ascii($downloadName), '"\\').'"',
            'Cache-Control' => 'no-store, private, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; object-src 'self'; frame-ancestors 'self'",
        ]);
    }
}
