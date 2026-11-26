<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    // Kolom yang boleh diisi dari form
    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'type',
        'description',
        'is_active',
    ];

    // Mengubah is_active menjadi boolean
    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Lokasi induk
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'parent_id');
    }

    // Lokasi anak
    public function children(): HasMany
    {
        return $this->hasMany(Location::class, 'parent_id');
    }

    // Stok barang di lokasi
    public function itemStocks(): HasMany
    {
        return $this->hasMany(ItemStock::class);
    }

    // Barang berserial di lokasi
    public function itemSerials(): HasMany
    {
        return $this->hasMany(ItemSerial::class);
    }

    // Riwayat stok opname di lokasi
    public function stockOpnames(): HasMany
    {
        return $this->hasMany(StockOpname::class);
    }
}
