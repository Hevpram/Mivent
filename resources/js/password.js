// Checklist syarat password (sesuai Figma): min 8 karakter, huruf besar &
// kecil, angka, karakter spesial. Juga cek kecocokan konfirmasi.
document.querySelectorAll('[data-password-rules]').forEach((list) => {
    const input = document.querySelector(list.dataset.passwordRules);
    const confirm = document.querySelector(list.dataset.passwordConfirm || '');
    if (!input) return;

    const aturan = {
        length: (v) => v.length >= 8,
        case: (v) => /[a-z]/.test(v) && /[A-Z]/.test(v),
        number: (v) => /\d/.test(v),
        symbol: (v) => /[^A-Za-z0-9]/.test(v),
        match: (v) => !!confirm && v !== '' && v === confirm.value,
    };

    const cek = () => {
        const v = input.value;
        list.querySelectorAll('[data-rule]').forEach((li) => {
            const ok = aturan[li.dataset.rule]?.(v) ?? false;
            li.classList.toggle('is-ok', ok);
        });
    };
    input.addEventListener('input', cek);
    confirm?.addEventListener('input', cek);
    cek();
});

// Kunci kolom password baru sampai password sekarang benar.
(function () {
    const form = document.querySelector('form[action*="akun/password"]') || document.querySelector('#current_password')?.closest('form');
    if (!form) return;
    const current = form.querySelector('[name="current_password"]');
    const baru = form.querySelectorAll('[name="password"], [name="password_confirmation"]');
    const tombol = form.querySelector('button[type="submit"]');
    if (!current || !baru.length) return;

    const kunci = (kunciYa) => {
        baru.forEach((el) => { el.disabled = kunciYa; el.closest('.relative')?.classList.toggle('opacity-50', kunciYa); });
        if (tombol) tombol.disabled = kunciYa;
    };
    kunci(true);

    let t;
    const cek = () => {
        clearTimeout(t);
        t = setTimeout(async () => {
            const isi = current.value;
            if (!isi) { kunci(true); return; }
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const res = await fetch('/akun/password/cek', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ current_password: isi }),
            });
            const data = await res.json().catch(() => ({ ok: false }));
            kunci(!data.ok);
        }, 350);
    };
    current.addEventListener('input', cek);
    current.addEventListener('blur', cek);
})();
