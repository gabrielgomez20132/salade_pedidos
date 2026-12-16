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

    protected function casts(): array
    {
        return [
            'paid' => 'boolean',
            'delivery_date' => 'date',
            'delivered_at' => 'datetime',
            'receipt_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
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

    /** Total en pesos del pedido (requiere items cargados). */
    public function total(): int
    {
        return (int) $this->items->sum(fn ($i) => $i->quantity * $i->unit_price);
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

    /** "Calle 123 · Barrio Norte" para mostrar la direccion completa. */
    public function fullAddress(): string
    {
        return trim($this->address.($this->neighborhood ? ' · Barrio '.$this->neighborhood : ''), ' ·');
    }

    public function displayName(): string
    {
        return $this->customer_name ?: 'Sin nombre';
    }
}
