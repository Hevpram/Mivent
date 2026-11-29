{{-- Dialog konfirmasi kustom (pengganti window.confirm) --}}
<div id="confirm-dialog" hidden class="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 p-4 font-poppins" role="dialog" aria-modal="true" aria-labelledby="cd-title">
    <div class="w-full max-w-[420px] rounded-[20px] bg-white p-6 shadow-[0_0_15px_rgba(64,103,159,0.5)]">
        <h2 id="cd-title" data-cd-title class="text-xl font-bold text-primary-200">Konfirmasi</h2>
        <p data-cd-pesan class="mt-2 text-sm leading-6 text-black"></p>
        <div class="mt-6 flex justify-end gap-3">
            <button type="button" data-cd-batal class="rounded-[8px] border-2 border-primary-200 px-4 py-2 text-sm font-semibold text-primary-200 transition hover:bg-blue-50">Batal</button>
            <button type="button" data-cd-ok class="rounded-[8px] bg-primary-200 px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-150">Ya, lanjutkan</button>
        </div>
    </div>
</div>
