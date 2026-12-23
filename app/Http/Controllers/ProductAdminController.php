<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Alta, edicion, baja y orden de los productos de la carta (desde el panel). */
class ProductAdminController extends Controller
{
    public function create()
    {
        return view('panel.producto', [
            'product' => new Product(['category' => 'ensalada', 'active' => true, 'ingredients' => [], 'choices' => []]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->data($request, null);
        $product = Product::create($data + ['sort' => (int) Product::max('sort') + 1]);

        return redirect()->route('products')->with('ok', 'Producto "'.$product->name.'" creado. Si querés foto, subila en Configuraciones → Fotos de la carta.');
    }

    public function edit(Product $product)
    {
        return view('panel.producto', ['product' => $product]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->data($request, $product);
        $oldFile = $product->photoFile();
        $product->update($data);

        // la foto se busca por el nombre del producto: si cambia el nombre, la foto subida se renombra con el
        $new = public_path('uploads/carta/'.$product->photoFile());
        $old = public_path('uploads/carta/'.$oldFile);
        if ($old !== $new && is_file($old) && ! is_file($new)) {
            rename($old, $new);
        }

        return redirect()->route('products')->with('ok', 'Producto "'.$product->name.'" guardado.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;
        $photo = public_path('uploads/carta/'.$product->photoFile());
        $product->delete();   // los pedidos ya cargados conservan nombre y precio (order_items.product_id queda en null)
        if (is_file($photo)) {
            @unlink($photo);
        }

        return redirect()->route('products')->with('ok', 'Producto "'.$name.'" eliminado. Los pedidos anteriores lo conservan.');
    }

    /** Sube o baja un lugar dentro de su categoria. */
    public function move(Request $request, Product $product): RedirectResponse
    {
        $up = $request->input('dir') === 'up';
        $list = Product::where('category', $product->category)->orderBy('sort')->orderBy('id')->get()->values();
        $i = $list->search(fn ($p) => $p->id === $product->id);
        $j = $up ? $i - 1 : $i + 1;
        if ($i === false || ! isset($list[$j])) {
            return back();
        }

        $order = $list->all();
        [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
        $base = (int) $list->min('sort');
        foreach ($order as $k => $p) {
            if ((int) $p->sort !== $base + $k) {
                $p->update(['sort' => $base + $k]);
            }
        }

        return back();
    }

    // ---------------------------------------------------------------

    private function data(Request $request, ?Product $product): array
    {
        $in = $request->validate([
            'category' => ['required', Rule::in(array_keys(Product::CATEGORIES))],
            'name' => ['required', 'string', 'max:120', Rule::unique('products', 'name')->ignore($product?->id)],
            'price' => 'nullable|integer|min:0|max:10000000',
            'description' => 'nullable|string|max:500',
            'ingredients' => 'nullable|string|max:3000',
            'choices' => 'nullable|string|max:2000',
            'aliases' => 'nullable|string|max:300',
        ], [
            'category.required' => 'Elegí la categoría.',
            'name.required' => 'Escribí el nombre del producto.',
            'name.unique' => 'Ya hay un producto con ese nombre.',
            'price.integer' => 'El precio tiene que ser un número entero.',
        ]);

        $name = trim($in['name']);
        $aliases = trim((string) ($in['aliases'] ?? ''));
        if ($aliases === '') {
            // palabras con las que se reconoce el plato en un mensaje pegado: por defecto, su nombre sin tildes
            $aliases = (string) Str::of(Str::ascii($name))->lower()->replaceMatches('/[^a-z0-9| ]+/', ' ')->squish();
        }

        return [
            'category' => $in['category'],
            'name' => $name,
            'aliases' => mb_strtolower($aliases),
            'price' => (int) ($in['price'] ?? 0),
            'description' => trim((string) ($in['description'] ?? '')) ?: null,
            'ingredients' => $this->parseIngredients((string) ($in['ingredients'] ?? '')),
            'choices' => $this->parseChoices((string) ($in['choices'] ?? '')),
            'active' => $request->boolean('active'),
        ];
    }

    /** Un ingrediente por linea (tambien se aceptan separados por coma). */
    private function parseIngredients(string $text): array
    {
        $items = array_map('trim', preg_split('/[\r\n,]+/', $text) ?: []);

        return array_values(array_unique(array_filter($items, fn ($s) => $s !== '')));
    }

    /** Una opcion por linea: "Base: Arroz, Fideo". */
    private function parseChoices(string $text): array
    {
        $out = [];
        $labels = [];
        foreach (preg_split('/\R/', $text) ?: [] as $n => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (! str_contains($line, ':')) {
                $this->fail('choices', 'Línea '.($n + 1).' de "Opciones a elegir": escribila así → Base: Arroz, Fideo');
            }
            [$label, $opts] = explode(':', $line, 2);
            $label = trim($label);
            $opts = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;|]+/', $opts) ?: []), fn ($s) => $s !== '')));
            if ($label === '' || ! $opts) {
                $this->fail('choices', 'Línea '.($n + 1).' de "Opciones a elegir": falta el nombre o las opciones (ej.: Base: Arroz, Fideo).');
            }
            if (in_array(mb_strtolower($label), $labels, true)) {
                $this->fail('choices', 'En "Opciones a elegir" el nombre «'.$label.'» está repetido.');
            }
            $labels[] = mb_strtolower($label);
            $out[] = ['label' => $label, 'options' => $opts];
        }

        return $out;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
