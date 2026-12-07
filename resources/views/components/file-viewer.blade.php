{{-- Modal pratinjau berkas: judul + nama file, toolbar ikon (zoom, putar, unduh, layar penuh, tutup) --}}
<div id="file-viewer" hidden data-file-viewer class="fixed inset-0 z-[80] flex items-center justify-center bg-black/50 p-4 font-poppins" role="dialog" aria-modal="true" aria-labelledby="fv-title">
    <div data-fv-panel class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-[20px] bg-white shadow-[0_0_15px_rgba(64,103,159,0.5)]">
        <div class="flex items-center justify-between gap-4 border-b border-gray-50 px-5 py-3">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-[10px] bg-primary-50 text-primary-200"><x-ui-icon name="file" class="h-5 w-5" /></span>
                <div class="min-w-0">
                    <p id="fv-title" data-fv-title class="truncate text-base font-bold leading-5 text-primary-200">Pratinjau Berkas</p>
                    <p data-fv-filename class="truncate text-xs leading-4 text-black"></p>
                </div>
            </div>
            <x-viewer-toolbar prefix="fv" close />
        </div>
        <div data-fv-stage class="relative min-h-[360px] flex-1 overflow-auto bg-primary-50">
            <div data-fv-canvas class="flex min-h-full min-w-full items-center justify-center p-4">
                <img data-fv-img alt="" class="hidden max-h-[72vh] max-w-full origin-center object-contain transition-transform duration-300">
                <iframe data-fv-frame title="Pratinjau berkas" class="hidden h-[72vh] w-full origin-center border-0 bg-white transition-transform duration-300"></iframe>
            </div>
        </div>
    </div>
</div>
