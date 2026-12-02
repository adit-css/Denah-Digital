@extends('layouts.app')

@section('title', 'Pemetaan Pintu - ' . $map->name)

@section('content')
<div class="door-mapping-page mx-auto max-w-7xl space-y-6 px-4 py-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-emerald-600">Room · Door Mapping</p>
            <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Pemetaan Pintu Ruangan</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $map->name }} · Hubungkan data Door dan Opening ke ruangan yang benar.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-bold">Perubahan belum tersimpan:</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Total Room</p><p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $summary['rooms'] }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Perlu Pintu</p><p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $summary['required'] }}</p></div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm"><p class="text-xs font-semibold text-emerald-700">Sudah Terhubung</p><p class="mt-2 text-2xl font-extrabold text-emerald-800">{{ $summary['covered'] }}</p></div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 shadow-sm"><p class="text-xs font-semibold text-amber-700">Belum Ada Pintu</p><p class="mt-2 text-2xl font-extrabold text-amber-800">{{ $summary['missing'] }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Door Belum Terhubung</p><p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $summary['unassigned_doors'] }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-xs font-semibold text-slate-500">Opening Belum Terhubung</p><p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $summary['unassigned_openings'] }}</p></div>
    </div>

    <div class="rounded-2xl border border-blue-200 bg-blue-50 px-4 py-4 text-sm text-blue-900">
        <p class="font-bold">Cara kerja pemetaan</p>
        <p class="mt-1 leading-relaxed">Halaman ini menghubungkan geometri Door/Opening yang sudah tersimpan ke Room. Halaman ini tidak membuat koordinat pintu baru secara otomatis. Untuk mendeteksi kandidat pintu dengan AI atau menggambar pintu secara manual, buka <a class="font-bold underline" href="{{ route('admin.maps.rooms.index', $map) }}">Kelola Ruangan</a>, lalu gunakan AI Door / Opening Analysis atau Door / Opening Editor. Periksa posisi dan tipe setiap kandidat sebelum menghubungkannya.</p>
        <p class="mt-2 text-xs text-blue-700">Kebutuhan pintu otomatis mengecualikan area terbuka seperti lapangan, taman, parkir, padmasana, tugu, dan gerbang. Kamu bisa mengganti klasifikasi tersebut pada tabel Room.</p>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">Kelengkapan pintu per ruangan</h2>
                    <p class="mt-1 text-xs text-slate-500">Status diperbarui otomatis setelah Door atau Opening dihubungkan.</p>
                </div>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <input id="room-mapping-search" type="search" placeholder="Cari nama ruangan..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-blue-500">
                    <select id="room-mapping-floor" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua lantai</option>
                        @foreach ($floors as $floor)<option value="{{ mb_strtolower($floor) }}">{{ $floor }}</option>@endforeach
                    </select>
                    <select id="room-mapping-status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua status</option>
                        <option value="missing">Belum ada pintu</option>
                        <option value="covered">Sudah terhubung</option>
                        <option value="not-required">Tidak perlu pintu</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Ruangan</th>
                        <th class="px-4 py-3">Lantai</th>
                        <th class="px-4 py-3">Door / Gerbang</th>
                        <th class="px-4 py-3">Bukaan lain</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-5 py-3">Kebutuhan pintu</th>
                    </tr>
                </thead>
                <tbody id="room-mapping-rows" class="divide-y divide-slate-100">
                    @forelse ($rooms as $room)
                        @php
                            $mappingStatus = !$room->requires_door_effective ? 'not-required' : ($room->is_door_covered ? 'covered' : 'missing');
                        @endphp
                        <tr class="room-mapping-row hover:bg-slate-50/70" data-name="{{ mb_strtolower($room->name . ' ' . ($room->code ?? '') . ' ' . ($room->function ?? '') . ' ' . implode(' ', array_map(fn ($key, $value) => $key . ' ' . $value, array_keys(is_array($room->custom_fields) ? $room->custom_fields : []), array_values(is_array($room->custom_fields) ? $room->custom_fields : [])))) }}" data-floor="{{ mb_strtolower($room->floor ?? 'Lantai 1') }}" data-status="{{ $mappingStatus }}">
                            <td class="px-5 py-3">
                                <p class="font-bold text-slate-900">{{ $room->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $room->code ?: ($room->function ?: 'Tanpa kode') }}</p>
                                @if (is_array($room->custom_fields) && count($room->custom_fields))
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach ($room->custom_fields as $fieldLabel => $fieldValue)
                                            <span class="rounded-md bg-indigo-50 px-2 py-0.5 text-[10px] text-indigo-700"><strong>{{ $fieldLabel }}:</strong> {{ filled($fieldValue) ? $fieldValue : '—' }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                <details class="mt-2 max-w-md rounded-lg border border-slate-200 bg-white p-2">
                                    <summary class="cursor-pointer text-[11px] font-bold text-indigo-700">Tambah / hapus identitas Room</summary>
                                    <form method="POST" action="{{ route('admin.maps.door-mapping.rooms.identities.update', [$map, $room]) }}" class="mt-2 space-y-2">
                                        @csrf @method('PUT')
                                        <label class="block text-xs font-semibold text-slate-600">Kapasitas (opsional)
                                            <input type="number" name="capacity" min="0" max="5000" value="{{ $room->capacity }}" placeholder="Kosongkan untuk menghapus kapasitas" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        </label>
                                        @include('admin.rooms.partials.custom-fields-editor', ['customFields' => $room->custom_fields ?? []])
                                        <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-bold text-white hover:bg-indigo-700">Simpan identitas</button>
                                    </form>
                                </details>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $room->floor ?: 'Lantai 1' }}</td>
                            <td class="px-4 py-3">
                                <span class="font-bold text-slate-900">{{ $room->linked_door_count }}</span>
                                <span class="block text-[11px] text-slate-500">{{ $room->access_doors_count }} Door · {{ $room->door_openings_count }} Opening pintu/gerbang</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $room->other_openings_total }}</td>
                            <td class="px-4 py-3">
                                @if ($mappingStatus === 'not-required')
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">Tidak perlu pintu</span>
                                @elseif ($mappingStatus === 'covered')
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-700">Sudah terhubung</span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">Belum ada pintu</span>
                                @endif
                            </td>
                            <td class="min-w-[190px] px-5 py-3">
                                <form method="POST" action="{{ route('admin.maps.door-mapping.rooms.requirement.update', [$map, $room]) }}" class="flex items-center gap-2">
                                    @csrf @method('PUT')
                                    <select name="requires_door" class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                        <option value="" @selected($room->requires_door === null)>Otomatis</option>
                                        <option value="1" @selected($room->requires_door === true)>Wajib pintu</option>
                                        <option value="0" @selected($room->requires_door === false)>Tidak perlu</option>
                                    </select>
                                    <button class="rounded-lg bg-slate-800 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-slate-700">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada Room pada denah ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div id="room-mapping-empty-filter" class="hidden border-t border-slate-100 px-5 py-8 text-center text-sm text-slate-500">Tidak ada ruangan yang cocok dengan filter.</div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-lg font-extrabold text-slate-900">Pemetaan data Door</h2>
            <p class="mt-1 text-xs text-slate-500">Pilih ruangan yang terhubung dengan setiap garis Door. Data yang belum terhubung ditandai dengan warna kuning.</p>
        </div>
        @if ($doors->isEmpty())
            <div class="px-5 py-9 text-center text-sm text-slate-500">Belum ada data Door pada denah ini. Gambar secara manual atau jalankan AI Opening dari Kelola Ruangan terlebih dahulu.</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Data</th><th class="px-4 py-3">Koordinat</th><th class="px-4 py-3">Ruangan terhubung</th><th class="px-5 py-3">Simpan</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($doors as $door)
                            <tr class="{{ $door->room_id ? 'hover:bg-slate-50/70' : 'bg-amber-50/60' }}">
                                <td class="px-5 py-3">
                                    <p class="font-bold text-slate-900">Door #{{ $door->id }} · {{ ucfirst($door->type ?? 'door') }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $door->is_manual ? 'Manual' : 'AI' }}{{ $door->confidence !== null ? ' · Confidence ' . number_format((float) $door->confidence, 2) : '' }}</p>
                                    @if ($door->reason)<p class="mt-1 max-w-sm text-[11px] text-slate-500">{{ \Illuminate\Support\Str::limit($door->reason, 110) }}</p>@endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-[11px] text-slate-600">({{ number_format((float) $door->x1, 2) }}, {{ number_format((float) $door->y1, 2) }}) → ({{ number_format((float) $door->x2, 2) }}, {{ number_format((float) $door->y2, 2) }})</td>
                                <td class="min-w-[230px] px-4 py-3">
                                    <form id="door-map-form-{{ $door->id }}" method="POST" action="{{ route('admin.maps.door-mapping.doors.update', [$map, $door]) }}" class="flex flex-wrap gap-2">
                                        @csrf @method('PUT')
                                        <select name="type" class="rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs"><option value="door" @selected($door->type === 'door')>Pintu</option><option value="gate" @selected($door->type === 'gate')>Gerbang</option><option value="opening" @selected($door->type === 'opening')>Bukaan lain</option></select>
                                        <select name="room_id" class="min-w-[150px] flex-1 rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs"><option value="">— Belum terhubung —</option>@foreach ($rooms as $room)<option value="{{ $room->id }}" @selected((int) $door->room_id === (int) $room->id)>{{ $room->name }}</option>@endforeach</select>
                                    </form>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3"><button form="door-map-form-{{ $door->id }}" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-bold text-white hover:bg-blue-700">Simpan</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-lg font-extrabold text-slate-900">Pemetaan hasil Opening / AI</h2>
            <p class="mt-1 text-xs text-slate-500">Kandidat dari AI atau editor manual. Kamu bisa menghubungkannya ke Room dan mengoreksi tipe pintu/bukaan.</p>
        </div>
        @if ($openings->isEmpty())
            <div class="px-5 py-9 text-center text-sm text-slate-500">Belum ada data Opening tersimpan. Jalankan AI Door / Opening Analysis atau gambar secara manual dari Kelola Ruangan.</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Kandidat</th><th class="px-4 py-3">Koordinat</th><th class="px-4 py-3">Ruangan terhubung</th><th class="px-5 py-3">Simpan</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($openings as $opening)
                            <tr class="{{ $opening->room_id ? 'hover:bg-slate-50/70' : 'bg-amber-50/60' }}">
                                <td class="px-5 py-3">
                                    <p class="font-bold text-slate-900">Opening #{{ $opening->id }} · {{ ucfirst($opening->type ?? 'opening') }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $opening->ai_batch_id ? 'Hasil AI' : 'Manual' }} · Wall #{{ $opening->wall_id ?? '—' }}{{ $opening->confidence !== null ? ' · Confidence ' . number_format((float) $opening->confidence, 2) : '' }}</p>
                                    @if (!$opening->room_id && $opening->wall?->room)
                                        <p class="mt-1 text-[11px] font-semibold text-blue-700">Saran dari relasi Wall: {{ $opening->wall->room->name }} (periksa sebelum menyimpan)</p>
                                    @endif
                                    @if ($opening->reason)<p class="mt-1 max-w-sm text-[11px] text-slate-500">{{ \Illuminate\Support\Str::limit($opening->reason, 110) }}</p>@endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-[11px] text-slate-600">
                                    @if ($opening->x1 !== null)
                                        ({{ number_format((float) $opening->x1, 2) }}, {{ number_format((float) $opening->y1, 2) }}) → ({{ number_format((float) $opening->x2, 2) }}, {{ number_format((float) $opening->y2, 2) }})
                                    @else
                                        ({{ number_format((float) $opening->x, 2) }}, {{ number_format((float) $opening->y, 2) }}) · {{ number_format((float) $opening->width, 2) }} × {{ number_format((float) $opening->height, 2) }}
                                    @endif
                                </td>
                                <td class="min-w-[230px] px-4 py-3">
                                    <form id="opening-map-form-{{ $opening->id }}" method="POST" action="{{ route('admin.maps.door-mapping.openings.update', [$map, $opening]) }}" class="flex flex-wrap gap-2">
                                        @csrf @method('PUT')
                                        <select name="type" class="rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs"><option value="door" @selected($opening->type === 'door')>Pintu</option><option value="gate" @selected($opening->type === 'gate')>Gerbang</option><option value="opening" @selected($opening->type === 'opening')>Bukaan lain</option></select>
                                        <select name="room_id" class="min-w-[150px] flex-1 rounded-lg border border-slate-300 bg-white px-2 py-2 text-xs"><option value="">— Belum terhubung —</option>@foreach ($rooms as $room)<option value="{{ $room->id }}" @selected((int) $opening->room_id === (int) $room->id)>{{ $room->name }}</option>@endforeach</select>
                                    </form>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3"><button form="opening-map-form-{{ $opening->id }}" class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-bold text-white hover:bg-blue-700">Simpan</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <p class="text-center text-xs text-slate-400">Pemetaan ini tidak mengubah koordinat Door/Opening dan tidak menghapus data AI. Hanya relasi Room dan klasifikasi akses yang diperbarui.</p>
</div>

<script>
(() => {
    const search = document.getElementById('room-mapping-search');
    const floor = document.getElementById('room-mapping-floor');
    const status = document.getElementById('room-mapping-status');
    const rows = [...document.querySelectorAll('.room-mapping-row')];
    const empty = document.getElementById('room-mapping-empty-filter');

    function filterRooms() {
        const query = (search?.value || '').trim().toLocaleLowerCase('id');
        const selectedFloor = floor?.value || '';
        const selectedStatus = status?.value || '';
        let visible = 0;
        rows.forEach(row => {
            const matches = (!query || row.dataset.name.includes(query))
                && (!selectedFloor || row.dataset.floor === selectedFloor)
                && (!selectedStatus || row.dataset.status === selectedStatus);
            row.classList.toggle('hidden', !matches);
            if (matches) visible++;
        });
        empty?.classList.toggle('hidden', visible > 0 || rows.length === 0);
    }

    search?.addEventListener('input', filterRooms);
    floor?.addEventListener('change', filterRooms);
    status?.addEventListener('change', filterRooms);
})();
</script>
@include('admin.rooms.partials.custom-fields-script')
@endsection
