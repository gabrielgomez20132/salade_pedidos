<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Carta inicial de Salade Gourmet. Solo carga los productos cuando la tabla esta VACIA (base nueva).
 * Desde que la carta se maneja desde el panel (Carta y precios), si ya hay productos no toca nada:
 * ni precios, ni nombres, ni ingredientes.
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        if (Product::query()->exists()) {
            return;
        }

        $base = [['label' => 'Base', 'options' => ['Arroz', 'Fideo']]];
        $baseFa = [['label' => 'Base', 'options' => ['Fideo', 'Arroz']]];

        // [categoría, nombre, alias (separados por |), precio, ingredientes, opciones, descripción]
        $rows = [
            ['ensalada', 'Ensalada Ibérica', 'iberica', 7200, ['Jamón crudo', 'Queso', 'Huevo', 'Tomate cherry', 'Rúcula', 'Maní', 'Aceituna', 'Croutons'], $base],
            ['ensalada', 'Ensalada Especial', 'especial', 6700, ['Pollo', 'Jamón cocido', 'Queso', 'Huevo', 'Choclo', 'Tomate cherry', 'Aceituna', 'Lechuga'], $base],
            ['ensalada', 'Ensalada Vegetariana', 'vegetariana', 6600, ['Carne de gluten', 'Huevo', 'Queso', 'Choclo', 'Tomate cherry', 'Zanahoria', 'Aceituna', 'Lechuga', 'Legumbre'], $base],
            ['ensalada', 'Ensalada Blue', 'blue', 6700, ['Pollo', 'Queso roquefort', 'Lechuga', 'Remolacha', 'Cebolla morada', 'Huevo', 'Maní', 'Croutons', 'Aceituna'], $base],
            ['ensalada', 'Ensalada Proteica', 'proteica', 6600, ['Legumbre', 'Huevo', 'Queso', 'Pollo', 'Tomate cherry', 'Aceituna', 'Maní'], [
                ['label' => 'Hojas', 'options' => ['Lechuga', 'Rúcula']],
                ['label' => 'Base', 'options' => ['Arroz', 'Fideo']],
            ]],
            ['ensalada', 'Ensalada Queen', 'queen', 7500, ['Repollo morado', 'Palta', 'Zanahoria', 'Choclo', 'Queso roquefort', 'Tomate cherry', 'Huevo', 'Pollo', 'Rúcula'], []],
            ['ensalada', 'Ensalada Fish', 'fish', 7800, ['Atún', 'Huevo', 'Garbanzo', 'Cebolla morada', 'Palta', 'Tomate cherry', 'Queso', 'Mix de hojas'], []],
            ['ensalada', 'Ensalada Roma', 'roma', 8300, ['Pollo', 'Jamón crudo', 'Queso', 'Croutons', 'Lechuga', 'Salsa César'], []],
            ['ensalada', 'Ensalada Imperial', 'imperial', 7000, ['Champiñones', 'Croutons', 'Tomate', 'Queso', 'Huevo', 'Lechuga', 'Salsa César'], []],
            ['ensalada', 'Ensalada Summer', 'summer', 7000, ['Pepino', 'Panceta', 'Morrón', 'Cebolla', 'Tomate cherry', 'Queso', 'Tomate', 'Lechuga'], $base],
            ['ensalada', 'Ensalada Marina', 'marina', 11000, ['Arroz', 'Rúcula', 'Langostinos', 'Mejillones', 'Queso', 'Tomate cherry', 'Palta'], []],

            ['caliente', 'Caliente Gold', 'gold', 6800, ['Salsa verde', 'Papa', 'Zanahoria', 'Arvejas', 'Remolacha', 'Huevo', 'Ricota', 'Chaucha', 'Brócoli', 'Pollo'], $baseFa],
            ['caliente', 'Caliente Salteada', 'salteada', 6700, ['Salsa verde', 'Salteado de morrón', 'Cebolla', 'Zanahoria', 'Tomate', 'Choclo', 'Ricota', 'Salsa de soja'], $base],
            ['caliente', 'Caliente Green', 'green', 6600, ['Salsa verde', 'Brócoli', 'Pollo', 'Choclo', 'Ricota', 'Huevo'], $base],
            ['caliente', 'Caliente Capresse', 'capresse|caprese', 6400, ['Salsa verde', 'Lenteja', 'Tomate cherry', 'Ricota', 'Pollo', 'Huevo'], $base],
            ['caliente', 'Caliente Herbest', 'herbest', 7800, ['Carne', 'Berenjena', 'Zapallo', 'Champiñones', 'Roquefort', 'Tomate', 'Zanahoria', 'Arroz', 'Salsa'], []],
            ['caliente', 'Caliente Paella', 'paella', 11000, ['Arroz', 'Morrón', 'Cebolla', 'Arvejas', 'Mariscos', 'Cebolla de verdeo'], []],

            ['wrap', 'Wrap Pollo', 'wrap pollo|wrap de pollo', 7400, ['Jamón', 'Queso', 'Pollo', 'Tomate', 'Lechuga', 'Huevo', 'Choclo', 'Papas noisett', 'Mayonesa'], []],
            ['wrap', 'Wrap Atún', 'wrap atun|wrap de atun', 8200, ['Zanahoria', 'Queso', 'Atún', 'Tomate', 'Lechuga', 'Huevo', 'Papas noisett', 'Mayonesa'], []],
            ['wrap', 'Wrap Carne', 'wrap carne|wrap de carne', 8200, ['Zanahoria', 'Queso', 'Carne', 'Tomate', 'Lechuga', 'Huevo', 'Papas noisett', 'Mayonesa'], []],
            ['wrap', 'Wrap Vegetariano', 'wrap vegetariano|wrap vegetariana|wrap veggie', 7200, ['Zanahoria', 'Queso', 'Carne de soja', 'Aceitunas', 'Tomate', 'Lechuga', 'Huevo', 'Papas noisett', 'Mayonesa'], []],

            ['tarta', 'Tarta Choclo', 'tarta choclo|tarta de choclo|choclo', 6800, ['Repollo morado', 'Tomate', 'Zanahoria', 'Lechuga'], [], 'Viene con ensalada de base. Solo martes y jueves.'],
            ['tarta', 'Tarta Zapallo', 'tarta zapallo|tarta de zapallo|zapallo', 6800, ['Repollo morado', 'Tomate', 'Zanahoria', 'Lechuga'], [], 'Viene con ensalada de base. Solo martes y jueves.'],
            ['tarta', 'Tarta Jamón y queso', 'tarta jamon y queso|tarta de jamon y queso|jamon y queso', 7500, ['Repollo morado', 'Tomate', 'Zanahoria', 'Lechuga'], [], 'Viene con ensalada de base. Solo martes y jueves.'],
            ['tarta', 'Tarta Capresse', 'tarta capresse|tarta de capresse|tarta caprese|tarta de caprese', 6800, ['Repollo morado', 'Tomate', 'Zanahoria', 'Lechuga'], [], 'Viene con ensalada de base. Solo martes y jueves.'],
            ['tarta', 'Tarta Acelga', 'tarta acelga|tarta de acelga|acelga', 6800, ['Repollo morado', 'Tomate', 'Zanahoria', 'Lechuga'], [], 'Viene con ensalada de base. Solo martes y jueves.'],
            ['tarta', 'Tarta Cebolla y roquefort', 'tarta cebolla y roquefort|tarta de cebolla y roquefort|cebolla y roquefort', 6800, ['Repollo morado', 'Tomate', 'Zanahoria', 'Lechuga'], [], 'Viene con ensalada de base. Solo martes y jueves.'],

            ['postre', 'Yogurt griego con granola', 'yogurt|yogur|postre', 2300, [], [], 'Postre de la casa.'],
            ['bebida', 'Agua y soda', 'agua y soda|agua|soda', 1500, [], []],
            ['bebida', 'Jugo natural', 'jugo natural|jugos naturales|jugo|jugos', 0, [], []], // sin precio en la carta: no se muestra en la web

            ['plan', 'Plan mensual - retira por el local', 'plan mensual retiro|plan mensual retira|plan retiro|plan retira', 148000, [], [], '20 almuerzos a elección.'],
            ['plan', 'Plan mensual - envío zona centro', 'plan mensual envio|plan mensual con envio|plan envio|plan con envio', 168000, [], [], '20 almuerzos a elección, con envío a zona centro.'],
        ];

        foreach ($rows as $i => $r) {
            [$cat, $name, $aliases, $price] = $r;
            Product::updateOrCreate(
                ['name' => $name],
                [
                    'category' => $cat,
                    'aliases' => $aliases,
                    'price' => $price,
                    'ingredients' => $r[4] ?? [],
                    'choices' => $r[5] ?? [],
                    'description' => $r[6] ?? null,
                    'sort' => $i,
                    'active' => true,
                ]
            );
        }
    }
}
