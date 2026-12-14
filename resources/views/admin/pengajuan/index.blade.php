@extends('layouts.admin')
@section('judul', 'Pengajuan')
@section('isi')
<form class="saring" method="get" action="{{ route('admin.pengajuan.index') }}">
    <div>
        <label for="cari">Cari</label>
        <input type="text" id="cari" name="cari" value="{{ request('cari') }}" placeholder="Nama / NIP / kode">
    </div>
    <div>
        <label for="jenis">Jenis</label>
        <select id="jenis" name="jenis">
            <option value="">Semua</option>
            @foreach ($jenisLabel as $kunci => $label)
                <option value="{{ $kunci }}" @selected(request('jenis') === $kunci)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Semua</option>
            @foreach ($semuaStatus as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="dari">Dari</label>
        <input type="date" id="dari" name="dari" value="{{ request('dari') }}">
    </div>
    <div>
        <label for="sampai">Sampai</label>
        <input type="date" id="sampai" name="sampai" value="{{ request('sampai') }}">
    </div>
    <button class="tombol kecil" type="submit">Saring</button>
    <a class="tombol sekunder kecil" href="{{ route('admin.pengajuan.ekspor', request()->query()) }}">Ekspor Excel</a>
</form>

<div class="panel kaca">
    <div class="gulir-x">
    <table>
        <thead><tr>
            <th>Kode</th><th>Jenis</th><th>Nama / NIP</th><th>NIK</th><th>Jabatan</th><th>Status</th><th>Masuk</th><th></th>
        </tr></thead>
        <tbody>
        @forelse ($daftar as $p)
            <tr>
                <td>{{ $p->kode_tiket }}</td>
                <td>{{ $p->jenis_label }}</td>
                <td>{{ $p->nama }}<br><span style="color:var(--redup)">{{ $p->nip }}</span></td>
                <td>{{ $p->nik_tersamar }}</td>
                <td>{{ $p->jabatan }}</td>
                <td>@include('admin._lencana', ['status' => $p->status])</td>
                <td>{{ $p->created_at->format('d-m-Y H:i') }}</td>
                <td><a href="{{ route('admin.pengajuan.show', $p) }}">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="8">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    @if ($daftar->hasPages())
        <div class="paginasi">
            @if ($daftar->previousPageUrl())<a href="{{ $daftar->previousPageUrl() }}">‹ Sebelumnya</a>@endif
            <span class="aktif">{{ $daftar->currentPage() }} / {{ $daftar->lastPage() }}</span>
            @if ($daftar->nextPageUrl())<a href="{{ $daftar->nextPageUrl() }}">Berikutnya ›</a>@endif
        </div>
    @endif
</div>
@endsection
