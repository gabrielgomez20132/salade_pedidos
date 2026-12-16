<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Cierre de caja de un dia: foto de lo vendido, guardada para consultarla despues. */
class CashClosing extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'closing_date' => 'date',
            'closed_at' => 'datetime',
            'detail' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(CashClosingItem::class)->orderByDesc('quantity')->orderBy('name');
    }
}
