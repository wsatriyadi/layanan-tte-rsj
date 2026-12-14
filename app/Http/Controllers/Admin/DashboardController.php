<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\Surat;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $perJenis = Pengajuan::select('jenis', DB::raw('COUNT(*) as total'))
            ->groupBy('jenis')->pluck('total', 'jenis');
        $perStatus = Pengajuan::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')->pluck('total', 'status');

        return view('admin.dashboard', [
            'totalBaru' => Pengajuan::where('status', 'Baru')->count(),
            'siapDiteruskan' => Pengajuan::where('status', 'Siap Diteruskan')->count(),
            'totalSurat' => Surat::count(),
            'totalSemua' => Pengajuan::count(),
            'perJenis' => $perJenis,
            'perStatus' => $perStatus,
            'terbaru' => Pengajuan::latest()->limit(10)->get(),
        ]);
    }
}
