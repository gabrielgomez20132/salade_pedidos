<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

/** Ticket de cocina: se imprime solo cuando un pedido pasa a "En cocina". */
class TicketController extends Controller
{
    /** Pedidos en cocina cuyo ticket todavia no se imprimio. */
    public function pending()
    {
        $ids = Order::where('status', 'preparando')->whereNull('kitchen_printed_at')
            ->orderBy('id')->pluck('id');

        return response()->json(['ids' => $ids]);
    }

    /**
     * "Reclama" el ticket: lo marca como impreso una sola vez, aunque haya dos pantallas abiertas.
     * Devuelve ok=true solo a quien tiene que imprimirlo.
     */
    public function claim(Order $order)
    {
        $n = Order::whereKey($order->id)->whereNull('kitchen_printed_at')->update(['kitchen_printed_at' => now()]);

        return response()->json(['ok' => $n === 1]);
    }

    /** Marca como impresos (sin imprimir) los pedidos que ya estaban en cocina cuando se activo la impresion. */
    public function skipPending()
    {
        Order::where('status', 'preparando')->whereNull('kitchen_printed_at')->update(['kitchen_printed_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function show(Request $request, Order $order)
    {
        $order->load('items');

        return response()->view('kitchen.ticket', [
            'order' => $order,
            'mm' => max(48, min(112, (int) config('salade.ticket_mm', 80))),
            'autoprint' => $request->boolean('imprimir'),
            'test' => false,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test(Request $request)
    {
        return response()->view('kitchen.ticket', [
            'order' => null,
            'mm' => max(48, min(112, (int) config('salade.ticket_mm', 80))),
            'autoprint' => $request->boolean('imprimir'),
            'test' => true,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
