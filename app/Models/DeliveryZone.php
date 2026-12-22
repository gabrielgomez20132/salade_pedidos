<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Zona de envio con su costo fijo (se edita desde Configuraciones). */
class DeliveryZone extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'price' => 'integer', 'radius_m' => 'integer'];
    }

    /** Zonas disponibles para elegir, en orden. */
    public static function activeList()
    {
        try {
            return static::where('active', true)->orderBy('sort')->orderBy('id')->get();
        } catch (\Throwable) {
            return collect();   // tabla todavia sin migrar
        }
    }

    /** Distancia en metros entre dos puntos (formula de haversine). */
    public static function distanceM(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }

    /** Zonas que tienen radio cargado (las que el mapa puede usar), de la mas cercana a la mas lejana. */
    public static function mapList()
    {
        return static::activeList()->filter(fn ($z) => $z->radius_m !== null && $z->radius_m > 0)
            ->sortBy('radius_m')->values();
    }

    /** Zona que le corresponde a un punto del mapa: la de menor radio que lo incluye; null si queda afuera. */
    public static function forPoint(float $lat, float $lng): ?self
    {
        $c = Setting::deliveryMap();
        $d = static::distanceM($c['lat'], $c['lng'], $lat, $lng);

        return static::mapList()->first(fn ($z) => $z->radius_m >= $d);
    }
}
