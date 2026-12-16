<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Ajustes editables desde el panel. Se guardan en la tabla settings y se aplican sobre
 * config('clinic') en cada petición (desde caché), de modo que todo el sitio los usa sin cambios.
 * Sólo se aceptan claves de la lista blanca EDITABLE.
 */
class Settings
{
    public const CACHE_KEY = 'clinic.settings';

    public const EDITABLE = [
        'name', 'short_name', 'tagline',
        'contact.phone', 'contact.whatsapp', 'contact.email', 'contact.address', 'contact.city', 'contact.maps_embed_url',
        'social.instagram', 'social.facebook',
        'hours', 'emergency_24h', 'notifications.email',
        'site.description', 'site.announcement',
        'home.badge', 'home.title', 'home.highlight', 'home.lead', 'home.show_promotions', 'home.show_blog',
    ];

    public static function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => Setting::whereIn('key', self::EDITABLE)->pluck('value', 'key')->all());
    }

    /** Aplica los ajustes guardados sobre config('clinic'). Si la tabla aún no existe, no hace nada. */
    public static function apply(): void
    {
        try {
            foreach (self::all() as $key => $value) {
                config(["clinic.$key" => $value]);
            }
        } catch (Throwable $e) {
            Log::debug('Ajustes no aplicados: '.$e->getMessage());
        }
    }

    /** @param  array<string, mixed>  $values  clave => valor (sólo claves EDITABLE) */
    public static function save(array $values): void
    {
        foreach ($values as $key => $value) {
            abort_unless(in_array($key, self::EDITABLE, true), 400);
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            config(["clinic.$key" => $value]);
        }
        Cache::forget(self::CACHE_KEY);
    }
}
