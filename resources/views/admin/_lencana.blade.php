@php
    $kelas = match ($status) {
        'Baru' => 'baru',
        'Selesai' => 'selesai',
        'Ditolak', 'Ditutup' => 'tolak',
        'Perlu Perbaikan', 'Menunggu Pemohon' => 'proses',
        default => '',
    };
@endphp
<span class="lencana {{ $kelas }}">{{ $status }}</span>
