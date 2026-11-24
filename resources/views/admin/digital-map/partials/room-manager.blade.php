<details id="digital-room-manager-foldout" class="digital-room-manager-foldout">
    <summary class="digital-room-manager-summary">
        <span class="digital-room-manager-summary-icon" aria-hidden="true">⌕</span>
        <span class="digital-room-manager-summary-copy">
            <strong>Daftar Ruangan</strong>
            <small>Cari, pilih, edit informasi, atau ubah beberapa Room sekaligus.</small>
        </span>
        <span class="digital-room-manager-summary-count">{{ $rooms->count() }} Room</span>
        <span class="digital-room-manager-summary-action">Buka daftar <span aria-hidden="true">⌄</span></span>
    </summary>
    <section id="digital-room-manager" class="digital-room-manager-panel rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
    <div class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h2 class="text-lg font-bold text-gray-900">📋 Daftar Ruangan</h2>
            <p class="mt-1 text-sm text-gray-500">Pilih ruangan untuk menyorotnya pada denah, mengedit informasinya, atau mengubah beberapa Room sekaligus.</p>
        </div>
        <div class="w-full lg:w-80">
            <label for="digital-room-manager-search" class="mb-1 block text-xs font-semibold text-gray-600">🔍 Cari Ruangan</label>
            <input id="digital-room-manager-search" type="search" autocomplete="off" placeholder="Cari nama, kode, lantai, atau ID..." class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
        </div>
    </div>

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-3">
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-600">
                <input id="digital-room-manager-select-all" type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                Pilih semua hasil pencarian
            </label>
            <span id="digital-room-manager-selection-count" class="text-xs text-gray-500">Belum ada Room dipilih.</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button id="digital-room-manager-bulk-edit" type="button" disabled class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:opacity-40">✏️ Edit massal</button>
            <button id="digital-room-manager-clear-selection" type="button" class="hidden rounded-lg border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">Batal pilih</button>
        </div>
    </div>

    <div id="digital-room-manager-items" class="space-y-3">
        @forelse ($rooms as $room)
            @php
                $searchText = strtolower(implode(' ', array_filter([
                    (string) $room->id,
                    (string) $room->name,
                    (string) ($room->code ?? ''),
                    (string) ($room->floor ?? ''),
                    (string) ($room->function ?? ''),
                    (string) ($room->capacity ?? ''),
                    (string) ($room->description ?? ''),
                    implode(' ', is_array($room->facilities) ? $room->facilities : []),
                ])));
            @endphp
            <article class="digital-room-manager-item flex flex-col gap-4 rounded-xl border border-gray-200 p-4 transition hover:border-blue-200 hover:shadow-sm lg:flex-row lg:items-center lg:justify-between"
                data-room-id="{{ $room->id }}" data-room-search="{{ $searchText }}">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="digital-room-manager-name font-semibold text-gray-900">{{ $room->name }}</h3>
                        @if ($room->code)
                            <span class="digital-room-manager-code rounded-md bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-700">{{ $room->code }}</span>
                        @else
                            <span class="digital-room-manager-code hidden"></span>
                        @endif
                        <span class="rounded-md bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-500">#{{ $room->id }}</span>
                    </div>
                    <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-gray-500">
                        <span class="digital-room-manager-floor">🏢 {{ $room->floor ?: 'Lantai 1' }}</span>
                        <span class="digital-room-manager-function">📌 {{ $room->function ?: 'Fungsi belum diisi' }}</span>
                        <span class="digital-room-manager-capacity">👥 {{ $room->capacity !== null ? $room->capacity . ' orang' : 'Kapasitas belum diisi' }}</span>
                    </div>
                    <p class="digital-room-manager-position mt-2 text-xs text-gray-500" data-room-manager-position>
                        Posisi: X {{ number_format((float) ($room->x ?? 0), 2) }}% · Y {{ number_format((float) ($room->y ?? 0), 2) }}% · W {{ number_format((float) ($room->width ?? 0), 2) }}% · H {{ number_format((float) ($room->height ?? 0), 2) }}%
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                    <button type="button" data-room-manager-action="select" class="rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100">📍 Pilih</button>
                    <button type="button" data-room-manager-action="edit" class="rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700 hover:bg-amber-100">✏️ Edit</button>
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                        <input type="checkbox" data-room-manager-select class="rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                        Pilih edit massal
                    </label>
                </div>
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-gray-300 px-4 py-8 text-center text-sm text-gray-500">Belum ada Room pada denah ini.</p>
        @endforelse
    </div>

    <div class="mt-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <p id="digital-room-manager-count" class="text-xs text-gray-500">Menampilkan {{ min(5, $rooms->count()) }} dari {{ $rooms->count() }} ruangan.</p>
        <nav id="digital-room-manager-pagination" class="flex flex-wrap items-center justify-center gap-2" aria-label="Halaman daftar ruangan"></nav>
    </div>

    <div id="digital-room-bulk-editor" class="mt-6 hidden rounded-xl border border-blue-200 bg-blue-50/60 p-4">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h3 class="font-semibold text-gray-900">Edit Banyak Room</h3>
                <p class="mt-1 text-xs text-gray-600">Setiap baris mengubah informasi Room masing-masing. Posisi, ukuran, Wall, Door, dan Opening tidak diubah.</p>
            </div>
            <button id="digital-room-bulk-cancel" type="button" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">Tutup</button>
        </div>
        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
            <table class="min-w-[1260px] w-full text-left text-xs">
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-3 py-3">Room</th>
                        <th class="px-3 py-3">Nama</th>
                        <th class="px-3 py-3">Kode</th>
                        <th class="px-3 py-3">Lantai</th>
                        <th class="px-3 py-3">Fungsi</th>
                        <th class="px-3 py-3">Kapasitas</th>
                        <th class="px-3 py-3">Fasilitas</th>
                        <th class="px-3 py-3">Deskripsi</th>
                        <th class="px-3 py-3">Pintu</th>
                    </tr>
                </thead>
                <tbody id="digital-room-bulk-rows" class="divide-y divide-gray-100"></tbody>
            </table>
        </div>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p id="digital-room-bulk-status" class="text-xs text-gray-500" aria-live="polite">Perubahan belum disimpan.</p>
            <button id="digital-room-bulk-save" type="button" class="rounded-lg bg-blue-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-blue-700">💾 Simpan semua perubahan</button>
        </div>
    </div>
</section>
</details>
