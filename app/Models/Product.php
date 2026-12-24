<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $guarded = [];

    public const CATEGORIES = [
        'ensalada' => 'Ensaladas frías',
        'caliente' => 'Opciones calientes',
        'wrap' => 'Wraps',
        'sandwich' => 'Sandwiches',
        'tarta' => 'Tartas (solo martes y jueves)',
        'postre' => 'Postre',
        'bebida' => 'Bebidas',
        'plan' => 'Plan mensual',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'ingredients' => 'array', 'choices' => 'array'];
    }

    /** Nombre del archivo de foto: nombre del producto en minusculas y con guiones (ej. caliente-capresse.jpg) */
    public function photoFile(): string
    {
        return Str::slug($this->name).'.jpg';
    }

    /** Foto subida desde el panel (public/uploads/carta) o, si no hay, la que viene con el codigo (public/img/carta). */
    public function photoUrl(): ?string
    {
        foreach (['uploads/carta', 'img/carta'] as $dir) {
            $path = public_path($dir.'/'.$this->photoFile());
            if (is_file($path)) {
                return asset($dir.'/'.$this->photoFile()).'?v='.filemtime($path);
            }
        }

        return null;
    }

    public function hasUploadedPhoto(): bool
    {
        return is_file(public_path('uploads/carta/'.$this->photoFile()));
    }
}
