<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];

    public const CATEGORIES = [
        'ensalada' => 'Ensaladas frías',
        'caliente' => 'Opciones calientes',
        'wrap' => 'Wraps',
        'tarta' => 'Tartas (solo martes y jueves)',
        'postre' => 'Postre',
        'bebida' => 'Bebidas',
        'plan' => 'Plan mensual',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'ingredients' => 'array', 'choices' => 'array'];
    }
}
