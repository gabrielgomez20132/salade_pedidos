<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Jugo Natural - 500 ml: $3.500 y un sabor a elegir (uno solo).
 * Si el jugo ya tiene opciones cargadas no toca nada: no pisa sabores ni precio cambiados desde el panel.
 * (El nombre va despues de "ProductSeeder" en orden alfabetico a proposito: en una base nueva la carta se carga primero.)
 */
class SaboresJugoSeeder extends Seeder
{
    private const NAME = 'Jugo Natural - 500 ml';

    public function run(): void
    {
        $jugo = Product::where('category', 'bebida')->where('name', 'like', 'Jugo%')->orderBy('id')->first()
            ?? new Product([
                'category' => 'bebida',
                'name' => self::NAME,
                'aliases' => 'jugo natural|jugos naturales|jugo|jugos',
                'ingredients' => [],
                'sort' => (int) Product::max('sort') + 1,
            ]);

        // nombre viejo -> nombre con el tamaño (la foto se busca por el nombre: si ya habia una subida, lo acompaña)
        if ($jugo->exists && $jugo->name === 'Jugo natural') {
            $old = public_path('uploads/carta/'.$jugo->photoFile());
            $jugo->update(['name' => self::NAME]);
            $new = public_path('uploads/carta/'.$jugo->photoFile());
            if (is_file($old) && ! is_file($new)) {
                rename($old, $new);
            }
        }

        if ($jugo->choices) {
            return;
        }

        // sin comas dentro de un sabor: en "Opciones a elegir" del panel la coma separa las opciones
        $jugo->fill([
            'price' => 3500,
            'active' => true,
            'choices' => [['label' => 'Sabor', 'options' => [
                'Naranja', 'Pomelo', 'Naranja y frutilla', 'Naranja y durazno', 'Naranja y maracuyá', 'Naranja y ananá', 'Limón con menta y jengibre',
            ]]],
        ])->save();
    }
}
