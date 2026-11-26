<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOutDetail extends Model
{
    protected $fillable = [
        'stock_out_id',
        'item_serial_id',
    ];

    public function stockOut(): BelongsTo
    {
        return $this->belongsTo(StockOut::class);
    }

    public function itemSerial(): BelongsTo
    {
        return $this->belongsTo(ItemSerial::class);
    }
}
