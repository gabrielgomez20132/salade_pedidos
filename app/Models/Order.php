<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $guarded = [];

    public const STATUSES = [
        'nuevo' => 'Pendientes',
        'preparando' => 'En cocina',
        'listo' => 'Listos',
        'entregado' => 'Entregados',
        'cancelado' => 'Cancelados',
    ];

    public const FLOW = ['nuevo', 'preparando', 'listo', 'entregado'];

    protected static function booted(): void
    {
        // cada vez que un pedido pasa (o vuelve) a "En cocina" hay que imprimir su ticket de nuevo
        static::updating(function (Order $o) {
            if ($o->isDirty('status') && $o->status === 'preparando' && ! $o->isDirty('kitchen_printed_at')) {
                $o->kitchen_printed_at = null;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'paid' => 'boolean',
            'pay_at_shop' => 'boolean',
            'fee_pending' => 'boolean',
            'delivery_date' => 'date',
            'delivered_at' => 'datetime',
            'receipt_at' => 'datetime',
            'kitchen_printed_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** Pedidos de la carta que deben el comprobante (ni pagados, ni con comprobante, ni pagan en el local). */
    public function scopeMissingReceipt($q)
    {
        return $q->where('source', 'web')->where('status', '!=', 'cancelado')
            ->whereNull('receipt_path')->where('paid', false)
            ->where(fn ($w) => $w->where('pay_at_shop', false)->orWhereNull('pay_at_shop'));
    }

    /** Telefono del cliente listo para wa.me (549 + codigo de area + numero), o null si no se puede armar. */
    public function whatsappNumber(): ?string
    {
        $d = ltrim(preg_replace('/\D+/', '', (string) $this->phone), '0');
        if (strlen($d) > 10 && str_starts_with($d, '54')) {
            $d = ltrim(substr($d, 2), '0');
            if (strlen($d) > 10 && str_starts_with($d, '9')) {
                $d = substr($d, 1);
            }
        }
        // "383 15 4123456": el 15 sobra solo si el numero quedo con 12 digitos
        if (strlen($d) === 12) {
            $d = preg_replace('/^(\d{3}|\d{4}|\d{2})15(\d{6,8})$/', '$1$2', $d);
        }

        return strlen($d) === 10 ? '549'.$d : null;
    }

    /** Datos que todavía faltan cargar. */
    public function missingFields(): array
    {
        $m = [];
        if (! $this->customer_name) {
            $m[] = 'nombre';
        }
        if (! $this->delivery_type) {
            $m[] = 'retiro/envío';
        } elseif ($this->delivery_type === 'envio' && ! $this->address) {
            $m[] = 'dirección';
        }
        if (! $this->scheduled_time) {
            $m[] = 'horario';
        }

        return $m;
    }

    public function nextStatus(): ?string
    {
        $i = array_search($this->status, self::FLOW, true);

        return $i === false ? null : (self::FLOW[$i + 1] ?? null);
    }

    /** Texto del botón para pasar al siguiente estado. */
    public function nextLabel(): ?string
    {
        return match ($this->nextStatus()) {
            'preparando' => 'Pasar a cocina',
            'listo' => 'Marcar listo',
            'entregado' => $this->delivery_type === 'envio' ? 'Despachado' : 'Retirado por el cliente',
            default => null,
        };
    }

    /** Total de los platos, sin el envio (requiere items cargados). */
    public function itemsTotal(): int
    {
        return (int) $this->items->sum(fn ($i) => $i->quantity * $i->unit_price);
    }

    /** Total en pesos del pedido: platos + costo de envio (requiere items cargados). */
    public function total(): int
    {
        return $this->itemsTotal() + (int) $this->delivery_fee;
    }

    /** Las tartas se hacen solo martes y jueves. */
    public static function tartaDay($date): bool
    {
        return $date !== null && in_array(\Illuminate\Support\Carbon::parse($date)->dayOfWeek, [2, 4], true);
    }

    /** ¿Tiene tartas y la fecha no es martes ni jueves? */
    public function tartaDayWarning(): bool
    {
        return $this->delivery_date !== null
            && ! in_array($this->delivery_date->dayOfWeek, [2, 4], true)
            && $this->items->contains(fn ($i) => str_starts_with($i->name, 'Tarta'));
    }

    /** Enlace de Google Maps al punto que marco el cliente (null si no uso el mapa). */
    public function mapUrl(): ?string
    {
        return ($this->lat !== null && $this->lng !== null)
            ? 'https://www.google.com/maps?q='.rtrim(rtrim(number_format((float) $this->lat, 7, '.', ''), '0'), '.').','.rtrim(rtrim(number_format((float) $this->lng, 7, '.', ''), '0'), '.')
            : null;
    }

    /** "Calle 123 · Barrio Norte" para mostrar la direccion completa. */
    public function fullAddress(): string
    {
        // si el cliente ya escribio "Barrio Norte" no se repite la palabra
        $barrio = trim((string) $this->neighborhood);
        if ($barrio !== '' && ! preg_match('/^(barrio|b[°º])/iu', $barrio)) {
            $barrio = 'Barrio '.$barrio;
        }

        return trim($this->address.($barrio !== '' ? ' · '.$barrio : ''), ' ·');
    }

    public function displayName(): string
    {
        return $this->customer_name ?: 'Sin nombre';
    }
}
