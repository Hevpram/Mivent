// Dropdown kustom [data-dropdown]: nilai di input hidden, panel opsi berlingkaran radio,
// tutup saat klik di luar / Escape, navigasi panah, dan cek "wajib" saat submit.
(function () {
    const semua = () => document.querySelectorAll('[data-dropdown]');

    function resetPosisi(list) {
        ['position', 'zIndex', 'top', 'bottom', 'left', 'right', 'minWidth', 'maxHeight', 'marginTop'].forEach((prop) => {
            list.style[prop] = '';
        });
    }

    function posisiModal(dd, btn, list) {
        const btnRect = btn.getBoundingClientRect();
        const modal = dd.closest('[data-modal]');
        const cbRect = modal ? modal.getBoundingClientRect() : { top: 0, left: 0 };
        const spaceBelow = window.innerHeight - btnRect.bottom - 16;
        const spaceAbove = btnRect.top - 16;

        list.style.position = 'fixed';
        list.style.zIndex = '100';
        list.style.marginTop = '0';
        list.style.minWidth = `${btnRect.width}px`;
        list.style.left = `${Math.max(8, btnRect.left - cbRect.left)}px`;
        list.style.right = 'auto';

        if (spaceBelow >= 180 || spaceBelow >= spaceAbove) {
            list.style.top = `${btnRect.bottom + 8 - cbRect.top}px`;
            list.style.bottom = 'auto';
            if (spaceBelow < 288) list.style.maxHeight = `${Math.max(140, spaceBelow)}px`;
        } else {
            list.style.top = 'auto';
            list.style.bottom = `${window.innerHeight - btnRect.top + 8}px`;
            if (spaceAbove < 288) list.style.maxHeight = `${Math.max(140, spaceAbove)}px`;
        }

        const r = list.getBoundingClientRect();
        if (r.right > window.innerWidth - 8) {
            list.style.left = `${Math.max(8, window.innerWidth - r.width - 8 - cbRect.left)}px`;
        }
    }

    function tutup(dd, fokus) {
        const list = dd.querySelector('[data-dropdown-list]');
        const btn = dd.querySelector('[data-dropdown-btn]');
        if (!list || list.classList.contains('hidden')) return;
        list.classList.add('hidden');
        resetPosisi(list);
        dd._tutupPosisi?.();
        dd._tutupPosisi = null;
        turunkan(dd);
        btn.setAttribute('aria-expanded', 'false');
        dd.querySelector('[data-dropdown-arrow]')?.classList.remove('rotate-180');
        if (fokus) btn.focus();
    }

    // Panel terbuka harus di atas elemen saudara yang punya stacking context sendiri
    // (mis. animasi domino memakai transform), jadi naikkan z-index leluhurnya sementara.
    function naikkan(dd) {
        const dinaikkan = [];
        for (let el = dd; el && el !== document.body; el = el.parentElement) {
            const cs = getComputedStyle(el);
            const konteks = el === dd || cs.transform !== 'none' || cs.position !== 'static' || parseFloat(cs.opacity) < 1
                || cs.filter !== 'none' || cs.willChange.includes('transform') || cs.animationName !== 'none';
            if (!konteks || cs.position === 'fixed') continue;
            const z = parseInt(cs.zIndex, 10);
            if (!Number.isNaN(z) && z >= 40) continue;
            dinaikkan.push([el, el.style.zIndex, el.style.position]);
            el.style.zIndex = '40';
            if (cs.position === 'static') el.style.position = 'relative';
        }
        dd._dinaikkan = dinaikkan;
    }

    function turunkan(dd) {
        (dd._dinaikkan || []).forEach(([el, z, pos]) => { el.style.zIndex = z; el.style.position = pos; });
        dd._dinaikkan = [];
    }

    function buka(dd) {
        semua().forEach((lain) => { if (lain !== dd) tutup(lain); });
        const btn = dd.querySelector('[data-dropdown-btn]');
        const list = dd.querySelector('[data-dropdown-list]');
        const modalPanel = dd.closest('[data-modal-panel]');
        list.classList.remove('hidden');
        resetPosisi(list);

        if (modalPanel) {
            posisiModal(dd, btn, list);
            const onReposisi = () => tutup(dd);
            modalPanel.addEventListener('scroll', onReposisi, { passive: true });
            window.addEventListener('resize', onReposisi, { passive: true });
            dd._tutupPosisi = () => {
                modalPanel.removeEventListener('scroll', onReposisi);
                window.removeEventListener('resize', onReposisi);
            };
        } else {
            naikkan(dd);
            // Panel melebihi tepi kanan layar -> rata kanan
            const r = list.getBoundingClientRect();
            if (r.right > window.innerWidth - 8) { list.style.left = 'auto'; list.style.right = '0'; }
        }

        btn.setAttribute('aria-expanded', 'true');
        dd.querySelector('[data-dropdown-arrow]')?.classList.add('rotate-180');
        const pilih = list.querySelector('[aria-selected="true"]') || list.querySelector('[data-dropdown-option]');
        pilih?.focus({ preventScroll: true });
        pilih?.scrollIntoView({ block: 'nearest' });
    }

    function setNilai(dd, opsi, kirim = true) {
        const input = dd.querySelector('[data-dropdown-input]');
        const label = dd.querySelector('[data-dropdown-label]');
        dd.querySelectorAll('[data-dropdown-option]').forEach((o) => o.setAttribute('aria-selected', String(o === opsi)));
        const nilai = opsi ? opsi.dataset.value : '';
        const teks = opsi ? opsi.textContent.trim() : label.dataset.placeholder;
        input.value = nilai;
        label.textContent = teks;
        label.title = teks;
        const kosong = !opsi || opsi.dataset.value === '';
        label.classList.toggle('text-gray-100', kosong);
        label.classList.toggle('text-black', !kosong);
        dd.querySelector('[data-dropdown-btn]').classList.remove('border-red-100');
        if (!kirim) return;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        dd.dispatchEvent(new CustomEvent('dropdown-change', { bubbles: true, detail: { value: nilai, label: teks } }));
        if (dd.hasAttribute('data-dropdown-autosubmit')) input.form?.requestSubmit();
    }

    function init(dd) {
        if (dd.dataset.dropdownReady) return;
        dd.dataset.dropdownReady = '1';
        const btn = dd.querySelector('[data-dropdown-btn]');
        const list = dd.querySelector('[data-dropdown-list]');
        const opsi = () => [...dd.querySelectorAll('[data-dropdown-option]')];

        btn.addEventListener('click', () => (list.classList.contains('hidden') ? buka(dd) : tutup(dd)));
        btn.addEventListener('keydown', (e) => {
            if (['ArrowDown', 'ArrowUp'].includes(e.key)) { e.preventDefault(); buka(dd); }
        });
        list.addEventListener('click', (e) => {
            const o = e.target.closest('[data-dropdown-option]');
            if (!o) return;
            setNilai(dd, o);
            tutup(dd, true);
        });
        list.addEventListener('keydown', (e) => {
            const daftar = opsi();
            const i = daftar.indexOf(document.activeElement);
            if (e.key === 'ArrowDown') { e.preventDefault(); daftar[Math.min(daftar.length - 1, i + 1)]?.focus(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); daftar[Math.max(0, i - 1)]?.focus(); }
            else if (e.key === 'Home') { e.preventDefault(); daftar[0]?.focus(); }
            else if (e.key === 'End') { e.preventDefault(); daftar[daftar.length - 1]?.focus(); }
            else if (e.key === 'Escape') { e.preventDefault(); tutup(dd, true); }
            else if (e.key === 'Tab') tutup(dd);
        });

        const form = dd.closest('form');
        form?.addEventListener('reset', () => {
            setTimeout(() => {
                const awal = dd.querySelector('[data-dropdown-input]').dataset.initial || '';
                setNilai(dd, opsi().find((o) => o.dataset.value === awal) || null, false);
            });
        });
    }

    document.addEventListener('click', (e) => {
        semua().forEach((dd) => { if (!dd.contains(e.target)) tutup(dd); });
    });

    // Validasi "wajib" sebelum form dikirim
    document.addEventListener('submit', (e) => {
        const form = e.target;
        for (const input of form.querySelectorAll('[data-dropdown-required]')) {
            if (input.disabled || input.value) continue;
            e.preventDefault();
            e.stopImmediatePropagation();
            const dd = input.closest('[data-dropdown]');
            dd.querySelector('[data-dropdown-btn]').classList.add('border-red-100');
            window.toast?.('warning', 'Belum lengkap', input.dataset.dropdownRequired);
            dd.querySelector('[data-dropdown-btn]').focus();
            return;
        }
    }, true);

    window.initDropdowns = (scope) => (scope || document).querySelectorAll('[data-dropdown]').forEach(init);
    window.initDropdowns();
})();
