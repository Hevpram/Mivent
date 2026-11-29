// Validasi instan: ukuran berkas, nomor telepon, NIM.
(function () {
    const pesan = (el, teks) => {
        let box = el.parentElement.querySelector('[data-instant-error]');
        if (!teks) { box?.remove(); el.classList.remove('border-red-100'); return; }
        if (!box) {
            box = document.createElement('p');
            box.dataset.instantError = '1';
            box.className = 'mt-1 text-xs text-red-100';
            el.parentElement.appendChild(box);
        }
        box.textContent = teks;
        el.classList.add('border-red-100');
    };

    document.addEventListener('change', (e) => {
        const input = e.target;
        if (input.type !== 'file' || !input.files?.[0]) { if (input.type === 'file') pesan(input, ''); return; }
        const maxKb = parseInt(input.dataset.maxKb || '2048', 10);
        const file = input.files[0];
        if (file.size > maxKb * 1024) {
            pesan(input, `Ukuran berkas maksimal ${maxKb / 1024 >= 1 && maxKb % 1024 === 0 ? (maxKb / 1024) + ' MB' : maxKb + ' KB'}.`);
            input.value = '';
        } else {
            pesan(input, '');
        }
    });

    const cekTelp = (el) => {
        const v = el.value.replace(/\D/g, '');
        if (!v) return pesan(el, '');
        if (!/^[0-9]{10,13}$/.test(v)) pesan(el, 'Nomor telepon harus 10-13 digit angka.');
        else pesan(el, '');
    };
    const cekNim = (el) => {
        const v = el.value.trim();
        if (!v) return pesan(el, '');
        if (!/^[0-9]{8,15}$/.test(v)) pesan(el, 'NIM harus 8-15 digit angka.');
        else pesan(el, '');
    };

    document.addEventListener('input', (e) => {
        const el = e.target;
        if (el.matches('[name="phone"], [name="nomor_telpon"], [name="narahubung_telp"], [name="narahubung2_telp"]')) cekTelp(el);
        if (el.matches('[name="nim"]')) cekNim(el);
    });
})();

// Field wajib bila checkbox terkait dicentang (mis. catatan kesalahan berkas)
document.querySelectorAll('[data-required-if]').forEach((input) => {
    const box = document.querySelector(input.dataset.requiredIf);
    if (!box) return;
    const sinkron = () => { input.required = box.checked; };
    box.addEventListener('change', () => { sinkron(); if (box.checked) input.focus(); });
    sinkron();
});

// Input file wajib yang disembunyikan (kotak unggah kustom): browser tidak bisa menampilkan pesannya,
// jadi tampilkan toast dan gulir ke kotak unggahnya.
let waktuPesanFile = 0;
document.addEventListener('invalid', (e) => {
    const el = e.target;
    if (!(el instanceof HTMLInputElement) || el.type !== 'file') return;
    const tersembunyi = el.offsetParent === null || el.classList.contains('hidden') || el.classList.contains('sr-only');
    if (!tersembunyi) return;
    e.preventDefault();
    if (Date.now() - waktuPesanFile < 800) return;
    waktuPesanFile = Date.now();
    const kotak = el.closest('[data-poster], [data-file-drop], [data-upload-box], .rounded-\\[6px\\], label')?.parentElement || el.parentElement;
    const judul = el.dataset.label || kotak?.querySelector('p, label')?.textContent?.trim()?.replace(/\s*\*$/, '') || 'Berkas';
    window.toast?.('warning', 'Berkas wajib diunggah', `${judul} wajib diunggah sebelum formulir dikirim.`);
    kotak?.scrollIntoView({ block: 'center', behavior: 'smooth' });
    kotak?.classList.add('ring-2', 'ring-red-100', 'rounded-[10px]');
    setTimeout(() => kotak?.classList.remove('ring-2', 'ring-red-100'), 2500);
}, true);
