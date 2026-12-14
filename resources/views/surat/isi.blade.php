{{-- Isi surat resmi — dipakai pratinjau dan PDF. Placeholder SRIKANDI dipertahankan utuh. --}}
@php
    $hal = $jenis === 'penerbitan' ? 'Permohonan Penerbitan Baru TTE' : 'Permohonan Perpanjangan TTE';
    $kataKerja = $jenis === 'penerbitan' ? 'penerbitan' : 'perpanjangan';
@endphp
<table style="width:100%;border-collapse:collapse">
    <tr>
        <td style="width:90px;vertical-align:middle;text-align:center">
            <img src="{{ $untukPdf ?? false ? public_path('images/lambang-kalsel.png') : asset('images/lambang-kalsel.png') }}" style="height:86px">
        </td>
        <td style="text-align:center;vertical-align:middle">
            <div style="font-size:17px;font-weight:bold">PEMERINTAH PROVINSI KALIMANTAN SELATAN</div>
            <div style="font-size:19px;font-weight:bold">RUMAH SAKIT JIWA SAMBANG LIHUM</div>
            <div style="font-size:13px">Jalan Gubernur Syarkawi, KM 3,9 Gambut, Kab.Banjar, Kalimantan Selatan, 70652</div>
            <div style="font-size:13px">Telpon : 0511-6730000, 0511-6730001</div>
            <div style="font-size:13px">Laman : http:www.rsjsambanglihum.kalselprov.go.id, Pos-el : rsjsambanglihum@kalselprov.go.id</div>
        </td>
        <td style="width:90px"></td>
    </tr>
</table>
<hr style="border:0;border-top:3px double #000;margin:8px 0 18px">

<div style="text-align:right">Banjar, ${tanggal_naskah}</div>
<table style="border-collapse:collapse;margin-top:6px">
    <tr><td style="width:110px">Nomor</td><td>: ${nomor_naskah}</td></tr>
    <tr><td>Sifat</td><td>: Biasa</td></tr>
    <tr><td>Lampiran</td><td>: -</td></tr>
    <tr><td>Hal</td><td>: <b>{{ $hal }}</b></td></tr>
</table>

<p style="margin:16px 0 2px"><b>Yth. Kepala Dinas Komunikasi dan Informatika Provinsi Kalimantan Selatan</b></p>
<p style="margin:0">di-</p>
<p style="margin:0 0 14px">&nbsp;&nbsp;&nbsp;&nbsp;Tempat</p>

<p style="text-align:justify">Menindaklanjuti Surat dari Dinas Komunikasi dan Informatika Provinsi Kalimantan Selatan
Nomor : 555/146/Sandikami-Diskominfo/2022 tanggal 7 Maret 2022, tentang Pemberitahuan
Pelaksanaan TTE Lingkup Pemprov Kalsel.</p>

<p style="text-align:justify">Berdasarkan hal tersebut di atas, maka kami mohon {{ $kataKerja }} sertifikat elektronik/TTE
bagi pejabat Administrator pada Rumah Sakit Jiwa Sambang Lihum Provinsi Kalimantan Selatan.</p>

<p>Adapun Pejabat yang dimaksud sebagai berikut:</p>

<table style="width:100%;border-collapse:collapse" border="1" cellpadding="6" cellspacing="0">
    <thead>
        <tr>
            <th style="width:36px">No</th>
            <th>Nama / NIP</th>
            <th style="width:170px">Pangkat / Gol.</th>
            <th>Jabatan</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($pemohon as $i => $p)
            <tr>
                <td style="text-align:center">{{ $i + 1 }}.</td>
                <td>{{ $p->nama }}<br>{{ $p->nip }}</td>
                <td>{{ $p->pangkat }}</td>
                <td>{{ $p->jabatan }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<p style="margin-top:16px">Demikian surat ini kami sampaikan, atas perhatian diucapkan terima kasih</p>

<table style="width:100%;border-collapse:collapse;margin-top:10px">
    <tr>
        <td style="width:55%"></td>
        <td>
            Direktur,<br>
            ${ttd_pengirim}<br>
            ${nama_pengirim}<br>
            Pembina Utama Muda (IV/c)<br>
            NIP. ${nip_pengirim}
        </td>
    </tr>
</table>
