<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Datos del comercio que se editan desde el panel (Configuraciones). */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    public static function get(string $key, ?string $default = null): ?string
    {
        try {
            $v = static::find($key)?->value;
        } catch (\Throwable) {
            return $default;   // la tabla todavia no existe (migracion pendiente)
        }

        return ($v === null || $v === '') ? $default : $v;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** WhatsApp del local: el cargado en el panel o, si no hay, el del .env (solo digitos, con codigo de pais). */
    public static function shopWhatsapp(): string
    {
        return (string) static::get('whatsapp', config('salade.whatsapp'));
    }

    /** Enlace de Google Maps del local: el cargado en el panel o, si no hay, el de config/salade.php. */
    public static function shopMapsUrl(): string
    {
        return (string) static::get('maps_url', config('salade.maps_url'));
    }

    /** Alias de transferencia: el cargado en el panel o, si no hay, el del .env. */
    public static function shopAlias(): string
    {
        return (string) static::get('alias', config('salade.alias'));
    }

    /** Titular de la cuenta: el cargado en el panel o, si no hay, el del .env. */
    public static function shopTitular(): string
    {
        return (string) static::get('titular', config('salade.titular'));
    }

    /** Minutos minimos entre el pedido y el horario elegido: el cargado en el panel o, si no hay, el de config/salade.php. */
    public static function leadMinutes(): int
    {
        return max(0, (int) static::get('lead_minutes', (string) config('salade.lead_minutes')));
    }

    /** config/salade.php con los datos que se editan desde el panel ya aplicados. */
    public static function shopConfig(): array
    {
        return array_merge(config('salade'), ['alias' => static::shopAlias(), 'titular' => static::shopTitular()]);
    }

    /** Mapa de envios: centro y si esta prendido (solo funciona si hay zonas con radio cargado). */
    public static function deliveryMap(): array
    {
        $c = config('salade.map_center');
        $lat = (float) static::get('map_lat', (string) $c['lat']);
        $lng = (float) static::get('map_lng', (string) $c['lng']);

        return [
            'enabled' => static::get('map_enabled', '0') === '1' && DeliveryZone::mapList()->isNotEmpty(),
            'lat' => $lat,
            'lng' => $lng,
        ];
    }

    /** Deja solo digitos y completa el codigo de Argentina (549) si falta. */
    public static function normalizePhone(string $raw): string
    {
        $d = ltrim(preg_replace('/\D/', '', $raw), '0');
        if (strlen($d) === 10) {                                  // 383 4123456
            $d = '549'.$d;
        } elseif (str_starts_with($d, '54') && ! str_starts_with($d, '549') && strlen($d) === 12) {
            $d = '549'.substr($d, 2);                             // 54 383 4123456
        }

        return $d;
    }
}
