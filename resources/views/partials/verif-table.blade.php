{{-- Tabel verifikasi event (Figma: Dashboard - Admin FMIPA 7:19175 / Verifikasi Event 7:17158).
     prototype: Lihat Detail -> Verifikasi Event - Lihat Detail --}}
<div @class(['flex w-full flex-col gap-5', 'overflow-hidden rounded-[20px] bg-primary-50 pb-5 shadow-[0_0_15px_0_rgba(64,103,159,0.75)]' => empty($flat)])>
    <div class="grid grid-cols-[minmax(0,2.4fr)_minmax(0,1.5fr)_minmax(0,1.1fr)_minmax(140px,1fr)_130px] items-center gap-4 w-full bg-primary-200 px-3 py-3 text-center text-base font-bold leading-5 text-white">
        <p>Nama Event &amp; Tempat Pelaksanaan</p>
        <p>Penyelenggara</p>
        <p>Tanggal Pelaksanaan</p>
        <p>Status</p>
        <p>Aksi</p>
    </div>
    <div class="flex w-full flex-col">
        @forelse ($events as $e)
            <div data-domino class="flex w-full flex-col items-center gap-1 transition-colors duration-300 hover:bg-blue-50">
                <div class="grid grid-cols-[minmax(0,2.4fr)_minmax(0,1.5fr)_minmax(0,1.1fr)_minmax(140px,1fr)_130px] items-center gap-4 w-full px-3 py-2">
                    <x-event-cell :event="$e" fluid />
                    <p class="text-center text-sm leading-5 text-black">{{ $e->organisasi?->nama }}{{ $e->organisasi?->singkatan ? ' (' . $e->organisasi->singkatan . ')' : '' }}</p>
                    <p class="text-center text-sm leading-5 text-black">{{ $e->rentangTanggal() }}</p>
                    <span class="mx-auto flex h-7 w-fit min-w-[130px] items-center justify-center whitespace-nowrap rounded-[3px] border-[0.5px] px-4 text-[13px] font-medium leading-5 {{ $e->statusBadge() }}">{{ $e->statusLabel() }}</span>
                    <div class="flex items-center justify-center">
                        <a href="{{ route('fmipa.verifikasi.show', $e) }}" class="flex h-[22px] w-[120px] items-center justify-center gap-1 rounded-[3px] bg-primary-200 text-sm font-medium leading-5 text-white transition-all duration-300 hover:bg-primary-150">
                            <img src="{{ asset('mivent_assets/icons/f-eye-white.svg') }}" alt="" class="h-[9.999px] w-[15.28px]"> Lihat Detail
                        </a>
                    </div>
                </div>
                <div class="h-px w-full bg-primary-200"></div>
            </div>
        @empty
            <p class="px-4 py-12 text-center text-sm text-gray-100">Belum ada pengajuan event.</p>
        @endforelse
    </div>
</div>
