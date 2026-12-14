@extends('layouts.admin')
@section('judul', 'Pratinjau Surat')
@section('isi')
<div class="aksi" style="margin:0 0 16px">
    <a class="tombol" href="{{ route('admin.surat.unduh', [$surat, 'docx']) }}">Unduh DOCX</a>
    <a class="tombol sekunder" href="{{ route('admin.surat.unduh', [$surat, 'pdf']) }}">Unduh PDF</a>
    <a class="tombol sekunder" href="{{ route('admin.surat.index') }}">Arsip Surat</a>
</div>
<div class="lembar-surat">
    @include('surat.isi', ['untukPdf' => false])
</div>
@endsection
