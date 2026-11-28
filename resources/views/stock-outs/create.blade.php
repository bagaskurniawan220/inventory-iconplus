@extends('layouts.app')

@section('title', 'Tambah Stok Keluar')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="mb-3">
            <h5 class="mb-1">Tambah Stok Keluar</h5>
            <p class="text-muted small mb-0">
                Catat barang yang keluar dari gudang.
            </p>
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

        <form action="{{ route('stock-outs.store') }}" method="POST">
            @csrf

            <div class="row g-3">

                <div class="col-md-6">
                    <label for="item_id" class="form-label">
                        Barang <span class="text-danger">*</span>
                    </label>
                    <select name="item_id" id="item_id" class="form-select" required>
                        <option value="">-- Pilih barang --</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}"
                                    data-serial="{{ $item->uses_serial_number ? 1 : 0 }}"
                                    @selected(old('item_id') == $item->id)>
                                {{ $item->name }} ({{ $item->sku }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="location_id" class="form-label">
                        Lokasi Asal <spans class="text-danger">*</spans>
                    </label>
                    <select name="location_id" id="location_id" class="form-select" required>
                        <option value="">-- Pilih lokasi --</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}"
                                    @selected(old('location_id') == $location->id)>
                                {{ $location->name }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text" id="stock-info"></div>
                </div>

                <div class="col-md-3" id="qty-wrap">
                    <label for="quantity" class="form-label">
                        Jumlah <span class="text-danger">*</span>
                    </label>
                    <input type="number" name="quantity" id="quantity" min="1"
                           value="{{ old('quantity', 1) }}"
                           class="form-control @error('quantity') is-invalid @enderror">
                </div>

                <div class="col-md-3">
                    <label for="transaction_date" class="form-label">
                        Tanggal <span class="text-danger">*</span>
                    </label>
                    <input type="date" name="transaction_date" id="transaction_date"
                           value="{{ old('transaction_date', now()->format('Y-m-d')) }}"
                           class="form-control" required>
                </div>

                <div class="col-md-6">
                    <label for="reference_no" class="form-label">No. Referensi</label>
                    <input type="text" name="reference_no" id="reference_no" maxlength="50"
                           value="{{ old('reference_no') }}" class="form-control"
                           placeholder="Contoh: SPK-001 / BA-2026-01">
                </div>

                <div class="col-12">
                    <label for="notes" class="form-label">Keperluan / Catatan</label>
                    <textarea name="notes" id="notes" rows="2" class="form-control"
                              placeholder="Contoh: pemakaian proyek, peminjaman, barang rusak">{{ old('notes') }}</textarea>
                </div>

                {{-- Pilihan serial number untuk barang yang memakainya --}}
                <div class="col-12 d-none" id="serial-section">
                    <label class="form-label">
                        Serial Number <span class="text-danger">*</span>
                    </label>
                    <div class="form-text mb-2" id="serial-count"></div>
                    <div class="row g-2" id="serial-list"></div>
                </div>

            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Simpan
                </button>
                <a href="{{ route('stock-outs.index') }}" class="btn btn-outline-secondary">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const serials = @json($serials);
    const stocks = @json($stocks);
    const checked = new Set(@json(array_map('intval', old('serial_ids', []))));

    const itemSelect = document.getElementById('item_id');
    const locSelect = document.getElementById('location_id');
    const qtyWrap = document.getElementById('qty-wrap');
    const qtyInput = document.getElementById('quantity');
    const section = document.getElementById('serial-section');
    const list = document.getElementById('serial-list');
    const count = document.getElementById('serial-count');
    const stockInfo = document.getElementById('stock-info');

    function updateCount() {
        const n = list.querySelectorAll('input:checked').length;
        count.textContent = 'Dipilih: ' + n + ' unit';
    }

    function render() {
        // Simpan centang yang sedang aktif sebelum daftar dibuat ulang.
        list.querySelectorAll('input').forEach(function (input) {
            const id = parseInt(input.value, 10);
            input.checked ? checked.add(id) : checked.delete(id);
        });

        const itemId = itemSelect.value;
        const locId = locSelect.value;
        const option = itemSelect.options[itemSelect.selectedIndex];
        const usesSerial = !!option && option.dataset.serial === '1';

        if (itemId && locId) {
            const available = stocks[itemId + '-' + locId] ?? 0;
            stockInfo.textContent = 'Stok tersedia di lokasi ini: ' + available;
        } else {
            stockInfo.textContent = '';
        }

        qtyWrap.classList.toggle('d-none', usesSerial);
        qtyInput.disabled = usesSerial;
        list.innerHTML = '';

        if (!usesSerial) {
            section.classList.add('d-none');
            return;
        }

        section.classList.remove('d-none');

        const available = serials.filter(function (s) {
            return String(s.item_id) === itemId && String(s.location_id) === locId;
        });

        if (!locId) {
            count.textContent = 'Pilih lokasi terlebih dahulu.';
            return;
        }

        if (available.length === 0) {
            count.textContent = 'Tidak ada serial number yang tersedia di lokasi ini.';
            return;
        }

        available.forEach(function (s) {
            const col = document.createElement('div');
            col.className = 'col-md-4';

            const wrapper = document.createElement('div');
            wrapper.className = 'form-check';

            const input = document.createElement('input');
            input.type = 'checkbox';
            input.className = 'form-check-input';
            input.name = 'serial_ids[]';
            input.value = s.id;
            input.id = 'serial-' + s.id;
            input.checked = checked.has(s.id);
            input.addEventListener('change', updateCount);

            const label = document.createElement('label');
            label.className = 'form-check-label';
            label.htmlFor = input.id;
            label.textContent = s.serial_number;

            wrapper.appendChild(input);
            wrapper.appendChild(label);
            col.appendChild(wrapper);
            list.appendChild(col);
        });

        updateCount();
    }

    itemSelect.addEventListener('change', render);
    locSelect.addEventListener('change', render);
    render();
})();
</script>
@endsection
