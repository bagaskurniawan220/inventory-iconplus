<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    // Kolom yang boleh diisi dari form
    protected $fillable = [
    'category_id',
    'unit_id',
    'supplier_id',
    'sku',
    'name',
    'barcode',
    'uses_serial_number',
    'min_stock',
    'description',
];

    // Relasi kategori
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Relasi satuan
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    // Relasi supplier
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    // Stok barang per lokasi
    public function stocks(): HasMany
    {
        return $this->hasMany(ItemStock::class);
    }

    // Lokasi penyimpanan barang
    public function locations()
    {
        return $this->belongsToMany(
            Location::class,
            'item_stocks',
            'item_id',
            'location_id'
        )->withPivot('quantity');
    }

    // Serial number barang
    public function serials(): HasMany
    {
        return $this->hasMany(ItemSerial::class);
    }

    // Riwayat stok masuk
    public function stockIns(): HasMany
    {
        return $this->hasMany(StockIn::class);
    }

    // Riwayat stok keluar
    public function stockOuts(): HasMany
    {
        return $this->hasMany(StockOut::class);
    }

    // Riwayat transfer barang
    public function stockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class);
    }

    // Riwayat stok opname
    public function stockOpnames(): HasMany
    {
        return $this->hasMany(StockOpname::class);
    }

    // Total stok dari seluruh lokasi
    public function getTotalStockAttribute(): int
    {
        return (int) $this->stocks()->sum('quantity');
    }
    protected function casts(): array
{
    return [
        'uses_serial_number' => 'boolean',
    ];
}
}
