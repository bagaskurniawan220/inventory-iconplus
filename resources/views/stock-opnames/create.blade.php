@extends('layouts.app')

@section('title', 'Tambah Stok Opname')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="mb-3">
            <h5 class="mb-1">Tambah Stok Opname</h5>
            <p class="text-muted small mb-0">
                Masukkan jumlah hasil hitung fisik. Stok baru berubah setelah disetujui admin.
            </p>
        </div>

        <div class="alert alert-info small">
            Barang dengan serial number tidak tampil di daftar ini.
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('stock-opnames.store') }}" method="POST">
            @csrf

            <div class="row g-3">

                <div class="col-md-6">
                    <label for="item_id" class="form-label">
                        Barang <span class="text-danger">*</span>
                    </label>
                    <select name="item_id" id="item_id" class="form-select" required>
                        <option value="">-- Pilih barang --</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected(old('item_id') == $item->id)>
                                {{ $item->name }} ({{ $item->sku }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="location_id" class="form-label">
                        Lokasi <span class="text-danger">*</span>
                    </label>
                    <select name="location_id" id="location_id" class="form-select" required>
                        <option value="">-- Pilih lokasi --</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected(old('location_id') == $location->id)>
                                {{ $location->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Stok Sistem</label>
                    <input type="text" id="system-qty" class="form-control" value="-" readonly>
                </div>

                <div class="col-md-4">
                    <label for="physical_quantity" class="form-label">
                        Jumlah Fisik <span class="text-danger">*</span>
                    </label>
                    <input type="number" name="physical_quantity" id="physical_quantity" min="0"
                           value="{{ old('physical_quantity') }}" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Selisih</label>
                    <input type="text" id="difference" class="form-control" value="-" readonly>
                </div>

                <div class="col-12">
                    <label for="reason" class="form-label">
                        Alasan <span class="text-muted small">(wajib diisi jika ada selisih)</span>
                    </label>
                    <textarea name="reason" id="reason" rows="2" class="form-control"
                              placeholder="Contoh: barang rusak, salah catat, hilang">{{ old('reason') }}</textarea>
                </div>

            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Simpan
                </button>
                <a href="{{ route('stock-opnames.index') }}" class="btn btn-outline-secondary">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const stocks = @json($stocks);

    const itemSelect = document.getElementById('item_id');
    const locSelect = document.getElementById('location_id');
    const physicalInput = document.getElementById('physical_quantity');
    const systemField = document.getElementById('system-qty');
    const diffField = document.getElementById('difference');

    function update() {
        const itemId = itemSelect.value;
        const locId = locSelect.value;

        if (!itemId || !locId) {
            systemField.value = '-';
            diffField.value = '-';
            return;
        }

        const system = parseInt(stocks[itemId + '-' + locId] ?? 0, 10);
        systemField.value = system;

        if (physicalInput.value === '') {
            diffField.value = '-';
            return;
        }

        const diff = parseInt(physicalInput.value, 10) - system;
        diffField.value = diff > 0 ? '+' + diff : String(diff);
    }

    itemSelect.addEventListener('change', update);
    locSelect.addEventListener('change', update);
    physicalInput.addEventListener('input', update);
    update();
})();
</script>
@endsection