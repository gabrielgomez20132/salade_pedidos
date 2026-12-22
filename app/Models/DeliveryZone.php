<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Zona de envio con su costo fijo (se edita desde Configuraciones). */
class DeliveryZone extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'price' => 'integer'];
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
}
