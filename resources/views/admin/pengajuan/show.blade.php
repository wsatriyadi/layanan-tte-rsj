@extends('layouts.admin')
@section('judul', 'Detail Pengajuan')
@section('isi')
@php
    $pesanWa = [
        'Perlu Perbaikan' => "Halo {$p->nama}, usulan {$p->jenis_label} Anda (kode {$p->kode_tiket}) perlu perbaikan. "
            .($p->catatan_publik ? "Catatan: {$p->catatan_publik}. " : '')
            .'Mohon kirim data/file yang benar lewat chat ini. Terima kasih. — Admin TTE RSJ Sambang Lihum',
        'Selesai' => "Halo {$p->nama}, usulan {$p->jenis_label} Anda (kode {$p->kode_tiket}) sudah selesai diproses. Terima kasih. — Admin TTE RSJ Sambang Lihum",
        'Ditolak' => "Halo {$p->nama}, usulan {$p->jenis_label} Anda (kode {$p->kode_tiket}) belum dapat kami proses"
            .($p->catatan_publik ? ": {$p->catatan_publik}" : '.')
            .' Silakan hubungi admin TTE untuk keterangan lebih lanjut. — Admin TTE RSJ Sambang Lihum',
    ];
@endphp

<div class="rincian">
    <div class="panel kaca">
        <h2 style="font-size:1.05rem">{{ $p->jenis_label }} — {{ $p->kode_tiket }}</h2>
        <dl>
            <dt>Status</dt><dd>@include('admin._lencana', ['status' => $p->status])</dd>
            <dt>Nama</dt><dd>{{ $p->nama }}</dd>
            <dt>NIP</dt><dd>{{ $p->nip }}</dd>
            @if ($p->jenis !== 'laporan')
                <dt>NIK</dt><dd>{{ $p->nik ?? '— (sudah dihapus retensi)' }}</dd>
                <dt>Pangkat / Golongan</dt><dd>{{ $p->pangkat }}</dd>
            @endif
            <dt>Jabatan</dt><dd>{{ $p->jabatan }}</dd>
            <dt>WhatsApp</dt><dd>{{ $p->whatsapp }}</dd>
            @if ($p->dijalankan_admin)
                <dt>Dijalankan Admin</dt><dd>{{ $p->nama_admin }}</dd>
            @endif
            @if ($p->jenis === 'laporan')
                <dt>Kategori</dt><dd>{{ $p->kategori }}</dd>
                <dt>Uraian</dt><dd>{{ $p->uraian }}</dd>
            @endif
            <dt>Masuk</dt><dd>{{ $p->created_at->format('d-m-Y H:i') }}</dd>
            @if ($p->surat->isNotEmpty())
                <dt>Surat</dt>
                <dd>@foreach ($p->surat as $s)
                    <a href="{{ route('admin.surat.pratinjau', $s) }}">Surat #{{ $s->id }}</a>{{ ! $loop->last ? ', ' : '' }}
                @endforeach</dd>
            @endif
        </dl>

        <h3 style="font-size:.98rem;margin:20px 0 8px">Lampiran</h3>
        <table>
            @forelse ($p->lampiran as $l)
                <tr>
                    <td>{{ $l->jenis_label }}<br><span style="color:var(--redup);font-size:.82rem">{{ $l->nama_asli }} ({{ number_format($l->ukuran / 1024, 0) }} KB)</span></td>
                    <td style="text-align:right"><a class="tombol sekunder kecil" href="{{ route('admin.lampiran.unduh', $l) }}">Unduh</a></td>
                </tr>
            @empty
                <tr><td>Tidak ada lampiran.</td></tr>
            @endforelse
        </table>

        <form method="post" action="{{ route('admin.pengajuan.lampiran', $p) }}" enctype="multipart/form-data" data-kompres style="margin-top:14px">
            @csrf
            <label for="jenis_lampiran">Ganti / tambah lampiran</label>
            <div class="baris2">
                <select id="jenis_lampiran" name="jenis_lampiran" required>
                    @foreach (\App\Models\Lampiran::JENIS_LABEL as $kunci => $label)
                        <option value="{{ $kunci }}">{{ $label }}</option>
                    @endforeach
                </select>
                <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required>
            </div>
            <div class="aksi"><button class="tombol sekunder kecil" type="submit">Unggah Lampiran</button></div>
        </form>
    </div>

    <div>
        <div class="panel kaca" style="margin-bottom:16px">
            <h2 style="font-size:1.02rem">Ubah Status</h2>
            <form method="post" action="{{ route('admin.pengajuan.status', $p) }}">
                @csrf
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    @foreach ($p->statusTersedia() as $s)
                        <option value="{{ $s }}" @selected($p->status === $s)>{{ $s }}</option>
                    @endforeach
                </select>
                <label for="catatan">Catatan (tampil di cek status pemohon)</label>
                <textarea id="catatan" name="catatan" rows="3" maxlength="1000">{{ old('catatan') }}</textarea>
                <div class="aksi"><button class="tombol kecil" type="submit">Simpan Status</button></div>
            </form>

            <h3 style="font-size:.95rem;margin:20px 0 8px">Hubungi Pemohon (WhatsApp)</h3>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                @foreach ($pesanWa as $label => $pesan)
                    <a class="tombol hijau kecil" target="_blank" rel="noopener"
                       href="{{ $p->whatsapp_link }}?text={{ urlencode($pesan) }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>

        <div class="panel kaca" style="margin-bottom:16px">
            <h2 style="font-size:1.02rem">Koreksi Data</h2>
            <form method="post" action="{{ route('admin.pengajuan.update', $p) }}">
                @csrf @method('PUT')
                <label>Nama</label>
                <input type="text" name="nama" value="{{ $p->nama }}" required maxlength="150">
                <div class="baris2">
                    <div><label>NIP</label><input type="text" name="nip" value="{{ $p->nip }}" required pattern="[0-9]{18}" maxlength="18"></div>
                    <div><label>NIK</label><input type="text" name="nik" value="{{ $p->nik }}" pattern="[0-9]{16}" maxlength="16"></div>
                </div>
                <label>Jabatan</label>
                <input type="text" name="jabatan" value="{{ $p->jabatan }}" required maxlength="200">
                <div class="baris2">
                    <div><label>Pangkat / Golongan</label><input type="text" name="pangkat" value="{{ $p->pangkat }}" maxlength="100"></div>
                    <div><label>WhatsApp</label><input type="text" name="whatsapp" value="{{ $p->whatsapp }}" required maxlength="20"></div>
                </div>
                <label>Nama admin (bila dijalankan bawahan)</label>
                <input type="text" name="nama_admin" value="{{ $p->nama_admin }}" maxlength="150">
                <label>Catatan publik</label>
                <textarea name="catatan_publik" rows="2" maxlength="1000">{{ $p->catatan_publik }}</textarea>
                <label>Catatan internal</label>
                <textarea name="catatan_internal" rows="2" maxlength="5000">{{ $p->catatan_internal }}</textarea>
                <div class="aksi"><button class="tombol sekunder kecil" type="submit">Simpan Koreksi</button></div>
            </form>
        </div>

        <div class="panel kaca">
            <h2 style="font-size:1.02rem">Riwayat</h2>
            <table>
                @forelse ($p->riwayat as $r)
                    <tr>
                        <td>{{ $r->created_at->format('d-m-Y H:i') }}<br>
                            <span style="color:var(--redup);font-size:.82rem">{{ $r->oleh }}</span></td>
                        <td>{{ $r->status_dari ? $r->status_dari.' → ' : '' }}<b>{{ $r->status_ke }}</b>
                            @if ($r->catatan)<br><span style="color:var(--redup)">{{ $r->catatan }}</span>@endif</td>
                    </tr>
                @empty
                    <tr><td>Belum ada riwayat.</td></tr>
                @endforelse
            </table>
        </div>
    </div>
</div>
@endsection
