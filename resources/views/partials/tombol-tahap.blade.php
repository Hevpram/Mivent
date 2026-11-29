{{-- Tombol lanjut tahap / Selesaikan Acara (dengan pop up konfirmasi). Variabel: $event, $nextLabel, $editable --}}
@if ($editable && $nextLabel)
    @php
        [$judulKonfirmasi, $pesanKonfirmasi] = match (true) {
            $event->tahap === 'pendaftaran' => ['Tutup Pendaftaran', 'Yakin menutup pendaftaran event ini? Mahasiswa tidak dapat mendaftar lagi dan proses seleksi akan dimulai.'],
            $nextLabel === 'Selesaikan Acara' => ['Selesaikan Acara', 'Yakin menyelesaikan acara ini? Hasil seleksi dikunci dan tahap sertifikat akan dibuka.'],
            default => ['Lanjut ke Wawancara', 'Yakin menutup seleksi berkas dan lanjut ke tahap wawancara? Form perbaikan berkas akan ditutup.'],
        };
    @endphp
    <form method="POST" action="{{ route('manage.tahap', $event) }}" data-confirm="{{ $pesanKonfirmasi }}" data-confirm-title="{{ $judulKonfirmasi }}">
        @csrf
        <button class="flex h-9 items-center gap-2 whitespace-nowrap rounded-[6px] bg-primary-200 px-4 text-sm font-semibold text-white drop-shadow-[0_0_4px_rgba(64,103,159,0.5)] transition-all duration-300 hover:bg-primary-150"><x-ui-icon name="arrow-right" class="h-4 w-4" /> {{ $nextLabel }}</button>
    </form>
@endif
