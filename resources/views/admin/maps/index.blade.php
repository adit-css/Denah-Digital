@extends('layouts.app')

@section('title', 'Kelola Denah - Digital School Map')

@section('content')
<div class="admin-maps-page">
    <div class="admin-maps-content">
        <header class="admin-page-heading">
            <div>
                <span class="admin-page-kicker">ADMINISTRASI SEKOLAH</span>
                <h1>Kelola Denah</h1>
                <p>Atur versi denah, status publikasi, dan data geometri sekolah.</p>
            </div>
            <div class="admin-page-heading-mark" aria-hidden="true">⌖</div>
        </header>

    <!-- Pesan sukses -->
        @if (session('success'))
            <div class="mb-6 px-4 py-3 bg-green-100
                        text-green-700 rounded-xl">
                {{ session('success') }}
            </div>
        @endif

        <!-- Pesan error -->
        @if (session('error'))
            <div class="mb-6 px-4 py-3 bg-red-100
                        text-red-700 rounded-xl">
                {{ session('error') }}
            </div>
        @endif


        <!-- Form Upload: folded by default to keep the map list as the primary focus. -->
        <details id="map-create-details" class="map-create-details mb-6" @if($errors->any()) open @endif>
            <summary>
                <span class="map-create-summary-icon" aria-hidden="true">＋</span>
                <span class="map-create-summary-copy"><strong>Tambah Denah Baru</strong><small>Unggah versi denah sekolah yang baru.</small></span>
                <span class="map-create-summary-action">Buka formulir <span aria-hidden="true">⌄</span></span>
            </summary>
            <div class="map-create-details-body">
            <form
                action="{{ route('admin.maps.store') }}"
                method="POST"
                enctype="multipart/form-data"
                class="space-y-5"
            >

                @csrf

                <!-- Nama -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Nama Denah
                    </label>

                    <input
                        type="text"
                        name="name"
                        placeholder="Contoh: Denah SMP Negeri 2 Denpasar"
                        value="{{ old('name') }}"
                        class="w-full px-4 py-3 border rounded-xl
                               focus:outline-none focus:ring-2
                               focus:ring-blue-500"
                        required
                    >
                </div>


                <!-- Tahun -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Tahun
                    </label>

                    <input
                        type="text"
                        name="year"
                        placeholder="2026"
                        value="{{ old('year') }}"
                        class="w-full px-4 py-3 border rounded-xl
                               focus:outline-none focus:ring-2
                               focus:ring-blue-500"
                        required
                    >
                </div>


                <!-- File -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        File Denah
                    </label>

                    <input
                        type="file"
                        name="image"
                        accept="image/png,image/jpeg,image/webp"
                        class="w-full px-4 py-3 border rounded-xl
                               bg-gray-50"
                        required
                    >

                    <p class="text-xs text-gray-400 mt-2">
                        Format: JPG, PNG, WEBP. Maksimal 10 MB.
                    </p>
                </div>


                <!-- Deskripsi -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        Deskripsi
                    </label>

                    <textarea
                        name="description"
                        rows="3"
                        placeholder="Keterangan mengenai denah..."
                        class="w-full px-4 py-3 border rounded-xl
                               focus:outline-none focus:ring-2
                               focus:ring-blue-500"
                    >{{ old('description') }}</textarea>
                </div>


                <!-- Button -->
                <button
                    type="submit"
                    class="px-5 py-3 bg-blue-700 text-white
                           rounded-xl font-semibold
                           hover:bg-blue-800"
                >
                    + Tambah Denah
                </button>

            </form>
            </div>
        </details>


        <!-- Daftar Denah -->
        <div class="bg-white rounded-2xl shadow-sm border overflow-hidden">

            <div class="px-6 py-4 border-b">
                <h3 class="text-lg font-bold text-gray-800">
                    Daftar Denah
                </h3>
            </div>


            <div class="divide-y">

                @forelse ($maps as $map)

                    <div id="map-{{ $map->id }}" class="p-6 flex items-start gap-5 flex-wrap">

                        <!-- Preview -->
                        <img
                            src="{{ asset($map->image) }}"
                            alt="{{ $map->name }}"
                            class="w-40 h-24 object-cover rounded-xl
                                   border"
                        >


                        <!-- Info -->
                        <div class="flex-1">

                            <!-- Nama + Status -->
                            <div class="flex items-center gap-2 flex-wrap">

                                <h4 class="font-bold text-gray-800">
                                    {{ $map->name }}
                                </h4>

                                @if ($map->is_active)

                                    <span
                                        class="px-2 py-1 text-xs
                                               bg-green-100 text-green-700
                                               rounded-full"
                                    >
                                        Aktif
                                    </span>

                                @endif

                            </div>


                            <!-- Tahun -->
                            <p class="text-sm text-gray-500 mt-1">
                                Tahun {{ $map->year }}
                            </p>

                            <!-- Jumlah Ruangan -->
                            <p class="text-sm text-blue-600 font-semibold mt-1">
                                🏫 {{ $map->rooms_count }} Ruangan
                            </p>

                            <!-- Deskripsi -->
                            @if ($map->description)

                                <p class="text-sm text-gray-400 mt-1">
                                    {{ $map->description }}
                                </p>

                            @endif


                            <!-- Tombol -->
                            <div class="flex items-center gap-3 mt-4">

                                <!-- Edit Denah -->
                                <button
                                    type="button"
                                    onclick="toggleEditMap({{ $map->id }})"
                                    class="px-4 py-2 bg-yellow-500
                                        text-white rounded-lg
                                        text-sm font-semibold
                                        hover:bg-yellow-600"
                                >
                                    ✏️ Edit Informasi
                                </button>

                                <!-- Hapus Denah -->
                            @if (!$map->is_active)

                                <form
                                    action="{{ route('admin.maps.destroy', $map) }}"
                                    method="POST"
                                    onsubmit="return confirm(
                                        'Yakin ingin menghapus denah {{ addslashes($map->name) }}? Semua data ruangan pada denah ini juga akan dihapus.'
                                    )"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="px-4 py-2 bg-red-600
                                            text-white rounded-lg
                                            text-sm font-semibold
                                            hover:bg-red-700"
                                    >
                                        🗑️ Hapus
                                    </button>
                                </form>

                            @endif

                                <!-- Kelola Ruangan -->
                                <a
                                    href="{{ route('admin.maps.rooms.index', $map) }}"
                                    class="px-4 py-2 bg-blue-600
                                        text-white rounded-lg
                                        text-sm font-semibold
                                        hover:bg-blue-700"
                                >
                                    ⚙ Kelola Ruangan
                                </a>

                                <a
                                    href="{{ route('admin.maps.digital.index', $map) }}"
                                    class="px-4 py-2 bg-indigo-600
                                        text-white rounded-lg
                                        text-sm font-semibold
                                        hover:bg-indigo-700"
                                >
                                    ✏️ Edit Denah Digital
                                </a>

                                @if ($map->is_active)
                                    <button
                                        type="button"
                                        data-open-public-qr
                                        data-map-name="{{ $map->name }}"
                                        class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-100"
                                    >
                                        ▦ QR Pengunjung
                                    </button>
                                @endif

                                <!-- Jadikan Aktif -->
                                @if (!$map->is_active)

                                    <form
                                        action="{{ route(
                                            'admin.maps.activate',
                                            $map
                                        ) }}"
                                        method="POST"
                                    >

                                        @csrf

                                        <button
                                            type="submit"
                                            class="px-4 py-2
                                                   bg-gray-200
                                                   text-gray-700
                                                   rounded-lg
                                                   text-sm
                                                   font-semibold
                                                   hover:bg-gray-300"
                                        >
                                            ✓ Jadikan Aktif
                                        </button>

                                    </form>

                                @endif

                            </div>

                            <!-- Pemeriksaan Geometri dipusatkan di halaman Kelola Denah. -->
                            <section class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <h5 class="text-sm font-bold text-slate-800">Pemeriksaan Geometri</h5>
                                        <p class="mt-1 text-xs text-slate-500">Periksa Room bertumpuk, ukuran, Wall, Door, dan Opening sebelum denah dipublikasikan.</p>
                                    </div>
                                    <button
                                        type="button"
                                        data-geometry-toggle="{{ $map->id }}"
                                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                                    >
                                        Buka Pemeriksaan
                                    </button>
                                </div>
                                <div id="geometry-check-panel-{{ $map->id }}" class="hidden mt-3 border-t border-slate-200 pt-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button
                                            type="button"
                                            data-geometry-run
                                            data-url="{{ route('admin.maps.digital.validate', $map) }}"
                                            class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-bold text-white hover:bg-blue-700"
                                        >
                                            Periksa Denah Ini
                                        </button>
                                        <a href="{{ route('admin.maps.digital.index', $map) }}" class="text-xs font-semibold text-blue-700 underline">Buka editor untuk memperbaiki</a>
                                    </div>
                                    <div data-geometry-result class="mt-3 hidden space-y-2" aria-live="polite"></div>
                                </div>
                            </section>

                            <!-- Form Edit Denah -->
                            <div
                                id="edit-map-{{ $map->id }}"
                                class="hidden mt-5 p-5 bg-gray-50
                                    border border-gray-200 rounded-xl"
                            >

                                <form
                                    action="{{ route('admin.maps.update', $map) }}"
                                    method="POST"
                                    enctype="multipart/form-data"
                                    class="space-y-4"
                                >

                                    @csrf
                                    @method('PUT')

                                    <!-- Nama -->
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                                            Nama Denah
                                        </label>

                                        <input
                                            type="text"
                                            name="name"
                                            value="{{ $map->name }}"
                                            class="w-full px-4 py-3 border rounded-xl
                                                focus:outline-none focus:ring-2
                                                focus:ring-blue-500"
                                            required
                                        >
                                    </div>

                                    <!-- Tahun -->
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                                            Tahun
                                        </label>

                                        <input
                                            type="text"
                                            name="year"
                                            value="{{ $map->year }}"
                                            class="w-full px-4 py-3 border rounded-xl
                                                focus:outline-none focus:ring-2
                                                focus:ring-blue-500"
                                            required
                                        >
                                    </div>

                                    <!-- Gambar -->
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                                            Ganti File Denah
                                        </label>

                                        <input
                                            type="file"
                                            name="image"
                                            accept="image/png,image/jpeg,image/webp"
                                            class="w-full px-4 py-3 border rounded-xl bg-white"
                                        >

                                        <p class="text-xs text-gray-400 mt-2">
                                            Kosongkan jika tidak ingin mengganti gambar.
                                        </p>
                                    </div>

                                    <!-- Deskripsi -->
                                    <div>
                                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                                            Deskripsi
                                        </label>

                                        <textarea
                                            name="description"
                                            rows="3"
                                            class="w-full px-4 py-3 border rounded-xl
                                                focus:outline-none focus:ring-2
                                                focus:ring-blue-500"
                                        >{{ $map->description }}</textarea>
                                    </div>

                                    <!-- Button -->
                                    <div class="flex items-center gap-3">

                                        <button
                                            type="submit"
                                            class="px-5 py-2.5 bg-blue-600
                                                text-white rounded-lg
                                                text-sm font-semibold
                                                hover:bg-blue-700"
                                        >
                                            💾 Simpan Perubahan
                                        </button>

                                        <button
                                            type="button"
                                            onclick="toggleEditMap({{ $map->id }})"
                                            class="px-5 py-2.5 bg-gray-200
                                                text-gray-700 rounded-lg
                                                text-sm font-semibold
                                                hover:bg-gray-300"
                                        >
                                            Batal
                                        </button>

                                    </div>

                                </form>

                            </div>

                        </div>

                    </div>

                @empty

                    <div class="p-8 text-center text-gray-400">
                        Belum ada denah.
                    </div>

                @endforelse

            </div>

        </div>

    </div>


    <div id="public-qr-modal" class="fixed inset-0 z-[3000] hidden items-center justify-center bg-slate-950/55 p-4" role="dialog" aria-modal="true" aria-labelledby="public-qr-title">
        <section class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl">
            <header class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-[.16em] text-emerald-700">Akses pengunjung</p>
                    <h2 id="public-qr-title" class="mt-1 text-xl font-extrabold text-slate-900">QR Code Denah Sekolah</h2>
                    <p id="public-qr-map-name" class="mt-1 text-xs text-slate-500">Pindai untuk membuka denah aktif.</p>
                </div>
                <button type="button" id="public-qr-close" class="grid h-9 w-9 place-items-center rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200" aria-label="Tutup QR">×</button>
            </header>
            <label class="mt-4 block text-xs font-bold text-slate-600" for="public-qr-url">Alamat halaman pengunjung</label>
            <input id="public-qr-url" type="url" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100" spellcheck="false" inputmode="url">
            <p id="public-qr-local-warning" class="mt-2 hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] leading-relaxed text-amber-800">
                Alamat localhost, domain .test, atau Quick Tunnel hanya cocok untuk pengujian. QR untuk pengunjung sebaiknya dibuat setelah website memakai domain hosting permanen yang dapat dibuka dari HP tanpa verifikasi khusus.
            </p>
            <div class="mt-4 flex min-h-[290px] items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div id="public-qr-output" class="grid min-h-[260px] min-w-[260px] place-items-center rounded-xl bg-white p-3" aria-live="polite">
                    <p class="max-w-[220px] text-center text-xs text-slate-400">QR akan dibuat ketika panel dibuka.</p>
                </div>
            </div>
            <p id="public-qr-status" class="mt-2 min-h-4 text-center text-[11px] text-slate-500" aria-live="polite"></p>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <button type="button" id="public-qr-copy" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">Salin tautan</button>
                <button type="button" id="public-qr-download" class="rounded-xl bg-emerald-700 px-3 py-2.5 text-xs font-bold text-white hover:bg-emerald-800">Unduh QR PNG</button>
            </div>
            <p class="mt-3 text-[10px] leading-relaxed text-slate-400">QR membuka halaman utama Digital School Map. Denah yang berstatus Aktif akan ditampilkan otomatis.</p>
        </section>
    </div>

    <script>
        function toggleEditMap(mapId) {
            const form = document.getElementById('edit-map-' + mapId);
            if (!form) return;
            form.classList.toggle('hidden');
        }


        (() => {
            const modal = document.getElementById('public-qr-modal');
            const output = document.getElementById('public-qr-output');
            const urlInput = document.getElementById('public-qr-url');
            const status = document.getElementById('public-qr-status');
            const localWarning = document.getElementById('public-qr-local-warning');
            const mapName = document.getElementById('public-qr-map-name');
            const closeButton = document.getElementById('public-qr-close');
            const copyButton = document.getElementById('public-qr-copy');
            const downloadButton = document.getElementById('public-qr-download');
            if (!modal || !output || !urlInput) return;

            let qrLibraryPromise = null;
            let qrCodeInstance = null;

            function needsPublicDomainWarning(value) {
                try {
                    const host = new URL(value).hostname.toLowerCase();
                    return host === 'localhost'
                        || host === '127.0.0.1'
                        || host === '::1'
                        || host.endsWith('.test')
                        || host.endsWith('.trycloudflare.com');
                } catch (_) { return true; }
            }

            function loadQrLibrary() {
                if (window.QRCode) return Promise.resolve();
                if (qrLibraryPromise) return qrLibraryPromise;
                qrLibraryPromise = new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js';
                    script.async = true;
                    script.onload = () => window.QRCode ? resolve() : reject(new Error('Library QR tidak tersedia.'));
                    script.onerror = () => reject(new Error('Library QR gagal dimuat. Periksa koneksi internet browser.'));
                    document.head.appendChild(script);
                });
                return qrLibraryPromise;
            }

            async function renderQr() {
                const target = urlInput.value.trim();
                if (!target) return;
                localWarning?.classList.toggle('hidden', !needsPublicDomainWarning(target));
                output.replaceChildren();
                status.textContent = 'Membuat QR Code...';
                try {
                    await loadQrLibrary();
                    output.replaceChildren();
                    qrCodeInstance = new window.QRCode(output, {
                        text: target,
                        width: 260,
                        height: 260,
                        colorDark: '#123b35',
                        colorLight: '#ffffff',
                        correctLevel: window.QRCode.CorrectLevel.H,
                    });
                    status.textContent = 'QR siap dipindai. Coba pindai dengan kamera HP untuk memastikan tautannya benar.';
                } catch (error) {
                    const fallback = document.createElement('p');
                    fallback.className = 'max-w-[220px] text-center text-xs leading-relaxed text-rose-600';
                    fallback.textContent = `${error.message} Kamu tetap bisa menyalin tautan di bawah.`;
                    output.appendChild(fallback);
                    status.textContent = 'QR belum berhasil dibuat.';
                }
            }

            document.querySelectorAll('[data-open-public-qr]').forEach(button => {
                button.addEventListener('click', () => {
                    const publicUrl = new URL('/', window.location.href).toString();
                    urlInput.value = publicUrl;
                    if (mapName) mapName.textContent = `Pindai untuk membuka denah aktif: ${button.dataset.mapName || 'Denah sekolah'}`;
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    renderQr();
                });
            });

            closeButton?.addEventListener('click', () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            });
            modal.addEventListener('click', event => {
                if (event.target === modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            });
            urlInput.addEventListener('change', renderQr);
            urlInput.addEventListener('keydown', event => { if (event.key === 'Enter') renderQr(); });

            copyButton?.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(urlInput.value.trim());
                    status.textContent = 'Tautan berhasil disalin.';
                } catch (_) {
                    urlInput.select();
                    status.textContent = 'Tekan Ctrl+C untuk menyalin tautan.';
                }
            });

            downloadButton?.addEventListener('click', () => {
                const canvas = output.querySelector('canvas');
                const image = output.querySelector('img');
                const dataUrl = canvas?.toDataURL('image/png') || image?.src || '';
                if (!dataUrl.startsWith('data:image/')) {
                    status.textContent = 'QR belum siap diunduh. Pastikan QR berhasil dibuat.';
                    return;
                }
                const anchor = document.createElement('a');
                anchor.href = dataUrl;
                anchor.download = 'qr-denah-digital-school-map.png';
                document.body.appendChild(anchor);
                anchor.click();
                anchor.remove();
            });
        })();

        document.querySelectorAll('[data-geometry-toggle]').forEach(button => {
            button.addEventListener('click', () => {
                const panel = document.getElementById(`geometry-check-panel-${button.dataset.geometryToggle}`);
                if (!panel) return;
                panel.classList.toggle('hidden');
                button.textContent = panel.classList.contains('hidden') ? 'Buka Pemeriksaan' : 'Tutup Pemeriksaan';
            });
        });

        document.querySelectorAll('[data-geometry-run]').forEach(button => {
            button.addEventListener('click', async () => {
                const panel = button.closest('[id^="geometry-check-panel-"]');
                const output = panel?.querySelector('[data-geometry-result]');
                if (!output) return;

                button.disabled = true;
                const oldLabel = button.textContent;
                button.textContent = 'Memeriksa...';
                output.classList.remove('hidden');
                output.textContent = 'Sedang memeriksa geometri denah...';

                try {
                    const response = await fetch(button.dataset.url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        }
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || 'Pemeriksaan geometri gagal.');
                    }

                    const summary = result.summary || {};
                    output.replaceChildren();
                    const counts = document.createElement('div');
                    counts.className = 'flex flex-wrap gap-2';
                    [
                        ['Masalah', summary.errors || 0, 'bg-red-50 text-red-700'],
                        ['Peringatan', summary.warnings || 0, 'bg-amber-50 text-amber-700'],
                        ['Catatan', summary.info || 0, 'bg-blue-50 text-blue-700'],
                        ['Room', summary.rooms || 0, 'bg-slate-100 text-slate-700'],
                        ['Wall', summary.walls || 0, 'bg-slate-100 text-slate-700'],
                        ['Door', summary.doors || 0, 'bg-slate-100 text-slate-700'],
                        ['Opening', summary.openings || 0, 'bg-slate-100 text-slate-700']
                    ].forEach(([label, value, style]) => {
                        const chip = document.createElement('span');
                        chip.className = `rounded-full px-3 py-1 text-xs font-bold ${style}`;
                        chip.textContent = `${label}: ${value}`;
                        counts.appendChild(chip);
                    });
                    output.appendChild(counts);

                    const issues = Array.isArray(result.issues) ? result.issues : [];
                    if (!issues.length) {
                        const clean = document.createElement('p');
                        clean.className = 'rounded-lg bg-emerald-50 px-3 py-3 text-sm font-medium text-emerald-700';
                        clean.textContent = 'Tidak ditemukan masalah dari pemeriksaan dasar.';
                        output.appendChild(clean);
                    } else {
                        issues.forEach(issue => {
                            const row = document.createElement('div');
                            const severity = issue.severity === 'error'
                                ? 'border-red-200 bg-red-50 text-red-800'
                                : issue.severity === 'warning'
                                    ? 'border-amber-200 bg-amber-50 text-amber-800'
                                    : 'border-blue-200 bg-blue-50 text-blue-800';
                            row.className = `rounded-lg border px-3 py-2 ${severity}`;
                            const title = document.createElement('p');
                            title.className = 'text-xs font-bold';
                            title.textContent = issue.title || 'Catatan geometri';
                            const message = document.createElement('p');
                            message.className = 'mt-1 text-xs leading-relaxed';
                            message.textContent = issue.message || '';
                            row.append(title, message);
                            output.appendChild(row);
                        });
                    }

                    if (result.truncated) {
                        const note = document.createElement('p');
                        note.className = 'text-xs text-slate-500';
                        note.textContent = 'Daftar temuan dibatasi hingga 100 item.';
                        output.appendChild(note);
                    }
                } catch (error) {
                    output.textContent = error.message || 'Pemeriksaan geometri gagal.';
                } finally {
                    button.disabled = false;
                    button.textContent = oldLabel;
                }
            });
        });
    </script>
</div>
@endsection
