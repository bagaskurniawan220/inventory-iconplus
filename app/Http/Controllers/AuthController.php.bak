<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    // Menampilkan halaman login
    public function showLogin()
    {
        return view('auth.login');
    }

    // Memproses form login
    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Email harus diisi.',
            'email.email'       => 'Format email tidak benar.',
            'password.required' => 'Password harus diisi.',
        ]);

        if (Auth::attempt($data, $request->boolean('remember'))) {
            $request->session()->regenerate();

            ActivityLog::create([
                'user_id'     => Auth::id(),
                'action'      => 'login',
                'description' => (Auth::user()?->name ?? 'Pengguna') . ' masuk ke aplikasi',
            ]);

            return redirect()->intended('/dashboard');
        }

        return back()
            ->withErrors(['email' => 'Email atau password salah.'])
            ->onlyInput('email');
    }

    // Menampilkan halaman daftar
    public function showRegister()
    {
        return view('auth.register');
    }

    // Memproses form daftar
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'name.required'      => 'Nama harus diisi.',
            'email.required'     => 'Email harus diisi.',
            'email.email'        => 'Format email tidak benar.',
            'email.unique'       => 'Email ini sudah terdaftar.',
            'password.required'  => 'Password harus diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min'       => 'Password minimal 8 karakter.',
        ]);

        // Role tidak diambil dari input pengguna, selalu petugas.
        // Admin hanya boleh dibuat lewat seeder atau oleh admin sendiri.
        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => $data['password'], // di-hash otomatis oleh casts() di model User
            'role'     => 'petugas',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        ActivityLog::create([
            'user_id'     => $user->id,
            'action'      => 'register',
            'description' => $user->name . ' mendaftar akun baru',
        ]);

        return redirect('/dashboard');
    }

    // Keluar dari aplikasi
    public function logout(Request $request)
    {
        ActivityLog::create([
            'user_id'     => Auth::id(),
            'action'      => 'logout',
            'description' => (Auth::user()?->name ?? 'Pengguna') . ' keluar dari aplikasi',
        ]);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
