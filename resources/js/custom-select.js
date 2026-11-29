// Ubah <select data-custom-select> menjadi dropdown kustom (pemicu putih + panel radio).
document.querySelectorAll('select[data-custom-select]').forEach((sel) => {
    if (sel.dataset.enhanced) return;
    sel.dataset.enhanced = '1';
    const wrap = document.createElement('div');
    wrap.className = 'dropdown relative ' + (sel.dataset.wrapClass || '');
    sel.style.position = 'absolute';
    sel.style.opacity = '0';
    sel.style.pointerEvents = 'none';
    sel.style.width = '1px';
    sel.style.height = '1px';
    sel.parentNode.insertBefore(wrap, sel);
    wrap.appendChild(sel);

    const labelAwal = sel.options[sel.selectedIndex]?.text || sel.dataset.placeholder || 'Pilih';
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = sel.dataset.btnClass || 'dropdown-btn flex w-full items-center justify-between rounded-[6px] border border-gray-100 bg-white px-3 py-2 text-sm text-black shadow-[0_0_8px_rgba(64,103,159,0.25)] focus:border-primary-200 focus:outline-none';
    btn.innerHTML = `<span class="dropdown-label ${sel.value ? 'text-black' : 'text-gray-100'}">${labelAwal}</span>
        <svg class="dropdown-arrow h-4 w-4 shrink-0 text-gray-100 transition" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 7.5l5 5 5-5"/></svg>`;

    const list = document.createElement('div');
    list.className = 'dropdown-list absolute left-0 right-0 z-20 mt-2 hidden max-h-60 overflow-y-auto rounded-[6px] border border-gray-100 bg-white p-2 shadow-[0_0_8px_rgba(64,103,159,0.50)]';

    [...sel.options].forEach((opt, i) => {
        const id = (sel.id || sel.name || 'sel') + '-opt-' + i;
        const row = document.createElement('label');
        row.className = 'flex cursor-pointer items-center gap-3 rounded-md border-b border-primary-200 px-3 py-3 transition last:border-b-0 hover:bg-blue-50 has-[:checked]:bg-primary-50';
        row.innerHTML = `<input type="radio" name="${id}-radio" value="${opt.value}" class="h-5 w-5 shrink-0 appearance-none rounded-full border border-gray-100 transition checked:border-primary-200 checked:bg-primary-200" ${opt.selected ? 'checked' : ''}>
            <span class="text-sm text-black">${opt.textContent}</span>`;
        row.querySelector('input').addEventListener('change', () => {
            sel.value = opt.value;
            sel.dispatchEvent(new Event('change', { bubbles: true }));
            const lab = btn.querySelector('.dropdown-label');
            lab.textContent = opt.textContent;
            lab.classList.toggle('text-gray-100', !opt.value);
            lab.classList.toggle('text-black', !!opt.value);
            list.classList.add('hidden');
            btn.querySelector('.dropdown-arrow')?.classList.remove('rotate-180');
        });
        list.appendChild(row);
    });

    wrap.appendChild(btn);
    wrap.appendChild(list);
    btn.addEventListener('click', () => {
        list.classList.toggle('hidden');
        btn.querySelector('.dropdown-arrow')?.classList.toggle('rotate-180');
    });
    document.addEventListener('click', (e) => {
        if (!wrap.contains(e.target)) {
            list.classList.add('hidden');
            btn.querySelector('.dropdown-arrow')?.classList.remove('rotate-180');
        }
    });
});
