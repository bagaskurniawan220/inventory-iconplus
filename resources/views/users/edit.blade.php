@extends('layouts.app')

@section('title', 'Ubah Pengguna')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="mb-3">
            <h5 class="mb-1">Ubah Pengguna</h5>
            <p class="text-muted small mb-0">
                Perbarui data akun. Kosongkan password jika tidak ingin menggantinya.
            </p>
        </div>

        @include('users._form', [
            'action' => route('users.update', $user),
            'method' => 'PUT',
            'user' => $user,
            'roles' => $roles,
        ])

    </div>
</div>
@endsection