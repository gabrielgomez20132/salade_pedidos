<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Carta digital pública: el cliente arma el pedido y llega al panel. */
class MenuController extends Controller
{
    public function index()
    {
        $products = Product::where('active', true)->where('price', '>', 0)
            ->where('category', '!=', 'plan')->orderBy('sort')->get();

        $categories = [];
        foreach (Product::CATEGORIES as $key => $label) {
            $list = $products->where('category', $key)->values();
            if ($list->isEmpty()) {
                continue;
            }
            $categories[] = [
                'key' => $key,
                'label' => $label,
                'products' => $list->map(fn ($p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'price' => $p->price,
                    'desc' => $p->description,
                    'ingredients' => $p->ingredients ?? [],
                    'choices' => $p->choices ?? [],
                    'tarta' => $p->category === 'tarta',
                    'image' => $this->imageFor($p),
                ])->all(),
            ];
        }

        return view('menu.index', [
            'categories' => $categories,
            'times' => $this->timeSlots(),
            'zones' => \App\Models\DeliveryZone::activeList(),
            'map' => $this->mapConfig(),
            'shop' => \App\Models\Setting::shopConfig(),
            'serverDate' => now()->toDateString(),
            'serverMinutes' => now()->hour * 60 + now()->minute,
        ]);
    }

    /** Datos del mapa de envios para la carta (null si esta apagado: se usa el selector de zonas). */
    private function mapConfig(): ?array
    {
        $m = \App\Models\Setting::deliveryMap();
        if (! $m['enabled']) {
            return null;
        }

        return [
            'lat' => $m['lat'],
            'lng' => $m['lng'],
            'zones' => \App\Models\DeliveryZone::mapList()->map(fn ($z) => [
                'id' => $z->id, 'name' => $z->name, 'price' => (int) $z->price, 'r' => (int) $z->radius_m,
            ])->all(),
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $mapOn = \App\Models\Setting::deliveryMap()['enabled'];

        $data = $request->validate([
            'customer_name' => 'required|string|max:120',
            'phone' => 'required|string|max:40',
            'delivery_type' => ['required', Rule::in(['retiro', 'envio'])],
            'address' => 'required_if:delivery_type,envio|nullable|string|max:500',
            'neighborhood' => 'nullable|string|max:120',
            'address_ref' => 'nullable|string|max:160',
            'delivery_zone_id' => [$mapOn ? 'nullable' : 'required_if:delivery_type,envio', 'nullable', 'integer', Rule::exists('delivery_zones', 'id')->where('active', true)],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'delivery_date' => 'required|date|after_or_equal:today',
            'scheduled_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'notes' => 'nullable|string|max:500',
            'cart' => 'required|string|max:30000',
        ], [
            'delivery_zone_id.required_if' => 'Elegí la zona de envío.',
            'delivery_zone_id.exists' => 'Elegí una zona de envío de la lista.',
        ]);

        $cart = json_decode($data['cart'], true);
        if (! is_array($cart) || ! $cart || count($cart) > 40) {
            $this->fail('cart', 'Tu pedido está vacío.');
        }

        $date = Carbon::parse($data['delivery_date'])->startOfDay();
        if ($date->isWeekend()) {
            $this->fail('delivery_date', 'Atendemos de lunes a viernes.');
        }
        if (! in_array($data['scheduled_time'], $this->timeSlots(), true)) {
            $this->fail('scheduled_time', 'Elegí un horario dentro de nuestra atención.');
        }
        $when = Carbon::parse($date->toDateString().' '.$data['scheduled_time']);
        // 2 minutos de tolerancia: quien eligio un horario justo al limite no lo pierde por tardar en confirmar
        $lead = max(0, \App\Models\Setting::leadMinutes() - 2);
        if ($when->lt(now()->startOfMinute()->addMinutes($lead))) {
            $this->fail('scheduled_time', 'Ese horario ya no está disponible. Elegí uno más tarde o cambiá el día.');
        }

        // El servidor recalcula todo: precios y opciones nunca se toman del navegador
        $products = Product::where('active', true)->where('price', '>', 0)
            ->where('category', '!=', 'plan')->get()->keyBy('id');
        $lines = [];
        $hasTarta = false;

        foreach ($cart as $line) {
            $p = $products[(int) ($line['pid'] ?? 0)] ?? null;
            if (! $p) {
                $this->fail('cart', 'Hay un producto que ya no está disponible. Revisá tu pedido.');
            }
            $hasTarta = $hasTarta || $p->category === 'tarta';
            $qty = max(1, min(50, (int) ($line['qty'] ?? 1)));

            $parts = [];
            foreach ($p->choices ?? [] as $group) {
                $sel = $line['choices'][$group['label']] ?? $group['options'][0];
                if (! in_array($sel, $group['options'], true)) {
                    $this->fail('cart', 'Una opción de '.$p->name.' no es válida.');
                }
                $parts[] = $sel;
            }
            foreach (array_values(array_unique((array) ($line['removed'] ?? []))) as $r) {
                if (! in_array($r, $p->ingredients ?? [], true)) {
                    $this->fail('cart', 'Un ingrediente de '.$p->name.' no es válido.');
                }
                $parts[] = 'sin '.mb_strtolower($r);
            }
            $note = trim((string) ($line['note'] ?? ''));
            if ($note !== '') {
                $parts[] = mb_substr($note, 0, 80);
            }

            $lines[] = [
                'product_id' => $p->id,
                'name' => $p->name,
                'unit_price' => $p->price,
                'quantity' => $qty,
                'notes' => $parts ? mb_substr(implode(' · ', $parts), 0, 255) : null,
            ];
        }

        if ($hasTarta && ! in_array($date->dayOfWeek, [Carbon::TUESDAY, Carbon::THURSDAY], true)) {
            $this->fail('cart', 'Las tartas se hacen solo martes y jueves. Cambiá el día o quitalas del pedido.');
        }

        // el costo de envio sale de la zona elegida, siempre del servidor (nunca del navegador)
        $zone = null;
        $point = false;
        $feePending = false;
        if ($data['delivery_type'] === 'envio') {
            if ($mapOn) {
                // con mapa: la zona sale de la distancia al punto marcado, calculada aca (nunca del navegador).
                // Si el punto cae fuera de las zonas (o no se pudo ubicar), el pedido pasa igual con la direccion
                // escrita y el costo del envio se coordina por WhatsApp.
                $hasPoint = isset($data['lat'], $data['lng']) && $data['lat'] !== '' && $data['lng'] !== '';
                $zone = $hasPoint ? \App\Models\DeliveryZone::forPoint((float) $data['lat'], (float) $data['lng']) : null;
                $point = $hasPoint;
                $feePending = ! $zone;
            } else {
                $zone = \App\Models\DeliveryZone::find($data['delivery_zone_id'] ?? 0);
            }
        }

        $order = DB::transaction(function () use ($data, $date, $lines, $zone, $point, $feePending) {
            $order = Order::create([
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'delivery_type' => $data['delivery_type'],
                'address' => $data['delivery_type'] === 'envio' ? $data['address'] : null,
                'neighborhood' => $data['delivery_type'] === 'envio' ? (trim((string) ($data['neighborhood'] ?? '')) ?: null) : null,
                'address_ref' => $data['delivery_type'] === 'envio' ? (trim((string) ($data['address_ref'] ?? '')) ?: null) : null,
                'lat' => $point ? round((float) $data['lat'], 7) : null,
                'lng' => $point ? round((float) $data['lng'], 7) : null,
                'delivery_zone_id' => $zone?->id,
                'delivery_zone_name' => $zone?->name,
                'delivery_fee' => $zone ? (int) $zone->price : 0,
                'fee_pending' => $feePending,
                'scheduled_time' => $data['scheduled_time'],
                'delivery_date' => $date->toDateString(),
                'notes' => $data['notes'] ?? null,
                'source' => 'web',
                'status' => 'nuevo',
            ]);
            $order->items()->createMany($lines);

            return $order;
        });

        return redirect(URL::signedRoute('gracias', ['order' => $order->id]));
    }

    public function thanks(Order $order)
    {
        $order->load('items');

        $text = "¡Hola Salade Gourmet! Quiero confirmar mi pedido #{$order->id}:\n";
        foreach ($order->items as $i) {
            $text .= "• {$i->quantity}x {$i->name}".($i->notes ? " ({$i->notes})" : '')."\n";
        }
        if ($order->fee_pending) {
            $text .= "Envío: a coordinar (mi dirección está fuera de la zona, ¿me confirman el costo?)\n";
        }
        if ($order->delivery_fee > 0) {
            $text .= 'Envío ('.$order->delivery_zone_name.'): $ '.number_format($order->delivery_fee, 0, ',', '.')."\n";
        }
        $text .= 'Total: $ '.number_format($order->total(), 0, ',', '.')."\n"
            .($order->delivery_type === 'envio' ? 'Envío a: '.$order->fullAddress().($order->address_ref ? "\nReferencia: ".$order->address_ref : '').($order->mapUrl() ? "\nUbicación: ".$order->mapUrl() : '') : 'Retiro por el local')."\n"
            .'Día y hora: '.$order->delivery_date->format('d/m').' '.$order->scheduled_time." hs\n"
            ."A nombre de: {$order->customer_name}";
        if ($order->notes) {
            $text .= "\nAclaración: {$order->notes}";
        }

        $number = \App\Models\Setting::shopWhatsapp();
        $help = "¡Hola Salade Gourmet! Tengo una consulta sobre mi pedido #{$order->id} (a nombre de {$order->customer_name}, ".$order->delivery_date->format('d/m').' '.$order->scheduled_time.' hs): ';

        $fee = "¡Hola Salade Gourmet! Hice el pedido #{$order->id} (a nombre de {$order->customer_name}, ".$order->delivery_date->format('d/m').' '.$order->scheduled_time.' hs) con envío a: '.$order->fullAddress().($order->address_ref ? ' ('.$order->address_ref.')' : '').($order->mapUrl() ? ' · Ubicación: '.$order->mapUrl() : '').'. ¿Cuánto sale el envío?';

        return view('menu.thanks', [
            'order' => $order,
            'feeUrl' => $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($fee) : null,
            'mapsUrl' => \App\Models\Setting::shopMapsUrl(),
            'waUrl' => $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($text) : null,
            'helpUrl' => $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($help) : null,
            'shop' => \App\Models\Setting::shopConfig(),
        ]);
    }

    /** El cliente elige como paga: por transferencia (comprobante) o en efectivo (en el local al retirar / al recibir el envio). */
    public function payMethod(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['metodo' => ['required', Rule::in(['local', 'transferencia'])]]);

        if ($data['metodo'] === 'local') {
            // retiro (paga en el local) o envio (paga al recibir), si todavia no pago ni mando comprobante
            if (! $order->paid && ! $order->receipt_path) {
                $order->update(['pay_at_shop' => true]);
            }
        } elseif (! $order->paid) {
            $order->update(['pay_at_shop' => false]);
        }

        return redirect(URL::signedRoute('gracias', ['order' => $order->id]));
    }

    /** El cliente sube la captura de su transferencia (queda privada, solo la ve el panel). */
    public function receipt(Request $request, Order $order): RedirectResponse
    {
        $request->validate([
            'comprobante' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
        ], [
            'comprobante.required' => 'Elegí la captura o foto del comprobante.',
            'comprobante.mimes' => 'El comprobante tiene que ser una imagen (JPG, PNG, WEBP) o un PDF.',
            'comprobante.max' => 'El archivo es muy pesado (máximo 8 MB).',
            'comprobante.uploaded' => 'No se pudo subir el archivo (¿muy pesado?). Probá con una captura de pantalla.',
        ]);

        if ($order->receipt_path) {
            Storage::disk('local')->delete($order->receipt_path);
        }

        $order->update([
            'receipt_path' => $request->file('comprobante')->store('comprobantes', 'local'),
            'receipt_at' => now(),
        ]);

        return redirect(URL::signedRoute('gracias', ['order' => $order->id]))
            ->with('receipt_ok', true);
    }

    /** Foto del plato (subida desde el panel o incluida en el codigo). */
    private function imageFor(Product $p): ?string
    {
        return $p->photoUrl();
    }

    /** Horarios válidos (cada 30 min dentro de los turnos de atención). */
    private function timeSlots(): array
    {
        $slots = [];
        foreach (config('salade.windows') as [$from, $to]) {
            for ($t = Carbon::createFromFormat('H:i', $from); $t->format('H:i') <= $to; $t->addMinutes(30)) {
                $slots[] = $t->format('H:i');
            }
        }

        return $slots;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
