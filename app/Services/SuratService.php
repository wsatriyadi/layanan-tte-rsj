<?php

namespace App\Services;

use App\Models\Pengajuan;
use App\Models\Surat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class SuratService
{
    /**
     * Buat surat (DOCX + PDF) untuk daftar pemohon sejenis.
     * Format mengikuti template bersih di folder templates/;
     * placeholder SRIKANDI (${tanggal_naskah} dsb.) dipertahankan utuh.
     *
     * @param  Collection<int, Pengajuan>  $pemohon
     */
    public function buat(string $jenis, Collection $pemohon, ?string $dibuatOleh): Surat
    {
        $namaAcak = Str::random(32);
        $docxPath = 'surat/'.$namaAcak.'.docx';
        $pdfPath = 'surat/'.$namaAcak.'.pdf';

        Storage::disk('local')->put($docxPath, $this->buatDocx($jenis, $pemohon));
        Storage::disk('local')->put($pdfPath, $this->buatPdf($jenis, $pemohon));

        $surat = Surat::create([
            'jenis' => $jenis,
            'docx_path' => $docxPath,
            'pdf_path' => $pdfPath,
            'dibuat_oleh' => $dibuatOleh,
        ]);
        $surat->pengajuan()->sync($pemohon->pluck('id'));

        foreach ($pemohon as $p) {
            $p->ubahStatus('Surat Dibuat', 'Surat #'.$surat->id.' dibuat.', $dibuatOleh);
        }

        return $surat;
    }

    private function buatDocx(string $jenis, Collection $pemohon): string
    {
        $template = base_path('templates/surat-'.$jenis.'.docx');
        $sementara = tempnam(sys_get_temp_dir(), 'surat').'.docx';
        copy($template, $sementara);

        $zip = new ZipArchive;
        $zip->open($sementara);
        $xml = $zip->getFromName('word/document.xml');
        $xml = $this->isiTabelPemohon($xml, $pemohon);
        $zip->addFromString('word/document.xml', $xml);
        $zip->close();

        $isi = file_get_contents($sementara);
        @unlink($sementara);

        return $isi;
    }

    /** Ganti baris data pada tabel "Nama / NIP" dengan daftar pemohon. */
    private function isiTabelPemohon(string $xml, Collection $pemohon): string
    {
        return preg_replace_callback(
            '/<w:tbl>.*?<\/w:tbl>/s',
            function (array $m) use ($pemohon) {
                $tabel = $m[0];
                if (! str_contains($tabel, 'Nama / NIP')) {
                    return $tabel;
                }

                preg_match_all('/<w:tr[ >].*?<\/w:tr>/s', $tabel, $cocok);
                $baris = $cocok[0];
                $barisContoh = $baris[1]; // baris data pertama sebagai cetakan

                $barisBaru = '';
                foreach ($pemohon->values() as $i => $p) {
                    $barisBaru .= $this->isiBaris($barisContoh, [
                        [(string) ($i + 1).'.'],
                        [$p->nama, $p->nip],
                        [$p->pangkat ?? '-'],
                        [$p->jabatan],
                    ]);
                }

                $awal = strpos($tabel, $baris[1]);
                $akhir = strpos($tabel, $baris[count($baris) - 1]) + strlen($baris[count($baris) - 1]);

                return substr($tabel, 0, $awal).$barisBaru.substr($tabel, $akhir);
            },
            $xml
        );
    }

    /** Isi sel-sel satu baris tabel; nilai 2 unsur = teks pertama & terakhir sel. */
    private function isiBaris(string $baris, array $nilaiPerSel): string
    {
        preg_match_all('/<w:tc>.*?<\/w:tc>/s', $baris, $cocok);
        $sel = $cocok[0];
        $hasil = '';
        $posisi = 0;

        foreach ($sel as $i => $selLama) {
            $letak = strpos($baris, $selLama, $posisi);
            $hasil .= substr($baris, $posisi, $letak - $posisi);
            $hasil .= $this->isiSel($selLama, $nilaiPerSel[$i] ?? ['']);
            $posisi = $letak + strlen($selLama);
        }
        $hasil .= substr($baris, $posisi);

        return $hasil;
    }

    private function isiSel(string $sel, array $nilai): string
    {
        preg_match_all('/(<w:t[^>]*>)([^<]*)(<\/w:t>)/', $sel, $cocok, PREG_OFFSET_CAPTURE);
        $simpul = $cocok[0];
        if (! $simpul) {
            return $sel;
        }

        $tugas = [];
        if (count($nilai) === 1) {
            $tugas[0] = $nilai[0];
            for ($i = 1; $i < count($simpul); $i++) {
                $tugas[$i] = '';
            }
        } else {
            $tugas[0] = $nilai[0];
            $tugas[count($simpul) - 1] = $nilai[1];
            for ($i = 1; $i < count($simpul) - 1; $i++) {
                $tugas[$i] = '';
            }
        }

        $hasil = '';
        $posisi = 0;
        foreach ($simpul as $i => $s) {
            [$teksPenuh, $offset] = $s;
            $hasil .= substr($sel, $posisi, $offset - $posisi);
            $hasil .= $cocok[1][$i][0].e($tugas[$i] ?? '').$cocok[3][$i][0];
            $posisi = $offset + strlen($teksPenuh);
        }
        $hasil .= substr($sel, $posisi);

        return $hasil;
    }

    private function buatPdf(string $jenis, Collection $pemohon): string
    {
        // Ukuran kertas mengikuti contoh surat (F4/Folio 8,5 x 14 inci).
        return Pdf::loadView('surat.pdf', [
            'jenis' => $jenis,
            'pemohon' => $pemohon,
        ])->setPaper([0, 0, 612, 1008])->output();
    }
}
