@extends('layouts.app')

@section('title', 'Profil Bisnis')

@section('content')
@php
    $days = [
        'monday' => 'Senin',
        'tuesday' => 'Selasa',
        'wednesday' => 'Rabu',
        'thursday' => 'Kamis',
        'friday' => 'Jumat',
        'saturday' => 'Sabtu',
        'sunday' => 'Minggu',
    ];

    $currentTimezone = old('timezone', $activeBusiness->timezone);

    // Kompatibilitas dengan data zona waktu lama.
    if ($currentTimezone === 'Asia/Pontianak') {
        $currentTimezone = 'Asia/Jakarta';
    }

    if (! in_array($currentTimezone, [
        'Asia/Jakarta',
        'Asia/Makassar',
        'Asia/Jayapura',
    ], true)) {
        $currentTimezone = 'Asia/Jakarta';
    }
@endphp

<div class="mx-auto max-w-5xl space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-slate-900">
            Profil Bisnis
        </h1>
        <p class="mt-1 text-sm text-slate-500">
            Kelola informasi dan identitas bisnis kamu.
        </p>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="mb-2 font-semibold">
                Periksa kembali data berikut:
            </p>
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        action="{{ route('business.profile.update', $activeBusiness->slug) }}"
        method="POST"
        enctype="multipart/form-data"
        class="space-y-6"
    >
        @csrf
        @method('PUT')

        {{-- IDENTITAS BISNIS --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="mb-5 text-lg font-bold text-slate-800">
                Identitas Bisnis
            </h2>

            <div class="mb-6">
                <label class="mb-3 block text-sm font-semibold text-slate-700">
                    Logo Bisnis
                </label>

                <input
                    id="logo-upload"
                    type="file"
                    name="logo"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    class="hidden"
                >

                <label
                    for="logo-upload"
                    id="logo-dropzone"
                    class="group flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center transition hover:border-blue-500 hover:bg-blue-50"
                >
                    <div
                        id="logo-preview-container"
                        class="mb-4 flex h-24 w-24 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-white"
                    >
                        @if ($activeBusiness->logo_path)
                            <img
                                id="logo-preview"
                                src="{{ asset('storage/' . $activeBusiness->logo_path) }}"
                                alt="Logo bisnis"
                                class="h-full w-full object-cover"
                            >
                        @else
                            <svg
                                id="logo-placeholder"
                                xmlns="http://www.w3.org/2000/svg"
                                width="38"
                                height="38"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="text-slate-400"
                            >
                                <rect x="3" y="3" width="18" height="18" rx="3"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <path d="m21 15-5-5L5 21"/>
                            </svg>

                            <img
                                id="logo-preview"
                                alt="Pratinjau logo"
                                class="hidden h-full w-full object-cover"
                            >
                        @endif
                    </div>

                    <span class="text-base font-bold text-slate-800">
                        Klik untuk memilih logo
                    </span>

                    <span class="mt-1 text-sm text-slate-500">
                        atau seret gambar ke area ini
                    </span>

                    <span class="mt-4 inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition group-hover:bg-blue-700">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            width="17"
                            height="17"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="17 8 12 3 7 8"/>
                            <line x1="12" x2="12" y1="3" y2="15"/>
                        </svg>
                        Pilih File
                    </span>

                    <span class="mt-3 text-xs text-slate-400">
                        Format JPG, PNG, atau WEBP · Maksimal 2 MB
                    </span>
                </label>

                <p
                    id="logo-file-name"
                    class="mt-3 text-center text-sm text-slate-500"
                    aria-live="polite"
                >
                    @if ($activeBusiness->logo_path)
                        Logo saat ini digunakan. Pilih file baru jika ingin menggantinya.
                    @else
                        Belum ada logo dipilih.
                    @endif
                </p>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">
                        Nama Bisnis *
                    </label>
                    <input
                        type="text"
                        name="name"
                        required
                        maxlength="255"
                        value="{{ old('name', $activeBusiness->name) }}"
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    >
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">
                        Deskripsi
                    </label>
                    <textarea
                        name="description"
                        rows="4"
                        maxlength="2000"
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    >{{ old('description', $activeBusiness->description) }}</textarea>
                </div>
            </div>
        </section>

        {{-- INFORMASI KONTAK --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="mb-5 text-lg font-bold text-slate-800">
                Informasi Kontak
            </h2>

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([
                    'email' => 'Email Bisnis',
                    'phone' => 'Nomor Telepon',
                    'website' => 'Website',
                ] as $field => $label)
                    <div class="{{ $field === 'website' ? 'sm:col-span-2' : '' }}">
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            {{ $label }}
                        </label>

                        <input
                            type="{{ $field === 'email' ? 'email' : ($field === 'website' ? 'url' : 'text') }}"
                            name="{{ $field }}"
                            value="{{ old($field, $activeBusiness->$field) }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        >
                    </div>
                @endforeach
            </div>
        </section>

        {{-- ALAMAT BISNIS --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="mb-2 text-lg font-bold text-slate-800">
                Alamat Bisnis
            </h2>

            <p class="mb-5 text-sm text-slate-500">
                Masukkan alamat dan lokasi bisnis kamu.
            </p>

            <div class="space-y-4">
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">
                        Alamat Lengkap
                    </label>
                    <input
                        type="text"
                        name="address"
                        value="{{ old('address', $activeBusiness->address) }}"
                        placeholder="Contoh: Jl. Merdeka No. 10"
                        class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    >
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Provinsi
                        </label>
                        <input
                            type="text"
                            id="province-input"
                            name="province"
                            list="province-options"
                            autocomplete="off"
                            value="{{ old('province', $activeBusiness->province) }}"
                            placeholder="Cari atau ketik provinsi..."
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        >
                        <datalist id="province-options"></datalist>
                        <p class="mt-1 text-xs text-slate-400">
                            Pilih dari daftar atau ketik nama provinsi secara manual.
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Kota / Kabupaten
                        </label>
                        <input
                            type="text"
                            id="city-input"
                            name="city"
                            list="city-options"
                            autocomplete="off"
                            value="{{ old('city', $activeBusiness->city) }}"
                            placeholder="Cari atau ketik kota/kabupaten..."
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        >
                        <datalist id="city-options"></datalist>
                        <p
                            id="city-helper"
                            class="mt-1 text-xs text-slate-400"
                        >
                            Pilih provinsi untuk mendapatkan saran kota/kabupaten.
                            Kamu tetap bisa mengetik secara manual.
                        </p>
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Kode Pos
                        </label>
                        <input
                            type="text"
                            name="postal_code"
                            value="{{ old('postal_code', $activeBusiness->postal_code) }}"
                            placeholder="Contoh: 61418"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        >
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-semibold text-slate-700">
                            Negara
                        </label>
                        <input
                            type="text"
                            name="country"
                            required
                            value="{{ old('country', $activeBusiness->country ?: 'Indonesia') }}"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        >
                    </div>
                </div>
            </div>
        </section>

        {{-- JAM OPERASIONAL --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="mb-2 text-lg font-bold text-slate-800">
                Jam Operasional
            </h2>
            <p class="mb-5 text-sm text-slate-500">
                Atur jadwal buka dan tutup bisnis setiap hari.
            </p>

            <div class="space-y-4">
                @foreach ($days as $day => $label)
                    @php
                        $schedule = old(
                            "operating_hours.$day",
                            $activeBusiness->operating_hours[$day] ?? [
                                'is_closed' => '1',
                                'open' => '08:00',
                                'close' => '17:00',
                            ]
                        );
                    @endphp

                    <div class="grid items-center gap-3 border-b border-slate-100 pb-4 sm:grid-cols-4">
                        <strong class="text-sm text-slate-700">
                            {{ $label }}
                        </strong>

                        <select
                            name="operating_hours[{{ $day }}][is_closed]"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            <option
                                value="0"
                                @selected((string) ($schedule['is_closed'] ?? '1') === '0')
                            >
                                Buka
                            </option>
                            <option
                                value="1"
                                @selected((string) ($schedule['is_closed'] ?? '1') === '1')
                            >
                                Tutup
                            </option>
                        </select>

                        <input
                            type="time"
                            name="operating_hours[{{ $day }}][open]"
                            value="{{ $schedule['open'] ?? '08:00' }}"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >

                        <input
                            type="time"
                            name="operating_hours[{{ $day }}][close]"
                            value="{{ $schedule['close'] ?? '17:00' }}"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                    </div>
                @endforeach
            </div>
        </section>

        {{-- PENGATURAN REGIONAL --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="mb-2 text-lg font-bold text-slate-800">
                Pengaturan Regional
            </h2>

            <p class="mb-5 text-sm text-slate-500">
                Atur zona waktu yang digunakan oleh bisnis.
            </p>

            <label class="mb-2 block text-sm font-semibold text-slate-700">
                Zona Waktu
            </label>

            <select
                name="timezone"
                required
                class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
            >
                <option
                    value="Asia/Jakarta"
                    @selected($currentTimezone === 'Asia/Jakarta')
                >
                    WIB — Waktu Indonesia Barat (UTC+7)
                </option>

                <option
                    value="Asia/Makassar"
                    @selected($currentTimezone === 'Asia/Makassar')
                >
                    WITA — Waktu Indonesia Tengah (UTC+8)
                </option>

                <option
                    value="Asia/Jayapura"
                    @selected($currentTimezone === 'Asia/Jayapura')
                >
                    WIT — Waktu Indonesia Timur (UTC+9)
                </option>
            </select>

            <p class="mt-2 text-xs text-slate-400">
                Zona waktu digunakan untuk menyesuaikan waktu transaksi dan aktivitas bisnis.
            </p>
        </section>

        <div class="flex justify-end">
            <button
                type="submit"
                class="rounded-xl bg-blue-600 px-6 py-3 font-semibold text-white transition hover:bg-blue-700"
            >
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // ==========================================
    // 1. LOGO PREVIEW DAN DRAG & DROP
    // ==========================================

    const logoInput = document.getElementById('logo-upload');
    const logoDropzone = document.getElementById('logo-dropzone');
    const logoPreview = document.getElementById('logo-preview');
    const logoPlaceholder = document.getElementById('logo-placeholder');
    const logoFileName = document.getElementById('logo-file-name');

    let previewUrl = null;

    function showLogo(file) {
        if (!file) return;

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp',
        ];

        if (!allowedTypes.includes(file.type)) {
            window.OctagonToast.show(
                'Format logo harus JPG, PNG, atau WEBP.',
                'error'
            );
            logoInput.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            window.OctagonToast.show(
                'Ukuran logo maksimal 2 MB.',
                'error'
            );
            logoInput.value = '';
            return;
        }

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }

        previewUrl = URL.createObjectURL(file);

        logoPreview.src = previewUrl;
        logoPreview.classList.remove('hidden');

        if (logoPlaceholder) {
            logoPlaceholder.classList.add('hidden');
        }

        logoFileName.textContent =
            `${file.name} (${(file.size / 1024).toFixed(0)} KB)`;
    }

    logoInput.addEventListener('change', () => {
        showLogo(logoInput.files[0]);
    });

    ['dragenter', 'dragover'].forEach(eventName => {
        logoDropzone.addEventListener(eventName, event => {
            event.preventDefault();
            logoDropzone.classList.add('border-blue-500', 'bg-blue-50');
        });
    });

    ['dragleave', 'drop'].forEach(eventName => {
        logoDropzone.addEventListener(eventName, event => {
            event.preventDefault();
            logoDropzone.classList.remove('border-blue-500', 'bg-blue-50');
        });
    });

    logoDropzone.addEventListener('drop', event => {
        const file = event.dataTransfer.files[0];

        if (!file) return;

        const transfer = new DataTransfer();
        transfer.items.add(file);
        logoInput.files = transfer.files;

        showLogo(file);
    });


    // ==========================================
    // 2. PENCARIAN PROVINSI DAN KOTA/KABUPATEN
    // ==========================================

    const provinceInput = document.getElementById('province-input');
    const cityInput = document.getElementById('city-input');
    const provinceOptions = document.getElementById('province-options');
    const cityOptions = document.getElementById('city-options');
    const cityHelper = document.getElementById('city-helper');

    const apiBase =
        'https://www.emsifa.com/api-wilayah-indonesia/api';

    let provinces = [];
    let previousProvince = provinceInput.value.trim();
    let loadingCities = false;

    async function loadProvinces() {
        try {
            const response = await fetch(`${apiBase}/provinces.json`);

            if (!response.ok) {
                throw new Error('Gagal mengambil data provinsi.');
            }

            provinces = await response.json();

            provinceOptions.innerHTML = '';

            provinces.forEach(province => {
                const option = document.createElement('option');
                option.value = province.name;
                provinceOptions.appendChild(option);
            });

            if (previousProvince) {
                await loadCities(previousProvince);
            }
        } catch (error) {
            cityHelper.textContent =
                'Saran wilayah tidak tersedia. Kamu tetap bisa mengisi secara manual.';
        }
    }

    async function loadCities(provinceName) {
        const selectedProvince = provinces.find(
            province =>
                province.name.toLowerCase() === provinceName.toLowerCase()
        );

        cityOptions.innerHTML = '';

        if (!selectedProvince) {
            cityHelper.textContent =
                'Provinsi tidak ditemukan dalam daftar. Kota/kabupaten tetap bisa diketik manual.';
            return;
        }

        loadingCities = true;
        cityHelper.textContent = 'Memuat daftar kota/kabupaten...';

        try {
            const response = await fetch(
                `${apiBase}/regencies/${selectedProvince.id}.json`
            );

            if (!response.ok) {
                throw new Error('Gagal mengambil data kota.');
            }

            const cities = await response.json();

            cities.forEach(city => {
                const option = document.createElement('option');
                option.value = city.name;
                cityOptions.appendChild(option);
            });

            cityHelper.textContent =
                'Pilih kota/kabupaten dari saran atau ketik sendiri.';
        } catch (error) {
            cityHelper.textContent =
                'Saran kota/kabupaten tidak tersedia. Kamu tetap bisa mengisi secara manual.';
        } finally {
            loadingCities = false;
        }
    }

    provinceInput.addEventListener('change', async () => {
        const newProvince = provinceInput.value.trim();

        if (newProvince.toLowerCase() === previousProvince.toLowerCase()) {
            return;
        }

        previousProvince = newProvince;

        // Kosongkan kota lama agar tidak tertinggal dari provinsi sebelumnya.
        cityInput.value = '';
        cityOptions.innerHTML = '';

        if (newProvince) {
            await loadCities(newProvince);
        } else {
            cityHelper.textContent =
                'Pilih provinsi untuk mendapatkan saran kota/kabupaten.';
        }
    });

    loadProvinces();
});
</script>
@endsection
