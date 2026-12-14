@extends('layouts.admin')
@section('judul', 'Dashboard')
@section('isi')
<div class="kisi-stat">
    <div class="stat kaca"><div class="angka">{{ $totalBaru }}</div><div class="label">Kiriman Baru</div></div>
    <div class="stat kaca"><div class="angka">{{ $siapDiteruskan }}</div><div class="label">Siap Diteruskan</div></div>
    <div class="stat kaca"><div class="angka">{{ $totalSurat }}</div><div class="label">Surat Dibuat</div></div>
    <div class="stat kaca"><div class="angka">{{ $totalSemua }}</div><div class="label">Total Pengajuan</div></div>
</div>

<div class="rincian" style="margin-bottom:18px">
    <div class="panel kaca">
        <h2 style="font-size:1.02rem">Per Jenis</h2>
        <table>
            @foreach (\App\Models\Pengajuan::JENIS_LABEL as $kunci => $label)
                <tr><td>{{ $label }}</td><td style="text-align:right"><b>{{ $perJenis[$kunci] ?? 0 }}</b></td></tr>
            @endforeach
        </table>
    </div>
    <div class="panel kaca">
        <h2 style="font-size:1.02rem">Per Status</h2>
        <table>
            @forelse ($perStatus as $status => $total)
                <tr><td>@include('admin._lencana', ['status' => $status])</td><td style="text-align:right"><b>{{ $total }}</b></td></tr>
            @empty
                <tr><td>Belum ada data.</td></tr>
            @endforelse
        </table>
    </div>
</div>

<div class="panel kaca">
    <h2 style="font-size:1.02rem">Kiriman Terbaru</h2>
    <div class="gulir-x">
    <table>
        <thead><tr><th>Kode</th><th>Jenis</th><th>Nama</th><th>Status</th><th>Masuk</th><th></th></tr></thead>
        <tbody>
        @forelse ($terbaru as $p)
            <tr>
                <td>{{ $p->kode_tiket }}</td>
                <td>{{ $p->jenis_label }}</td>
                <td>{{ $p->nama }}</td>
                <td>@include('admin._lencana', ['status' => $p->status])</td>
                <td>{{ $p->created_at->format('d-m-Y H:i') }}</td>
                <td><a href="{{ route('admin.pengajuan.show', $p) }}">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada kiriman.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
