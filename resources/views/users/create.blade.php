@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="mb-3">
            <h5 class="mb-1">Tambah Pengguna</h5>
            <p class="text-muted small mb-0">
                Buat akun baru untuk admin atau petugas.
            </p>
        </div>

        @include('users._form', [
            'action' => route('users.store'),
            'method' => 'POST',
            'user' => null,
            'roles' => $roles,
        ])

    </div>
</div>
@endsection