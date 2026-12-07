// Editor posisi nama sertifikat: seret nama di pratinjau template, slider untuk penyesuaian halus.
document.querySelectorAll('[data-cert-editor]').forEach((form) => {
    const stage = form.querySelector('[data-cert-stage]');
    const nama = form.querySelector('[data-cert-name]');
    const img = form.querySelector('[data-cert-img]');
    const kosong = form.querySelector('[data-cert-empty]');
    const catatan = form.querySelector('[data-cert-note]');
    const sx = form.querySelector('[data-cert-x]');
    const sy = form.querySelector('[data-cert-y]');
    const lx = form.querySelector('[data-cert-label-x]');
    const ly = form.querySelector('[data-cert-label-y]');
    if (!stage || !nama || !sx || !sy) return;
    const fileInput = form.querySelector('input[type="file"][name="template"]');
    const awal = img?.getAttribute('src') || '';
    let objekUrl = null;

    const atur = (x, y) => {
        x = Math.round(Math.max(0, Math.min(100, x)));
        y = Math.round(Math.max(0, Math.min(100, y)));
        sx.value = x;
        sy.value = y;
        nama.style.left = x + '%';
        nama.style.top = y + '%';
        if (lx) lx.textContent = x;
        if (ly) ly.textContent = y;
        nama.setAttribute('aria-valuetext', `${x}%, ${y}%`);
    };

    // Ukuran huruf mengikuti PDF: 28pt pada lebar A4 lanskap (842pt) ≈ 3,3% lebar pratinjau
    const skala = () => { nama.style.fontSize = Math.max(10, stage.clientWidth * 0.0333) + 'px'; };
    new ResizeObserver(skala).observe(stage);
    skala();

    sx.addEventListener('input', () => atur(+sx.value, +sy.value));
    sy.addEventListener('input', () => atur(+sx.value, +sy.value));

    let geser = null;
    const dariPointer = (e) => {
        const r = stage.getBoundingClientRect();
        return [((e.clientX - r.left - geser.dx) / r.width) * 100, ((e.clientY - r.top - geser.dy) / r.height) * 100];
    };
    nama.addEventListener('pointerdown', (e) => {
        e.preventDefault();
        const rn = nama.getBoundingClientRect();
        geser = { dx: e.clientX - (rn.left + rn.width / 2), dy: e.clientY - (rn.top + rn.height / 2) };
        nama.setPointerCapture(e.pointerId);
        nama.classList.add('ring-2', 'ring-primary-200');
    });
    nama.addEventListener('pointermove', (e) => {
        if (!geser) return;
        const [x, y] = dariPointer(e);
        atur(x, y);
    });
    const lepas = () => { geser = null; nama.classList.remove('ring-2', 'ring-primary-200'); };
    nama.addEventListener('pointerup', lepas);
    nama.addEventListener('pointercancel', lepas);
    // Klik di area pratinjau: pindahkan nama ke titik itu
    stage.addEventListener('pointerdown', (e) => {
        if (e.target.closest('[data-cert-name]')) return;
        const r = stage.getBoundingClientRect();
        atur(((e.clientX - r.left) / r.width) * 100, ((e.clientY - r.top) / r.height) * 100);
    });
    nama.addEventListener('keydown', (e) => {
        const langkah = e.shiftKey ? 5 : 1;
        const d = { ArrowLeft: [-langkah, 0], ArrowRight: [langkah, 0], ArrowUp: [0, -langkah], ArrowDown: [0, langkah] }[e.key];
        if (!d) return;
        e.preventDefault();
        atur(+sx.value + d[0], +sy.value + d[1]);
    });

    const tampilGambar = (src) => {
        img.classList.toggle('hidden', !src);
        kosong?.classList.toggle('hidden', !!src);
        if (src) img.src = src;
    };
    fileInput?.addEventListener('change', () => {
        if (objekUrl) { URL.revokeObjectURL(objekUrl); objekUrl = null; }
        const f = fileInput.files?.[0];
        catatan?.classList.add('hidden');
        if (!f) { tampilGambar(awal); return; }
        if (f.type.startsWith('image/')) {
            objekUrl = URL.createObjectURL(f);
            tampilGambar(objekUrl);
        } else {
            tampilGambar(awal);
            catatan?.classList.remove('hidden');
        }
    });
    form.addEventListener('reset', () => { tampilGambar(awal); catatan?.classList.add('hidden'); });
});
