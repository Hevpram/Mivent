{{-- Penampil berkas di halaman: judul + toolbar ikon (zoom, putar, unduh, layar penuh). Isi diganti lewat [data-file-switch]. --}}
@props(['id', 'src' => null, 'title' => null, 'filename' => null, 'tinggi' => 'min-h-[420px]'])
@php $unduh = $src ? $src . (str_contains($src, '?') ? '&' : '?') . 'unduh=1' : '#'; @endphp
<div id="{{ $id }}" data-viewer {{ $attributes->merge(['class' => 'overflow-hidden rounded-[20px] bg-gray-50 shadow-[0_0_15px_rgba(64,103,159,0.35)]']) }}>
    <div class="flex items-center justify-between gap-3 bg-white px-4 py-2">
        <div class="flex min-w-0 items-center gap-2">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-[8px] bg-primary-50 text-primary-200"><x-ui-icon name="file" class="h-4 w-4" /></span>
            <div class="min-w-0">
                <p data-viewer-title class="truncate text-sm font-bold leading-5 text-primary-200">{{ $title }}</p>
                <p data-viewer-filename class="truncate text-xs leading-4 text-black">{{ $filename }}</p>
            </div>
        </div>
        <x-viewer-toolbar prefix="viewer" :download="$unduh" />
        {{ $actions ?? '' }}
    </div>
    <div class="flex {{ $tinggi }} items-center justify-center overflow-auto p-6">
        <div data-viewer-target class="w-full origin-center transition-transform duration-300">
            @if ($src)
                <iframe src="{{ $src }}#toolbar=0&navpanes=0&statusbar=0&view=FitH" title="{{ $title }}" class="h-[620px] w-full rounded-lg border-0 bg-white"></iframe>
            @else
                <p class="text-center text-sm text-gray-100">Pilih berkas untuk ditampilkan.</p>
            @endif
        </div>
    </div>
</div>
