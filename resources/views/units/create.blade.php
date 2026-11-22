
@extends('layouts.app')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h4>Tambah Satuan Barang</h4>
        <p class="text-muted">
            Masukkan nama dan simbol satuan barang.
        </p>
    </div>

    <div class="card">
        <div class="card-body">

            <form action="{{ route('units.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label">
                        Nama Satuan
                    </label>

                    <input
                        type="text"
                        name="name"
                        id="name"
                        class="form-control @error('name') is-invalid @enderror"
                        value="{{ old('name') }}"
                        placeholder="Contoh: Pieces"
                        maxlength="50"
                        required
                    >

                    @error('name')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="symbol" class="form-label">
                        Simbol Satuan
                    </label>

                    <input
                        type="text"
                        name="symbol"
                        id="symbol"
                        class="form-control @error('symbol') is-invalid @enderror"
                        value="{{ old('symbol') }}"
                        placeholder="Contoh: Pcs"
                        maxlength="10"
                        required
                    >

                    @error('symbol')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        Simpan
                    </button>

                    <a href="{{ route('units.index') }}"
                       class="btn btn-secondary">
                        Kembali
                    </a>
                </div>

            </form>

        </div>
    </div>

</div>
@endsection
