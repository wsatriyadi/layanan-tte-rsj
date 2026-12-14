<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lampiran;
use App\Models\Pengajuan;
use App\Services\LampiranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengajuanController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->queryTersaring($request);

        return view('admin.pengajuan.index', [
            'daftar' => $query->latest()->paginate(20)->withQueryString(),
            'jenisLabel' => Pengajuan::JENIS_LABEL,
            'semuaStatus' => array_values(array_unique(array_merge(
                Pengajuan::STATUS_USULAN, Pengajuan::STATUS_LAPORAN
            ))),
        ]);
    }

    public function show(Pengajuan $pengajuan)
    {
        $pengajuan->load(['lampiran', 'riwayat', 'surat']);

        return view('admin.pengajuan.show', ['p' => $pengajuan]);
    }

    /** Koreksi data oleh admin (mis. setelah perbaikan lewat WhatsApp). */
    public function update(Request $request, Pengajuan $pengajuan)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'nip' => ['required', 'digits:18'],
            'nik' => ['nullable', 'digits:16'],
            'jabatan' => ['required', 'string', 'max:200'],
            'pangkat' => ['nullable', 'string', 'max:100'],
            'whatsapp' => ['required', 'string', 'max:20'],
            'nama_admin' => ['nullable', 'string', 'max:150'],
            'catatan_publik' => ['nullable', 'string', 'max:1000'],
            'catatan_internal' => ['nullable', 'string', 'max:5000'],
        ]);

        $data['whatsapp'] = preg_replace('/\D+/', '', $data['whatsapp']);
        if (str_starts_with($data['whatsapp'], '0')) {
            $data['whatsapp'] = '62'.substr($data['whatsapp'], 1);
        }

        $pengajuan->update($data);

        return back()->with('sukses', 'Data diperbarui.');
    }

    public function ubahStatus(Request $request, Pengajuan $pengajuan)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in($pengajuan->statusTersedia())],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $pengajuan->ubahStatus($data['status'], $data['catatan'] ?? null, $request->user()->username);
        if (! empty($data['catatan'])) {
            $pengajuan->update(['catatan_publik' => $data['catatan']]);
        }

        return back()->with('sukses', 'Status diubah menjadi '.$data['status'].'.');
    }

    /** Admin mengganti/menambah lampiran setelah perbaikan dari pemohon. */
    public function gantiLampiran(Request $request, Pengajuan $pengajuan, LampiranService $lampiran)
    {
        $data = $request->validate([
            'jenis_lampiran' => ['required', Rule::in(array_keys(Lampiran::JENIS_LABEL))],
            'file' => LampiranService::aturan(true),
        ]);

        $lampiran->ganti($pengajuan, $data['jenis_lampiran'], $request->file('file'));

        return back()->with('sukses', 'Lampiran diperbarui.');
    }

    /** Unduh lampiran privat — hanya admin login, tercatat. */
    public function unduhLampiran(Request $request, Lampiran $lampiran)
    {
        abort_unless(Storage::disk('local')->exists($lampiran->path), 404);

        DB::table('unduhan_lampiran')->insert([
            'lampiran_id' => $lampiran->id,
            'username' => $request->user()->username,
            'ip' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Storage::disk('local')->download($lampiran->path, $lampiran->nama_asli);
    }

    /** Ekspor rekap Excel (tanpa NIK). */
    public function ekspor(Request $request): StreamedResponse
    {
        $daftar = $this->queryTersaring($request)->latest()->get();

        $buku = new Spreadsheet;
        $lembar = $buku->getActiveSheet();
        $lembar->setTitle('Pengajuan TTE');
        $lembar->fromArray([
            'Kode Tiket', 'Jenis', 'Nama', 'NIP', 'Jabatan', 'Pangkat/Gol.',
            'WhatsApp', 'Kategori', 'Status', 'Tanggal Masuk',
        ], null, 'A1');

        $baris = 2;
        foreach ($daftar as $p) {
            $lembar->fromArray([
                $p->kode_tiket, $p->jenis_label, $p->nama, $p->nip, $p->jabatan,
                $p->pangkat, $p->whatsapp, $p->kategori, $p->status,
                $p->created_at->format('Y-m-d H:i'),
            ], null, 'A'.$baris);
            // NIP & WhatsApp sebagai teks agar tidak berubah jadi angka ilmiah.
            $lembar->getCell('D'.$baris)->setValueExplicit($p->nip, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $lembar->getCell('G'.$baris)->setValueExplicit($p->whatsapp, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $baris++;
        }
        foreach (range('A', 'J') as $kolom) {
            $lembar->getColumnDimension($kolom)->setAutoSize(true);
        }

        $namaFile = 'rekap-pengajuan-tte-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($buku) {
            (new Xlsx($buku))->save('php://output');
        }, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function queryTersaring(Request $request)
    {
        return Pengajuan::query()
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis', $request->jenis))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->dari))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->sampai))
            ->when($request->filled('cari'), function ($q) use ($request) {
                $cari = '%'.$request->cari.'%';
                $q->where(fn ($w) => $w->where('nama', 'like', $cari)
                    ->orWhere('nip', 'like', $cari)
                    ->orWhere('kode_tiket', 'like', $cari));
            });
    }
}
