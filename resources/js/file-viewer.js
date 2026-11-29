// Modal pratinjau berkas (gambar/PDF): zoom, putar, unduh, layar penuh, tutup.
// PDF ditampilkan tanpa toolbar bawaan browser (#toolbar=0) agar kontrol tidak dobel.
(function () {
    const root = document.querySelector('[data-file-viewer]');
    if (!root) return;

    const $ = (s) => root.querySelector(s);
    const title = $('[data-fv-title]');
    const fileName = $('[data-fv-filename]');
    const img = $('[data-fv-img]');
    const frame = $('[data-fv-frame]');
    const stage = $('[data-fv-stage]');
    const download = $('[data-fv-download]');
    const zoomLabel = $('[data-fv-zoom-label]');
    let scale = 1;
    let rot = 0;

    const tanpaToolbar = (url) => url.split('#')[0] + '#toolbar=0&navpanes=0&statusbar=0&view=FitH';

    function applyTransform() {
        const t = `rotate(${rot}deg) scale(${scale})`;
        img.style.transform = t;
        frame.style.transform = t;
        if (zoomLabel) zoomLabel.textContent = Math.round(scale * 100) + '%';
    }

    async function cekJenis(url) {
        if (/\.(png|jpe?g|gif|webp|bmp)(\?|$)/i.test(url)) return 'image';
        if (/\.pdf(\?|$)/i.test(url)) return 'pdf';
        try {
            const res = await fetch(url, { method: 'HEAD', credentials: 'same-origin' });
            const type = res.headers.get('Content-Type') || '';
            const cd = res.headers.get('Content-Disposition') || '';
            const nama = decodeURIComponent((cd.match(/filename\*=UTF-8''([^;]+)/i)?.[1]) || (cd.match(/filename="?([^";]+)"?/i)?.[1] || ''));
            if (nama && fileName && !fileName.textContent) fileName.textContent = nama;
            return type.startsWith('image/') ? 'image' : 'pdf';
        } catch (_) {
            return 'pdf';
        }
    }

    async function open(url, name, file) {
        scale = 1;
        rot = 0;
        title.textContent = name || 'Pratinjau Berkas';
        if (fileName) fileName.textContent = file || '';
        download.href = url.split('#')[0] + (url.includes('?') ? '&' : '?') + 'unduh=1';
        root.hidden = false;
        document.body.classList.add('overflow-hidden');
        const jenis = await cekJenis(url);
        const image = jenis === 'image';
        img.classList.toggle('hidden', !image);
        frame.classList.toggle('hidden', image);
        if (image) {
            img.src = url;
            frame.removeAttribute('src');
        } else {
            img.removeAttribute('src');
            frame.src = tanpaToolbar(url);
        }
        applyTransform();
    }

    function close() {
        root.hidden = true;
        img.removeAttribute('src');
        frame.removeAttribute('src');
        document.body.classList.remove('overflow-hidden');
        if (document.fullscreenElement) document.exitFullscreen().catch(() => {});
    }

    $('[data-fv-close]')?.addEventListener('click', close);
    root.addEventListener('click', (e) => { if (e.target === root) close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !root.hidden) close(); });

    $('[data-fv-zoom-in]').addEventListener('click', () => { scale = Math.min(3, scale + 0.25); applyTransform(); });
    $('[data-fv-zoom-out]').addEventListener('click', () => { scale = Math.max(0.5, scale - 0.25); applyTransform(); });
    $('[data-fv-rotate]').addEventListener('click', () => { rot = (rot + 90) % 360; applyTransform(); });
    $('[data-fv-full]').addEventListener('click', () => {
        const panel = $('[data-fv-panel]');
        if (!document.fullscreenElement) panel.requestFullscreen?.();
        else document.exitFullscreen?.();
    });

    document.addEventListener('click', (e) => {
        const a = e.target.closest('[data-view-file]');
        if (!a) return;
        const url = a.getAttribute('href');
        if (!url || url === '#') return;
        e.preventDefault();
        open(url, a.dataset.viewName || a.textContent.trim(), a.dataset.viewFilename || '');
    });

    window.openFileViewer = open;
})();
