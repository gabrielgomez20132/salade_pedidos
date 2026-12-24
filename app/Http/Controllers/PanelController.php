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
    public function __construct()
    {
        // las zonas de envio las usan las tarjetas y el formulario de pedido nuevo
        \Illuminate\Support\Facades\View::share('zones', \App\Models\DeliveryZone::activeList());
    }

    /** Zona y costo de envio de un pedido: si no es envio, 0; si no se escribe el monto, el de la zona. */
    private function deliveryAttrs(array $data, ?string $type): array
    {
        if ($type !== 'envio') {
            return ['delivery_zone_id' => null, 'delivery_zone_name' => null, 'delivery_fee' => 0];
        }
        $zone = ! empty($data['delivery_zone_id']) ? \App\Models\DeliveryZone::find($data['delivery_zone_id']) : null;
        $fee = (isset($data['delivery_fee']) && $data['delivery_fee'] !== '') ? (int) $data['delivery_fee'] : ($zone ? (int) $zone->price : 0);

        return ['delivery_zone_id' => $zone?->id, 'delivery_zone_name' => $zone?->name, 'delivery_fee' => $fee];
    }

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
        return view('panel.index', $this->boardData($request) + ['menu' => $this->newOrderMenu(), 'missingReceipts' => Order::missingReceipt()->count()]);
    }

    /** Productos para armar un pedido a mano (mismas reglas que la carta digital). */
    private function newOrderMenu(): array
    {
        $products = Product::where('active', true)->where('price', '>', 0)
            ->where('category', '!=', 'plan')->orderBy('sort')->get();
        $menu = [];
        foreach (Product::CATEGORIES as $key => $label) {
            $list = $products->where('category', $key)->values();
            if ($list->isNotEmpty()) {
                $menu[] = ['key' => $key, 'label' => $label, 'products' => $list];
            }
        }

        return $menu;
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
                      ->orWhere('address_ref', 'like', $like)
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
                    // lo que se entrego hoy sigue viendose en Entregados aunque el pedido fuera de otro dia
                    $q->orWhere(fn ($o) => $o->where('status', 'entregado')->whereDate('delivered_at', today()));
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
        // Entregados: el que se entregó último queda arriba y los anteriores van bajando
        $grouped['entregado'] = $grouped['entregado']
            ->sortByDesc(fn ($o) => [$o->delivered_at?->timestamp ?? 0, $o->id])
            ->values();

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
        // productos elegidos con los botones + / − (qty[id] = cantidad)
        $qty = collect((array) $request->input('qty', []))
            ->map(fn ($q) => max(0, min(50, (int) $q)))->filter()->all();
        $request->merge(['has_cart' => $qty ? '1' : null]);

        $data = $request->validate([
            'has_cart' => 'nullable',
            'qty' => 'nullable|array',
            'notes' => 'nullable|string|max:500',
            'customer_name' => 'nullable|string|max:120|required_without_all:raw_text,items,has_cart',
            'phone' => 'nullable|string|max:40',
            'delivery_type' => ['nullable', Rule::in(['retiro', 'envio'])],
            'address' => 'nullable|string|max:500',
            'neighborhood' => 'nullable|string|max:120',
            'address_ref' => 'nullable|string|max:160',
            'delivery_zone_id' => 'nullable|integer|exists:delivery_zones,id',
            'delivery_fee' => 'nullable|integer|min:0|max:200000',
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
            'address_ref' => $data['address_ref'] ?? null,
        ] + $this->deliveryAttrs($data, $data['delivery_type'] ?? $p['delivery_type']) + [
            'scheduled_time' => $data['scheduled_time'] ?? $p['time'],
            'delivery_date' => $data['delivery_date'] ?? today()->toDateString(),
            'raw_text' => $data['raw_text'] ?? null,
            'notes' => ($data['notes'] ?? null) ?: null,
            'status' => 'nuevo',
        ]);

        $itemsText = trim($data['items'] ?? '');
        $fromMessage = false;
        if ($qty) {
            $result = $this->createCartItems($order, $qty);
        } elseif ($itemsText !== '') {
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
            'address_ref' => 'nullable|string|max:160',
            'delivery_zone_id' => 'nullable|integer|exists:delivery_zones,id',
            'delivery_fee' => 'nullable|integer|min:0|max:200000',
            'scheduled_time' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'notes' => 'nullable|string|max:1000',
        ]);
        $delivery = $this->deliveryAttrs($data, $data['delivery_type'] ?? null);
        // envio "a coordinar": se resuelve al cargar un costo (aunque sea 0 = sin cargo) o si deja de ser envio
        $feeSent = isset($data['delivery_fee']) && $data['delivery_fee'] !== '';
        if ($order->fee_pending && ($delivery['delivery_fee'] > 0 || $feeSent || ($data['delivery_type'] ?? null) === 'retiro')) {
            $delivery['fee_pending'] = false;
        }
        unset($data['delivery_zone_id'], $data['delivery_fee']);
        $order->update($data + $delivery + ['paid' => $request->boolean('paid')]);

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

    /** Tilda/destilda un plato ("salio de cocina"). Solo marca el plato: el estado del pedido lo cambian los botones. */
    public function toggleItem(OrderItem $item): RedirectResponse
    {
        $item->update(['done' => ! $item->done, 'done_at' => $item->done ? null : now()]);
        $item->order->touch();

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
    /** Crea los renglones desde los botones + / − del formulario (precio siempre de la carta). */
    private function createCartItems(Order $order, array $qty): array
    {
        $products = Product::where('active', true)->where('price', '>', 0)
            ->whereIn('id', array_keys($qty))->get();
        $matched = 0;
        $blocked = [];
        foreach ($products as $p) {
            if ($p->category === 'tarta' && ! Order::tartaDay($order->delivery_date)) {
                $blocked[] = $p->name;
                continue;
            }
            $order->items()->create([
                'product_id' => $p->id,
                'name' => $p->name,
                'unit_price' => $p->price,
                'quantity' => $qty[$p->id],
            ]);
            $matched++;
        }
        $order->touch();

        return ['matched' => $matched, 'free' => [], 'blocked' => $blocked];
    }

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
            'products' => Product::orderBy('sort')->orderBy('id')->get()->groupBy('category'),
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
            'alias' => \App\Models\Setting::shopAlias(),
            'titular' => \App\Models\Setting::shopTitular(),
            'leadMinutes' => \App\Models\Setting::leadMinutes(),
            'allZones' => \App\Models\DeliveryZone::orderBy('sort')->orderBy('id')->get(),
            'mapCfg' => \App\Models\Setting::deliveryMap() + ['wanted' => \App\Models\Setting::get('map_enabled', '0') === '1'],
            'products' => Product::where('category', '!=', 'plan')->orderBy('sort')->get()->groupBy('category'),
        ]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $request->validate([
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'maps_url' => ['nullable', 'string', 'max:300', 'url:https'],
            'alias' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9._\\-]+$/'],
            'titular' => ['nullable', 'string', 'max:100'],
            'lead_minutes' => ['nullable', 'integer', 'min:0', 'max:180'],
        ], [
            'lead_minutes.integer' => 'Los minutos de anticipación tienen que ser un número entero (ej: 20).',
            'lead_minutes.min' => 'Los minutos de anticipación no pueden ser negativos.',
            'lead_minutes.max' => 'La anticipación puede ser de hasta 180 minutos (3 horas).',
            'alias.regex' => 'El alias solo puede tener letras, números, puntos y guiones, sin espacios.',
            'alias.max' => 'El alias es demasiado largo.',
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

        if ($request->has('alias')) {
            $a = trim((string) $request->input('alias'));
            \App\Models\Setting::put('alias', $a === '' ? null : $a);   // vacio = el del .env
        }
        if ($request->has('titular')) {
            $t = trim((string) $request->input('titular'));
            \App\Models\Setting::put('titular', $t === '' ? null : $t);
        }
        if ($request->has('lead_minutes')) {
            $l = trim((string) $request->input('lead_minutes'));
            \App\Models\Setting::put('lead_minutes', $l === '' ? null : (string) (int) $l);   // vacio = el de config/salade.php
        }

        return back()->with('ok', 'Datos del local guardados.');
    }

    /** Edita las zonas de envio y sus precios (los pedidos ya tomados no cambian). */
    public function saveZones(Request $request): RedirectResponse
    {
        $request->validate([
            'zones' => 'nullable|array|max:50',
            'zones.*.name' => 'required|string|max:120',
            'zones.*.price' => 'required|integer|min:0|max:200000',
            'zones.*.radius_m' => 'nullable|integer|min:50|max:50000',
            'new' => 'nullable|array|max:10',
            'new.*.name' => 'nullable|string|max:120',
            'new.*.price' => 'nullable|integer|min:0|max:200000',
            'new.*.radius_m' => 'nullable|integer|min:50|max:50000',
            'map_lat' => 'nullable|numeric|between:-90,90',
            'map_lng' => 'nullable|numeric|between:-180,180',
        ], [
            'zones.*.radius_m.integer' => 'El radio tiene que ser un número entero de metros.',
            'zones.*.radius_m.min' => 'El radio mínimo es 50 metros.',
            'new.*.radius_m.integer' => 'El radio tiene que ser un número entero de metros.',
            'zones.*.name.required' => 'Cada zona necesita un nombre.',
            'zones.*.price.required' => 'Cada zona necesita un precio.',
            'zones.*.price.integer' => 'El precio tiene que ser un número entero (sin puntos ni comas).',
            'new.*.price.integer' => 'El precio tiene que ser un número entero (sin puntos ni comas).',
        ]);

        $sort = 0;
        foreach ((array) $request->input('zones', []) as $id => $row) {
            \App\Models\DeliveryZone::whereKey($id)->update([
                'name' => trim($row['name']),
                'price' => (int) $row['price'],
                'radius_m' => ($row['radius_m'] ?? '') === '' ? null : (int) $row['radius_m'],
                'active' => ! empty($row['active']),
                'sort' => ++$sort,
            ]);
        }
        foreach ((array) $request->input('new', []) as $row) {
            if (trim((string) ($row['name'] ?? '')) === '' || ! isset($row['price']) || $row['price'] === '') {
                continue;
            }
            \App\Models\DeliveryZone::create(['name' => trim($row['name']), 'price' => (int) $row['price'], 'radius_m' => ($row['radius_m'] ?? '') === '' ? null : (int) $row['radius_m'], 'active' => true, 'sort' => ++$sort]);
        }

        // mapa de envios: centro y si esta prendido
        if ($request->filled('map_lat') && $request->filled('map_lng')) {
            \App\Models\Setting::put('map_lat', (string) round((float) $request->input('map_lat'), 6));
            \App\Models\Setting::put('map_lng', (string) round((float) $request->input('map_lng'), 6));
        }
        $wantsMap = $request->boolean('map_enabled');
        \App\Models\Setting::put('map_enabled', $wantsMap ? '1' : '0');
        if ($wantsMap && \App\Models\DeliveryZone::mapList()->isEmpty()) {
            return back()->with('warn', 'Zonas guardadas, pero el mapa sigue apagado: ninguna zona activa tiene radio cargado.');
        }

        return back()->with('ok', 'Zonas de envío guardadas.');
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
            'delivery_fee' => (int) $sold->sum('delivery_fee'),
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

        $extra = $this->salesExtra($sold, $all, $desde, $hasta, $totals, $days);

        return view('panel.ventas', array_merge(compact('desde', 'hasta', 'totals', 'days', 'products'), $extra));
    }

    /** Estadísticas extra de Ventas: comparación, días de la semana, horarios, clientes, barrios, categorías. */
    private function salesExtra($sold, $all, Carbon $desde, Carbon $hasta, array $totals, $days): array
    {
        // --- comparación con el período anterior de la misma duración
        $len = $desde->diffInDays($hasta) + 1;
        $prevHasta = $desde->copy()->subDay();
        $prevDesde = $prevHasta->copy()->subDays($len - 1);
        $prev = Order::with('items')->where('status', 'entregado')
            ->whereDate('delivery_date', '>=', $prevDesde->toDateString())
            ->whereDate('delivery_date', '<=', $prevHasta->toDateString())->get();
        $prevTotal = (int) $prev->sum(fn ($o) => $o->total());
        $pct = fn (int $now, int $before) => $before > 0 ? (int) round(($now - $before) * 100 / $before) : null;
        $compare = [
            'desde' => $prevDesde, 'hasta' => $prevHasta,
            'total' => $prevTotal, 'orders' => $prev->count(),
            'avg' => $prev->count() ? (int) round($prevTotal / $prev->count()) : 0,
        ];
        $compare['d_total'] = $pct($totals['total'], $compare['total']);
        $compare['d_orders'] = $pct($totals['orders'], $compare['orders']);
        $compare['d_avg'] = $pct($totals['avg'], $compare['avg']);

        // --- resumen rápido
        $units = (int) $sold->flatMap->items->sum('quantity');
        $best = $days->sortByDesc('total')->first();
        $worst = $days->count() > 1 ? $days->sortBy('total')->first() : null;
        $biggest = $sold->sortByDesc(fn ($o) => $o->total())->first();
        $quick = [
            'units' => $units,
            'units_per_order' => $totals['orders'] ? round($units / $totals['orders'], 1) : 0,
            'per_day' => $days->count() ? (int) round($totals['total'] / $days->count()) : 0,
            'active_days' => $days->count(),
            'best' => $best, 'worst' => $worst,
            'biggest' => $biggest ? ['id' => $biggest->id, 'name' => $biggest->customer_name, 'total' => $biggest->total()] : null,
            'cancel_pct' => ($totals['orders'] + $totals['cancelled']) > 0
                ? (int) round($totals['cancelled'] * 100 / ($totals['orders'] + $totals['cancelled'])) : 0,
        ];

        // --- por día de la semana (lun..dom)
        $names = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 0 => 'Domingo'];
        $weekdays = [];
        foreach ($names as $n => $label) {
            $weekdays[$n] = ['label' => $label, 'orders' => 0, 'total' => 0, 'dates' => []];
        }
        foreach ($sold as $o) {
            $n = $o->delivery_date->dayOfWeek;
            $weekdays[$n]['orders']++;
            $weekdays[$n]['total'] += $o->total();
            $weekdays[$n]['dates'][$o->delivery_date->toDateString()] = true;
        }
        foreach ($weekdays as $n => $w) {
            $weekdays[$n]['avg_day'] = count($w['dates']) ? (int) round($w['total'] / count($w['dates'])) : 0;
        }

        // --- por franja horaria
        $hours = [];
        foreach ($sold as $o) {
            if (! $o->scheduled_time) {
                continue;
            }
            $h = (int) substr($o->scheduled_time, 0, 2);
            $hours[$h]['orders'] = ($hours[$h]['orders'] ?? 0) + 1;
            $hours[$h]['total'] = ($hours[$h]['total'] ?? 0) + $o->total();
        }
        ksort($hours);

        // --- retiro vs envío / carta web vs cargado a mano
        $group = function ($set) {
            $total = (int) $set->sum(fn ($o) => $o->total());

            return ['orders' => $set->count(), 'total' => $total, 'avg' => $set->count() ? (int) round($total / $set->count()) : 0];
        };
        $channels = [
            'retiro' => $group($sold->where('delivery_type', 'retiro')),
            'envio' => $group($sold->where('delivery_type', 'envio')),
            'web' => $group($sold->where('source', 'web')),
            'manual' => $group($sold->where('source', '!=', 'web')),
            'sin_tipo' => $group($sold->whereNotIn('delivery_type', ['retiro', 'envio'])),   // cargados a mano sin elegir retiro/envio
            'todos' => $group($sold),
        ];

        // --- categorías (ensaladas, tartas, bebidas…)
        $cats = Product::pluck('category', 'id');
        $catLabels = ['ensalada' => 'Ensaladas', 'caliente' => 'Platos calientes', 'wrap' => 'Wraps', 'sandwich' => 'Sandwiches', 'tarta' => 'Tartas', 'postre' => 'Postres', 'bebida' => 'Bebidas', 'plan' => 'Planes'];
        $categories = [];
        foreach ($sold->flatMap->items as $i) {
            $c = $i->product_id ? ($cats[$i->product_id] ?? 'otros') : 'otros';
            $label = $catLabels[$c] ?? 'Otros';
            $categories[$label]['name'] = $label;
            $categories[$label]['qty'] = ($categories[$label]['qty'] ?? 0) + $i->quantity;
            $categories[$label]['total'] = ($categories[$label]['total'] ?? 0) + $i->quantity * $i->unit_price;
        }
        uasort($categories, fn ($a, $b) => $b['total'] <=> $a['total']);

        // --- clientes: nuevos vs que ya compraron antes, y los que más compran
        $keyOf = function ($o) {
            $d = preg_replace('/\D+/', '', (string) $o->phone);

            return strlen($d) >= 6 ? 'tel:'.substr($d, -8) : 'n:'.mb_strtolower(trim((string) $o->customer_name));
        };
        $customers = [];
        foreach ($sold as $o) {
            $k = $keyOf($o);
            $customers[$k]['name'] = $customers[$k]['name'] ?? ($o->customer_name ?: 'Sin nombre');
            $customers[$k]['orders'] = ($customers[$k]['orders'] ?? 0) + 1;
            $customers[$k]['total'] = ($customers[$k]['total'] ?? 0) + $o->total();
        }
        uasort($customers, fn ($a, $b) => [$b['total'], $b['orders']] <=> [$a['total'], $a['orders']]);
        $returning = collect($customers)->where('orders', '>', 1)->count();
        $clients = [
            'unique' => count($customers),
            'returning' => $returning,
            'returning_pct' => count($customers) ? (int) round($returning * 100 / count($customers)) : 0,
            'top' => array_slice($customers, 0, 5),
        ];

        // --- barrios (solo envíos)
        $hoods = [];
        foreach ($sold->where('delivery_type', 'envio') as $o) {
            $h = trim((string) $o->neighborhood);
            if ($h === '') {
                continue;
            }
            $k = mb_strtolower($h);
            $hoods[$k]['name'] = $hoods[$k]['name'] ?? $h;
            $hoods[$k]['orders'] = ($hoods[$k]['orders'] ?? 0) + 1;
            $hoods[$k]['total'] = ($hoods[$k]['total'] ?? 0) + $o->total();
        }
        uasort($hoods, fn ($a, $b) => [$b['orders'], $b['total']] <=> [$a['orders'], $a['total']]);

        // --- cobros: con comprobante vs marcados a mano
        $paidSet = $sold->where('paid', true);
        $payments = [
            'with_receipt' => $paidSet->filter(fn ($o) => $o->receipt_path)->count(),
            'manual' => $paidSet->filter(fn ($o) => ! $o->receipt_path)->count(),
            'unpaid' => $sold->where('paid', false)->count(),
        ];

        return compact('compare', 'quick', 'weekdays', 'hours', 'channels', 'categories', 'clients', 'hoods', 'payments');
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
