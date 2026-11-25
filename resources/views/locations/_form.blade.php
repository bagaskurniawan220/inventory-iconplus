
<div class="row g-3">

    {{-- Kode Lokasi --}}
    <div class="col-md-6">
        <label class="form-label">Kode Lokasi <span class="text-danger">*</span></label>
        <input
            type="text"
            name="code"
            class="form-control @error('code') is-invalid @enderror"
            value="{{ old('code', $location->code ?? '') }}"
            placeholder="Contoh: GDG-001"
            required
        >
        @error('code')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Nama Lokasi --}}
    <div class="col-md-6">
        <label class="form-label">Nama Lokasi <span class="text-danger">*</span></label>
        <input
            type="text"
            name="name"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $location->name ?? '') }}"
            placeholder="Contoh: Gudang Utama"
            required
        >
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Jenis Lokasi --}}
    <div class="col-md-6">
        <label class="form-label">Jenis Lokasi <span class="text-danger">*</span></label>
        <select
            name="type"
            class="form-select @error('type') is-invalid @enderror"
            required
        >
            <option value="">-- Pilih Jenis --</option>

            @foreach([
                'warehouse' => 'Gudang',
                'area' => 'Area',
                'rack' => 'Rak',
                'shelf' => 'Shelf',
                'bin' => 'Bin'
            ] as $value => $label)

                <option
                    value="{{ $value }}"
                    @selected(old('type', $location->type ?? '') == $value)
                >
                    {{ $label }}
                </option>

            @endforeach
        </select>
        @error('type')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Lokasi Induk --}}
    <div class="col-md-6">
        <label class="form-label">Lokasi Induk</label>
        <select
            name="parent_id"
            class="form-select @error('parent_id') is-invalid @enderror"
        >
            <option value="">-- Tanpa Induk --</option>

            @foreach($parents as $parent)
                <option
                    value="{{ $parent->id }}"
                    @selected(old('parent_id', $location->parent_id ?? '') == $parent->id)
                >
                    {{ $parent->code }} - {{ $parent->name }}
                </option>
            @endforeach
        </select>
        @error('parent_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Status --}}
    <div class="col-md-6">
        <label class="form-label">Status Lokasi <span class="text-danger">*</span></label>
        <select
            name="is_active"
            class="form-select @error('is_active') is-invalid @enderror"
            required
        >
            <option value="1"
                @selected(old('is_active', isset($location) ? (int) $location->is_active : 1) == 1)>
                Aktif
            </option>

            <option value="0"
                @selected(old('is_active', isset($location) ? (int) $location->is_active : 1) == 0)>
                Nonaktif
            </option>
        </select>
        @error('is_active')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- Deskripsi --}}
    <div class="col-md-12">
        <label class="form-label">Deskripsi</label>
        <textarea
            name="description"
            class="form-control @error('description') is-invalid @enderror"
            rows="3"
            placeholder="Keterangan tambahan lokasi..."
        >{{ old('description', $location->description ?? '') }}</textarea>

        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

</div>
