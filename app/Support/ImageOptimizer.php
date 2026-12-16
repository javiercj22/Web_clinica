<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Guarda imágenes subidas desde el panel reducidas (máx. 1920 px) y en WebP.
 * Al recodificar también se eliminan los metadatos EXIF (ubicación GPS, cámara, etc.).
 * Si GD no puede procesar el archivo, se guarda tal cual (ya fue validado como imagen).
 */
class ImageOptimizer
{
    public const MAX = 1920;

    /** @return string ruta pública relativa, p. ej. storage/gallery/abc.webp */
    public static function store(UploadedFile $file, string $folder): string
    {
        $src = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $src || ! function_exists('imagewebp')) {
            return 'storage/'.$file->store($folder, 'public');
        }

        [$w, $h] = [imagesx($src), imagesy($src)];
        $scale = min(1, self::MAX / max($w, $h));
        $img = $src;
        if ($scale < 1) {
            $img = imagecreatetruecolor((int) round($w * $scale), (int) round($h * $scale));
            imagealphablending($img, false);
            imagesavealpha($img, true);
            imagecopyresampled($img, $src, 0, 0, 0, 0, imagesx($img), imagesy($img), $w, $h);
        }

        ob_start();
        imagewebp($img, null, 80);
        $path = $folder.'/'.Str::random(32).'.webp';
        Storage::disk('public')->put($path, ob_get_clean());

        return 'storage/'.$path;
    }
}
