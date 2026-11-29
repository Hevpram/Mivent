// Pemotong foto profil: pilih area persegi, lalu tempel hasil ke input file.
(function () {
    const input = document.querySelector('[data-crop-avatar]');
    if (!input) return;
    const preview = document.querySelector(input.dataset.cropPreview || '#avatar-preview');

    const modal = document.createElement('div');
    modal.id = 'crop-avatar-modal';
    modal.className = 'fixed inset-0 z-[80] hidden items-center justify-center bg-black/50 p-4';
    modal.innerHTML = `
        <div class="w-full max-w-md rounded-[10px] bg-white p-5 shadow-[0_0_16px_rgba(64,103,159,0.45)]">
            <h2 class="text-lg font-bold text-primary-200">Potong Foto Profil</h2>
            <p class="mt-1 text-sm text-black">Geser dan gunakan gulir untuk menyesuaikan area foto.</p>
            <div data-crop-stage class="relative mx-auto mt-4 h-72 w-72 overflow-hidden rounded-[10px] border border-gray-100 bg-gray-50">
                <img data-crop-img alt="" class="absolute left-1/2 top-1/2 max-w-none select-none" draggable="false">
                <div class="pointer-events-none absolute inset-6 rounded-full border-2 border-white shadow-[0_0_0_9999px_rgba(0,0,0,0.35)]"></div>
            </div>
            <div class="mt-4 flex justify-end gap-2">
                <button type="button" data-crop-cancel class="rounded-md border border-primary-200 px-4 py-2 text-sm font-semibold text-primary-200 transition hover:bg-blue-50">Batal</button>
                <button type="button" data-crop-ok class="rounded-md bg-primary-200 px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-150">Pakai Foto</button>
            </div>
        </div>`;
    document.body.appendChild(modal);

    const img = modal.querySelector('[data-crop-img]');
    const stage = modal.querySelector('[data-crop-stage]');
    let scale = 1, minScale = 1, x = 0, y = 0, drag = null, objectUrl = null;

    const apply = () => { img.style.transform = `translate(-50%, -50%) translate(${x}px, ${y}px) scale(${scale})`; };

    const buka = (file) => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = URL.createObjectURL(file);
        img.onload = () => {
            const side = stage.clientWidth;
            minScale = scale = Math.max(side / img.naturalWidth, side / img.naturalHeight);
            x = 0; y = 0; apply();
        };
        img.src = objectUrl;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) return;
        if (file.size > 500 * 1024) {
            window.toast?.('danger', 'Berkas terlalu besar', 'Ukuran foto maksimal 500 kB.');
            input.value = '';
            return;
        }
        buka(file);
    });

    stage.addEventListener('pointerdown', (e) => { drag = { x: e.clientX - x, y: e.clientY - y }; stage.setPointerCapture(e.pointerId); });
    stage.addEventListener('pointermove', (e) => { if (!drag) return; x = e.clientX - drag.x; y = e.clientY - drag.y; apply(); });
    stage.addEventListener('pointerup', () => { drag = null; });
    stage.addEventListener('wheel', (e) => {
        e.preventDefault();
        scale = Math.min(minScale * 4, Math.max(minScale, scale + (e.deltaY < 0 ? 0.08 : -0.08)));
        apply();
    }, { passive: false });

    modal.querySelector('[data-crop-cancel]').addEventListener('click', () => {
        input.value = '';
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    });

    modal.querySelector('[data-crop-ok]').addEventListener('click', () => {
        const size = 400;
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = size;
        const ctx = canvas.getContext('2d');
        const side = stage.clientWidth;
        const ratio = img.naturalWidth / (img.width * scale || img.naturalWidth);
        // gambar diposisikan center stage + offset, lalu scale
        const displayedW = img.naturalWidth * scale;
        const displayedH = img.naturalHeight * scale;
        const left = (side / 2) + x - displayedW / 2;
        const top = (side / 2) + y - displayedH / 2;
        const factor = size / side;
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, size, size);
        ctx.drawImage(img, left * factor, top * factor, displayedW * factor, displayedH * factor);
        canvas.toBlob((blob) => {
            if (!blob) return;
            const cropped = new File([blob], 'avatar.jpg', { type: 'image/jpeg' });
            const dt = new DataTransfer();
            dt.items.add(cropped);
            input.files = dt.files;
            if (preview) preview.src = URL.createObjectURL(blob);
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            window.toast?.('success', 'Foto siap', 'Klik Simpan Perubahan untuk menerapkan foto profil.');
        }, 'image/jpeg', 0.92);
    });
})();
