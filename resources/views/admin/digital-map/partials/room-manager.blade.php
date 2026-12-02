<section id="digital-room-manager" class="digital-room-manager-panel rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
    <div class="mb-5 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h2 class="text-lg font-bold text-gray-900">Daftar Ruangan</h2>
            <p class="mt-1 text-sm text-gray-500">Cari ruangan, sorot lokasinya, atau pilih beberapa Room untuk mengedit seluruh data tiap ruangan sekaligus.</p>
        </div>
        <div class="w-full lg:w-80">
            <label for="digital-room-manager-search" class="mb-1 block text-xs font-semibold text-gray-600">🔍 Cari Ruangan</label>
            <input id="digital-room-manager-search" type="search" autocomplete="off" placeholder="Cari nama, kode, lantai, atau ID..." class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
        </div>
    </div>

    <section id="digital-room-identity-manager" class="mt-4 hidden rounded-xl border border-indigo-200 bg-indigo-50/60 p-4" aria-label="Kelola identitas bersama semua Room">
        <div class="flex flex-col gap-3 md:flex-row md:items-end">
            <div class="min-w-0 flex-1">
                <h3 class="font-semibold text-gray-900">Identitas bersama semua Room</h3>
                <p class="mt-1 text-xs leading-relaxed text-gray-600">Tambah satu atribut di sini agar kolom yang sama muncul pada semua Room, termasuk saat Edit banyak. Nilai tiap Room tetap bisa diisi berbeda. Menghapus atribut akan menghapus nilai atribut itu dari seluruh Room.</p>
                <label for="digital-room-identity-new-label" class="mt-3 block text-xs font-semibold text-gray-700">Nama identitas baru</label>
                <input id="digital-room-identity-new-label" type="text" maxlength="80" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm" placeholder="Contoh: Panjang (m), Lebar (m), Luas (m²)">
            </div>
            <button id="digital-room-identity-add" type="button" class="shrink-0 rounded-lg bg-indigo-700 px-4 py-2.5 text-xs font-semibold text-white hover:bg-indigo-800">+ Tambahkan ke semua Room</button>
        </div>
        <div class="mt-4 border-t border-indigo-100 pt-3">
            <p class="mb-2 text-xs font-semibold text-gray-700">Identitas aktif</p>
            <div id="digital-room-identity-list" class="flex flex-wrap gap-2"></div>
            <p id="digital-room-identity-status" class="mt-3 text-xs text-gray-500" aria-live="polite">Belum ada identitas tambahan bersama.</p>
        </div>
    </section>

    {{-- Form edit satu Room mengikuti pola halaman /rooms dan berada di bawah kartu Room. --}}
    <section id="room-info-panel" class="room-manager-edit-panel hidden mt-5 w-full border border-gray-200 bg-white p-5 sm:p-6" role="region" aria-labelledby="room-info-title">
        <div class="mb-5 border-b border-gray-100 pb-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h4 id="room-info-title" class="text-lg font-semibold text-gray-900">✏️ Edit informasi ruangan</h4>
                    <p id="room-info-subtitle" class="mt-1 text-sm text-gray-500">Data posisi akan mengikuti posisi kotak ruangan di denah saat disimpan.</p>
                </div>
                <button id="room-info-close-button" type="button" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-600 transition hover:bg-gray-50" aria-label="Tutup editor ruangan">Tutup</button>
            </div>
        </div>

        <div class="room-info-grid grid grid-cols-1 gap-4 md:grid-cols-2">
            <label>Nama Ruangan
                <input id="room-info-name" type="text" maxlength="255" autocomplete="off" required>
            </label>
            <label>Kode
                <input id="room-info-code" type="text" maxlength="50" autocomplete="off">
                <small class="mt-1 block text-[10px] text-gray-500">Kode harus unik dalam denah ini. Kode yang sudah digunakan tidak dapat disimpan.</small>
            </label>
            <label>Lantai
                <select id="room-info-floor"><option value="Lantai 1">Lantai 1</option><option value="Lantai 2">Lantai 2</option></select>
            </label>
            <label>Fungsi Ruangan
                <input id="room-info-function" type="text" maxlength="255">
            </label>
            <label>Kapasitas
                <input id="room-info-capacity" type="number" min="0" max="5000" inputmode="numeric">
            </label>
            <label class="room-info-door-checkbox self-end">
                <input id="room-info-requires-door" type="checkbox" class="h-4 w-4 rounded border-slate-300" style="width:16px;min-height:16px;accent-color:#2563eb">
                <span>Ruangan memerlukan pintu</span>
            </label>
            <label class="room-info-field-wide">Deskripsi
                <textarea id="room-info-description" rows="3" maxlength="5000"></textarea>
            </label>

            <div class="room-info-field-wide">
                @include('admin.rooms.partials.custom-fields-editor', ['customFields' => []])
            </div>

            <div class="room-info-field-wide" data-digital-room-facility-field>
                <label for="room-info-facilities" class="mb-1 block text-sm font-medium text-gray-700">Fasilitas Ruangan</label>
                <details id="room-info-facility-picker" class="room-facility-picker rounded-lg border border-gray-200 bg-white" open>
                    <summary id="room-info-facility-summary" class="room-facility-summary cursor-pointer select-none px-3 py-2.5 text-sm font-semibold text-gray-700">Pilih fasilitas</summary>
                    <div id="room-info-facility-options" class="room-facility-options flex max-h-56 flex-wrap gap-2 overflow-y-auto border-t border-gray-100 p-3"></div>
                    <div class="flex flex-col gap-2 border-t border-gray-100 p-3 sm:flex-row">
                        <input id="room-info-facility-custom" type="text" maxlength="80" class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Tambah fasilitas yang belum ada di pilihan">
                        <button id="room-info-facility-add" type="button" class="rounded-lg bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100">+ Tambah fasilitas</button>
                    </div>
                </details>
                <textarea id="room-info-facilities" class="room-facilities-value sr-only" rows="2" maxlength="4000" aria-hidden="true"></textarea>
                <p class="mt-1 text-xs text-gray-500">Centang fasilitas yang benar-benar tersedia. Gunakan tombol tambah untuk memasukkan fasilitas yang belum ada di daftar.</p>
            </div>
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">
            <p class="max-w-xl text-xs leading-relaxed text-gray-500">Perubahan informasi tidak menggeser posisi Room. Menghapus Room juga menghapus Wall, pintu, Opening, dan desain/fasilitas yang terikat.</p>
            <div class="flex shrink-0 flex-wrap gap-2">
                <button id="room-info-delete-button" type="button" class="rounded-lg border border-red-200 bg-white px-3 py-2 text-sm font-semibold text-red-600 transition hover:bg-red-50">Hapus Room</button>
                <button id="room-info-save-button" type="button" class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-green-700">💾 Simpan Perubahan</button>
            </div>
        </div>
    </section>

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-3">
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-600">
                <input id="digital-room-manager-select-all" type="checkbox" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                Pilih semua hasil pencarian
            </label>
            <span id="digital-room-manager-selection-count" class="text-xs text-gray-500">Belum ada Room dipilih.</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button id="digital-room-manager-bulk-edit" type="button" disabled class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:opacity-40">✏️ Edit banyak Room</button>
            <button id="digital-room-manager-identities-toggle" type="button" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">🏷️ Kelola identitas</button>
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
                    implode(' ', array_map(fn ($key, $value) => $key . ' ' . $value, array_keys(is_array($room->custom_fields) ? $room->custom_fields : []), array_values(is_array($room->custom_fields) ? $room->custom_fields : []))),
                    implode(' ', is_array($room->facilities) ? $room->facilities : []),
                ])));
            @endphp
            <article class="digital-room-manager-item flex flex-col gap-4 rounded-xl border border-gray-200 p-4 transition hover:border-blue-200 hover:shadow-sm lg:flex-row lg:items-center lg:justify-between" data-room-id="{{ $room->id }}" data-room-search="{{ $searchText }}">
                <div class="flex min-w-0 flex-1 items-start gap-3">
                    <input type="checkbox" data-room-manager-select aria-label="Pilih {{ $room->name }}" class="mt-1 h-4 w-4 shrink-0 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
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
                            <span class="digital-room-manager-capacity {{ $room->capacity === null ? 'hidden' : '' }}">👥 {{ $room->capacity !== null ? $room->capacity . ' orang' : '' }}</span>
                        </div>
                        <p class="digital-room-manager-position mt-2 text-xs text-gray-500" data-room-manager-position>
                            Posisi: X {{ number_format((float) ($room->x ?? 0), 2) }}% · Y {{ number_format((float) ($room->y ?? 0), 2) }}% · W {{ number_format((float) ($room->width ?? 0), 2) }}% · H {{ number_format((float) ($room->height ?? 0), 2) }}%
                        </p>
                        <p class="digital-room-manager-custom-fields mt-1 flex flex-wrap gap-1 text-[11px] text-indigo-700" data-room-manager-custom-fields>
                            @foreach (is_array($room->custom_fields) ? $room->custom_fields : [] as $fieldLabel => $fieldValue)
                                <span class="rounded-md bg-indigo-50 px-2 py-1"><strong>{{ $fieldLabel }}:</strong> {{ filled($fieldValue) ? $fieldValue : '—' }}</span>
                            @endforeach
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                    <button type="button" data-room-manager-action="select" class="rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100">📍 Pilih</button>
                    <button type="button" data-room-manager-action="edit" class="rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700 hover:bg-amber-100">✏️ Edit</button>
                    <button type="button" data-room-manager-action="duplicate" class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">⧉ Duplikat</button>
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
                        <th class="px-3 py-3">Identitas tambahan</th>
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
