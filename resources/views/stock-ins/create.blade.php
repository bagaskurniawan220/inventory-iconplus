
@extends('layouts.app')

@section('title', 'Tambah Stok Masuk')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="mb-3">
            <h5 class="mb-1">Tambah Stok Masuk</h5>
            <p class="text-muted small mb-0">
                Catat barang yang masuk ke gudang.
            </p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Periksa kembali data berikut:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('stock-ins.store') }}" method="POST">
            @csrf

            <div class="row g-3">

                {{-- Barang --}}
                <div class="col-md-6">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <label for="item_id" class="form-label mb-0">
            Barang <span class="text-danger">*</span>
        </label>

        <a href="{{ route('items.create') }}"
           class="btn btn-sm btn-outline-primary">
            <i class="bi bi-plus-circle"></i>
            Tambah Barang Baru
        </a>
    </div>

    <select name="item_id" id="item_id"
            class="form-select" required>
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

                {{-- Lokasi --}}
                <div class="col-md-6">
                    <label for="location_id" class="form-label">
                        Lokasi <span class="text-danger">*</span>
                    </label>
                    <select name="location_id" id="location_id"
                            class="form-select" required>
                        <option value="">-- Pilih lokasi --</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}"
                                @selected(old('location_id') == $location->id)>
                                {{ $location->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Supplier --}}
                <div class="col-md-6">
                    <label for="supplier_id" class="form-label">
                        Supplier
                    </label>
                    <select name="supplier_id" id="supplier_id"
                            class="form-select">
                        <option value="">-- Tanpa supplier --</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}"
                                @selected(old('supplier_id') == $supplier->id)>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Jumlah --}}
                <div class="col-md-6">
                    <label for="quantity" class="form-label">
                        Jumlah Barang <span class="text-danger">*</span>
                    </label>
                    <input type="number" name="quantity" id="quantity"
                           min="1" value="{{ old('quantity', 1) }}"
                           class="form-control @error('quantity') is-invalid @enderror"
                           required>
                    @error('quantity')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Serial Number --}}
                <div class="col-12 d-none" id="serial-section">
                    <label class="form-label">
                        Serial Number <span class="text-danger">*</span>
                    </label>

                    <div class="form-text mb-2" id="serial-info">
                        Masukkan serial number sesuai jumlah barang.
                    </div>

                    <div class="row g-2" id="serial-list"></div>
                </div>

                {{-- Nomor Referensi --}}
                <div class="col-md-6">
                    <label for="reference_no" class="form-label">
                        Nomor Referensi
                    </label>
                    <input type="text" name="reference_no"
                           id="reference_no" maxlength="50"
                           value="{{ old('reference_no') }}"
                           class="form-control"
                           placeholder="Contoh: INV-001">
                </div>

                {{-- Tanggal --}}
                <div class="col-md-6">
                    <label for="transaction_date" class="form-label">
                        Tanggal Transaksi <span class="text-danger">*</span>
                    </label>
                    <input type="date" name="transaction_date"
                           id="transaction_date"
                           value="{{ old('transaction_date', now()->format('Y-m-d')) }}"
                           class="form-control" required>
                </div>

                {{-- Catatan --}}
                <div class="col-12">
                    <label for="notes" class="form-label">Catatan</label>
                    <textarea name="notes" id="notes" rows="3"
                              class="form-control"
                              placeholder="Tambahkan catatan jika diperlukan">{{ old('notes') }}</textarea>
                </div>

            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Simpan
                </button>

                <a href="{{ route('stock-ins.index') }}"
                   class="btn btn-outline-secondary">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const itemSelect = document.getElementById('item_id');
    const quantityInput = document.getElementById('quantity');
    const section = document.getElementById('serial-section');
    const list = document.getElementById('serial-list');
    const info = document.getElementById('serial-info');

    const oldSerials = @json(old('serial_numbers', []));

    function renderSerialInputs() {
        const option = itemSelect.options[itemSelect.selectedIndex];
        const usesSerial = option && option.dataset.serial === '1';
        const quantity = parseInt(quantityInput.value, 10);

        list.innerHTML = '';

        if (!usesSerial) {
            section.classList.add('d-none');
            return;
        }

        section.classList.remove('d-none');

        if (!Number.isInteger(quantity) || quantity < 1) {
            info.textContent = 'Masukkan jumlah barang minimal 1 terlebih dahulu.';
            return;
        }

        info.textContent = 'Masukkan ' + quantity + ' serial number.';

        for (let i = 0; i < quantity; i++) {
            const col = document.createElement('div');
            col.className = 'col-md-6';

            const label = document.createElement('label');
            label.className = 'form-label';
            label.htmlFor = 'serial-' + i;
            label.textContent = 'Serial Number ' + (i + 1);

            const input = document.createElement('input');
            input.type = 'text';
            input.name = 'serial_numbers[]';
            input.id = 'serial-' + i;
            input.maxLength = 100;
            input.required = true;
            input.className = 'form-control';
            input.placeholder = 'Masukkan serial number';
            input.value = oldSerials[i] || '';

            col.appendChild(label);
            col.appendChild(input);
            list.appendChild(col);
        }
    }

    itemSelect.addEventListener('change', renderSerialInputs);
    quantityInput.addEventListener('input', renderSerialInputs);

    renderSerialInputs();
})();
</script>
@endsection
