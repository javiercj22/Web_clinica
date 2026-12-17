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
        if ($mime === 'application/pdf' && preg_match('#/(JavaScript|JS|Launch|EmbeddedFile|OpenAction|AA|RichMedia|XFA)\b#', $bytes)) {
            throw ValidationException::withMessages([$field => 'El PDF contiene elementos activos (scripts o archivos incrustados) y no se admite. Expórtalo de nuevo como PDF estándar.']);
        }
        $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$mime];
        $path = trim($folder, '/').'/'.now()->format('Y/m').'/'.Str::uuid().'.'.$ext;
        Storage::disk(config('security.documents.disk', 'local'))->put($path, $bytes);

        return [
            'path' => $path,
            'mime' => $mime,
            'size' => strlen($bytes),
            'sha256' => hash('sha256', $bytes),
            'original_name' => Str::limit(preg_replace('/[^\w.\- ()áéíóúñÁÉÍÓÚÑ]/u', '_', $file->getClientOriginalName()), 190, ''),
        ];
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
    public static function response(string $path, string $mime, string $downloadName, bool $inline)
    {
        $disk = Storage::disk(config('security.documents.disk', 'local'));
        abort_unless($disk->exists($path), 404);

        return response($disk->get($path), 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.addcslashes(Str::ascii($downloadName), '"\\').'"',
            'Cache-Control' => 'no-store, private, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; object-src 'self'; frame-ancestors 'self'",
        ]);
    }
}
