<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\URL;

/** Pedidos de la carta que todavia no tienen comprobante: la lista para escribirles por WhatsApp. */
class PendingReceiptController extends Controller
{
    public function index()
    {
        $orders = Order::missingReceipt()->with('items')
            ->orderBy('delivery_date')->orderBy('scheduled_time')->orderBy('id')->get()
            ->each(function (Order $o) {
                $o->setAttribute('chat_url', $this->chatUrl($o));
            });

        $today = today();

        return view('panel.comprobantes', [
            'groups' => [
                'Para hoy' => $orders->filter(fn ($o) => $o->delivery_date->isSameDay($today)),
                'Próximos días' => $orders->filter(fn ($o) => $o->delivery_date->gt($today) && ! $o->delivery_date->isSameDay($today)),
                'De días anteriores' => $orders->filter(fn ($o) => $o->delivery_date->lt($today))->reverse(),   // el mas reciente arriba
            ],
            'count' => $orders->count(),
            'sum' => $orders->sum(fn ($o) => $o->total()),
        ]);
    }

    /** WhatsApp del cliente con el mensaje ya escrito y el enlace para subir el comprobante (null si el telefono no sirve). */
    private function chatUrl(Order $o): ?string
    {
        $number = $o->whatsappNumber();
        if ($number === null) {
            return null;
        }

        $when = match (true) {
            $o->delivery_date->isToday() => 'para hoy',
            $o->delivery_date->isTomorrow() => 'para mañana',
            default => 'del '.$o->delivery_date->format('d/m'),
        };
        $alias = Setting::shopAlias();
        $text = '¡Hola '.$o->displayName().'! Te escribimos de Salade Gourmet por tu pedido #'.$o->id.' '.$when
            .($o->scheduled_time ? ' a las '.$o->scheduled_time.' hs' : '').".\n\n"
            .'Todavía no nos llegó el comprobante de la transferencia: $ '.number_format($o->total(), 0, ',', '.')
            .($o->fee_pending ? ' (sin el envío, que lo coordinamos aparte)' : '')
            .($alias !== '' ? ' al alias '.$alias : '').".\n\n"
            ."Podés mandarlo por este chat o subirlo acá:\n".URL::signedRoute('gracias', ['order' => $o->id])."\n\n"
            .($o->delivery_type === 'envio' ? 'Si preferís pagar al recibirlo, avisanos. ¡Gracias!' : 'Si preferís pagar en el local, avisanos. ¡Gracias!');

        return 'https://wa.me/'.$number.'?text='.rawurlencode($text);
    }
}
