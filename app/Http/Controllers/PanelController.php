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

        return redirect()->route('panel');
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
        return response()->json(['sig' => $this->signature(), 'orders' => Order::count()]);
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
            ->sortBy(fn ($o) => ($o->scheduled_time ?? '99:99').sprintf('%08d', $o->id))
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
            $result = ['matched' => 0, 'free' => []];
        }

        $flash = back()->with('ok', 'Pedido #'.$order->id.' cargado');
        if ($fromMessage) {
            $flash->with('warn', 'Leí '.$result['matched'].' ítem(s) del mensaje del cliente: revisalos en el pedido.');
        } elseif ($result['free']) {
            $flash->with('warn', 'No encontré en la carta: '.implode(', ', $result['free']).' (quedaron sin precio).');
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
        if ($result['free']) {
            $back->with('warn', 'No encontré en la carta: '.implode(', ', $result['free']).' (quedaron sin precio).');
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

        return ['matched' => $matched, 'free' => $free];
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

    /** Muestra el comprobante que subió el cliente (solo con sesión del panel). */
    public function receipt(Order $order)
    {
        abort_unless($order->receipt_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($order->receipt_path), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($order->receipt_path);
    }
}
