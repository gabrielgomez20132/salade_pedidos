<?php

namespace App\Http\Controllers;

use App\Models\CashClosing;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CashClosingController extends Controller
{
    private function parseDate(?string $v): Carbon
    {
        try {
            return $v ? Carbon::parse($v)->startOfDay() : today();
        } catch (\Throwable) {
            return today();
        }
    }

    /** Calcula en vivo lo que se vendio en un dia (pedidos entregados de esa fecha). */
    private function snapshot(Carbon $date): array
    {
        $all = Order::with('items')->whereDate('delivery_date', $date->toDateString())->orderBy('scheduled_time')->orderBy('id')->get();
        $sold = $all->where('status', 'entregado');
        $open = $all->whereNotIn('status', ['entregado', 'cancelado']);

        $sum = fn ($set) => (int) $set->sum(fn ($o) => $o->total());
        $total = $sum($sold);
        $paid = $sum($sold->where('paid', true));

        $cats = Product::pluck('category', 'id');
        $lines = [];
        foreach ($sold->flatMap->items as $i) {
            $key = mb_strtolower(trim($i->name));
            $lines[$key]['name'] ??= $i->name;
            $lines[$key]['category'] ??= $i->product_id ? ($cats[$i->product_id] ?? null) : null;
            $lines[$key]['quantity'] = ($lines[$key]['quantity'] ?? 0) + $i->quantity;
            $lines[$key]['total'] = ($lines[$key]['total'] ?? 0) + $i->quantity * $i->unit_price;
        }
        uasort($lines, fn ($a, $b) => [$b['quantity'], $b['total']] <=> [$a['quantity'], $a['total']]);

        $detail = $sold->map(fn ($o) => [
            'id' => $o->id,
            'name' => $o->customer_name ?: 'Sin nombre',
            'type' => $o->delivery_type,
            'time' => $o->scheduled_time,
            'total' => $o->total(),
            'paid' => (bool) $o->paid,
            'receipt' => (bool) $o->receipt_path,
            'source' => $o->source,
            'items' => $o->items->map(fn ($i) => $i->quantity.'× '.$i->name)->implode(', '),
        ])->values()->all();

        return [
            'orders_count' => $sold->count(),
            'units' => (int) $sold->flatMap->items->sum('quantity'),
            'total' => $total,
            'paid_total' => $paid,
            'pending_total' => $total - $paid,
            'retiro_count' => $sold->where('delivery_type', 'retiro')->count(),
            'retiro_total' => $sum($sold->where('delivery_type', 'retiro')),
            'envio_count' => $sold->where('delivery_type', 'envio')->count(),
            'envio_total' => $sum($sold->where('delivery_type', 'envio')),
            'delivery_fee_total' => (int) $sold->sum('delivery_fee'),
            'web_count' => $sold->where('source', 'web')->count(),
            'manual_count' => $sold->where('source', '!=', 'web')->count(),
            'cancelled_count' => $all->where('status', 'cancelado')->count(),
            'open_count' => $open->count(),
            'open_total' => $sum($open),
            'lines' => array_values($lines),
            'detail' => $detail,
            'open_orders' => $open->map(fn ($o) => ['id' => $o->id, 'name' => $o->customer_name ?: 'Sin nombre', 'status' => $o->status, 'time' => $o->scheduled_time, 'total' => $o->total()])->values()->all(),
        ];
    }

    /** Pantalla del cierre de un dia: si ya esta cerrado muestra lo guardado, si no, el calculo en vivo. */
    public function show(Request $request)
    {
        $date = $this->parseDate($request->query('fecha'));
        $closing = CashClosing::with('items')->whereDate('closing_date', $date->toDateString())->first();
        $live = $this->snapshot($date);

        $changed = false;
        if ($closing) {
            $changed = $closing->orders_count !== $live['orders_count'] || (int) $closing->total !== $live['total'] || (int) $closing->paid_total !== $live['paid_total'];
        }

        return view('cierre.show', compact('date', 'closing', 'live', 'changed'));
    }

    /** Guarda (o vuelve a guardar) el cierre del dia. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ], [
            'fecha.before_or_equal' => 'No se puede cerrar la caja de un día que todavía no pasó.',
            'notes.max' => 'Las observaciones son demasiado largas.',
        ]);

        $date = Carbon::parse($data['fecha'])->startOfDay();
        $s = $this->snapshot($date);
        $lines = $s['lines'];
        $detail = $s['detail'];
        unset($s['lines'], $s['detail'], $s['open_orders']);

        $closing = CashClosing::whereDate('closing_date', $date->toDateString())->first();

        \Illuminate\Support\Facades\DB::transaction(function () use (&$closing, $date, $s, $lines, $detail, $data) {
            $payload = $s + [
                'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
                'detail' => $detail,
                'closed_at' => now(),
            ];
            if ($closing) {
                $closing->update($payload + ['times_closed' => $closing->times_closed + 1]);
                \App\Models\CashClosingItem::where('cash_closing_id', $closing->id)->delete();
            } else {
                $closing = CashClosing::create($payload + ['closing_date' => $date->toDateString(), 'times_closed' => 1]);
            }
            foreach ($lines as $l) {
                $closing->items()->create($l);
            }
        });

        return redirect()->route('closing', ['fecha' => $date->toDateString()])
            ->with('ok', 'Caja del '.$date->translatedFormat('d/m/Y').' cerrada y guardada.');
    }

    /** Historial de cierres. */
    public function index(Request $request)
    {
        $closings = CashClosing::orderByDesc('closing_date')->paginate(31);

        return view('cierre.index', compact('closings'));
    }
}
