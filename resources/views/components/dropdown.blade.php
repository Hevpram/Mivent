{{-- Dropdown kustom (gaya "Peran yang Dibutuhkan"): pemicu putih rounded + panel opsi berlingkaran radio.
     Nilai dikirim lewat <input type="hidden">. Variabel: name, options [value => label], selected, placeholder,
     size (md|sm|hero), required (pesan), autosubmit, id, label (aria). JS: resources/js/dropdown.js --}}
@props([
    'name',
    'options' => [],
    'selected' => null,
    'placeholder' => 'Pilih',
    'size' => 'md',
    'required' => false,
    'autosubmit' => false,
    'id' => null,
    'label' => null,
    'icon' => null,
    'listClass' => '',
])
@php
    $pilihan = collect($options)->mapWithKeys(fn ($v, $k) => [(string) $k => $v]);
    $selected = $selected === null ? null : (string) $selected;
    if (($selected === null || ! $pilihan->has($selected)) && $pilihan->has('')) $selected = '';
    $ada = $selected !== null && $pilihan->has($selected);
    $teks = $ada ? $pilihan[$selected] : $placeholder;
    $kosong = ! $ada || $selected === '';
    $uid = $id ?? 'dd-' . trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-') . '-' . substr(md5(uniqid('', true)), 0, 6);
    $tombol = [
        'md' => 'h-[41px] px-3 py-[10px] text-sm',
        'sm' => 'h-[33px] px-2 py-1.5 text-xs',
        'hero' => 'h-[34px] px-3 py-1 text-sm font-light',
    ][$size] ?? 'h-[41px] px-3 py-[10px] text-sm';
    $teksOpsi = $size === 'sm' ? 'text-xs' : 'text-sm';
@endphp
<div data-dropdown {{ $attributes->merge(['class' => 'relative']) }} @if ($autosubmit) data-dropdown-autosubmit @endif>
    <input type="hidden" name="{{ $name }}" id="{{ $uid }}" value="{{ $ada ? $selected : '' }}" data-dropdown-input data-initial="{{ $ada ? $selected : '' }}"
        @if ($required) data-dropdown-required="{{ is_string($required) ? $required : 'Pilih ' . strtolower($placeholder) . ' terlebih dahulu.' }}" @endif>
    <button type="button" data-dropdown-btn aria-haspopup="listbox" aria-expanded="false" aria-controls="{{ $uid }}-list" @if ($label) aria-label="{{ $label }}" @endif
        class="flex w-full items-center justify-between gap-2 rounded-[6px] border border-gray-100 bg-white shadow-[0_0_8px_rgba(64,103,159,0.25)] transition-all duration-200 hover:border-primary-200 focus:border-primary-200 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)] focus:outline-none aria-expanded:border-primary-200 {{ $tombol }} @error($name) border-red-100 @enderror">
        @if ($icon)<img src="{{ asset('mivent_assets/icons/' . $icon) }}" alt="" class="h-2 w-[21px] shrink-0">@endif
        <span data-dropdown-label data-placeholder="{{ $placeholder }}" class="min-w-0 flex-1 truncate text-left {{ $kosong ? 'text-gray-100' : 'text-black' }}" title="{{ $teks }}">{{ $teks }}</span>
        <svg data-dropdown-arrow class="h-4 w-4 shrink-0 text-gray-100 transition-transform duration-200" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 7.5l5 5 5-5"/></svg>
    </button>
    <div id="{{ $uid }}-list" data-dropdown-list role="listbox" tabindex="-1"
        class="absolute left-0 z-40 mt-2 hidden {{ $listClass ?: 'max-h-60' }} w-max min-w-full max-w-[min(440px,calc(100vw-3rem))] overflow-y-auto rounded-[6px] border border-gray-100 bg-white p-2 shadow-[0_0_8px_rgba(64,103,159,0.50)]">
        @foreach ($pilihan as $nilai => $nama)
            <button type="button" role="option" data-dropdown-option data-value="{{ $nilai }}" aria-selected="{{ $selected !== null && $selected === (string) $nilai ? 'true' : 'false' }}"
                class="group flex w-full items-center gap-3 border-b border-primary-200 px-3 py-3 text-left transition last:border-b-0 hover:bg-blue-50 focus:bg-blue-50 focus:outline-none aria-selected:bg-primary-50">
                <span class="size-5 shrink-0 rounded-full border border-gray-100 transition group-aria-selected:border-primary-200 group-aria-selected:bg-primary-200"></span>
                <span class="{{ $teksOpsi }} text-black">{{ $nama }}</span>
            </button>
        @endforeach
    </div>
</div>
