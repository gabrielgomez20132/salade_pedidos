<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Categoria Sandwiches: tres packs de 2 sandwiches cada uno.
 * Solo crea los que no existen: si ya estan, no pisa el precio ni lo que se haya cambiado desde el panel.
 */
class SandwichSeeder extends Seeder
{
    public function run(): void
    {
        // En el pack mixto, lo que lleva uno solo de los dos va aclarado entre parentesis (asi lo lee la cocina).
        // Los alias llevan siempre "pack": "2 sandwich de pollo" suelto es ambiguo (¿2 sandwiches o 2 packs?).
        $rows = [
            ['Pack Mixto', 'pack mixto|packs mixto|packs mixtos|pack de sandwich mixto', '1 sandwich de atún y 1 de pollo, en pan negro',
                ['Queso', 'Huevo', 'Zanahoria', 'Tomate', 'Palta (atún)', 'Lechuga (pollo)', 'Mayonesa']],
            ['Pack Pollo', 'pack pollo|pack de pollo|packs pollo|packs de pollo|pack de sandwich de pollo', '2 sandwiches de pollo en pan negro',
                ['Queso', 'Huevo', 'Zanahoria', 'Lechuga', 'Tomate', 'Mayonesa']],
            ['Pack Atún', 'pack atun|pack de atun|packs atun|packs de atun|pack de sandwich de atun', '2 sandwiches de atún en pan negro',
                ['Queso', 'Huevo', 'Zanahoria', 'Palta', 'Tomate']],
        ];

        $sort = (int) Product::max('sort');
        foreach ($rows as [$name, $aliases, $description, $ingredients]) {
            Product::firstOrCreate(['name' => $name], [
                'category' => 'sandwich',
                'aliases' => $aliases,
                'price' => 6500,
                'description' => $description,
                'ingredients' => $ingredients,
                'choices' => [],
                'sort' => ++$sort,
                'active' => true,
            ]);
        }
    }
}
