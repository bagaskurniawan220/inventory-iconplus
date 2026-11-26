<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransferDetail extends Model
{
    protected $fillable = [
        'stock_transfer_id',
        'item_serial_id',
    ];

    public function stockTransfer(): BelongsTo
    {
        return $this->belongsTo(StockTransfer::class);
    }

    public function itemSerial(): BelongsTo
    {
        return $this->belongsTo(ItemSerial::class);
    }
}
