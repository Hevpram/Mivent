{{--
    Form Ajukan Event (Admin Ormawa) / Buat Event (Admin FMIPA) / Edit Event.
    Dasar markup: resources/views/ormawa/ajukan-event.blade.php (kode asli tim).
    Logika Langkah 1 (AND): modul Langkah 2 khusus baru muncul setelah
    Penyelenggara DAN Peran dipilih -> lihat resources/js/event-form.js.
--}}
@php
    $isFmipa = auth()->user()->isFmipa();
    $editing = $event->exists;
    $judulHalaman = $editing ? 'Edit Event' : ($isFmipa ? 'Buat Event' : 'Ajukan Event');
    $err = fn ($k) => $errors->has($k) ? 'border-red-100' : '';
    // Nilai awal modul (old() setelah validasi gagal, atau data event saat edit)
    $initTimelines = old('timelines', $event->timelines?->map(fn ($t) => ['nama' => $t->nama_tahapan, 'mulai' => $t->tanggal_mulai?->format('Y-m-d'), 'selesai' => $t->tanggal_selesai?->format('Y-m-d')])->values()->all() ?? []);
    $initSyarat = old('syarat', $event->syarat?->map(fn ($s) => ['deskripsi' => $s->deskripsi, 'butuh_berkas' => $s->butuh_berkas ? 1 : 0])->values()->all() ?? []);
    $initDivisi = old('divisi', $event->divisi?->map(fn ($d) => ['id' => $d->id, 'nama' => $d->nama, 'kuota' => $d->kuota, 'deskripsi' => $d->deskripsi])->values()->all() ?? []);
    $dokumen = old('dokumen', collect(['req_lkmm', 'req_pkkmb_fakultas', 'req_pkkmb_jurusan', 'req_pengalaman', 'req_instagram'])->filter(fn ($f) => $event->$f)->values()->all());
    $pilihPenyelenggara = old('Penyelenggara', $event->organisasi_id ?? ($organisasi->count() === 1 ? $organisasi->first()->id : null));
    $pilihPeran = old('Peran', $event->peran);
@endphp
<x-admin-layout :title="$judulHalaman">

    <section class="font-poppins">
    <form method="POST" action="{{ $editing ? route('manage.update', $event) : route('manage.store') }}" enctype="multipart/form-data" data-event-form novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif
        <a href="{{ $editing ? route('manage.index') : route('dashboard') }}" class="flex gap-3 items-center mb-4 w-fit text-gray-100 transition hover:text-primary-200" data-domino>
            <svg width="19" height="15" viewBox="0 0 19 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M18 8.36426C18.5523 8.36426 19 7.91654 19 7.36426C19 6.81197 18.5523 6.36426 18 6.36426V7.36426V8.36426ZM1 7.36426V8.36426H18V7.36426V6.36426H1V7.36426ZM0.292893 6.65715C-0.0976311 7.04768 -0.0976311 7.68084 0.292893 8.07136L6.65685 14.4353C7.04738 14.8259 7.68054 14.8259 8.07107 14.4353C8.46159 14.0448 8.46159 13.4116 8.07107 13.0211L2.41421 7.36426L8.07107 1.7074C8.46159 1.31688 8.46159 0.683714 8.07107 0.29319C7.68054 -0.0973344 7.04738 -0.0973344 6.65685 0.29319L0.292893 6.65715Z" fill="#9CA3AF"/>
            </svg>
            <p class="text-sm font-normal">{{ $editing ? 'Kembali Ke Kelola Event' : 'Kembali Ke Beranda' }}</p>
        </a>

        <div>
            <h1 class="font-bold text-4xl text-gradient-mivent w-fit">{{ $judulHalaman }}</h1>
            <p class="text-lg font-normal text-black mt-0.5">
                @if ($isFmipa)
                    Isi data event FMIPA secara lengkap. Event yang dibuat Admin FMIPA langsung dipublikasikan tanpa verifikasi.
                @else
                    Isi data event yang ingin kamu ajukan secara komprehensif untuk proses telaah ormawa dan persetujuan dekanat.
                @endif
            </p>
            @if ($editing && $event->status === 'revisi' && $event->catatan_revisi)
                <div class="mt-4 rounded-xl border border-l-[6px] border-yellow-100 bg-yellow-50 px-4 py-3 text-sm" data-domino>
                    <p class="font-bold">Catatan Revisi dari Admin FMIPA</p>
                    <p class="mt-1 whitespace-pre-line">{{ $event->catatan_revisi }}</p>
                </div>
            @endif
        </div>

        <div data-domino class="mt-8 bg-primary-50 rounded-[20px] shadow-[0_0_15px_rgba(64,103,159,0.50)] w-full py-5 px-6">
            <div class="flex gap-4 items-center">
                <svg width="35" height="26" viewBox="0 0 35 26" fill="none" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">
                    <use xlink:href="#stroke0_603_20293" fill="#40679F"/>
                    <mask id="stroke1_603_20293" maskUnits="userSpaceOnUse" x="20.6631" y="10.2676" width="15" height="4" fill="black">
                    <rect fill="white" x="20.6631" y="10.2676" width="15" height="4"/>
                    <use xlink:href="#stroke0_603_20293"/>
                    </mask>
                    <path d="M33.2139 12.551H22.3048C22.1346 12.551 21.9714 12.4834 21.851 12.363C21.7307 12.2427 21.6631 12.0795 21.6631 11.9093C21.6631 11.7391 21.7307 11.5759 21.851 11.4555C21.9714 11.3352 22.1346 11.2676 22.3048 11.2676H33.2139C33.3841 11.2676 33.5473 11.3352 33.6676 11.4555C33.788 11.5759 33.8556 11.7391 33.8556 11.9093C33.8556 12.0795 33.788 12.2427 33.6676 12.363C33.5473 12.4834 33.3841 12.551 33.2139 12.551Z" stroke-width="2" stroke="#40679F" mask="url(#stroke1_603_20293)"/>
                    <use xlink:href="#stroke2_603_20293" fill="#40679F"/>
                    <mask id="stroke3_603_20293" maskUnits="userSpaceOnUse" x="20.6631" y="20.5352" width="15" height="4" fill="black">
                    <rect fill="white" x="20.6631" y="20.5352" width="15" height="4"/>
                    <use xlink:href="#stroke2_603_20293"/>
                    </mask>
                    <path d="M33.2139 22.8186H22.3048C22.1346 22.8186 21.9714 22.751 21.851 22.6306C21.7307 22.5103 21.6631 22.3471 21.6631 22.1769C21.6631 22.0067 21.7307 21.8435 21.851 21.7231C21.9714 21.6028 22.1346 21.5352 22.3048 21.5352H33.2139C33.3841 21.5352 33.5473 21.6028 33.6676 21.7231C33.788 21.8435 33.8556 22.0067 33.8556 22.1769C33.8556 22.3471 33.788 22.5103 33.6676 22.6306C33.5473 22.751 33.3841 22.8186 33.2139 22.8186Z" stroke-width="2" stroke="#40679F" mask="url(#stroke3_603_20293)"/>
                    <use xlink:href="#stroke4_603_20293" fill="#40679F"/>
                    <mask id="stroke5_603_20293" maskUnits="userSpaceOnUse" x="0" y="0" width="35" height="4" fill="black">
                    <rect fill="white" width="35" height="4"/>
                    <use xlink:href="#stroke4_603_20293"/>
                    </mask>
                    <path d="M33.2139 2.28342H1.64171C1.47152 2.28342 1.3083 2.21581 1.18795 2.09547C1.06761 1.97513 1 1.8119 1 1.64171C1 1.47152 1.06761 1.3083 1.18795 1.18795C1.3083 1.06761 1.47152 1 1.64171 1H33.2139C33.3841 1 33.5473 1.06761 33.6677 1.18795C33.788 1.3083 33.8556 1.47152 33.8556 1.64171C33.8556 1.8119 33.788 1.97513 33.6677 2.09547C33.5473 2.21581 33.3841 2.28342 33.2139 2.28342Z" stroke-width="2" stroke="#40679F" mask="url(#stroke5_603_20293)"/>
                    <use xlink:href="#stroke6_603_20293" fill="#40679F"/>
                    <mask id="stroke7_603_20293" maskUnits="userSpaceOnUse" x="7.89258" y="6.93066" width="4" height="20" fill="black">
                    <rect fill="white" x="7.89258" y="6.93066" width="4" height="20"/>
                    <use xlink:href="#stroke6_603_20293"/>
                    </mask>
                    <path d="M9.53429 25.0002C9.3641 25.0002 9.20088 24.9326 9.08053 24.8122C8.96019 24.6919 8.89258 24.5287 8.89258 24.3585V8.57238C8.89258 8.40218 8.96019 8.23896 9.08053 8.11862C9.20088 7.99827 9.3641 7.93066 9.53429 7.93066C9.70448 7.93066 9.8677 7.99827 9.98805 8.11862C10.1084 8.23896 10.176 8.40218 10.176 8.57238V24.3585C10.176 24.5287 10.1084 24.6919 9.98805 24.8122C9.8677 24.9326 9.70448 25.0002 9.53429 25.0002Z" stroke-width="2" stroke="#40679F" mask="url(#stroke7_603_20293)"/>
                    <use xlink:href="#stroke8_603_20293" fill="#40679F"/>
                    <mask id="stroke9_603_20293" maskUnits="userSpaceOnUse" x="0" y="14.8232" width="20" height="4" fill="black">
                    <rect fill="white" y="14.8232" width="20" height="4"/>
                    <use xlink:href="#stroke8_603_20293"/>
                    </mask>
                    <path d="M17.4278 17.1067H1.64171C1.47152 17.1067 1.3083 17.0391 1.18795 16.9187C1.06761 16.7984 1 16.6351 1 16.465C1 16.2948 1.06761 16.1315 1.18795 16.0112C1.3083 15.8909 1.47152 15.8232 1.64171 15.8232H17.4278C17.598 15.8232 17.7612 15.8909 17.8816 16.0112C18.0019 16.1315 18.0695 16.2948 18.0695 16.465C18.0695 16.6351 18.0019 16.7984 17.8816 16.9187C17.7612 17.0391 17.598 17.1067 17.4278 17.1067Z" stroke-width="2" stroke="#40679F" mask="url(#stroke9_603_20293)"/>
                    <defs>
                    <path id="stroke0_603_20293" d="M33.2139 12.551H22.3048C22.1346 12.551 21.9714 12.4834 21.851 12.363C21.7307 12.2427 21.6631 12.0795 21.6631 11.9093C21.6631 11.7391 21.7307 11.5759 21.851 11.4555C21.9714 11.3352 22.1346 11.2676 22.3048 11.2676H33.2139C33.3841 11.2676 33.5473 11.3352 33.6676 11.4555C33.788 11.5759 33.8556 11.7391 33.8556 11.9093C33.8556 12.0795 33.788 12.2427 33.6676 12.363C33.5473 12.4834 33.3841 12.551 33.2139 12.551Z"/>
                    <path id="stroke2_603_20293" d="M33.2139 22.8186H22.3048C22.1346 22.8186 21.9714 22.751 21.851 22.6306C21.7307 22.5103 21.6631 22.3471 21.6631 22.1769C21.6631 22.0067 21.7307 21.8435 21.851 21.7231C21.9714 21.6028 22.1346 21.5352 22.3048 21.5352H33.2139C33.3841 21.5352 33.5473 21.6028 33.6676 21.7231C33.788 21.8435 33.8556 22.0067 33.8556 22.1769C33.8556 22.3471 33.788 22.5103 33.6676 22.6306C33.5473 22.751 33.3841 22.8186 33.2139 22.8186Z"/>
                    <path id="stroke4_603_20293" d="M33.2139 2.28342H1.64171C1.47152 2.28342 1.3083 2.21581 1.18795 2.09547C1.06761 1.97513 1 1.8119 1 1.64171C1 1.47152 1.06761 1.3083 1.18795 1.18795C1.3083 1.06761 1.47152 1 1.64171 1H33.2139C33.3841 1 33.5473 1.06761 33.6677 1.18795C33.788 1.3083 33.8556 1.47152 33.8556 1.64171C33.8556 1.8119 33.788 1.97513 33.6677 2.09547C33.5473 2.21581 33.3841 2.28342 33.2139 2.28342Z"/>
                    <path id="stroke6_603_20293" d="M9.53429 25.0002C9.3641 25.0002 9.20088 24.9326 9.08053 24.8122C8.96019 24.6919 8.89258 24.5287 8.89258 24.3585V8.57238C8.89258 8.40218 8.96019 8.23896 9.08053 8.11862C9.20088 7.99827 9.3641 7.93066 9.53429 7.93066C9.70448 7.93066 9.8677 7.99827 9.98805 8.11862C10.1084 8.23896 10.176 8.40218 10.176 8.57238V24.3585C10.176 24.5287 10.1084 24.6919 9.98805 24.8122C9.8677 24.9326 9.70448 25.0002 9.53429 25.0002Z"/>
                    <path id="stroke8_603_20293" d="M17.4278 17.1067H1.64171C1.47152 17.1067 1.3083 17.0391 1.18795 16.9187C1.06761 16.7984 1 16.6351 1 16.465C1 16.2948 1.06761 16.1315 1.18795 16.0112C1.3083 15.8909 1.47152 15.8232 1.64171 15.8232H17.4278C17.598 15.8232 17.7612 15.8909 17.8816 16.0112C18.0019 16.1315 18.0695 16.2948 18.0695 16.465C18.0695 16.6351 18.0019 16.7984 17.8816 16.9187C17.7612 17.0391 17.598 17.1067 17.4278 17.1067Z"/>
                    </defs>
                </svg>
                <h1 class="text-2xl text-primary-200 font-bold">Langkah Pengajuan</h1>
            </div>

            <div class ="flex gap-4 mt-5">
                <div class="bg-white rounded-[10px] shadow-[0_0_8px_rgba(64,103,159,0.75)] w-full min-h-[73px] pl-6 pr-3 py-3 flex items-center">
                    <div class="w-9 h-9 bg-primary-100 rounded-xl flex justify-center items-center mr-3">
                        <h1 class="font-bold text-white text-xl">1</h1>
                    </div>
                    <div>
                        <h1 class="font-semibold text-sm text-black">Langkah 1: Penyelenggara & Peran</h1>
                        <p class="text-black text-sm font-normal">Identitas ormawa pengusul & target kepanitiaan</p>
                    </div>
                </div>

                <div class="bg-white rounded-[10px] shadow-[0_0_8px_rgba(64,103,159,0.75)] w-full min-h-[73px] pl-6 pr-3 py-3 flex items-center">
                    <div class="w-9 h-9 bg-primary-100 rounded-xl flex justify-center items-center mr-3">
                        <h1 class="font-bold text-white text-xl">2</h1>
                    </div>
                    <div>
                        <h1 class="font-semibold text-sm text-black">Langkah 2: Rincian Lengkap & Berkas</h1>
                        <p class="text-black text-sm font-normal">Deskripsi, jadwal, kualifikasi panitia & upload SIK</p>
                    </div>
                </div>
            </div>
        </div>

        <div data-domino class="mt-8 bg-primary-50 rounded-[20px] shadow-[0_0_15px_rgba(64,103,159,0.50)] w-full py-5 px-6">
            <div class="flex gap-3 items-center">
                <div class="w-9 h-9 bg-primary-100 rounded-xl flex justify-center items-center">
                    <svg width="17" height="17" viewBox="0 0 17 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M2.5 13.3333V7.5H4.16667V13.3333H2.5V13.3333M7.5 13.3333V7.5H9.16667V13.3333H7.5V13.3333M0 16.6667V15H16.6667V16.6667H0V16.6667M12.5 13.3333V7.5H14.1667V13.3333H12.5V13.3333M0 5.83333V4.16667L8.33333 0L16.6667 4.16667V5.83333H0V5.83333M3.70833 4.16667H8.33333H12.9583H3.70833V4.16667M3.70833 4.16667H12.9583L8.33333 1.875L3.70833 4.16667V4.16667" fill="white"/>
                    </svg>
                </div>
                <div>
                    <h1 class="font-bold text-xl text-black">Langkah 1: Identitas Penyelenggara & Peran</h1>
                    <p class="text-black text-sm font-normal">Lembaga ormawa yang bertanggung jawab dan tipe keterlibatan mahasiswa</p>
                </div>
            </div>

            <div class="flex justify-between mt-5 gap-[54px]">
                <div class="w-full">
                    <div class="flex justify-between">
                        <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                            <p class="text-black">Penyelenggara Kegiatan</p>
                            <p class="text-red-100">*</p>
                        </div>
                        <p class="font-light text-xs text-black">Pilih Ormawa/Unit Resmi FMIPA</p>
                    </div>

                    <div class="dropdown relative" id="dropdown-penyelenggara">
                        <button type="button" class="dropdown-btn flex justify-between h-[41px] bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-3 py-[10px] transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                            <span class="dropdown-label text-sm {{ $pilihPenyelenggara && isset($organisasi->keyBy('id')[$pilihPenyelenggara]) ? 'text-black' : 'text-gray-100' }}">{{ $pilihPenyelenggara && isset($organisasi->keyBy('id')[$pilihPenyelenggara]) ? $organisasi->keyBy('id')[$pilihPenyelenggara]->nama : 'Pilih Penyelenggara Kegiatan' }}</span>
                            <svg class="dropdown-arrow h-4 w-4 text-gray-100 transition" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 7.5l5 5 5-5"/>
                            </svg>
                        </button>

                        <div class="dropdown-list absolute left-0 right-0 z-20 hidden mt-2 max-h-60 overflow-y-auto rounded-[6px] bg-white border border-gray-100 p-2 shadow-[0_0_8px_rgba(64,103,159,0.50)]">
                            @php
                                // Ormawa: hanya organisasinya; Admin FMIPA: semua unit resmi
                                $Penyelenggara = $organisasi->pluck('nama', 'id');
                            @endphp

                            @foreach ($Penyelenggara as $value => $nama)
                            <label class="flex items-center gap-3 rounded-md border-b border-primary-200 px-3 py-3 transition last:border-b-0 hover:bg-blue-50 has-[:checked]:bg-primary-50">
                                <input type="radio" name="Penyelenggara" value="{{ $value }}" data-step1 @checked((string) $pilihPenyelenggara === (string) $value) class="h-5 w-5 shrink-0 appearance-none rounded-full border border-gray-100 transition checked:border-primary-200 checked:bg-primary-200">
                                <span class="text-sm text-black">{{$nama}}</span>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    @error('Penyelenggara') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                    <p class="font-light text-xs text-black mt-1">Ormawa yang dipilih akan tercantum sebagai penanggung jawab SKP resmi</p>

                </div>

                <div class="w-full">
                    <div class="flex justify-between">
                        <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                            <p class="text-black">Peran yang Dibutuhkan</p>
                            <p class="text-red-100">*</p>
                        </div>
                        <p class="font-light text-xs text-black">Pilih Peran yang Dibutuhkan Saat Ini</p>
                    </div>
                    
                    <div class="dropdown relative" id="dropdown-peran">
                        <button type="button" class="dropdown-btn flex justify-between h-[41px] bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-3 py-[10px] transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                            <span class="dropdown-label text-sm {{ $pilihPeran ? 'text-black' : 'text-gray-100' }}">{{ $pilihPeran ? ucfirst($pilihPeran) : 'Pilih Peran yang Dibutuhkan' }}</span>
                            <svg class="dropdown-arrow h-4 w-4 text-gray-100 transition" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 7.5l5 5 5-5"/>
                            </svg>
                        </button>

                        <div class="dropdown-list absolute left-0 right-0 z-20 hidden mt-2 max-h-60 overflow-y-auto rounded-[6px] bg-white border border-gray-100 p-2 shadow-[0_0_8px_rgba(64,103,159,0.50)]">
                            @php
                                $Peran = [
                                    'panitia'   => 'Panitia',
                                    'peserta'   => 'Peserta',
                                ];
                            @endphp

                            @foreach ($Peran as $valuePeran => $namaPeran)
                            <label class="flex items-center gap-3 rounded-md border-b border-primary-200 px-3 py-3 transition last:border-b-0 hover:bg-blue-50 has-[:checked]:bg-primary-50">
                                <input type="radio" name="Peran" value="{{ $valuePeran }}" data-step1 @checked($pilihPeran === $valuePeran) class="h-5 w-5 shrink-0 appearance-none rounded-full border border-gray-100 transition checked:border-primary-200 checked:bg-primary-200">
                                <span class="text-sm text-black">{{$namaPeran}}</span>
                            </label>
                            @endforeach
                        </div>
                    </div>
                    
                    @error('Peran') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                    <p class="font-light text-xs text-black mt-1">Memilih "Panitia" akan memunculkan modul khusus di Langkah 2 (Timeline Oprec, Syarat Pendaftaran, & Kebutuhan Divisi). "Peserta" memunculkan Timeline & Syarat Pendaftaran.</p>

                </div>
            </div>
        </div>

        <div data-domino class="mt-8 bg-primary-50 rounded-[20px] shadow-[0_0_15px_rgba(64,103,159,0.50)] w-full py-5 px-6">
            <div class="flex gap-3 items-center">
                <div class="w-9 h-9 bg-primary-100 rounded-xl flex justify-center items-center">
                    <svg width="15" height="17" viewBox="0 0 15 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M1.66667 16.6667C1.20833 16.6667 0.815972 16.5035 0.489583 16.1771C0.163194 15.8507 0 15.4583 0 15V3.33333C0 2.875 0.163194 2.48264 0.489583 2.15625C0.815972 1.82986 1.20833 1.66667 1.66667 1.66667H5.16667C5.34722 1.16667 5.64931 0.763889 6.07292 0.458333C6.49653 0.152778 6.97222 0 7.5 0C8.02778 0 8.50347 0.152778 8.92708 0.458333C9.35069 0.763889 9.65278 1.16667 9.83333 1.66667H13.3333C13.7917 1.66667 14.184 1.82986 14.5104 2.15625C14.8368 2.48264 15 2.875 15 3.33333V15C15 15.4583 14.8368 15.8507 14.5104 16.1771C14.184 16.5035 13.7917 16.6667 13.3333 16.6667H1.66667V16.6667M1.66667 15H13.3333V15V15V3.33333V3.33333V3.33333H1.66667V3.33333V3.33333V15V15V15V15M3.33333 13.3333H9.16667V11.6667H3.33333V13.3333V13.3333M3.33333 10H11.6667V8.33333H3.33333V10V10M3.33333 6.66667H11.6667V5H3.33333V6.66667V6.66667M7.5 2.70833C7.68056 2.70833 7.82986 2.64931 7.94792 2.53125C8.06597 2.41319 8.125 2.26389 8.125 2.08333C8.125 1.90278 8.06597 1.75347 7.94792 1.63542C7.82986 1.51736 7.68056 1.45833 7.5 1.45833C7.31944 1.45833 7.17014 1.51736 7.05208 1.63542C6.93403 1.75347 6.875 1.90278 6.875 2.08333C6.875 2.26389 6.93403 2.41319 7.05208 2.53125C7.17014 2.64931 7.31944 2.70833 7.5 2.70833V2.70833M1.66667 15V15V15V3.33333V3.33333V3.33333V3.33333V3.33333V3.33333V15V15V15V15V15" fill="white"/>
                    </svg>
                </div>
                <div>
                    <h1 class="font-bold text-xl text-black">Langkah 2: Informasi Detail & Dokumen Persyaratan</h1>
                    <p class="text-black text-sm font-normal">Rincian publikasi event yang diajukan oleh mahasiswa</p>
                </div>
            </div>

            <div class="mt-5 flex justify-between items-center">
                <div class="w-[670px]">
                    <div>
                        <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                            <p class="text-black">Judul Ajukan Event</p>
                            <p class="text-red-100">*</p>
                        </div>
                        <input type="text" name="judul" value="{{ old('judul', $event->judul) }}" required placeholder="Masukkan judul event yang diajukan" class="bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-3 py-[10px] text-sm text-black placeholder:text-gray-100 transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                        @error('judul') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-3">
                        <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                            <p class="text-black">Nama Kegiatan</p>
                            <p class="text-red-100">*</p>
                        </div>
                        <input type="text" name="nama_kegiatan" value="{{ old('nama_kegiatan', $event->nama_kegiatan) }}" required placeholder="Masukkan nama kegiatan yang diajukan" class="bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-3 py-[10px] text-sm text-black placeholder:text-gray-100 transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                        @error('nama_kegiatan') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                    </div>

                    <div class="w-full mt-3">
                        <div class="flex justify-between">
                            <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                                <p class="text-black">Kategori Pendaftar</p>
                                <p class="text-red-100">*</p>
                            </div>
                        </div>
                        
                        <div class="dropdown relative" id="dropdown-kategori-pendaftar">
                            <button type="button" class="dropdown-btn flex justify-between h-[41px] bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-3 py-[10px] transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                                <span class="dropdown-label text-sm {{ old('kategori_pendaftar', $event->kategori_pendaftar) ? 'text-black' : 'text-gray-100' }}">{{ \App\Models\Event::KATEGORI_PENDAFTAR[old('kategori_pendaftar', $event->kategori_pendaftar)] ?? 'Pilih Kategori Pendaftar' }}</span>
                                <svg class="dropdown-arrow h-4 w-4 text-gray-100 transition" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 7.5l5 5 5-5"/>
                                </svg>
                            </button>

                            <div class="dropdown-list absolute left-0 right-0 z-20 hidden mt-2 max-h-60 overflow-y-auto rounded-[6px] bg-white border border-gray-100 p-2 shadow-[0_0_8px_rgba(64,103,159,0.50)]">
                                @php
                                    $Kategori_pendaftar = \App\Models\Event::KATEGORI_PENDAFTAR;
                                @endphp

                                @foreach ($Kategori_pendaftar as $valueKategori_pendaftar => $namaKategori_pendaftar)
                                <label class="flex items-center gap-3 rounded-md border-b border-primary-200 px-3 py-3 transition last:border-b-0 hover:bg-blue-50 has-[:checked]:bg-primary-50">
                                    <input type="radio" name="kategori_pendaftar" value="{{ $valueKategori_pendaftar }}" @checked(old('kategori_pendaftar', $event->kategori_pendaftar) === $valueKategori_pendaftar) class="h-5 w-5 shrink-0 appearance-none rounded-full border border-gray-100 transition checked:border-primary-200 checked:bg-primary-200">
                                    <span class="text-sm text-black">{{$namaKategori_pendaftar}}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @error('kategori_pendaftar') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                    </div>

                                        <div class="w-full mt-3">
                        <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                            <p class="text-black">Kategori Event</p>
                            <p class="text-red-100">*</p>
                        </div>
                        @php($pilih = old('kategori_id', $event->kategori_id))
                        <div class="dropdown relative">
                            <button type="button" class="dropdown-btn flex justify-between h-[41px] bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-3 py-[10px] transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                                <span class="dropdown-label text-sm {{ $pilih && isset($kategori->pluck('nama', 'id')[$pilih]) ? 'text-black' : 'text-gray-100' }}">{{ $pilih && isset($kategori->pluck('nama', 'id')[$pilih]) ? $kategori->pluck('nama', 'id')[$pilih] : 'Pilih Kategori Event' }}</span>
                                <svg class="dropdown-arrow h-4 w-4 text-gray-100 transition" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 7.5l5 5 5-5"/>
                                </svg>
                            </button>
                            <div class="dropdown-list absolute left-0 right-0 z-20 hidden mt-2 max-h-60 overflow-y-auto rounded-[6px] bg-white border border-gray-100 p-2 shadow-[0_0_8px_rgba(64,103,159,0.50)]">
                                @foreach ($kategori->pluck('nama', 'id') as $val => $nama)
                                <label class="flex items-center gap-3 rounded-md border-b border-primary-200 px-3 py-3 transition last:border-b-0 hover:bg-blue-50 has-[:checked]:bg-primary-50">
                                    <input type="radio" name="kategori_id" value="{{ $val }}" @checked((string) $pilih === (string) $val) class="h-5 w-5 shrink-0 appearance-none rounded-full border border-gray-100 transition checked:border-primary-200 checked:bg-primary-200">
                                    <span class="text-sm text-black">{{ $nama }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @error('kategori_id') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                    </div>

                    @if ($isFmipa)
                        {{-- Event Admin FMIPA langsung tayang -> kategori SKP ditetapkan sekarang --}}
                    <div class="w-full mt-3">
                        <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                            <p class="text-black">Kategori SKP</p>
                            <p class="text-red-100">*</p>
                        </div>
                        @php($pilih = old('skp_id', $event->skp_id))
                        @php($skpOptions = $skp->pluck('nama', 'id'))
                        <div class="dropdown relative">
                            <button type="button" class="dropdown-btn flex items-center justify-between gap-2 h-[41px] bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-3 py-[10px] transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                                <span class="dropdown-label min-w-0 flex-1 truncate text-left text-sm {{ $pilih && isset($skpOptions[$pilih]) ? 'text-black' : 'text-gray-100' }}">{{ $pilih && isset($skpOptions[$pilih]) ? $skpOptions[$pilih] : 'Pilih Kategori SKP' }}</span>
                                <svg class="dropdown-arrow h-4 w-4 shrink-0 text-gray-100 transition" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 7.5l5 5 5-5"/>
                                </svg>
                            </button>
                            <div class="dropdown-list absolute left-0 right-0 z-20 hidden mt-2 max-h-60 overflow-y-auto rounded-[6px] bg-white border border-gray-100 p-2 shadow-[0_0_8px_rgba(64,103,159,0.50)]">
                                @foreach ($skpOptions as $val => $nama)
                                <label class="flex items-center gap-3 rounded-md border-b border-primary-200 px-3 py-3 transition last:border-b-0 hover:bg-blue-50 has-[:checked]:bg-primary-50">
                                    <input type="radio" name="skp_id" value="{{ $val }}" @checked((string) $pilih === (string) $val) class="h-5 w-5 shrink-0 appearance-none rounded-full border border-gray-100 transition checked:border-primary-200 checked:bg-primary-200">
                                    <span class="text-sm text-black">{{ $nama }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @error('skp_id') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                        <p class="font-light text-xs text-black mt-1">Event Admin FMIPA langsung dipublikasikan, sehingga kategori SKP ditetapkan saat ini.</p>
                    </div>
                    @endif

                    <div class="mt-3">
                        <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                            <p class="text-black">Narahubung Pertama Kepanitiaan Event</p>
                            <p class="text-red-100">*</p>
                        </div>
                        <div class="flex items-center justify-between gap-4 font-normal text-sm">
                            <div class="w-full">
                                <div class="relative w-full">
                                    <svg class="absolute left-4 top-1/2 -translate-y-1/2 z-1 pointer-events-none" width="13" height="13" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M12.2417 13C10.737 13 9.25046 12.672 7.78194 12.016C6.31343 11.36 4.97731 10.4301 3.77361 9.22639C2.56991 8.02269 1.64005 6.68657 0.984028 5.21806C0.328009 3.74954 0 2.26296 0 0.758333C0 0.541667 0.0722222 0.361111 0.216667 0.216667C0.361111 0.0722222 0.541667 0 0.758333 0H3.68333C3.85185 0 4.00232 0.0571759 4.13472 0.171528C4.26713 0.28588 4.34537 0.421296 4.36944 0.577778L4.83889 3.10556C4.86296 3.29815 4.85694 3.46065 4.82083 3.59306C4.78472 3.72546 4.71852 3.83982 4.62222 3.93611L2.87083 5.70556C3.11157 6.15093 3.39745 6.58125 3.72847 6.99653C4.05949 7.41181 4.42361 7.81204 4.82083 8.19722C5.19398 8.57037 5.58519 8.91644 5.99444 9.23542C6.4037 9.5544 6.83704 9.8463 7.29444 10.1111L8.99167 8.41389C9.1 8.30556 9.24144 8.22431 9.41597 8.17014C9.59051 8.11597 9.76204 8.10093 9.93056 8.125L12.4222 8.63056C12.5907 8.6787 12.7292 8.76597 12.8375 8.89236C12.9458 9.01875 13 9.16019 13 9.31667V12.2417C13 12.4583 12.9278 12.6389 12.7833 12.7833C12.6389 12.9278 12.4583 13 12.2417 13ZM2.18472 4.33333L3.37639 3.14167L3.06944 1.44444H1.4625C1.52269 1.93796 1.60694 2.42546 1.71528 2.90694C1.82361 3.38843 1.98009 3.86389 2.18472 4.33333ZM8.64861 10.7972C9.11806 11.0019 9.59653 11.1644 10.084 11.2847C10.5715 11.4051 11.062 11.4833 11.5556 11.5194V9.93056L9.85833 9.5875L8.64861 10.7972Z" fill="#9CA3AF"/>
                                    </svg>
                                    <input type="tel" name="narahubung_telp" value="{{ old('narahubung_telp', $event->narahubung_telp) }}" data-phone required inputmode="numeric" maxlength="13" placeholder="Masukkan Nomor Telp Pertama" class="bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-10 py-[10px] text-sm text-black placeholder:text-gray-100 transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                                </div>
                                <p data-phone-error class="hidden mt-1 text-xs text-red-100"></p>
                                @error('narahubung_telp') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                            </div>

                            <div class="relative w-full">
                                <svg class="absolute left-4 top-1/2 -translate-y-1/2 z-1 pointer-events-none" width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M0 13.3333V11C0 10.5278 0.121528 10.0938 0.364583 9.69792C0.607639 9.30208 0.930556 9 1.33333 8.79167C2.19444 8.36111 3.06944 8.03819 3.95833 7.82292C4.84722 7.60764 5.75 7.5 6.66667 7.5C7.58333 7.5 8.48611 7.60764 9.375 7.82292C10.2639 8.03819 11.1389 8.36111 12 8.79167C12.4028 9 12.7257 9.30208 12.9688 9.69792C13.2118 10.0938 13.3333 10.5278 13.3333 11V13.3333H0ZM6.66667 6.66667C5.75 6.66667 4.96528 6.34028 4.3125 5.6875C3.65972 5.03472 3.33333 4.25 3.33333 3.33333C3.33333 2.41667 3.65972 1.63194 4.3125 0.979167C4.96528 0.326389 5.75 0 6.66667 0C7.58333 0 8.36806 0.326389 9.02083 0.979167C9.67361 1.63194 10 2.41667 10 3.33333C10 4.25 9.67361 5.03472 9.02083 5.6875C8.36806 6.34028 7.58333 6.66667 6.66667 6.66667ZM1.66667 11.6667H11.6667V11C11.6667 10.8472 11.6285 10.7083 11.5521 10.5833C11.4757 10.4583 11.375 10.3611 11.25 10.2917C10.5 9.91667 9.74306 9.63542 8.97917 9.44792C8.21528 9.26042 7.44444 9.16667 6.66667 9.16667C5.88889 9.16667 5.11806 9.26042 4.35417 9.44792C3.59028 9.63542 2.83333 9.91667 2.08333 10.2917C1.95833 10.3611 1.85764 10.4583 1.78125 10.5833C1.70486 10.7083 1.66667 10.8472 1.66667 11V11.6667ZM6.66667 5C7.125 5 7.51736 4.83681 7.84375 4.51042C8.17014 4.18403 8.33333 3.79167 8.33333 3.33333C8.33333 2.875 8.17014 2.48264 7.84375 2.15625C7.51736 1.82986 7.125 1.66667 6.66667 1.66667C6.20833 1.66667 5.81597 1.82986 5.48958 2.15625C5.16319 2.48264 5 2.875 5 3.33333C5 3.79167 5.16319 4.18403 5.48958 4.51042C5.81597 4.83681 6.20833 5 6.66667 5Z" fill="#9CA3AF"/>
                                </svg>
                                <input type="text" name="narahubung_nama" value="{{ old('narahubung_nama', $event->narahubung_nama) }}" required placeholder="Masukkan Nama Narahubung Pertama" class="bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-10 py-[10px] text-sm text-black placeholder:text-gray-100 transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                            </div>
                                @error('narahubung_nama') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                            <p class="text-black">Narahubung Kedua Kepanitiaan Event</p>
                            <p class="text-red-100">*</p>
                        </div>
                        <div class="flex items-center justify-between gap-4 font-normal text-sm">
                            <div class="w-full">
                                <div class="relative w-full">
                                    <svg class="absolute left-4 top-1/2 -translate-y-1/2 z-1 pointer-events-none" width="13" height="13" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M12.2417 13C10.737 13 9.25046 12.672 7.78194 12.016C6.31343 11.36 4.97731 10.4301 3.77361 9.22639C2.56991 8.02269 1.64005 6.68657 0.984028 5.21806C0.328009 3.74954 0 2.26296 0 0.758333C0 0.541667 0.0722222 0.361111 0.216667 0.216667C0.361111 0.0722222 0.541667 0 0.758333 0H3.68333C3.85185 0 4.00232 0.0571759 4.13472 0.171528C4.26713 0.28588 4.34537 0.421296 4.36944 0.577778L4.83889 3.10556C4.86296 3.29815 4.85694 3.46065 4.82083 3.59306C4.78472 3.72546 4.71852 3.83982 4.62222 3.93611L2.87083 5.70556C3.11157 6.15093 3.39745 6.58125 3.72847 6.99653C4.05949 7.41181 4.42361 7.81204 4.82083 8.19722C5.19398 8.57037 5.58519 8.91644 5.99444 9.23542C6.4037 9.5544 6.83704 9.8463 7.29444 10.1111L8.99167 8.41389C9.1 8.30556 9.24144 8.22431 9.41597 8.17014C9.59051 8.11597 9.76204 8.10093 9.93056 8.125L12.4222 8.63056C12.5907 8.6787 12.7292 8.76597 12.8375 8.89236C12.9458 9.01875 13 9.16019 13 9.31667V12.2417C13 12.4583 12.9278 12.6389 12.7833 12.7833C12.6389 12.9278 12.4583 13 12.2417 13ZM2.18472 4.33333L3.37639 3.14167L3.06944 1.44444H1.4625C1.52269 1.93796 1.60694 2.42546 1.71528 2.90694C1.82361 3.38843 1.98009 3.86389 2.18472 4.33333ZM8.64861 10.7972C9.11806 11.0019 9.59653 11.1644 10.084 11.2847C10.5715 11.4051 11.062 11.4833 11.5556 11.5194V9.93056L9.85833 9.5875L8.64861 10.7972Z" fill="#9CA3AF"/>
                                    </svg>
                                    <input type="tel" name="narahubung2_telp" value="{{ old('narahubung2_telp', $event->narahubung2_telp) }}" data-phone required inputmode="numeric" maxlength="13" placeholder="Masukkan Nomor Telp Kedua" class="bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-10 py-[10px] text-sm text-black placeholder:text-gray-100 transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                                </div>
                                <p data-phone-error class="hidden mt-1 text-xs text-red-100"></p>
                                @error('narahubung2_telp') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                            </div>

                            <div class="relative w-full">
                                <svg class="absolute left-4 top-1/2 -translate-y-1/2 z-1 pointer-events-none" width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M0 13.3333V11C0 10.5278 0.121528 10.0938 0.364583 9.69792C0.607639 9.30208 0.930556 9 1.33333 8.79167C2.19444 8.36111 3.06944 8.03819 3.95833 7.82292C4.84722 7.60764 5.75 7.5 6.66667 7.5C7.58333 7.5 8.48611 7.60764 9.375 7.82292C10.2639 8.03819 11.1389 8.36111 12 8.79167C12.4028 9 12.7257 9.30208 12.9688 9.69792C13.2118 10.0938 13.3333 10.5278 13.3333 11V13.3333H0ZM6.66667 6.66667C5.75 6.66667 4.96528 6.34028 4.3125 5.6875C3.65972 5.03472 3.33333 4.25 3.33333 3.33333C3.33333 2.41667 3.65972 1.63194 4.3125 0.979167C4.96528 0.326389 5.75 0 6.66667 0C7.58333 0 8.36806 0.326389 9.02083 0.979167C9.67361 1.63194 10 2.41667 10 3.33333C10 4.25 9.67361 5.03472 9.02083 5.6875C8.36806 6.34028 7.58333 6.66667 6.66667 6.66667ZM1.66667 11.6667H11.6667V11C11.6667 10.8472 11.6285 10.7083 11.5521 10.5833C11.4757 10.4583 11.375 10.3611 11.25 10.2917C10.5 9.91667 9.74306 9.63542 8.97917 9.44792C8.21528 9.26042 7.44444 9.16667 6.66667 9.16667C5.88889 9.16667 5.11806 9.26042 4.35417 9.44792C3.59028 9.63542 2.83333 9.91667 2.08333 10.2917C1.95833 10.3611 1.85764 10.4583 1.78125 10.5833C1.70486 10.7083 1.66667 10.8472 1.66667 11V11.6667ZM6.66667 5C7.125 5 7.51736 4.83681 7.84375 4.51042C8.17014 4.18403 8.33333 3.79167 8.33333 3.33333C8.33333 2.875 8.17014 2.48264 7.84375 2.15625C7.51736 1.82986 7.125 1.66667 6.66667 1.66667C6.20833 1.66667 5.81597 1.82986 5.48958 2.15625C5.16319 2.48264 5 2.875 5 3.33333C5 3.79167 5.16319 4.18403 5.48958 4.51042C5.81597 4.83681 6.20833 5 6.66667 5Z" fill="#9CA3AF"/>
                                </svg>
                                <input type="text" name="narahubung2_nama" value="{{ old('narahubung2_nama', $event->narahubung2_nama) }}" required placeholder="Masukkan Nama Narahubung Kedua" class="bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-10 py-[10px] text-sm text-black placeholder:text-gray-100 transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                            </div>
                                @error('narahubung2_nama') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                            <p class="text-black">Rentang Tanggal</p>
                            <p class="text-red-100">*</p>
                        </div>
                        <x-date-range-calendar label="Rentang Tanggal" :start="old('tanggal_mulai', $event->tanggal_mulai?->format('Y-m-d'))" :end="old('tanggal_selesai', $event->tanggal_selesai?->format('Y-m-d'))" />
                        @error('tanggal_mulai') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                        @error('tanggal_selesai') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-3">
                        <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                            <p class="text-black">Lokasi Kegiatan</p>
                            <p class="text-red-100">*</p>
                        </div>
                        <input type="text" name="lokasi" value="{{ old('lokasi', $event->lokasi) }}" required placeholder="Masukkan lokasi kegiatan anda" class="bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-3 py-[10px] text-sm text-black placeholder:text-gray-100 transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                        @error('lokasi') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div data-poster class="w-[506px]">
                    <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                        <p class="text-black">Tambahkan Poster/Pamflet</p>
                        <p class="text-red-100">*</p>
                    </div>

                    <div class="w-[506px] h-[449px] bg-white rounded-2xl px-4 py-[18px] my-3 shadow-[0_0_8px_rgba(64,103,159,0.75)]">
                        <div class="flex justify-between items-center">
                            <div class="flex gap-2 items-center">
                                <svg width="10" height="10" viewBox="0 0 10 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect width="10" height="10" rx="5" fill="#3D7A52"/>
                                </svg>
                                <p class="text-black font-semibold text-xs">Preview Poster Terunggah</p>
                            </div>
                            <button type="button" data-poster-delete class="text-gray-100 hover:text-red-100 transition">
                                <svg width="12" height="14" viewBox="0 0 12 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M2.25 13.5C1.8375 13.5 1.48438 13.3531 1.19062 13.0594C0.896875 12.7656 0.75 12.4125 0.75 12V2.25H0V0.75H3.75V0H8.25V0.75H12V2.25H11.25V12C11.25 12.4125 11.1031 12.7656 10.8094 13.0594C10.5156 13.3531 10.1625 13.5 9.75 13.5H2.25V13.5M9.75 2.25H2.25V12V12V12H9.75V12V12V2.25V2.25M3.75 10.5H5.25V3.75H3.75V10.5V10.5M6.75 10.5H8.25V3.75H6.75V10.5V10.5M2.25 2.25V2.25V12V12V12V12V12V12V2.25V2.25" fill="currentColor"/>
                                </svg>
                            </button>
                        </div>
                        <div data-poster-drop class="group relative bg-blue-50 my-4 w-full h-[335px] rounded-xl overflow-hidden border-2 border-dashed border-primary-150 transition hover:border-primary-200 hover:bg-primary-50">
                            <div data-poster-empty class="{{ $event->poster ? 'hidden' : '' }} absolute inset-0 flex flex-col justify-center items-center gap-3 text-center px-6">
                                <div class="w-16 h-16 rounded-2xl bg-primary-100 flex justify-center items-center transition group-hover:scale-110">
                                    <svg class="w-8 h-8 text-primary-200" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <rect x="3" y="3" width="18" height="18" rx="3"/>
                                        <circle cx="8.5" cy="8.5" r="1.5"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-sm text-primary-200">Belum ada poster</p>
                                    <p class="text-xs text-gray-100 mt-0.5">Seret gambar ke sini atau klik "Pilih File"</p>
                                </div>
                            </div>

                            <img data-poster-img @if ($event->poster) src="{{ $event->posterUrl() }}" @endif class="{{ $event->poster ? '' : 'hidden' }} relative w-full h-full object-contain bg-white" alt="Preview poster">
                        </div>

                        <div class="flex justify-between items-center">
                            <div class="flex gap-2 items-center">
                                <div class="w-8 h-8 border-2 border-primary-200 rounded-lg flex justify-center items-center">
                                    <svg width="19" height="14" viewBox="0 0 19 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M4.58333 13.3333C3.31944 13.3333 2.23958 12.8958 1.34375 12.0208C0.447917 11.1458 0 10.0764 0 8.8125C0 7.72917 0.326389 6.76389 0.979167 5.91667C1.63194 5.06944 2.48611 4.52778 3.54167 4.29167C3.88889 3.01389 4.58333 1.97917 5.625 1.1875C6.66667 0.395833 7.84722 0 9.16667 0C10.7917 0 12.1701 0.565972 13.3021 1.69792C14.434 2.82986 15 4.20833 15 5.83333V5.83333V5.83333C15.9583 5.94444 16.7535 6.35764 17.3854 7.07292C18.0174 7.78819 18.3333 8.625 18.3333 9.58333C18.3333 10.625 17.9688 11.5104 17.2396 12.2396C16.5104 12.9688 15.625 13.3333 14.5833 13.3333H10C9.54167 13.3333 9.14931 13.1701 8.82292 12.8438C8.49653 12.5174 8.33333 12.125 8.33333 11.6667V7.375L7 8.66667L5.83333 7.5L9.16667 4.16667L12.5 7.5L11.3333 8.66667L10 7.375V11.6667V11.6667V11.6667H14.5833C15.1667 11.6667 15.6597 11.4653 16.0625 11.0625C16.4653 10.6597 16.6667 10.1667 16.6667 9.58333C16.6667 9 16.4653 8.50694 16.0625 8.10417C15.6597 7.70139 15.1667 7.5 14.5833 7.5H13.3333V5.83333C13.3333 4.68056 12.9271 3.69792 12.1146 2.88542C11.3021 2.07292 10.3194 1.66667 9.16667 1.66667C8.01389 1.66667 7.03125 2.07292 6.21875 2.88542C5.40625 3.69792 5 4.68056 5 5.83333H4.58333C3.77778 5.83333 3.09028 6.11806 2.52083 6.6875C1.95139 7.25694 1.66667 7.94444 1.66667 8.75C1.66667 9.55556 1.95139 10.2431 2.52083 10.8125C3.09028 11.3819 3.77778 11.6667 4.58333 11.6667H6.66667V13.3333H4.58333V13.3333M9.16667 7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5V7.5" fill="#40679F"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-bold text-black text-sm">Tarik file baru ke sini</p>
                                    <p class="font-normal text-black text-xs">Format .jpg, .png, .jpeg dengan Rasio 1:1</p>
                                </div>
                            </div>
                            <label class="w-[90px] h-[30px] flex justify-center items-center border-2 border-primary-200 px-4 py-[6px] text-primary-200 font-semibold text-xs rounded-lg cursor-pointer hover:bg-primary-200 hover:text-white">Pilih File
                                <input type="file" name="poster" accept=".jpg,.jpeg,.png" class="hidden" data-poster-input data-label="Poster/pamflet event" @if (! $editing) required @endif>
                            </label>
                        </div>
                    </div>

                    <p data-poster-error class="hidden text-xs text-red-100"></p>
                    @error('poster') <p class="text-xs text-red-100">{{ $message }}</p> @enderror
                    <p class="font-light text-xs text-black mt-1">Unggah poster atau pamflet event untuk memberikan gambaran visual kepada calon peserta atau panitia.</p>
                </div>

            </div>
            
            <div class="mt-3">
                <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                    <p class="text-black">Deskripsi Singkat Kegiatan</p>
                    <p class="text-red-100">*</p>
                </div>
                <input type="text" name="deskripsi_singkat" value="{{ old('deskripsi_singkat', $event->deskripsi_singkat) }}" required data-counter maxlength="100" placeholder="Masukkan deskripsi singkat kegiatan anda" class="bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] w-full px-3 py-[10px] text-sm text-black placeholder:text-gray-100 transition-all duration-100 focus:outline-none focus:border-primary-200 focus:border-2 focus:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                        @error('deskripsi_singkat') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                <p class="font-light text-xs text-black mt-1">Maksimal 100 karakter pada deskripsi singkat</p>
                <p class ="hidden"><span data-count>0</span>/100</p>
                <p data-char-error class="hidden mt-1 text-xs text-red-100"></p>
            </div>

            <div class="mt-3" data-editor>
                <div class="flex items-center gap-0.5 font-semibold text-sm mb-1">
                    <p class="text-black">Deskripsi Lengkap Kegiatan</p>
                    <p class="text-red-100">*</p>
                </div>

                <div class="bg-white rounded-[6px] border border-gray-100 shadow-[0_0_8px_rgba(64,103,159,0.25)] transition-all duration-100 focus-within:border-primary-200 focus-within:shadow-[0_0_8px_rgba(64,103,159,0.5)]">
                    <div class="flex items-center gap-1 px-3 py-2 border-b border-gray-50 text-black">
                        <button type="button" data-cmd="bold" class="w-8 h-8 rounded-md font-bold hover:bg-blue-50">B</button>
                        <button type="button" data-cmd="italic" class="w-8 h-8 rounded-md italic font-serif hover:bg-blue-50">I</button>
                        <button type="button" data-cmd="underline" class="w-8 h-8 rounded-md underline hover:bg-blue-50">U</button>
                        <span class="w-px h-5 bg-gray-50 mx-1"></span>
                        <button type="button" data-cmd="insertUnorderedList" class="w-8 h-8 rounded-md flex justify-center items-center hover:bg-blue-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M9 6h11M9 12h11M9 18h11"/><circle cx="4" cy="6" r="1" fill="currentColor"/><circle cx="4" cy="12" r="1" fill="currentColor"/><circle cx="4" cy="18" r="1" fill="currentColor"/></svg>
                        </button>
                        <button type="button" data-cmd="insertOrderedList" class="w-8 h-8 rounded-md flex justify-center items-center hover:bg-blue-50">
                            <svg width="14" height="15" viewBox="0 0 14 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M0 15V13.875H1.875V13.3125H0.75V12.1875H1.875V11.625H0V10.5H2.25C2.4625 10.5 2.64062 10.5719 2.78437 10.7156C2.92812 10.8594 3 11.0375 3 11.25V12C3 12.2125 2.92812 12.3906 2.78437 12.5344C2.64062 12.6781 2.4625 12.75 2.25 12.75C2.4625 12.75 2.64062 12.8219 2.78437 12.9656C2.92812 13.1094 3 13.2875 3 13.5V14.25C3 14.4625 2.92812 14.6406 2.78437 14.7844C2.64062 14.9281 2.4625 15 2.25 15H0V15M0 9.75V7.6875C0 7.475 0.071875 7.29688 0.215625 7.15312C0.359375 7.00937 0.5375 6.9375 0.75 6.9375H1.875V6.375H0V5.25H2.25C2.4625 5.25 2.64062 5.32187 2.78437 5.46562C2.92812 5.60938 3 5.7875 3 6V7.3125C3 7.525 2.92812 7.70312 2.78437 7.84688C2.64062 7.99063 2.4625 8.0625 2.25 8.0625H1.125V8.625H3V9.75H0V9.75M1.125 4.5V1.125H0V0H2.25V4.5H1.125V4.5M4.5 12.75V11.25H13.5V12.75H4.5V12.75M4.5 8.25V6.75H13.5V8.25H4.5V8.25M4.5 3.75V2.25H13.5V3.75H4.5V3.75" fill="black"/>
                            </svg>
                        </button>
                        <button type="button" data-cmd="formatBlock" data-value="blockquote" class="w-8 h-8 rounded-md font-bold hover:bg-blue-50 flex justify-center items-center">
                            <svg width="13" height="9" viewBox="0 0 13 9" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M1.275 9L3 6V6V6C2.175 6 1.46875 5.70625 0.88125 5.11875C0.29375 4.53125 0 3.825 0 3C0 2.175 0.29375 1.46875 0.88125 0.88125C1.46875 0.29375 2.175 0 3 0C3.825 0 4.53125 0.29375 5.11875 0.88125C5.70625 1.46875 6 2.175 6 3C6 3.2875 5.96562 3.55312 5.89687 3.79688C5.82812 4.04063 5.725 4.275 5.5875 4.5L3 9H1.275V9M8.025 9L9.75 6V6V6C8.925 6 8.21875 5.70625 7.63125 5.11875C7.04375 4.53125 6.75 3.825 6.75 3C6.75 2.175 7.04375 1.46875 7.63125 0.88125C8.21875 0.29375 8.925 0 9.75 0C10.575 0 11.2812 0.29375 11.8687 0.88125C12.4562 1.46875 12.75 2.175 12.75 3C12.75 3.2875 12.7156 3.55312 12.6469 3.79688C12.5781 4.04063 12.475 4.275 12.3375 4.5L9.75 9H8.025V9M3 4.125C3.3125 4.125 3.57812 4.01562 3.79688 3.79688C4.01562 3.57812 4.125 3.3125 4.125 3C4.125 2.6875 4.01562 2.42188 3.79688 2.20312C3.57812 1.98438 3.3125 1.875 3 1.875C2.6875 1.875 2.42188 1.98438 2.20312 2.20312C1.98438 2.42188 1.875 2.6875 1.875 3C1.875 3.3125 1.98438 3.57812 2.20312 3.79688C2.42188 4.01562 2.6875 4.125 3 4.125V4.125M9.75 4.125C10.0625 4.125 10.3281 4.01562 10.5469 3.79688C10.7656 3.57812 10.875 3.3125 10.875 3C10.875 2.6875 10.7656 2.42188 10.5469 2.20312C10.3281 1.98438 10.0625 1.875 9.75 1.875C9.4375 1.875 9.17188 1.98438 8.95312 2.20312C8.73438 2.42188 8.625 2.6875 8.625 3C8.625 3.3125 8.73438 3.57812 8.95312 3.79688C9.17188 4.01562 9.4375 4.125 9.75 4.125V4.125M9.75 3V3V3V3V3V3V3V3V3V3M3 3V3V3V3V3V3V3V3V3V3" fill="black"/>
                            </svg>
                        </button>
                        <span class="w-px h-5 bg-gray-50 mx-1"></span>
                        <button type="button" data-cmd="createLink" class="w-8 h-8 rounded-md flex justify-center items-center hover:bg-blue-50">
                            <svg width="15" height="8" viewBox="0 0 15 8" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M6.75 7.5H3.75C2.7125 7.5 1.82812 7.13437 1.09687 6.40312C0.365625 5.67188 0 4.7875 0 3.75C0 2.7125 0.365625 1.82812 1.09687 1.09687C1.82812 0.365625 2.7125 0 3.75 0H6.75V1.5H3.75C3.125 1.5 2.59375 1.71875 2.15625 2.15625C1.71875 2.59375 1.5 3.125 1.5 3.75C1.5 4.375 1.71875 4.90625 2.15625 5.34375C2.59375 5.78125 3.125 6 3.75 6H6.75V7.5V7.5M4.5 4.5V3H10.5V4.5H4.5V4.5M8.25 7.5V6H11.25C11.875 6 12.4062 5.78125 12.8438 5.34375C13.2812 4.90625 13.5 4.375 13.5 3.75C13.5 3.125 13.2812 2.59375 12.8438 2.15625C12.4062 1.71875 11.875 1.5 11.25 1.5H8.25V0H11.25C12.2875 0 13.1719 0.365625 13.9031 1.09687C14.6344 1.82812 15 2.7125 15 3.75C15 4.7875 14.6344 5.67188 13.9031 6.40312C13.1719 7.13437 12.2875 7.5 11.25 7.5H8.25V7.5" fill="black"/>
                            </svg>
                        </button>
                        <button type="button" data-cmd="code" class="w-8 h-8 rounded-md flex justify-center items-center hover:bg-blue-50">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8 6-6 6 6 6M16 6l6 6-6 6"/></svg>
                        </button>
                    </div>

                    <div data-editor-content contenteditable="true" data-placeholder="Tulis deskripsi lengkap kegiatan..."
                        class="min-h-40 px-4 py-3 text-sm text-black leading-relaxed focus:outline-none
                        [&_p]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5
                        [&_blockquote]:border-l-4 [&_blockquote]:border-primary-150 [&_blockquote]:pl-3 [&_blockquote]:text-gray-100
                        [&_a]:text-primary-200 [&_a]:underline [&_code]:bg-gray-50 [&_code]:px-1 [&_code]:rounded
                        empty:before:content-[attr(data-placeholder)] empty:before:text-gray-100">{!! clean(old('deskripsi', $event->deskripsi)) !!}</div>
                </div>

                <input type="hidden" name="deskripsi" value="{{ old('deskripsi', $event->deskripsi) }}" data-editor-input>
                <p data-editor-error class="hidden mt-1 text-xs text-red-100"></p>
                @error('deskripsi') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
            </div>
        </div>

            {{-- ================= Modul Langkah 2 (muncul sesuai Peran) ================= --}}
        {{-- Placeholder selama Langkah 1 belum lengkap (AND: Penyelenggara + Peran) --}}
        <div data-step2-empty data-domino class="mt-8 rounded-[20px] border-2 border-dashed border-primary-150 bg-primary-50 px-6 py-8 text-center">
            <p class="font-semibold text-primary-200">Modul Pendaftaran belum ditampilkan</p>
            <p class="mt-1 text-sm text-black">Pilih <b>Penyelenggara Kegiatan</b> dan <b>Peran yang Dibutuhkan</b> pada Langkah 1 terlebih dahulu.</p>
        </div>

        <div data-step2 class="hidden">
        <div class="mt-8 bg-primary-50 rounded-[20px] shadow-[0_0_15px_rgba(64,103,159,0.50)] w-full py-5 px-6">
            <div class="flex gap-3 items-center">
                <div class="w-9 h-9 bg-primary-100 rounded-xl flex justify-center items-center text-white">
                    <x-icon.oprec />
                </div>
                <div>
                    <h1 class="font-bold text-xl text-black" data-peran-text data-panitia="Open Recruitment Panitia" data-peserta="Pendaftaran Peserta">Open Recruitment Panitia</h1>
                    <p class="text-black text-sm font-normal" data-peran-text data-panitia="Atur jadwal tahapan seleksi, kualifikasi pendaftar, dan alokasi divisi kerja" data-peserta="Atur jadwal tahapan pendaftaran dan syarat yang harus dipenuhi peserta">Atur jadwal tahapan seleksi, kualifikasi pendaftar, dan alokasi divisi kerja</p>
                </div>
            </div>

            {{-- Timeline --}}
            <div class="flex justify-between items-center mt-6">
                <div class ="flex gap-3 items-center text-primary-200">
                    <x-icon.timeline />
                    <h1 class="font-bold text-xl text-primary-200" data-peran-text data-panitia="Timeline & Tahapan Open Recruitment" data-peserta="Timeline Pendaftaran">Timeline & Tahapan Open Recruitment</h1>
                </div>
                <button type="button" data-repeater-add="timeline" class="group flex justify-center items-center bg-white min-w-[142px] h-[30px] px-3 py-2 gap-1 rounded-lg shadow-[0_0_8px_rgba(64,103,159,0.50)] hover:bg-primary-200 transition duration-300">
                    <x-icon.plus class="text-primary-200 group-hover:text-white transition duration-300" />
                    <h1 class="font-semibold text-sm text-primary-200 group-hover:text-white transition duration-300">Tambah Tahap</h1>
                </button>
            </div>
            <div data-repeater-list="timeline" class="mt-3 flex flex-col gap-3"></div>
            @error('timelines') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
            @foreach ($errors->get('timelines.*') as $pesan) <p class="mt-1 text-xs text-red-100">{{ $pesan[0] }}</p> @endforeach

            {{-- Syarat --}}
            <div class="flex justify-between items-center mt-6">
                <div class ="flex gap-3 items-center text-primary-200">
                    <x-ui-icon name="list" class="h-5 w-5" />
                    <h1 class="font-bold text-xl text-primary-200" data-peran-text data-panitia="Syarat Pendaftaran Calon Panitia" data-peserta="Syarat Pendaftaran Peserta">Syarat Pendaftaran Calon Panitia</h1>
                </div>
                <button type="button" data-repeater-add="syarat" class="group flex justify-center items-center bg-white min-w-[142px] h-[30px] px-3 py-2 gap-1 rounded-lg shadow-[0_0_8px_rgba(64,103,159,0.50)] hover:bg-primary-200 transition duration-300">
                    <x-icon.plus class="text-primary-200 group-hover:text-white transition duration-300" />
                    <h1 class="font-semibold text-sm text-primary-200 group-hover:text-white transition duration-300">Tambah Syarat</h1>
                </button>
            </div>
            <div data-repeater-list="syarat" class="mt-3 flex flex-col gap-3"></div>
            @error('syarat') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
            @foreach ($errors->get('syarat.*') as $pesan) <p class="mt-1 text-xs text-red-100">{{ $pesan[0] }}</p> @endforeach

            {{-- Kebutuhan Sie (khusus Panitia) --}}
            <div data-show-for="panitia">
                <div class="flex justify-between items-center mt-6">
                    <div class ="flex gap-3 items-center text-primary-200">
                        <x-ui-icon name="users" class="h-5 w-5" />
                        <h1 class="font-bold text-xl text-primary-200">Kebutuhan Sie & Rincian Tugas</h1>
                    </div>
                    <button type="button" data-repeater-add="divisi" class="group flex justify-center items-center bg-white min-w-[142px] h-[30px] px-3 py-2 gap-1 rounded-lg shadow-[0_0_8px_rgba(64,103,159,0.50)] hover:bg-primary-200 transition duration-300">
                        <x-icon.plus class="text-primary-200 group-hover:text-white transition duration-300" />
                        <h1 class="font-semibold text-sm text-primary-200 group-hover:text-white transition duration-300">Tambah Sie</h1>
                    </button>
                </div>
                <div data-repeater-list="divisi" class="mt-3 grid grid-cols-1 gap-4 lg:grid-cols-2"></div>
                @error('divisi') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                @foreach ($errors->get('divisi.*') as $pesan) <p class="mt-1 text-xs text-red-100">{{ $pesan[0] }}</p> @endforeach
            </div>
        </div>

        {{-- Berkas Perizinan & Kebutuhan Pendaftar --}}
        <div class="mt-8 bg-primary-50 rounded-[20px] shadow-[0_0_15px_rgba(64,103,159,0.50)] w-full py-5 px-6">
            <div class="flex gap-3 items-center">
                <div class="w-9 h-9 bg-primary-100 rounded-xl flex justify-center items-center text-white">
                    <x-ui-icon name="file" class="h-5 w-5" />
                </div>
                <div>
                    <h1 class="font-bold text-xl text-black">Berkas Perizinan & Kebutuhan Pendaftar</h1>
                    <p class="text-black text-sm font-normal">Dokumen legalitas kegiatan untuk validasi Surat Keputusan Dekanat</p>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-2">
                {{-- Upload SIK (drag & drop) --}}
                <div class="rounded-2xl bg-white shadow-[0_0_8px_rgba(64,103,159,0.35)]" data-file-drop>
                    <div class="flex items-center justify-between border-b border-gray-50 px-5 py-4">
                        <p class="font-semibold text-black">Masukan File Surat Izin Kegiatan</p>
                        @if (! $isFmipa)<span class="text-xs text-red-100">* wajib</span>@endif
                    </div>
                    <div class="px-5 py-4">
                        <p class="text-sm text-black">Tambahkan file Surat Izin Kegiatan yang telah di tanda tangani</p>
                        <label data-file-zone class="mt-3 flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-gray-100 px-4 py-6 text-center transition hover:border-primary-200 hover:bg-blue-50">
                            <x-ui-icon name="image" class="h-10 w-10 text-gray-100" />
                            <span class="text-sm text-gray-100">Drag & Drop file anda disini<br>atau</span>
                            <span class="rounded-md border border-gray-100 bg-white px-5 py-1.5 text-sm font-semibold text-black shadow-[0_0_8px_rgba(64,103,159,0.25)] transition hover:bg-primary-200 hover:text-white">Browse File</span>
                            <input type="file" name="sik" accept=".pdf,application/pdf" class="hidden" data-file-input data-label="Surat Izin Kegiatan (SIK)" @if (! $isFmipa && ! $editing) required @endif>
                        </label>
                        <div class="mt-2 flex justify-between text-xs">
                            <span class="text-gray-100">Support File: .pdf (maks. 5 MB)</span>
                            <span class="font-semibold text-black">Maksimal upload 1 file</span>
                        </div>
                        <div data-file-preview class="mt-3 hidden w-full items-center flex gap-3 rounded-[10px] border border-gray-100 bg-white p-3 shadow-[0_0_8px_rgba(64,103,159,0.25)]">
                            <img src="{{ asset('mivent_assets/icons/pdf-file.svg') }}" alt="" class="h-16 w-[50px] shrink-0">
                            <div class="min-w-0 flex-1">
                                <p data-file-name class="truncate text-sm font-medium text-black"></p>
                                <p class="text-xs text-gray-100">PDF siap diunggah</p>
                            </div>
                            <a data-file-open href="#" target="_blank" rel="noopener" class="shrink-0 text-xs font-semibold text-primary-200 underline">Lihat</a>
                        </div>
                        @if ($editing && $event->surat_izin_kegiatan)
                            <a href="{{ $event->sikUrl() }}" data-view-file data-view-name="Surat Izin Kegiatan" data-view-filename="{{ \App\Support\Files::displayName($event->surat_izin_kegiatan, 'Surat Izin Kegiatan') }}" class="mt-2 inline-flex w-full items-center gap-1 text-xs font-medium text-primary-200 underline transition hover:text-primary-150">
                                <x-ui-icon name="eye" class="h-4 w-4" /> Lihat SIK saat ini (unggah baru untuk mengganti)
                            </a>
                        @endif
                        @error('sik') <p class="mt-1 text-xs text-red-100">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Dokumen wajib (khusus Panitia) --}}
                <div data-show-for="panitia" class="h-fit rounded-2xl bg-white px-5 py-4 shadow-[0_0_8px_rgba(64,103,159,0.35)]">
                    <p class="font-semibold text-black">Dokumen Wajib Diunggah Pendaftar</p>
                    <div class="mt-3 flex flex-col gap-1">
                        @foreach (['req_lkmm' => 'Sertifikat LKMM-TD FMIPA', 'req_pkkmb_fakultas' => 'Sertifikat PKKMB FMIPA', 'req_pkkmb_jurusan' => 'Sertifikat Kaderisasi di Tingkat Program Studi', 'req_pengalaman' => 'Sertifikat Pengalaman Kepanitiaan atau Organisasi', 'req_instagram' => 'Bukti Follow Instagram'] as $val => $nama)
                            <label class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-1.5 text-sm transition hover:bg-blue-50 has-[:checked]:bg-primary-50">
                                <input type="checkbox" name="dokumen[]" value="{{ $val }}" @checked(in_array($val, $dokumen)) class="h-4 w-4 shrink-0 rounded accent-primary-200">
                                <span>{{ $nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div data-show-for="peserta" class="h-fit rounded-2xl bg-white px-5 py-4 text-sm shadow-[0_0_8px_rgba(64,103,159,0.35)]">
                    <p class="font-semibold text-black">Berkas Pendaftar Peserta</p>
                    <p class="mt-2 text-black">Peserta hanya mengunggah berkas untuk syarat yang ditandai <b>"Wajib unggah berkas"</b> pada daftar Syarat Pendaftaran.</p>
                </div>
            </div>
        </div>
        </div>

        {{-- Bar kirim --}}
        <div data-domino class="mt-8 flex flex-wrap items-center justify-between gap-4 rounded-[20px] bg-white px-6 py-4 shadow-[0_0_15px_rgba(64,103,159,0.50)]">
            <p class="max-w-md text-sm text-black">
                @if ($isFmipa)
                    Event Admin FMIPA langsung dipublikasikan dan dapat dilihat serta didaftar oleh mahasiswa.
                @else
                    Semua data terenkripsi dan diteruskan langsung ke sistem verifikasi Dekanat FMIPA
                @endif
            </p>
            <div class="flex items-center gap-4">
                <span class="hidden h-10 w-px bg-primary-200 sm:block"></span>
                <a href="{{ $editing ? route('manage.index') : route('dashboard') }}" class="rounded-lg border-2 border-primary-200 px-8 py-2 text-sm font-semibold text-primary-200 transition-all duration-300 hover:bg-primary-200 hover:text-white">Batal</a>
                <button type="submit" data-submit class="inline-flex items-center gap-3 rounded-lg bg-primary-150 px-6 py-2.5 text-sm font-semibold text-white shadow-[0_0_8px_rgba(64,103,159,0.5)] transition-all duration-300 hover:bg-primary-200 disabled:opacity-60">
                    {{ $editing ? ($isFmipa ? 'Simpan Perubahan' : 'Kirim Ulang Perbaikan') : ($isFmipa ? 'Publikasikan Event' : 'Ajukan Event Sekarang') }}
                    <x-ui-icon name="arrow-right" class="h-5 w-5" />
                </button>
            </div>
        </div>

        {{-- Data awal modul untuk JS (old input / data edit) --}}
        <script type="application/json" data-repeater-init>@json(['timeline' => array_values($initTimelines), 'syarat' => array_values($initSyarat), 'divisi' => array_values($initDivisi)])</script>
    </form>

    {{-- ===== Modal Tambah / Edit (Timeline, Syarat, Sie) ===== --}}
    <x-modal id="repeater" title="Timeline & Tahapan Open Recruitment" subtitle="Lengkapi informasi berikut untuk menambahkan data ke form event" icon="calendar" width="max-w-xl">
        {{-- Tab jenis data --}}
        <div class="mb-5 grid grid-cols-3 gap-1 rounded-lg bg-blue-50 p-1 text-sm">
            <button type="button" data-repeater-tab="timeline" class="rounded-md px-3 py-1.5 font-medium text-gray-100 transition hover:text-primary-200 data-[active=true]:bg-white data-[active=true]:text-primary-200 data-[active=true]:shadow-[0_0_8px_rgba(64,103,159,0.25)]">Timeline</button>
            <button type="button" data-repeater-tab="syarat" class="rounded-md px-3 py-1.5 font-medium text-gray-100 transition hover:text-primary-200 data-[active=true]:bg-white data-[active=true]:text-primary-200 data-[active=true]:shadow-[0_0_8px_rgba(64,103,159,0.25)]">Syarat</button>
            <button type="button" data-repeater-tab="divisi" data-show-for="panitia" class="rounded-md px-3 py-1.5 font-medium text-gray-100 transition hover:text-primary-200 data-[active=true]:bg-white data-[active=true]:text-primary-200 data-[active=true]:shadow-[0_0_8px_rgba(64,103,159,0.25)]">Kebutuhan Sie</button>
        </div>

        <div data-repeater-pane="timeline" class="flex flex-col gap-4">
            <div>
                <label class="mb-1 flex gap-0.5 text-sm font-semibold">Judul/Nama Timeline <span class="text-red-100">*</span></label>
                <input type="text" data-field="nama" maxlength="100" placeholder="Contoh: Pendaftaran Panitia" class="input">
            </div>
            <div>
                <label class="mb-1 flex gap-0.5 text-sm font-semibold">Rentang Tanggal <span class="text-red-100">*</span></label>
                <div data-drc-slot></div>
                <template data-drc-template><x-date-range-calendar nameStart="" nameEnd="" /></template>
            </div>
        </div>

        <div data-repeater-pane="syarat" class="flex flex-col gap-4">
            <div>
                <label class="mb-1 flex gap-0.5 text-sm font-semibold">Syarat Pendaftaran <span class="text-red-100">*</span></label>
                <input type="text" data-field="deskripsi" maxlength="255" placeholder="Contoh: Mahasiswa/i aktif FMIPA Universitas Udayana" class="input">
            </div>
            <label data-show-for="peserta" class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-1.5 text-sm transition hover:bg-blue-50 has-[:checked]:bg-primary-50">
                <input type="checkbox" data-field="butuh_berkas" class="h-4 w-4 accent-primary-200">
                <span>Wajib unggah berkas (peserta mengunggah bukti untuk syarat ini)</span>
            </label>
        </div>

        <div data-repeater-pane="divisi" class="flex flex-col gap-4">
            <div class="grid grid-cols-3 gap-4">
                <div class="col-span-2">
                    <label class="mb-1 flex gap-0.5 text-sm font-semibold">Nama Sie <span class="text-red-100">*</span></label>
                    <input type="text" data-field="nama" maxlength="100" placeholder="Contoh: Sie Acara" class="input">
                </div>
                <div>
                    <label class="mb-1 flex gap-0.5 text-sm font-semibold">Kuota <span class="text-red-100">*</span></label>
                    <input type="number" data-field="kuota" min="1" max="500" placeholder="Orang" class="input">
                </div>
            </div>
            <div>
                <label class="mb-1 flex gap-0.5 text-sm font-semibold">Deskripsi Peran <span class="text-red-100">*</span></label>
                <textarea data-field="deskripsi" rows="4" maxlength="1000" placeholder="Jelaskan tanggung jawab sie ini" class="input resize-none"></textarea>
            </div>
        </div>

        <p data-repeater-error class="mt-3 hidden text-xs text-red-100"></p>

        <div class="mt-6 flex justify-end gap-3">
            <button type="button" data-modal-close class="rounded-lg border-2 border-primary-200 px-6 py-2 text-sm font-semibold text-primary-200 transition-all duration-300 hover:bg-primary-200 hover:text-white">Batal</button>
            <button type="button" data-repeater-save class="inline-flex items-center gap-2 rounded-lg bg-primary-150 px-5 py-2 text-sm font-semibold text-white transition-all duration-300 hover:bg-primary-200">
                <x-ui-icon name="plus" class="h-4 w-4" /> <span data-repeater-save-label>Tambahkan Tahap</span>
            </button>
        </div>
    </x-modal>
    </section>

</x-admin-layout>