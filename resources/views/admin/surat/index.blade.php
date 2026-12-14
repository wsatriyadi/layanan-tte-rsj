@extends('layouts.admin')
@section('judul', 'Arsip Surat')
@section('isi')
<div class="panel kaca">
    <div class="gulir-x">
    <table>
        <thead><tr><th>No</th><th>Perihal</th><th>Pemohon</th><th>Dibuat</th><th>Oleh</th><th></th></tr></thead>
        <tbody>
        @forelse ($arsip as $s)
            <tr>
                <td>#{{ $s->id }}</td>
                <td>{{ $s->jenis_label }}</td>
                <td>{{ $s->pengajuan->pluck('nama')->join(', ') }}</td>
                <td>{{ $s->created_at->format('d-m-Y H:i') }}</td>
                <td>{{ $s->dibuat_oleh }}</td>
                <td style="white-space:nowrap">
                    <a href="{{ route('admin.surat.pratinjau', $s) }}">Pratinjau</a> ·
                    <a href="{{ route('admin.surat.unduh', [$s, 'docx']) }}">DOCX</a> ·
                    <a href="{{ route('admin.surat.unduh', [$s, 'pdf']) }}">PDF</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada surat.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    @if ($arsip->hasPages())
        <div class="paginasi">
            @if ($arsip->previousPageUrl())<a href="{{ $arsip->previousPageUrl() }}">‹ Sebelumnya</a>@endif
            <span class="aktif">{{ $arsip->currentPage() }} / {{ $arsip->lastPage() }}</span>
            @if ($arsip->nextPageUrl())<a href="{{ $arsip->nextPageUrl() }}">Berikutnya ›</a>@endif
        </div>
    @endif
</div>
@endsection
