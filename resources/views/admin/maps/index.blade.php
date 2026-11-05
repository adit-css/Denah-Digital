<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Kelola Denah - Digital School Map</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-100 min-h-screen">

    <main class="max-w-6xl mx-auto p-6">

        <!-- Header Admin -->
        <div class="bg-white rounded-2xl shadow-sm border p-6 mb-6">

            <div class="flex flex-col md:flex-row
                        md:items-center md:justify-between gap-4">

                <!-- Judul -->
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">
                        Kelola Denah
                    </h1>

                    <p class="text-sm text-gray-500 mt-1">
                        Tambahkan dan kelola versi denah sekolah.
                    </p>
                </div>

                <!-- Admin -->
                <div class="flex items-center gap-4">

                    <div class="text-right">
                        <p class="text-sm font-semibold text-gray-700">
                            {{ auth()->user()->name }}
                        </p>

                        <p class="text-xs text-gray-500">
                            Administrator
                        </p>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button
                            type="submit"
                            class="px-4 py-2 bg-red-600
                                text-white rounded-lg
                                text-sm font-semibold
                                hover:bg-red-700
                                transition"
                        >
                            Logout
                        </button>
                    </form>

                </div>

            </div>

        </div>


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


        <!-- Form Upload -->
        <div class="bg-white rounded-2xl shadow-sm border p-6 mb-8">

            <h3 class="text-lg font-bold text-gray-800 mb-5">
                Tambah Denah Baru
            </h3>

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

    </main>

    <script>
        function toggleEditMap(mapId) {
            const form = document.getElementById('edit-map-' + mapId);
            if (!form) return;
            form.classList.toggle('hidden');
        }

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

</body>
</html>