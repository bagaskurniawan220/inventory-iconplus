<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Peran yang tersedia.
     */
    private const ROLES = [
        'admin' => 'Admin',
        'petugas' => 'Petugas',
    ];

    /**
     * Menampilkan daftar pengguna.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users', 'search'));
    }

    /**
     * Menampilkan formulir tambah pengguna.
     */
    public function create()
    {
        return view('users.create', ['roles' => self::ROLES]);
    }

    /**
     * Menyimpan pengguna baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], $this->messages());

        // Password otomatis dienkripsi oleh cast "hashed" pada model User.
        $user = User::create($data);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'tambah pengguna',
            'description' => "Menambah pengguna {$user->name} ({$user->email}) dengan peran {$user->role}.",
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Menampilkan formulir ubah pengguna.
     */
    public function edit(User $user)
    {
        return view('users.edit', [
            'user' => $user,
            'roles' => self::ROLES,
        ]);
    }

    /**
     * Menyimpan perubahan pengguna.
     */
    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], $this->messages());

        // Menjaga agar admin tidak kehilangan akses.
        if ($user->isAdmin() && $data['role'] !== 'admin') {
            if ($user->id === Auth::id()) {
                return back()
                    ->withErrors(['role' => 'Anda tidak bisa mengubah peran akun Anda sendiri.'])
                    ->withInput();
            }

            if (User::where('role', 'admin')->count() <= 1) {
                return back()
                    ->withErrors(['role' => 'Admin terakhir tidak bisa diubah menjadi petugas.'])
                    ->withInput();
            }
        }

        // Password kosong berarti tidak diganti.
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'ubah pengguna',
            'description' => "Mengubah data pengguna {$user->name} ({$user->email}).",
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    /**
     * Menghapus pengguna.
     */
    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak bisa menghapus akun yang sedang dipakai.');
        }

        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'Admin terakhir tidak bisa dihapus.');
        }

        $name = $user->name;
        $email = $user->email;

        try {
            $user->delete();
        } catch (QueryException $e) {
            // 23000 = pelanggaran relasi (pengguna sudah punya riwayat).
            if ((string) $e->getCode() === '23000') {
                return back()->with(
                    'error',
                    "Pengguna {$name} sudah memiliki riwayat transaksi atau aktivitas sehingga tidak bisa dihapus."
                );
            }

            throw $e;
        }

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'hapus pengguna',
            'description' => "Menghapus pengguna {$name} ({$email}).",
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', 'Pengguna berhasil dihapus.');
    }

    /**
     * Pesan validasi dalam Bahasa Indonesia.
     */
    private function messages(): array
    {
        return [
            'name.required' => 'Nama harus diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',
            'email.required' => 'Email harus diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email sudah dipakai pengguna lain.',
            'role.required' => 'Peran harus dipilih.',
            'role.in' => 'Peran tidak valid.',
            'password.required' => 'Password harus diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ];
    }
}