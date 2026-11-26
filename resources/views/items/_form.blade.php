<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">SKU <span class="text-danger">*</span></label>
        <input type="text" name="sku" value="{{ old('sku', $item->sku ?? '') }}"
               class="form-control @error('sku') is-invalid @enderror" autofocus>
        @error('sku')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">Barcode</label>
        <input type="text" name="barcode" value="{{ old('barcode', $item->barcode ?? '') }}"
               class="form-control @error('barcode') is-invalid @enderror">
        @error('barcode')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-3">
    <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
    <input type="text" name="name" value="{{ old('name', $item->name ?? '') }}"
           class="form-control @error('name') is-invalid @enderror">
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">Kategori <span class="text-danger">*</span></label>
        <select name="category_id" class="form-select @error('category_id') is-invalid @enderror">
            <option value="">- Pilih kategori -</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}"
                    {{ (string) old('category_id', $item->category_id ?? '') === (string) $c->id ? 'selected' : '' }}>
                    {{ $c->name }}
                </option>
            @endforeach
        </select>
        @error('category_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Satuan <span class="text-danger">*</span></label>
        <select name="unit_id" class="form-select @error('unit_id') is-invalid @enderror">
            <option value="">- Pilih satuan -</option>
            @foreach ($units as $u)
                <option value="{{ $u->id }}"
                    {{ (string) old('unit_id', $item->unit_id ?? '') === (string) $u->id ? 'selected' : '' }}>
                    {{ $u->name }}
                </option>
            @endforeach
        </select>
        @error('unit_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4 mb-3">
        <label class="form-label">Supplier</label>
        <select name="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror">
            <option value="">- Tanpa supplier -</option>
            @foreach ($suppliers as $s)
                <option value="{{ $s->id }}"
                    {{ (string) old('supplier_id', $item->supplier_id ?? '') === (string) $s->id ? 'selected' : '' }}>
                    {{ $s->name }}
                </option>
            @endforeach
        </select>
        @error('supplier_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mb-3">
    <div class="form-check">
        <input
            type="checkbox"
            name="uses_serial_number"
            value="1"
            id="uses_serial_number"
            class="form-check-input @error('uses_serial_number') is-invalid @enderror"
            {{ old('uses_serial_number', $item->uses_serial_number ?? false) ? 'checked' : '' }}
        >

        <label class="form-check-label" for="uses_serial_number">
            Barang menggunakan Serial Number
        </label>

        @error('uses_serial_number')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-text">
        Centang jika setiap unit barang memiliki nomor seri unik yang perlu dicatat.
    </div>
</div>
    <input type="number" name="min_stock" min="0" value="{{ old('min_stock', $item->min_stock ?? 0) }}"
           class="form-control @error('min_stock') is-invalid @enderror">
    @error('min_stock')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    <div class="form-text">Kalau stok sudah di bawah atau sama dengan angka ini, di daftar barang tampil merah.</div>
</div>

<div class="mb-3">
    <label class="form-label">Deskripsi</label>
    <textarea name="description" rows="3"
              class="form-control @error('description') is-invalid @enderror">{{ old('description', $item->description ?? '') }}</textarea>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<a href="{{ route('items.index') }}" class="btn btn-light">Batal</a>
<button class="btn btn-primary">Simpan</button>
