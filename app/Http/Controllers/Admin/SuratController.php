<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\Surat;
use App\Services\SuratService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SuratController extends Controller
{
    public function index()
    {
        return view('admin.surat.index', [
            'arsip' => Surat::with('pengajuan')->latest()->paginate(20),
        ]);
    }

    public function buat()
    {
        return view('admin.surat.buat', [
            'siap' => Pengajuan::where('status', 'Siap Diteruskan')
                ->whereIn('jenis', ['penerbitan', 'perpanjangan'])
                ->orderBy('jenis')->orderBy('created_at')->get()
                ->groupBy('jenis'),
        ]);
    }

    public function simpan(Request $request, SuratService $suratService)
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['penerbitan', 'perpanjangan'])],
            'pengajuan_id' => ['required', 'array', 'min:1'],
            'pengajuan_id.*' => ['integer'],
        ]);

        $pemohon = Pengajuan::whereIn('id', $data['pengajuan_id'])
            ->where('jenis', $data['jenis'])
            ->where('status', 'Siap Diteruskan')
            ->orderBy('created_at')
            ->get();

        if ($pemohon->count() !== count($data['pengajuan_id'])) {
            throw ValidationException::withMessages([
                'pengajuan_id' => 'Sebagian pemohon tidak berstatus Siap Diteruskan atau jenisnya berbeda. Muat ulang halaman.',
            ]);
        }

        $surat = $suratService->buat($data['jenis'], $pemohon, $request->user()->username);

        return redirect()->route('admin.surat.pratinjau', $surat)
            ->with('sukses', 'Surat dibuat. Periksa pratinjau lalu unduh DOCX/PDF untuk diteruskan ke SRIKANDI/Kominfo.');
    }

    public function pratinjau(Surat $surat)
    {
        $surat->load('pengajuan');

        return view('admin.surat.pratinjau', [
            'surat' => $surat,
            'jenis' => $surat->jenis,
            'pemohon' => $surat->pengajuan,
        ]);
    }

    public function unduh(Surat $surat, string $format)
    {
        abort_unless(in_array($format, ['docx', 'pdf'], true), 404);
        $path = $format === 'docx' ? $surat->docx_path : $surat->pdf_path;
        abort_unless(Storage::disk('local')->exists($path), 404);

        $nama = 'surat-'.$surat->jenis.'-tte-'.$surat->id.'.'.$format;

        return Storage::disk('local')->download($path, $nama);
    }
}
