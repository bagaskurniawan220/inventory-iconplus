@php
    $isEdit = $user !== null;
    $isSelf = $isEdit && $user->id === auth()->id();
@endphp

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $action }}" method="POST">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="row g-3">

        <div class="col-md-6">
            <label for="name" class="form-label">
                Nama <span class="text-danger">*</span>
            </label>
            <input type="text" name="name" id="name" maxlength="255"
                   value="{{ old('name', $user?->name) }}" class="form-control" required>
        </div>

        <div class="col-md-6">
            <label for="email" class="form-label">
                Email <span class="text-danger">*</span>
            </label>
            <input type="email" name="email" id="email" maxlength="255"
                   value="{{ old('email', $user?->email) }}" class="form-control" required>
        </div>

        <div class="col-md-6">
            <label for="role" class="form-label">
                Peran <span class="text-danger">*</span>
            </label>

            @if ($isSelf)
                {{-- Peran akun sendiri tidak boleh diubah --}}
                <input type="hidden" name="role" value="{{ $user->role }}">
                <select id="role" class="form-select" disabled>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="form-text">Peran akun yang sedang dipakai tidak bisa diubah.</div>
            @else
                <select name="role" id="role" class="form-select" required>
                    <option value="">-- Pilih peran --</option>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $user?->role) === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            @endif
        </div>

        <div class="col-md-6"></div>

        <div class="col-md-6">
            <label for="password" class="form-label">
                Password
                @if (! $isEdit)
                    <span class="text-danger">*</span>
                @endif
            </label>
            <input type="password" name="password" id="password" minlength="8"
                   class="form-control" autocomplete="new-password"
                   @if (! $isEdit) required @endif>
            <div class="form-text">
                {{ $isEdit ? 'Kosongkan jika tidak ingin mengganti password.' : 'Minimal 8 karakter.' }}
            </div>
        </div>

        <div class="col-md-6">
            <label for="password_confirmation" class="form-label">
                Konfirmasi Password
                @if (! $isEdit)
                    <span class="text-danger">*</span>
                @endif
            </label>
            <input type="password" name="password_confirmation" id="password_confirmation" minlength="8"
                   class="form-control" autocomplete="new-password"
                   @if (! $isEdit) required @endif>
        </div>

    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-save"></i> Simpan
        </button>
        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>