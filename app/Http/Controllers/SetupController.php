<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Setup sekali-jalan: membuat akun admin pertama.
 * Setelah ada satu akun, halaman ini terkunci permanen.
 */
class SetupController extends Controller
{
    public function form()
    {
        if ($this->sudahAdaAdmin()) {
            return redirect()->route('admin.login');
        }

        return view('publik.setup');
    }

    public function simpan(Request $request)
    {
        abort_if($this->sudahAdaAdmin(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi minimal 10 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        $admin = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => null,
            'password' => Hash::make($data['password']),
        ]);

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')
            ->with('sukses', 'Akun admin dibuat. Lengkapi kunci Turnstile dan Telegram di menu Pengaturan.');
    }

    private function sudahAdaAdmin(): bool
    {
        return Schema::hasTable('users') && User::query()->exists();
    }
}
