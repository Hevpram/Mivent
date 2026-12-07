{{-- Toolbar ikon penampil berkas (dipakai modal & penampil di halaman). prefix: "fv" (modal) / "viewer" (inline) --}}
@props(['prefix' => 'fv', 'close' => false, 'download' => '#'])
@php $btn = 'group relative flex size-8 shrink-0 items-center justify-center rounded-md text-primary-200 transition-all duration-200 hover:bg-blue-50 hover:-translate-y-0.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-100'; @endphp
<div class="flex shrink-0 flex-nowrap items-center gap-1 whitespace-nowrap">
    <button type="button" data-{{ $prefix }}-zoom-out class="{{ $btn }}" title="Perkecil" aria-label="Perkecil"><x-ui-icon name="zoom-out" class="h-[18px] w-[18px]" /></button>
    <span data-{{ $prefix }}-zoom-label class="w-11 text-center text-xs font-semibold text-black">100%</span>
    <button type="button" data-{{ $prefix }}-zoom-in class="{{ $btn }}" title="Perbesar" aria-label="Perbesar"><x-ui-icon name="zoom-in" class="h-[18px] w-[18px]" /></button>
    <span class="mx-1 h-5 w-px bg-gray-100/60"></span>
    <button type="button" data-{{ $prefix }}-rotate class="{{ $btn }}" title="Putar 90°" aria-label="Putar 90 derajat"><x-ui-icon name="rotate" class="h-[18px] w-[18px]" /></button>
    <a data-{{ $prefix }}-download href="{{ $download }}" class="flex h-8 shrink-0 items-center gap-1.5 rounded-md border border-primary-200 px-2.5 text-xs font-semibold text-primary-200 transition-all duration-200 hover:bg-primary-200 hover:text-white" title="Unduh Berkas" aria-label="Unduh Berkas">
        <x-ui-icon name="download" class="h-[14px] w-[14px]" /> Unduh Berkas
    </a>
    <button type="button" data-{{ $prefix }}-full class="{{ $btn }}" title="Layar penuh" aria-label="Layar penuh"><img src="{{ asset('mivent_assets/icons/fullscreen.svg') }}" alt="" class="h-[14px] w-[14px]"></button>
    @if ($close)
        <span class="mx-1 h-5 w-px bg-gray-100/60"></span>
        <button type="button" data-{{ $prefix }}-close class="{{ $btn }} hover:bg-red-50 hover:text-red-100" title="Tutup" aria-label="Tutup"><x-ui-icon name="x" class="h-[18px] w-[18px]" /></button>
    @endif
</div>
