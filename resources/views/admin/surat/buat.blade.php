@extends('layouts.admin')
@section('judul', 'Buat Surat')
@section('isi')
@foreach (['penerbitan' => 'Permohonan Penerbitan Baru TTE', 'perpanjangan' => 'Permohonan Perpanjangan TTE'] as $jenis => $label)
    <div class="panel kaca" style="margin-bottom:18px">
        <h2 style="font-size:1.05rem">{{ $label }}</h2>
        @if (($siap[$jenis] ?? collect())->isEmpty())
            <p style="color:var(--redup)">Tidak ada pemohon berstatus Siap Diteruskan.</p>
        @else
            <form method="post" action="{{ route('admin.surat.simpan') }}">
                @csrf
                <input type="hidden" name="jenis" value="{{ $jenis }}">
                <div class="gulir-x">
                <table>
                    <thead><tr><th style="width:40px"></th><th>Nama / NIP</th><th>Pangkat / Gol.</th><th>Jabatan</th><th>Masuk</th></tr></thead>
                    <tbody>
                    @foreach ($siap[$jenis] as $p)
                        <tr>
                            <td><input type="checkbox" name="pengajuan_id[]" value="{{ $p->id }}" style="width:19px;height:19px;accent-color:var(--aksen)"></td>
                            <td>{{ $p->nama }}<br><span style="color:var(--redup)">{{ $p->nip }}</span></td>
                            <td>{{ $p->pangkat }}</td>
                            <td>{{ $p->jabatan }}</td>
                            <td>{{ $p->created_at->format('d-m-Y') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                <div class="aksi">
                    <button class="tombol" type="submit">Buat Surat (PDF + DOCX)</button>
                </div>
            </form>
        @endif
    </div>
@endforeach
@endsection
