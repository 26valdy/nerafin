<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

// Controller autentikasi untuk proses login, redirect berdasarkan role, dan logout.
class LoginController extends Controller
{
    // Menampilkan halaman form login.
    public function show(): View
    {
        return view('auth.login');
    }

    // Memvalidasi kredensial, meregenerasi session, lalu mengarahkan user sesuai role.
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Gunakan format email yang valid, contoh nama@domain.id.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate(); // Cegah session fixation setelah login berhasil

            /** @var \App\Models\User $user */
            $user = Auth::user();

            if ($user->isKetua()) {
                return redirect()->intended(route('ketua.dashboard'));
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()
            ->withErrors([
                'auth_failed' => 'Data belum valid. Periksa kembali email dan password Anda.',
                'email' => 'Email atau password yang dimasukkan tidak sesuai.',
            ])
            ->onlyInput('email');
    }

    // Menghapus sesi autentikasi dan mengarahkan kembali ke halaman login.
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
