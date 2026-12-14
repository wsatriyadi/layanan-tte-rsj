<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Sesi admin berakhir otomatis setelah tidak aktif sekian menit. */
class SesiAdminAktif
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $terakhir = $request->session()->get('admin_terakhir_aktif');
            $batas = config('tte.admin_idle_minutes', 30) * 60;

            if ($terakhir && now()->timestamp - $terakhir > $batas) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('admin.login')
                    ->withErrors(['username' => 'Sesi berakhir karena tidak aktif. Silakan masuk kembali.']);
            }

            $request->session()->put('admin_terakhir_aktif', now()->timestamp);
        }

        return $next($request);
    }
}
