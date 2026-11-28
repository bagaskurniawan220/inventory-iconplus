<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemSerial;
use App\Models\ItemStock;
use App\Models\Location;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\StockTransfer;
use App\Models\Supplier;

class DashboardController extends Controller
{
    public function index()
    {
        $monthStart = now()->startOfMonth()->toDateString();

        // Kartu ringkasan.
        $totalItems = Item::count();
        $totalStock = (int) ItemStock::sum('quantity');
        $totalLocations = Location::count();
        $totalSuppliers = Supplier::count();

        // Aktivitas bulan ini.
        $stockInMonth = (int) StockIn::where('transaction_date', '>=', $monthStart)->sum('quantity');
        $stockOutMonth = (int) StockOut::where('transaction_date', '>=', $monthStart)->sum('quantity');
        $transferMonth = StockTransfer::where('transaction_date', '>=', $monthStart)->count();

        // Jumlah serial number per status.
        $serialByStatus = ItemSerial::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // Barang dengan total stok di bawah atau sama dengan batas minimum.
        $lowStockItems = Item::query()
            ->select('items.*')
            ->selectSub(
                ItemStock::selectRaw('COALESCE(SUM(quantity), 0)')
                    ->whereColumn('item_stocks.item_id', 'items.id'),
                'current_stock'
            )
            ->where('min_stock', '>', 0)
            ->whereRaw(
                '(SELECT COALESCE(SUM(quantity), 0) FROM item_stocks WHERE item_stocks.item_id = items.id) <= items.min_stock'
            )
            ->orderBy('name')
            ->get();

        // Total stok per lokasi.
        $stockByLocation = ItemStock::selectRaw('location_id, SUM(quantity) as total')
            ->groupBy('location_id')
            ->with('location')
            ->orderByDesc('total')
            ->get();

        // Transaksi terakhir.
        $recentIns = StockIn::with(['item', 'location', 'user'])
            ->latest('transaction_date')
            ->latest('id')
            ->take(5)
            ->get();

        $recentOuts = StockOut::with(['item', 'location', 'user'])
            ->latest('transaction_date')
            ->latest('id')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalItems',
            'totalStock',
            'totalLocations',
            'totalSuppliers',
            'stockInMonth',
            'stockOutMonth',
            'transferMonth',
            'serialByStatus',
            'lowStockItems',
            'stockByLocation',
            'recentIns',
            'recentOuts'
        ));
    }
}
