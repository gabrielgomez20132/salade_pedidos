<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\MessageParser;
use App\Services\ProductMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class PanelController extends Controller
{
    // ---------- Login ----------
    public function loginForm()
    {
        return view('login');
    }

    public function login(Request $request): RedirectResponse
    {
        $ok = hash_equals((string) config('salade.panel_password'), (string) $request->input('password'));
        if (! $ok) {
            return back()->withErrors(['password' => 'Clave incorrecta']);
        }
        $request->session()->regenerate();
        $request->session()->put('panel_ok', true);

        $to = $request->session()->pull('after_login');

        return ($to && str_starts_with($to, '/') && ! str_starts_with($to, '//')) ? redirect($to) : redirect()->route('panel');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->flush();

        return redirect()->route('login');
    }

    // ---------- Tablero ----------
    public function index(Request $request)
    {
        return view('panel.index', $this->boardData($request));
    }

    public function board(Request $request)
    {
        return view('panel._board', $this->boardData($request));
    }

    public function estado()
    {
        $newest = Order::orderByDesc('id')->first();
        $last = Order::whereNotNull('receipt_at')->orderByDesc('receipt_at')->first();

        return response()->json([
            'sig' => $this->signature(),
            'orders' => Order::count(),
            'order_who' => $newest ? '#'.$newest->id.' · '.$newest->displayName() : null,
            'receipt' => $last?->receipt_at?->timestamp,
            'receipt_who' => $last ? '#'.$last->id.' · '.$last->displayName() : null,
            'receipt_id' => $last?->id,
        ]);
    }

    // ---------- Pantalla de cocina (URL privada, misma clave) ----------
    private function kitchenData(Request $request): array
    {
        $d = $this->boardData($request);
        $byTime = fn ($o) => ($o->scheduled_time ?? '99:99').sprintf('%08d', $o->id);
        // La cocina solo ve los pedidos que estan "En cocina" (los que se pasaron a cocina desde el panel)
        $todo = collect($d['orders']['preparando'] ?? [])->sortBy($byTime)->values();

        $summary = [];
        foreach ($todo->flatMap->items as $item) {
            $key = mb_strtolower(trim($item->name));
            $summary[$key]['name'] ??= $item->name;
            $summary[$key]['total'] = ($summary[$key]['total'] ?? 0) + $item->quantity;
            $summary[$key]['done'] = ($summary[$key]['done'] ?? 0) + ($item->done ? $item->quantity : 0);
        }
        ksort($summary);

        return ['todo' => $todo, 'summary' => $summary];
    }

    public function kitchen(Request $request)
    {
        return response()->view('kitchen.index', $this->kitchenData($request))->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function kitchenBoard(Request $request)
    {
        return view('kitchen._board', $this->kitchenData($request));
    }

    /** Busqueda libre en todos los pedidos (de cualquier fecha): nombre, telefono, #id, direccion, notas, platos, fecha dd/mm. */
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['results' => [], 'more' => false]);
        }

        $query = Order::with('items')->orderByDesc('delivery_date')->orderByDesc('id');

        foreach (preg_split('/\s+/', mb_substr($q, 0, 80)) as $term) {
            $term = ltrim($term, '#');
            if ($term === '') {
                continue;
            }
            $like = '%'.addcslashes($term, '%_\\').'%';
            $digits = preg_replace('/\D/', '', $term);

            $query->where(function ($w) use ($term, $like, $digits) {
                if (preg_match('#^(\d{1,2})/(\d{1,2})$#', $term, $m)) {
                    $w->where(fn ($d) => $d->whereDay('delivery_date', (int) $m[1])->whereMonth('delivery_date', (int) $m[2]));
                } elseif (ctype_digit($term) && strlen($term) <= 3) {
                    $w->where('id', (int) $term);                       // "2" o "#2": solo el numero de pedido
                } elseif (ctype_digit($digits) && strlen($digits) >= 4 && $digits === $term) {
                    $w->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'+',''),'(','') like ?", ['%'.$digits.'%'])
                      ->orWhere('id', (int) $term);
                } else {
                    $w->where('customer_name', 'like', $like)
                      ->orWhere('phone', 'like', $like)
                      ->orWhere('address', 'like', $like)
                      ->orWhere('neighborhood', 'like', $like)
                      ->orWhere('notes', 'like', $like)
                      ->orWhere('raw_text', 'like', $like)
                      ->orWhereHas('items', fn ($i) => $i->where('name', 'like', $like)->orWhere('notes', 'like', $like));
                    $t = mb_strtolower($term);
                    if (in_array($t, ['retiro', 'envio', 'envío'], true)) {
                        $w->orWhere('delivery_type', $t === 'retiro' ? 'retiro' : 'envio');
                    }
                }
            });
        }

        $labels = ['nuevo' => 'Pendiente', 'preparando' => 'En cocina', 'listo' => 'Listo', 'entregado' => 'Entregado', 'cancelado' => 'Cancelado'];
        $rows = $query->limit(31)->get();

        return response()->json([
            'more' => $rows->count() > 30,
            'results' => $rows->take(30)->map(fn (Order $o) => [
                'id' => $o->id,
                'name' => $o->displayName(),
                'phone' => $o->phone,
                'date' => $o->delivery_date->format('d/m/Y'),
                'time' => $o->scheduled_time,
                'type' => $o->delivery_type === 'envio' ? '🛵 Envío' : ($o->delivery_type === 'retiro' ? '🛍️ Retiro' : ''),
                'status' => $labels[$o->status] ?? $o->status,
                'state' => $o->status,
                'paid' => (bool) $o->paid,
                'total' => $o->total() > 0 ? '$ '.number_format($o->total(), 0, ',', '.') : '',
                'items' => $o->items->map(fn ($i) => $i->quantity.'× '.$i->name)->implode(', '),
                'url' => route('panel', ['fecha' => $o->delivery_date->toDateString()]).'#o'.$o->id,
            ])->values(),
        ]);
    }

    private function signature(): string
    {
        return md5(Order::max('updated_at').'|'.Order::count().'|'.OrderItem::max('updated_at').'|'.OrderItem::count());
    }

    private function parseDate(Request $request): Carbon
    {
        try {
            return $request->filled('fecha') ? Carbon::parse($request->query('fecha'))->startOfDay() : today();
        } catch (\Throwable) {
            return today();
        }
    }

    private function boardData(Request $request): array
    {
        $fecha = $this->parseDate($request);

        $orders = Order::with('items')
            ->where('status', '!=', 'cancelado')
            ->where(function ($q) use ($fecha) {
                $q->whereDate('delivery_date', $fecha);
                if ($fecha->isToday()) {
                    // los pendientes de días anteriores siguen apareciendo hoy
                    $q->orWhere(fn ($o) => $o->whereDate('delivery_date', '<', today())
                        ->whereNotIn('status', ['entregado', 'cancelado']));
                }
            })
            ->get();

        // Resumen por producto: pedidas vs. salidas de cocina
        $summary = [];
        foreach ($orders->flatMap->items as $item) {
            $key = mb_strtolower(trim($item->name));
            $summary[$key]['name'] ??= $item->name;
            $summary[$key]['total'] = ($summary[$key]['total'] ?? 0) + $item->quantity;
            $summary[$key]['done'] = ($summary[$key]['done'] ?? 0) + ($item->done ? $item->quantity : 0);
        }
        ksort($summary);

        $money = [
            'total' => $orders->sum(fn ($o) => $o->total()),
            'paid' => $orders->where('paid', true)->sum(fn ($o) => $o->total()),
        ];
        $money['pending'] = $money['total'] - $money['paid'];

        $grouped = $orders
            ->sortByDesc('id')   // el pedido más nuevo arriba
            ->groupBy('status');
        $columns = collect(Order::STATUSES)->except('cancelado')->all();
        foreach (array_keys($columns) as $k) {
            $grouped[$k] ??= collect();
        }

        return [
            'columns' => $columns,
            'orders' => $grouped,
            'summary' => $summary,
            'money' => $money,
            'products' => Product::where('active', true)->orderBy('sort')->get()->groupBy('category'),
            'fecha' => $fecha,
            'signature' => $this->signature(),
        ];
    }

    // ---------- Pedidos ----------
    public function store(Request $request, MessageParser $parser): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => 'nullable|string|max:120|required_without_all:raw_text,items',
            'phone' => 'nullable|string|max:40',
            'delivery_type' => ['nullable', Rule::in(['retiro', 'envio'])],
            'address' => 'nullable|string|max:500',
            'neighborhood' => 'nullable|string|max:120',
            'scheduled_time' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'delivery_date' => 'nullable|date',
            'raw_text' => 'nullable|string|max:5000',
            'items' => 'nullable|string|max:3000',
        ]);

        // Lo que se deja en blanco se completa leyendo el mensaje pegado
        $p = $parser->parse($data['raw_text'] ?? '');

        $order = Order::create([
            'customer_name' => $data['customer_name'] ?? $p['name'],
            'phone' => $data['phone'] ?? null,
            'delivery_type' => $data['delivery_type'] ?? $p['delivery_type'],
            'address' => $data['address'] ?? null,
            'neighborhood' => $data['neighborhood'] ?? null,
            'scheduled_time' => $data['scheduled_time'] ?? $p['time'],
            'delivery_date' => $data['delivery_date'] ?? today()->toDateString(),
            'raw_text' => $data['raw_text'] ?? null,
            'status' => 'nuevo',
        ]);

        $itemsText = trim($data['items'] ?? '');
        $fromMessage = false;
        if ($itemsText !== '') {
            $result = $this->createItems($order, $itemsText);
        } elseif (! empty($data['raw_text'])) {
            // sin ítems escritos: se intenta leer la carta dentro del mensaje del cliente
            $result = $this->createItems($order, $data['raw_text'], freeText: false);
            $fromMessage = $result['matched'] > 0;
        } else {
            $result = ['matched' => 0, 'free' => [], 'blocked' => []];
        }

        $flash = back()->with('ok', 'Pedido #'.$order->id.' cargado');
        $warn = [];
        if ($fromMessage) {
            $warn[] = 'Leí '.$result['matched'].' ítem(s) del mensaje del cliente: revisalos en el pedido.';
        } elseif ($result['free']) {
            $warn[] = 'No encontré en la carta: '.implode(', ', $result['free']).' (quedaron sin precio).';
        }
        if ($result['blocked']) {
            $warn[] = 'No cargué '.implode(', ', $result['blocked']).': las tartas se hacen solo martes y jueves.';
        }
        if ($warn) {
            $flash->with('warn', implode(' ', $warn));
        }

        return $flash;
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:40',
            'delivery_type' => ['nullable', Rule::in(['retiro', 'envio'])],
            'address' => 'nullable|string|max:500',
            'neighborhood' => 'nullable|string|max:120',
            'scheduled_time' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'notes' => 'nullable|string|max:1000',
        ]);
        $order->update($data + ['paid' => $request->boolean('paid')]);

        return back();
    }

    public function status(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Order::STATUSES))]]);
        $order->update([
            'status' => $data['status'],
            'delivered_at' => $data['status'] === 'entregado' ? now() : null,
        ]);

        return back();
    }

    // ---------- Ítems ----------
    /** Texto libre, una línea por ítem: reconoce la carta; lo demás queda sin precio. */
    public function addItems(Request $request, Order $order): RedirectResponse
    {
        $request->validate(['items' => 'required|string|max:3000']);
        $result = $this->createItems($order, $request->input('items'));
        $this->reopenIfNeeded($order);

        $back = back();
        $warn = [];
        if ($result['free']) {
            $warn[] = 'No encontré en la carta: '.implode(', ', $result['free']).' (quedaron sin precio).';
        }
        if ($result['blocked']) {
            $warn[] = 'No cargué '.implode(', ', $result['blocked']).': las tartas se hacen solo martes y jueves.';
        }
        if ($warn) {
            $back->with('warn', implode(' ', $warn));
        }

        return $back;
    }

    /** Selector de la carta: producto + cantidad + aclaración. */
    public function addProduct(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty' => 'required|integer|min:1|max:50',
            'notes' => 'nullable|string|max:255',
        ]);
        $product = Product::findOrFail($data['product_id']);
        if ($product->category === 'tarta' && ! Order::tartaDay($order->delivery_date)) {
            return back()->with('warn', 'Las tartas se hacen solo martes y jueves: este pedido es para el '.$order->delivery_date->format('d/m').'.');
        }
        $order->items()->create([
            'product_id' => $product->id,
            'name' => $product->name,
            'unit_price' => $product->price,
            'quantity' => $data['qty'],
            'notes' => $data['notes'] ?? null,
        ]);
        $this->reopenIfNeeded($order);

        return back();
    }

    private function reopenIfNeeded(Order $order): void
    {
        if ($order->status === 'listo') {
            $order->update(['status' => 'preparando']); // hay algo nuevo sin salir
        } else {
            $order->touch();
        }
    }

    public function toggleItem(OrderItem $item): RedirectResponse
    {
        $item->update(['done' => ! $item->done, 'done_at' => $item->done ? null : now()]);

        // Si todo salió de cocina el pedido pasa a "Listo"; si se destilda, vuelve a cocina
        $order = $item->order()->with('items')->first();
        $allDone = $order->items->every->done;
        if ($allDone && in_array($order->status, ['nuevo', 'preparando'], true)) {
            $order->update(['status' => 'listo']);
        } elseif (! $allDone && $order->status === 'listo') {
            $order->update(['status' => 'preparando']);
        } elseif (! $allDone && $order->status === 'nuevo' && $order->items->contains->done) {
            $order->update(['status' => 'preparando']);
        } else {
            $order->touch();
        }

        return back();
    }

    public function deleteItem(OrderItem $item): RedirectResponse
    {
        $order = $item->order;
        $item->delete();
        $order->touch();

        return back();
    }

    /**
     * Crea ítems desde texto libre. Cada línea puede traer varios productos.
     * Lo que no está en la carta se guarda tal cual (sin precio), salvo $freeText=false.
     *
     * @return array{matched:int, free:array<int,string>}
     */
    private function createItems(Order $order, string $text, bool $freeText = true): array
    {
        $matcher = new ProductMatcher(Product::where('active', true)->get());
        $matched = 0;
        $free = [];
        $blocked = [];

        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $scan = $matcher->scan($line);
            if ($scan['hits']) {
                // la aclaración ("sin tomate") solo se asigna si la línea es de un único producto
                $note = count($scan['hits']) === 1 && $scan['rest'] !== '' && $freeText
                    ? mb_substr($scan['rest'], 0, 255) : null;
                foreach ($scan['hits'] as $hit) {
                    $p = $hit['product'];
                    if ($p->category === 'tarta' && ! Order::tartaDay($order->delivery_date)) {
                        $blocked[] = $p->name;   // no se hacen ese dia
                        continue;
                    }
                    $order->items()->create([
                        'product_id' => $p->id,
                        'name' => $p->name,
                        'unit_price' => $p->price,
                        'quantity' => $hit['qty'],
                        'notes' => $note,
                    ]);
                    $matched++;
                }
            } elseif ($freeText) {
                $qty = 1;
                if (preg_match('/^(\d{1,2})\s*[x×]?\s+(.+)$/iu', $line, $m)) {
                    [$qty, $line] = [(int) $m[1], $m[2]];
                }
                $order->items()->create(['quantity' => max(1, $qty), 'name' => mb_substr($line, 0, 255), 'unit_price' => 0]);
                $free[] = $line;
            }
        }
        $order->touch();

        return ['matched' => $matched, 'free' => $free, 'blocked' => array_values(array_unique($blocked))];
    }

    // ---------- Carta y precios ----------
    public function products()
    {
        return view('panel.productos', [
            'products' => Product::orderBy('sort')->get()->groupBy('category'),
        ]);
    }

    public function savePrices(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'prices' => 'required|array',
            'prices.*' => 'nullable|integer|min:0|max:10000000',
        ]);
        $active = (array) $request->input('active', []);
        foreach (Product::all() as $p) {
            if (array_key_exists($p->id, $data['prices'])) {
                $p->update([
                    'price' => (int) ($data['prices'][$p->id] ?? 0),
                    'active' => isset($active[$p->id]),
                ]);
            }
        }

        return back()->with('ok', 'Precios guardados (los pedidos ya cargados conservan su precio).');
    }

    /** Configuraciones: fotos de la carta. */
    public function settings()
    {
        return view('panel.configuraciones', [
            'whatsapp' => \App\Models\Setting::shopWhatsapp(),
            'mapsUrl' => \App\Models\Setting::shopMapsUrl(),
            'products' => Product::where('category', '!=', 'plan')->orderBy('sort')->get()->groupBy('category'),
        ]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $request->validate([
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'maps_url' => ['nullable', 'string', 'max:300', 'url:https'],
        ], [
            'whatsapp.max' => 'El número es demasiado largo.',
            'maps_url.url' => 'El enlace tiene que empezar con https:// (copialo desde Google Maps, botón Compartir).',
            'maps_url.max' => 'El enlace es demasiado largo.',
        ]);

        if ($request->has('whatsapp')) {
            $raw = trim((string) $request->input('whatsapp'));
            if ($raw === '') {
                \App\Models\Setting::put('whatsapp', null);   // vuelve al del .env
            } else {
                $digits = \App\Models\Setting::normalizePhone($raw);
                if (strlen($digits) < 10 || strlen($digits) > 15) {
                    return back()->withInput()->withErrors(['whatsapp' => 'El número no parece válido. Ej: 383 4 123456 (con el código de área, sin 0 ni 15).']);
                }
                \App\Models\Setting::put('whatsapp', $digits);
            }
        }

        if ($request->has('maps_url')) {
            $url = trim((string) $request->input('maps_url'));
            \App\Models\Setting::put('maps_url', $url === '' ? null : $url);   // vacio = el de config/salade.php
        }

        return back()->with('ok', 'Datos del local guardados.');
    }

    public function markPaid(Order $order): RedirectResponse
    {
        $order->update(['paid' => true]);
        return back();
    }

    public function uploadPhoto(Request $request, Product $product): RedirectResponse
    {
        $request->validate([
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'foto.required' => 'Elegí una foto.',
            'foto.mimes' => 'La foto tiene que ser JPG, PNG o WEBP.',
            'foto.max' => 'La foto es muy pesada (máximo 10 MB).',
            'foto.uploaded' => 'No se pudo subir la foto (¿muy pesada?).',
        ]);

        $dir = public_path('uploads/carta');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($dir, 0775);
        $dest = $dir.'/'.$product->photoFile();
        $file = $request->file('foto');

        if (! \App\Services\PhotoResizer::squareJpeg($file->getRealPath(), $dest)) {
            // sin GD no se puede achicar: se guarda tal cual (solo JPG)
            if (strtolower($file->getClientOriginalExtension()) !== 'jpg' && strtolower($file->getClientOriginalExtension()) !== 'jpeg') {
                return back()->withErrors(['foto_'.$product->id => 'El servidor no puede convertir esta foto: subila en JPG.']);
            }
            $file->move($dir, $product->photoFile());
        }

        return back()->with('ok', 'Foto de "'.$product->name.'" actualizada.');
    }

    public function deletePhoto(Product $product): RedirectResponse
    {
        $path = public_path('uploads/carta/'.$product->photoFile());
        if (is_file($path)) {
            unlink($path);
        }

        return back()->with('ok', 'Se quitó la foto subida de "'.$product->name.'".');
    }

    /** Ventas acumuladas: lo ENTREGADO en un rango de fechas (por defecto, el mes en curso). */
    public function sales(Request $request)
    {
        $parse = function (?string $v, Carbon $default): Carbon {
            try {
                return $v ? Carbon::parse($v)->startOfDay() : $default;
            } catch (\Throwable) {
                return $default;
            }
        };
        $desde = $parse($request->query('desde'), today()->startOfMonth());
        $hasta = $parse($request->query('hasta'), today());
        if ($hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        $all = Order::with('items')
            ->whereDate('delivery_date', '>=', $desde->toDateString())
            ->whereDate('delivery_date', '<=', $hasta->toDateString())
            ->orderBy('delivery_date')->get();

        $sold = $all->where('status', 'entregado');
        $open = $all->whereNotIn('status', ['entregado', 'cancelado']);

        $totals = [
            'orders' => $sold->count(),
            'total' => $sold->sum(fn ($o) => $o->total()),
            'paid' => $sold->where('paid', true)->sum(fn ($o) => $o->total()),
            'open_orders' => $open->count(),
            'open_total' => $open->sum(fn ($o) => $o->total()),
            'cancelled' => $all->where('status', 'cancelado')->count(),
            'retiro' => $sold->where('delivery_type', 'retiro')->count(),
            'envio' => $sold->where('delivery_type', 'envio')->count(),
            'web' => $sold->where('source', 'web')->count(),
        ];
        $totals['pending'] = $totals['total'] - $totals['paid'];
        $totals['avg'] = $totals['orders'] ? (int) round($totals['total'] / $totals['orders']) : 0;

        // por dia, con el acumulado corrido
        $running = 0;
        $days = $sold->groupBy(fn ($o) => $o->delivery_date->toDateString())->map(function ($g, $date) use (&$running) {
            $total = $g->sum(fn ($o) => $o->total());
            $running += $total;

            return [
                'date' => Carbon::parse($date),
                'orders' => $g->count(),
                'total' => $total,
                'paid' => $g->where('paid', true)->sum(fn ($o) => $o->total()),
                'running' => $running,
            ];
        })->values();

        // por producto (lo que mas se vendio)
        $products = [];
        foreach ($sold->flatMap->items as $i) {
            $key = mb_strtolower(trim($i->name));
            $products[$key]['name'] ??= $i->name;
            $products[$key]['qty'] = ($products[$key]['qty'] ?? 0) + $i->quantity;
            $products[$key]['total'] = ($products[$key]['total'] ?? 0) + $i->quantity * $i->unit_price;
        }
        uasort($products, fn ($a, $b) => [$b['qty'], $b['total']] <=> [$a['qty'], $a['total']]);

        return view('panel.ventas', compact('desde', 'hasta', 'totals', 'days', 'products'));
    }

    /** Muestra el comprobante que subió el cliente (solo con sesión del panel). */
    public function receipt(Request $request, Order $order)
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($order->receipt_path && $disk->exists($order->receipt_path), 404);

        if ($request->boolean('descargar')) {
            $ext = pathinfo($order->receipt_path, PATHINFO_EXTENSION) ?: 'jpg';

            return $disk->download($order->receipt_path, 'comprobante-pedido-'.$order->id.'.'.$ext);
        }

        return $disk->response($order->receipt_path);
    }
}
