@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-1">Data Pengguna</h5>
                <p class="text-muted small mb-0">
                    Kelola akun admin dan petugas yang bisa masuk ke sistem.
                </p>
            </div>

            <a href="{{ route('users.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Tambah Pengguna
            </a>
        </div>

        <form method="GET" action="{{ route('users.index') }}" class="row g-2 mb-3">
            <div class="col-md-6">
                <input type="text" name="q" value="{{ $search }}" class="form-control"
                       placeholder="Cari nama atau email">
            </div>
            <div class="col-md-6 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Cari
                </button>
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $users->firstItem() + $loop->index }}</td>

                            <td>
                                {{ $user->name }}
                                @if ($user->id === auth()->id())
                                    <span class="badge bg-info text-dark">Anda</span>
                                @endif
                            </td>

                            <td>{{ $user->email }}</td>

                            <td>
                                <span class="badge {{ $user->isAdmin() ? 'bg-primary' : 'bg-secondary' }}">
                                    {{ ucfirst($user->role) }}
                                </span>
                            </td>

                            <td class="text-nowrap">{{ $user->created_at?->format('d-m-Y') }}</td>

                            <td class="text-nowrap">
                                <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i> Ubah
                                </a>

                                @if ($user->id === auth()->id())
                                    <button type="button" class="btn btn-sm btn-outline-danger" disabled
                                            title="Akun yang sedang dipakai tidak bisa dihapus">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                @else
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" class="d-inline"
                                          onsubmit="return confirm('Hapus pengguna {{ addslashes($user->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Tidak ada pengguna.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $users->links() }}

    </div>
</div>
@endsection