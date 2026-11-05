
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Digital Map Editor - {{ $map->name }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .digital-room-element {
            cursor: move;
            transition: filter .15s ease;
        }

        .digital-room-element:hover {
            filter: drop-shadow(0 2px 5px rgba(15, 23, 42, .16));
        }

        .digital-room-element.selected {
            filter: drop-shadow(0 0 6px rgba(37, 99, 235, .45));
        }

        .bulk-map-selected {
            filter: drop-shadow(0 0 6px rgba(245, 158, 11, .95)) !important;
            stroke: #f59e0b !important;
        }

        /* Door hanya disorot pada simbol garisnya, bukan sebagai blok/kotak. */
        .map-door-symbol.bulk-map-selected {
            fill: none !important;
            stroke: none !important;
            filter: drop-shadow(0 0 3px rgba(245, 158, 11, .85)) !important;
        }
        .map-door-symbol.bulk-map-selected .map-door-gap {
            stroke: #f59e0b !important;
            stroke-width: 10 !important;
            fill: none !important;
        }
        .map-door-symbol.bulk-map-selected .map-door-leaf,
        .map-door-symbol.bulk-map-selected .map-door-arc {
            stroke: #f59e0b !important;
        }
        .map-door-symbol.bulk-map-selected .map-door-handle {
            fill: #f59e0b !important;
            stroke: #fff !important;
        }
        .map-door-symbol.bulk-map-selected .map-door-hitarea {
            stroke: transparent !important;
            fill: none !important;
        }
        /* Area transparan yang lebar membuat klik pintu lebih mudah dan
           mencegah klik jatuh ke Room biru yang berada tepat di bawahnya. */
        .map-door-hitarea {
            stroke: transparent;
            stroke-width: 18;
            stroke-linecap: round;
            fill: none;
            pointer-events: stroke;
        }
        .bulk-map-toolbar {
            position: absolute; top: 0; left: 0; z-index: 30;
            transform: translate(-50%, -115%);
            display: flex; align-items: center; gap: 6px; padding: 5px;
            border: 1px solid #e2e8f0; border-radius: 11px;
            background: rgba(255,255,255,.97);
            box-shadow: 0 4px 14px rgba(15,23,42,.18);
        }
        .bulk-map-toolbar.hidden { display: none !important; }
        .bulk-map-toolbar button {
            display: inline-flex; align-items: center; justify-content: center;
            width: 34px; height: 34px; border: 1px solid #fecaca;
            border-radius: 8px; color: #dc2626; background: #fef2f2; cursor: pointer;
        }
        .bulk-map-toolbar button[data-bulk-action="clear"] {
            color: #475569; border-color: #cbd5e1; background: #f1f5f9;
        }
        .bulk-map-toolbar button:disabled { opacity: .55; cursor: wait; }
        .saved-opening {
            fill: none; stroke: #159957; stroke-width: 5;
            stroke-linecap: round; vector-effect: non-scaling-stroke;
            cursor: pointer; pointer-events: stroke;
        }
        .map-door-symbol { cursor: pointer; pointer-events: visiblePainted; }
        .map-door-gap { stroke: #fff; stroke-width: 9; stroke-linecap: butt; fill: none; pointer-events: stroke; }
        .map-door-leaf { stroke: #1f456c; stroke-width: 2.2; stroke-linecap: round; fill: none; pointer-events: stroke; }
        .map-door-symbol.is-opening .map-door-leaf,
        .map-door-symbol.is-opening .map-door-arc { stroke: #159957; }
        .map-door-symbol.is-opening .map-door-handle { fill: #159957; }
        .map-door-arc { fill: none; stroke: #1682c4; stroke-width: 1.8; stroke-dasharray: 3 2.5; opacity: .95; pointer-events: stroke; }
        .map-door-handle { fill: #1682c4; stroke: #fff; stroke-width: .8; pointer-events: all; }
        .gate-rotate-handle { fill: #fff; stroke: #2563eb; stroke-width: 1.8; opacity: 0; pointer-events: none; cursor: grab; }
        .map-door-symbol[data-rotatable="1"]:hover .gate-rotate-handle,
        .map-door-symbol[data-rotatable="1"].bulk-map-selected .gate-rotate-handle { opacity: 1; pointer-events: all; }
        #digital-map-container.is-tool-active .gate-rotate-handle { opacity: 0 !important; pointer-events: none !important; }
        .digital-zoom-controls {
            position: absolute; right: 14px; bottom: 14px; z-index: 20;
            display: flex; align-items: center; gap: 2px; padding: 4px;
            border: 1px solid #d8e2ef; border-radius: 13px;
            background: rgba(255,255,255,.96);
            box-shadow: 0 8px 24px rgba(24,45,78,.15);
            backdrop-filter: blur(10px);
        }
        .digital-zoom-controls button {
            min-width: 36px; height: 34px; display: grid; place-items: center;
            padding: 0 9px; border: 0; border-radius: 8px;
            color: #3b4d66; background: transparent; font-size: 19px;
            font-weight: 750; cursor: pointer;
        }
        .digital-zoom-controls button:hover { color: #1d4ed8; background: #edf4ff; }
        .digital-zoom-controls span {
            min-width: 52px; padding: 0 7px; border-inline: 1px solid #e5eaf2;
            text-align: center; color: #43536b; font-size: 10px; font-weight: 850;
        }

        .resize-handle { cursor: nwse-resize; }

        #digital-map {
            display: block;
            width: 100%;
            height: auto;
            min-width: 900px;
            touch-action: none;
            user-select: none;
            background: #f8fafc;
        }

        #digital-map-container {
            position: relative;
            background: #e9eef5;
            border: 1px solid #dbe3ed;
            box-shadow: inset 0 1px 3px rgba(15, 23, 42, .05);
        }

        .saved-digital-area { pointer-events: none; }

        .saved-digital-room rect {
            /* Samakan warna Room digital dengan editor denah utama. */
            fill: #bfdbfe !important;
            stroke: #2563eb !important;
            stroke-width: 2 !important;
            stroke-linejoin: round;
            transition: fill .15s ease, stroke .15s ease;
        }

        .saved-digital-room:hover rect { fill: #93c5fd !important; }
        .saved-digital-room.bulk-map-selected rect { stroke: #f59e0b !important; }

        /* Area luar seperti lapangan dan area parkir tetap terlihat, tetapi
           dibedakan dari Room dengan warna hijau yang lembut. */
        .saved-digital-area {
            fill: rgba(34, 197, 94, .16) !important;
            stroke: #159957 !important;
            stroke-width: 2 !important;
            stroke-dasharray: 7 4 !important;
        }
        .saved-digital-facility rect { fill: #dbeafe; stroke: #6684b4; stroke-width: 1.8; }
        .saved-digital-facility-outdoor rect { fill: #c9f6dc; stroke: #209b61; stroke-width: 2; }
        .saved-digital-corridor rect { fill: #e8edf4; stroke: #a0adbf; stroke-width: 1.5; }
        .saved-digital-stairs rect { fill: #fff2cf; stroke: #d99b30; stroke-width: 1.5; }
        .saved-digital-label rect { fill: transparent; stroke: none; }
        .saved-digital-facility text, .saved-digital-corridor text, .saved-digital-stairs text,
        .saved-digital-label text { fill: #30425d; font-weight: 700; pointer-events: none; }

        .saved-digital-room text,
        .legacy-room text {
            font-family: Arial, sans-serif;
            text-anchor: middle;
            dominant-baseline: central;
            pointer-events: none;
        }

        .saved-digital-wall {
            stroke-linecap: round;
            stroke-linejoin: round;
            pointer-events: stroke;
            cursor: pointer;
        }

        /* Room lama tampil kembali secara default. Hanya Room tanpa koordinat
           valid yang dilewati di Blade, jadi tidak muncul kotak placeholder. */
        #digital-map-container.hide-legacy-rooms .legacy-room { display: none; }

        .legacy-room rect {
            fill: #bfdbfe !important;
            fill-opacity: .78;
            stroke: #2563eb !important;
            stroke-width: 2 !important;
            stroke-dasharray: none;
        }

        .legacy-indoor-room rect {
            fill: #dbeafe !important;
            fill-opacity: .82;
            stroke: #60a5fa !important;
            stroke-width: 2 !important;
            stroke-dasharray: 4 3;
        }

        .legacy-area-room rect {
            fill: #bbf7d0 !important;
            fill-opacity: .72;
            stroke: #16a34a !important;
            stroke-width: 2 !important;
            stroke-dasharray: 7 4;
        }

        .legacy-room text {
            fill: #1e293b;
            font-size: 11px;
            font-weight: 600;
        }

        .layer-hidden,
        .floor-hidden { display: none !important; }
        .search-highlight { filter: drop-shadow(0 0 8px rgba(245, 158, 11, .95)); }
        .validation-target-highlight { filter: drop-shadow(0 0 7px rgba(220, 38, 38, .95)); }
        .validation-target-highlight rect,
        .validation-target-highlight.saved-digital-wall,
        .validation-target-highlight.saved-opening { stroke: #dc2626 !important; stroke-width: 4 !important; }
        .search-highlight rect { stroke: #f59e0b !important; stroke-width: 4 !important; }
        #digital-map.is-panning { cursor: grabbing !important; }
        #digital-map-container.is-panning { cursor: grabbing; }
        #digital-map-container.pan-ready { cursor: grab; }

        .digital-tool,
        #select-tool, .digital-tool { transition: background-color .15s ease, color .15s ease, border-color .15s ease; }
        #select-tool:focus:not(:focus-visible), .digital-tool:focus:not(:focus-visible) { outline: none; box-shadow: none; }
        #select-tool.is-active, .digital-tool.is-active {
            background: #eff6ff !important; color: #1d4ed8 !important;
            border-color: #bfdbfe !important; font-weight: 700;
        }

        .digital-tool:hover {
            border-color: #93c5fd;
            background: #eff6ff;
        }
    </style>
</head>

<body class="bg-gray-100 min-h-screen">

<div class="max-w-[1600px] mx-auto p-6">

    {{-- Header --}}
    <div class="bg-white rounded-2xl border shadow-sm p-6 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

            <div class="flex items-center gap-3">
                <a
                    href="{{ route('admin.maps.index') }}"
                    class="px-3 py-2 bg-gray-100 hover:bg-gray-200 rounded-lg text-gray-700"
                >
                    ←
                </a>

                <div>
                    <h1 class="text-2xl font-bold text-gray-800">
                        Editor Denah Digital
                    </h1>

                    <p class="text-sm text-gray-500 mt-1">
                        {{ $map->name }}

                        @if ($map->year)
                            · {{ $map->year }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
<a
                    href="{{ route('admin.maps.rooms.index', $map) }}"
                    class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-semibold text-gray-700 hover:bg-gray-50"
                >
                    Kelola Room
                </a>

                <div class="px-4 py-2 bg-blue-50 text-blue-700 rounded-lg text-sm font-semibold">
                    {{ $rooms->count() }} Room
                </div>

                <div class="px-4 py-2 bg-green-50 text-green-700 rounded-lg text-sm font-semibold">
                    {{ $elements->count() }} Element
                </div>

            </div>
        </div>
    </div>


    {{-- Editor --}}
    <div class="grid grid-cols-1 lg:grid-cols-[280px_1fr] gap-6">

        {{-- Sidebar --}}
        <aside class="bg-white rounded-2xl border shadow-sm p-5">

            <h2 class="text-lg font-bold text-gray-800">
                Tools
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                Buat dan atur geometry digital sekolah.
            </p>

            {{-- Selection --}}
            <div class="mt-6">
                <p class="text-xs font-bold text-gray-400 uppercase mb-2">
                    Selection
                </p>

                <button
                    type="button"
                    id="select-tool"
                    class="w-full text-left px-4 py-3 rounded-xl bg-blue-50 text-blue-700 font-semibold"
                >
                    🖱️ Select
                </button>
            </div>

            {{-- Geometry --}}
            <div class="mt-6">
                <p class="text-xs font-bold text-gray-400 uppercase mb-2">
                    Geometry
                </p>

                <div class="space-y-2">
                    <button
                        type="button"
                        class="digital-tool w-full text-left px-4 py-3 rounded-xl border hover:bg-gray-50"
                        data-tool="room"
                    >
                        ▭ Room
                    </button>

                    <button
                        type="button"
                        class="digital-tool w-full text-left px-4 py-3 rounded-xl border hover:bg-gray-50"
                        data-tool="wall"
                    >
                        ━ Wall
                    </button>

                    <button
                        type="button"
                        class="digital-tool w-full text-left px-4 py-3 rounded-xl border hover:bg-gray-50"
                        data-tool="door"
                    >
                        🚪 Door
                    </button>

                    <button
                        type="button"
                        class="digital-tool w-full text-left px-4 py-3 rounded-xl border hover:bg-gray-50"
                        data-tool="corridor"
                    >
                        ▬ Corridor
                    </button>

                    <button
                        type="button"
                        class="digital-tool w-full text-left px-4 py-3 rounded-xl border hover:bg-gray-50"
                        data-tool="stairs"
                    >
                        ↕ Stairs
                    </button>
                </div>
            </div>

            {{-- Room panel --}}
            <div
                id="room-tool-panel"
                class="hidden mt-6 p-4 rounded-xl border bg-blue-50"
            >
                <p class="text-sm font-bold text-gray-800">
                    Pilih Room
                </p>

                <p class="text-xs text-gray-500 mt-1">
                    Buat kotak pada canvas, lalu pilih ruangan.
                </p>

                @php
                    $digitalRoomIds = $elements
                        ->where('type', 'room')
                        ->whereNotNull('room_id')
                        ->pluck('room_id')
                        ->toArray();
                @endphp

                <select
                    id="room-select"
                    class="mt-3 w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm"
                >
                    <option value="">Pilih ruangan...</option>

                    @foreach ($rooms as $room)
                        @if (!in_array($room->id, $digitalRoomIds))
                            <option value="{{ $room->id }}" data-floor="{{ $room->floor ?? 'Lantai 1' }}">
                                #{{ $room->id }} — {{ $room->name }}
                            </option>
                        @endif
                    @endforeach
                </select>

                <button
                    id="save-room-button"
                    type="button"
                    class="hidden mt-3 w-full px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700"
                >
                    Simpan Room
                </button>
            </div>

            {{-- Wall panel --}}
            <div
                id="wall-tool-panel"
                class="hidden mt-6 p-4 rounded-xl border bg-gray-50"
            >
                <p class="text-sm font-bold text-gray-800">
                    Wall
                </p>

                <p class="text-xs text-gray-500 mt-1">
                    Klik dan drag untuk membuat satu segmen dinding.
                </p>

                <label class="block mt-3 text-xs font-semibold text-gray-600">
                    Ketebalan
                </label>

                <input
                    id="wall-width"
                    type="number"
                    value="3.5"
                    min="0.5"
                    max="3.5"
                    step="0.5"
                    class="mt-1 w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-sm"
                >

                <button
                    id="save-wall-button"
                    type="button"
                    class="hidden mt-3 w-full px-4 py-2 bg-gray-800 text-white rounded-lg text-sm font-semibold hover:bg-gray-900"
                >
                    Simpan Wall
                </button>
            </div>

            {{-- Background kanvas: berlaku juga pada Mode Pengunjung. --}}
            <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="text-sm font-bold text-slate-800">Latar Denah</p>
                <p class="mt-1 text-xs text-slate-500">Pilih tampilan yang lebih nyaman atau unggah gambar latar sendiri.</p>
                <form action="{{ route('admin.maps.digital.background.update', $map) }}" method="POST" enctype="multipart/form-data" class="mt-3 space-y-3">
                    @csrf
                    @method('PUT')
                    <label class="block text-xs font-semibold text-slate-600" for="digital-background-style">Gaya latar</label>
                    <select id="digital-background-style" name="digital_background_style" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="soft-grid" @selected(($map->digital_background_style ?? 'plain') === 'soft-grid')>Grid lembut</option>
                        <option value="plain" @selected(($map->digital_background_style ?? '') === 'plain')>Putih polos</option>
                        <option value="blueprint" @selected(($map->digital_background_style ?? '') === 'blueprint')>Blueprint biru</option>
                        <option value="paper" @selected(($map->digital_background_style ?? '') === 'paper')>Kertas hangat</option>
                        <option value="image" @selected(($map->digital_background_style ?? '') === 'image')>Gambar latar sendiri</option>
                    </select>
                    <label class="block text-xs font-semibold text-slate-600" for="digital-background-image">Unggah gambar (JPG, PNG, WEBP · maks. 8 MB)</label>
                    <input id="digital-background-image" type="file" name="background_image" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700">
                    @if ($map->digital_background_image)
                        <label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="remove_background_image" value="1"> Hapus gambar latar tersimpan</label>
                        <p class="text-[11px] text-emerald-700">Gambar latar sudah tersimpan.</p>
                    @endif
                    <button type="submit" class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">Terapkan Latar</button>
                </form>
                @if ($errors->has('background_image'))
                    <p class="mt-2 text-xs text-red-600">{{ $errors->first('background_image') }}</p>
                @endif
            </div>

            {{-- Status --}}
            <div class="mt-8 p-4 rounded-xl bg-gray-50 border">
                <p class="text-sm font-semibold text-gray-700">
                    Status
                </p>

                <p id="editor-status" class="text-sm text-gray-500 mt-1">
                    Pilih tool untuk mulai.
                </p>
            </div>

        </aside>


        {{-- Canvas --}}
        <main class="bg-white rounded-2xl border shadow-sm p-5">

            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-lg font-bold text-gray-800">
                        Denah Sekolah
                    </h2>

                    <p class="text-sm text-gray-500">
                        Atur posisi ruangan dan elemen denah sekolah.
                    </p>
                </div>

                <div class="text-xs text-gray-400">
                    Denah sekolah · Tampilan interaktif
                </div>
            </div>
            <div class="mb-4 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-xs text-blue-800">
                Pengelolaan versi denah dan pemeriksaan geometri tersedia di
                <a href="{{ route('admin.maps.index') }}#map-{{ $map->id }}" class="font-bold underline">Kelola Denah</a>.
                Kanvas di sini tetap digunakan untuk menggambar dan mengatur posisi objek.
            </div>

            {{-- Kontrol editor: pencarian, lantai, zoom, dan snap --}}
            <div class="mb-4 space-y-3">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div class="flex min-w-[240px] flex-1 items-end gap-2">
                        <label class="min-w-0 flex-1">
                            <span class="mb-1 block text-xs font-semibold text-gray-500">Cari ruang atau fasilitas</span>
                            <input
                                id="digital-room-search"
                                type="search"
                                placeholder="Nama ruang, kode, atau fasilitas..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                            >
                        </label>
                        <button id="digital-room-search-button" type="button" class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700">Cari</button>
                    </div>

                    <div class="flex flex-wrap items-end gap-2">
                        <label>
                            <span class="mb-1 block text-xs font-semibold text-gray-500">Tampilan lantai</span>
                            <select id="digital-floor-filter" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                                <option value="all" selected>Semua lantai</option>
                                @foreach ($floors as $floor)
                                    <option value="{{ $floor }}">{{ $floor }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div class="flex items-center overflow-hidden rounded-lg border border-gray-300 bg-white">
                            <button id="digital-undo" type="button" title="Undo perubahan terakhir, termasuk penghapusan" disabled class="px-3 py-2 text-xs font-semibold text-gray-400 disabled:cursor-not-allowed">↶ Undo</button>
                            <button id="digital-redo" type="button" title="Redo perubahan terakhir, termasuk penghapusan" disabled class="border-l px-3 py-2 text-xs font-semibold text-gray-400 disabled:cursor-not-allowed">↷ Redo</button>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-600">
                    <span class="font-bold uppercase tracking-wide text-gray-400">Layer</span>
                    <label class="inline-flex items-center gap-1.5"><input class="digital-layer-toggle" type="checkbox" data-layer-toggle="room" checked> Room</label>
                    <label class="inline-flex items-center gap-1.5"><input class="digital-layer-toggle" type="checkbox" data-layer-toggle="wall" checked> Wall</label>
                    <label class="inline-flex items-center gap-1.5"><input class="digital-layer-toggle" type="checkbox" data-layer-toggle="area" checked> Area</label>
                    <label class="inline-flex items-center gap-1.5"><input class="digital-layer-toggle" type="checkbox" data-layer-toggle="opening" checked> Opening</label>
                    <label class="inline-flex items-center gap-1.5"><input class="digital-layer-toggle" type="checkbox" data-layer-toggle="door" checked> Door</label>
                    <span class="mx-1 hidden h-4 border-l sm:inline-block"></span>
                    <label class="inline-flex items-center gap-1.5"><input id="digital-snap-toggle" type="checkbox" checked> Snap grid 25</label>
                    <label class="inline-flex items-center gap-1.5"><input id="toggle-legacy-rooms" type="checkbox" checked> Tampilkan Room belum digital</label>
                </div>
                <p class="text-xs text-gray-400">Zoom dengan tombol − / + di kanan bawah. Geser denah: tahan Space lalu drag. Undo/Redo: Ctrl + Z / Ctrl + Y (termasuk penghapusan). Tampilan awal memperlihatkan seluruh lantai.</p>
            </div>


            <div
                id="digital-map-container"
                class="w-full overflow-auto rounded-xl border bg-gray-50"
            >
                @php
                    $digitalBackgroundStyle = in_array($map->digital_background_style ?? 'plain', ['soft-grid', 'plain', 'blueprint', 'paper', 'image'], true)
                        ? ($map->digital_background_style ?? 'plain') : 'soft-grid';
                    $digitalBackgroundBase = match ($digitalBackgroundStyle) {
                        'plain' => '#ffffff',
                        'blueprint' => '#edf4ff',
                        'paper' => '#fbf7ef',
                        default => '#f8fafc',
                    };
                    $digitalBackgroundMinor = match ($digitalBackgroundStyle) {
                        'blueprint' => '#d9e6f8',
                        'paper' => '#eee6d8',
                        default => '#e7edf5',
                    };
                    $digitalBackgroundMajor = match ($digitalBackgroundStyle) {
                        'blueprint' => '#c6d8f0',
                        'paper' => '#e4dac9',
                        default => '#d9e2ee',
                    };
                @endphp
                <svg
                    id="digital-map"
                    viewBox="0 0 1200 700"
                    width="1200"
                    height="700"
                    xmlns="http://www.w3.org/2000/svg"
                    class="block mx-auto"
                >

                    {{-- Background bersama: style dan gambar latar juga dipakai Mode Pengunjung. --}}
                    <rect x="0" y="0" width="1200" height="700" fill="{{ $digitalBackgroundBase }}" data-canvas-background="true" />
                    @if ($digitalBackgroundStyle === 'image' && $map->digital_background_image)
                        <image href="{{ asset('storage/' . $map->digital_background_image) }}" x="0" y="0" width="1200" height="700" preserveAspectRatio="xMidYMid slice" opacity="0.24" pointer-events="none" data-canvas-background="true" />
                    @endif
                    @if (in_array($digitalBackgroundStyle, ['soft-grid', 'blueprint', 'paper'], true))
                        <defs>
                            <pattern id="minor-grid" width="25" height="25" patternUnits="userSpaceOnUse">
                                <path d="M 25 0 L 0 0 0 25" fill="none" stroke="{{ $digitalBackgroundMinor }}" stroke-width="0.75" />
                            </pattern>
                            <pattern id="major-grid" width="125" height="125" patternUnits="userSpaceOnUse">
                                <rect width="125" height="125" fill="url(#minor-grid)" />
                                <path d="M 125 0 L 0 0 0 125" fill="none" stroke="{{ $digitalBackgroundMajor }}" stroke-width="1" />
                            </pattern>
                        </defs>
                        <rect x="0" y="0" width="1200" height="700" fill="url(#major-grid)" data-canvas-background="true" />
                    @endif

                    {{-- Legacy rooms --}}
                    <g id="rooms-layer">
                        @foreach ($legacyRooms as $room)
                            @if (
                                is_numeric($room->x) && is_numeric($room->y) &&
                                is_numeric($room->width) && is_numeric($room->height) &&
                                (float) $room->width > 0 && (float) $room->height > 0
                            )
                                @php
                                    $x = ((float) $room->x / 100) * 1200;
                                    $y = ((float) $room->y / 100) * 700;
                                    $width = ((float) $room->width / 100) * 1200;
                                    $height = ((float) $room->height / 100) * 700;
                                    $roomSearchText = strtolower(($room->name ?? '') . ' ' . ($room->code ?? '') . ' ' . ($room->function ?? ''));
                                    $isOutdoorArea = preg_match('/lapangan|parkir|taman|halaman|gerbang|tugu|basket|upacara|pos\s*satpam|padmasana|sepeda/i', $roomSearchText) === 1;
                                @endphp

                                <g
                                    class="legacy-room {{ $isOutdoorArea ? 'legacy-area-room' : 'legacy-indoor-room' }}"
                                    data-layer="room"
                                    data-floor="{{ $room->floor ?? 'Lantai 1' }}"
                                    data-room-id="{{ $room->id }}"
                                    data-room-name="{{ $room->name }}"
                                >
                                <rect
                                    x="{{ $x }}"
                                    y="{{ $y }}"
                                    width="{{ max($width, 20) }}"
                                    height="{{ max($height, 20) }}"
                                    rx="3"
                                    fill="#e2e8f0"
                                    fill-opacity="0.24"
                                    stroke="#94a3b8"
                                    stroke-width="1.25"
                                    stroke-dasharray="5 4"
                                />

                                <text
                                    x="{{ $x + max($width, 20) / 2 }}"
                                    y="{{ $y + max($height, 20) / 2 }}"
                                    font-size="11"
                                    font-weight="600"
                                    fill="#64748b"
                                    pointer-events="none"
                                >
                                    {{ $room->code ?? $room->name }}
                                </text>
                                </g>
                            @endif
                        @endforeach
                    </g>


                    {{-- Saved digital elements --}}
                    <g id="elements-layer">
                        @foreach ($elements as $element)

                            @if ($element->type === 'room')
                                <g
                                    class="saved-digital-room digital-room-element bulk-map-selectable"
                                    data-bulk-type="map_element"
                                    data-bulk-id="{{ $element->id }}"
                                    data-element-id="{{ $element->id }}"
                                    data-room-id="{{ $element->room_id }}"
                                    data-room-name="{{ $element->name }}"
                                    data-floor="{{ $element->room?->floor ?? ($element->floor ?? 'Lantai 1') }}"
                                    data-layer="room"
                                >
                                    <rect
                                        x="{{ $element->x ?? 0 }}"
                                        y="{{ $element->y ?? 0 }}"
                                        width="{{ $element->width ?? 100 }}"
                                        height="{{ $element->height ?? 60 }}"
                                        rx="4"
                                        fill="#bfdbfe"
                                        stroke="#2563eb"
                                        stroke-width="2"
                                        style="fill:#bfdbfe !important;fill-opacity:.86;stroke:#2563eb !important;stroke-width:2"
                                    />

                                    <text
                                        x="{{ ($element->x ?? 0) + ($element->width ?? 100) / 2 }}"
                                        y="{{ ($element->y ?? 0) + ($element->height ?? 60) / 2 }}"
                                        font-size="12"
                                        font-weight="600"
                                        fill="#334155"
                                        pointer-events="none"
                                    >
                                        {{ $element->room?->code ?: ($element->room?->name ?? $element->name) }}
                                    </text>
                                </g>
                            @endif

                            @if (
                                $element->type === 'wall' &&
                                is_array($element->points) &&
                                count($element->points) >= 2
                            )
                                @if (count($element->points) >= 3)
                                    <polygon
                                        class="saved-digital-wall bulk-map-selectable"
                                        data-layer="wall"
                                        data-floor="{{ $element->floor ?? 'Lantai 1' }}"
                                        data-bulk-type="map_element"
                                        data-bulk-id="{{ $element->id }}"
                                        data-element-id="{{ $element->id }}"
                                        points="@foreach ($element->points as $point){{ $point[0] }},{{ $point[1] }} @endforeach"
                                        fill="{{ $element->fill ?? '#374151' }}"
                                        stroke="{{ $element->stroke ?? '#111827' }}"
                                        stroke-width="{{ min((float) ($element->stroke_width ?? 3.5), 3.5) }}"
                                    />
                                @else
                                    @php
                                        $p1 = $element->points[0];
                                        $p2 = $element->points[1];
                                    @endphp

                                    <line
                                        class="saved-digital-wall bulk-map-selectable"
                                        data-layer="wall"
                                        data-floor="{{ $element->floor ?? 'Lantai 1' }}"
                                        data-bulk-type="map_element"
                                        data-bulk-id="{{ $element->id }}"
                                        data-element-id="{{ $element->id }}"
                                        x1="{{ $p1[0] }}"
                                        y1="{{ $p1[1] }}"
                                        x2="{{ $p2[0] }}"
                                        y2="{{ $p2[1] }}"
                                        stroke="{{ $element->stroke ?? '#374151' }}"
                                        stroke-width="{{ min((float) ($element->stroke_width ?? 3.5), 3.5) }}"
                                        stroke-linecap="round"
                                    />
                                @endif
                            @endif

                            @if (
                                $element->type === 'area' &&
                                is_array($element->points) &&
                                count($element->points) >= 3
                            )
                                <polygon
                                    class="saved-digital-area"
                                    data-layer="area"
                                    data-floor="{{ $element->floor ?? 'Lantai 1' }}"
                                    data-element-id="{{ $element->id }}"
                                    points="@foreach ($element->points as $point){{ $point[0] }},{{ $point[1] }} @endforeach"
                                    fill="{{ $element->fill ?? 'rgba(34, 197, 94, 0.16)' }}"
                                    stroke="{{ $element->stroke ?? '#159957' }}"
                                    stroke-width="{{ min((float) ($element->stroke_width ?? 2), 3.5) }}"
                                    stroke-dasharray="8 5"
                                />
                            @endif

                            @if (
                                in_array($element->type, ['corridor', 'stairs', 'facility', 'label'], true) &&
                                $element->x !== null && $element->y !== null
                            )
                                @php
                                    $displayName = (string) ($element->name ?? data_get($element->metadata, 'label', ''));
                                    $displayText = strtolower($displayName . ' ' . (string) data_get($element->metadata, 'description', ''));
                                    $isOutdoorFacility = preg_match('/lapangan|parkir|taman|halaman|gerbang|tugu|basket|upacara|pos\s*satpam|padmasana|sepeda/i', $displayText) === 1;
                                    $displayClass = match ($element->type) {
                                        'facility' => $isOutdoorFacility ? 'saved-digital-facility saved-digital-facility-outdoor' : 'saved-digital-facility saved-digital-facility-indoor',
                                        'corridor' => 'saved-digital-corridor',
                                        'stairs' => 'saved-digital-stairs',
                                        default => 'saved-digital-label',
                                    };
                                @endphp
                                <g class="{{ $displayClass }}" data-layer="{{ $element->type }}" data-floor="{{ $element->floor ?? 'Lantai 1' }}">
                                    @if ($element->type !== 'label')
                                        <rect
                                            x="{{ $element->x }}" y="{{ $element->y }}"
                                            width="{{ $element->width ?? 80 }}" height="{{ $element->height ?? 40 }}"
                                            rx="4"
                                        />
                                    @endif
                                    @if ($displayName !== '')
                                        <text
                                            x="{{ $element->x + (($element->width ?? 80) / 2) }}"
                                            y="{{ $element->y + (($element->height ?? 40) / 2) }}"
                                            text-anchor="middle" dominant-baseline="central" font-size="11"
                                        >{{ $displayName }}</text>
                                    @endif
                                </g>
                            @endif

                        @endforeach

                        {{-- Persisted openings: door/gate memakai simbol pintu yang sama dengan Mode Pengunjung. --}}
                        @foreach ($openings as $opening)
                            @php
                                $openingType = strtolower((string) ($opening->type ?? 'door'));
                                $isDoorSymbol = true; // Semua Opening memakai simbol pintu/bukaan, bukan garis hijau polos.
                                $hasOpeningEndpoints = is_numeric($opening->x1) && is_numeric($opening->y1) && is_numeric($opening->x2) && is_numeric($opening->y2);
                                $openingSide = strtolower((string) ($opening->side ?? 'top'));
                                if ($hasOpeningEndpoints) {
                                    $openingX1 = (float) $opening->x1 * 12;
                                    $openingY1 = (float) $opening->y1 * 7;
                                    $openingX2 = (float) $opening->x2 * 12;
                                    $openingY2 = (float) $opening->y2 * 7;
                                } elseif (is_numeric($opening->x) && is_numeric($opening->y)) {
                                    $openingCenterX = (float) $opening->x * 12;
                                    $openingCenterY = (float) $opening->y * 7;
                                    $openingSpanX = max(8, (float) ($opening->width ?? 2) * 12);
                                    $openingSpanY = max(8, (float) ($opening->height ?? 2) * 7);
                                    if (in_array($openingSide, ['left', 'right'], true)) {
                                        $openingX1 = $openingX2 = $openingCenterX;
                                        $openingY1 = $openingCenterY - ($openingSpanY / 2);
                                        $openingY2 = $openingCenterY + ($openingSpanY / 2);
                                    } else {
                                        $openingX1 = $openingCenterX - ($openingSpanX / 2);
                                        $openingX2 = $openingCenterX + ($openingSpanX / 2);
                                        $openingY1 = $openingY2 = $openingCenterY;
                                    }
                                } else {
                                    $openingX1 = $openingY1 = $openingX2 = $openingY2 = null;
                                }
                                if ($openingX1 !== null) {
                                    $doorDx = $openingX2 - $openingX1;
                                    $doorDy = $openingY2 - $openingY1;
                                    $doorLength = max(9, hypot($doorDx, $doorDy));
                                    $doorPerpX = -$doorDy / $doorLength;
                                    $doorPerpY = $doorDx / $doorLength;
                                    if (abs($doorDx) >= abs($doorDy)) {
                                        $wantPositive = $openingSide === 'bottom';
                                        $normalSign = (($doorPerpY >= 0) === $wantPositive) ? 1 : -1;
                                    } else {
                                        $wantPositive = $openingSide === 'right';
                                        $normalSign = (($doorPerpX >= 0) === $wantPositive) ? 1 : -1;
                                    }
                                    $doorNormalX = $doorPerpX * $normalSign;
                                    $doorNormalY = $doorPerpY * $normalSign;
                                    if (strtolower((string) ($opening->swing ?? '')) === 'out') {
                                        $doorNormalX *= -1;
                                        $doorNormalY *= -1;
                                    }
                                    $openingRotateX = (($openingX1 + $openingX2) / 2) + ($doorNormalX * ($doorLength + 12));
                                    $openingRotateY = (($openingY1 + $openingY2) / 2) + ($doorNormalY * ($doorLength + 12));
                                    $doorLeafX = $openingX1 + ($doorNormalX * $doorLength);
                                    $doorLeafY = $openingY1 + ($doorNormalY * $doorLength);
                                    $doorCross = ($doorDx * ($doorLeafY - $openingY1)) - ($doorDy * ($doorLeafX - $openingX1));
                                    $doorSweep = $doorCross >= 0 ? 1 : 0;
                                    $doorArc = 'M ' . $openingX2 . ' ' . $openingY2 . ' A ' . $doorLength . ' ' . $doorLength . ' 0 0 ' . $doorSweep . ' ' . $doorLeafX . ' ' . $doorLeafY;
                                }
                            @endphp
                            @if ($openingX1 !== null)
                                @if ($isDoorSymbol)
                                    <g class="map-door-symbol {{ $openingType === 'opening' ? 'is-opening' : '' }} bulk-map-selectable"
                                       data-layer="door" data-floor="{{ $opening->room?->floor ?? 'Lantai 1' }}"
                                       data-bulk-type="opening" data-bulk-id="{{ $opening->id }}"
                                       data-type="{{ $openingType }}" data-side="{{ $openingSide }}" data-swing="{{ strtolower((string) ($opening->swing ?? 'in')) }}"
                                       data-x1="{{ $opening->x1 ?? ($openingX1 / 12) }}" data-y1="{{ $opening->y1 ?? ($openingY1 / 7) }}"
                                       data-x2="{{ $opening->x2 ?? ($openingX2 / 12) }}" data-y2="{{ $opening->y2 ?? ($openingY2 / 7) }}"
                                       data-rotatable="1"
                                       data-update-url="{{ route('admin.maps.openings.update', [$map, $opening]) }}"
                                       aria-label="{{ $openingType === 'gate' ? 'Gerbang' : ($openingType === 'opening' ? 'Bukaan' : 'Pintu') }} #{{ $opening->id }}">
                                        <title>{{ $openingType === 'gate' ? 'Gerbang' : ($openingType === 'opening' ? 'Bukaan' : 'Pintu') }}{{ $opening->room?->name ? ' — ' . $opening->room->name : '' }}</title>
                                        <line class="map-door-gap" x1="{{ $openingX1 }}" y1="{{ $openingY1 }}" x2="{{ $openingX2 }}" y2="{{ $openingY2 }}" />
                                        <path class="map-door-arc" d="{{ $doorArc }}" />
                                        <line class="map-door-leaf" x1="{{ $openingX1 }}" y1="{{ $openingY1 }}" x2="{{ $doorLeafX }}" y2="{{ $doorLeafY }}" />
                                        <circle class="map-door-handle" cx="{{ $doorLeafX }}" cy="{{ $doorLeafY }}" r="2.2" />
                                        <line class="map-door-hitarea" x1="{{ $openingX1 }}" y1="{{ $openingY1 }}" x2="{{ $openingX2 }}" y2="{{ $openingY2 }}" />
                                        <circle class="gate-rotate-handle" cx="{{ $openingRotateX }}" cy="{{ $openingRotateY }}" r="5">
                                            <title>Tarik titik ini untuk memutar bukaan</title>
                                        </circle>
                                    </g>
                                @else
                                    <line class="saved-opening bulk-map-selectable"
                                          data-layer="opening" data-floor="{{ $opening->room?->floor ?? 'Lantai 1' }}"
                                          data-bulk-type="opening" data-bulk-id="{{ $opening->id }}"
                                          x1="{{ $openingX1 }}" y1="{{ $openingY1 }}" x2="{{ $openingX2 }}" y2="{{ $openingY2 }}"
                                          aria-label="Opening #{{ $opening->id }}" />
                                @endif
                            @endif
                        @endforeach

                        {{-- Data dari tabel doors lama memakai simbol pintu yang identik. --}}
                        @foreach ($doors as $door)
                            @php
                                $doorX1 = (float) $door->x1 * 12;
                                $doorY1 = (float) $door->y1 * 7;
                                $doorX2 = (float) $door->x2 * 12;
                                $doorY2 = (float) $door->y2 * 7;
                                $doorDx = $doorX2 - $doorX1;
                                $doorDy = $doorY2 - $doorY1;
                                $doorLength = max(9, hypot($doorDx, $doorDy));
                                $doorSide = strtolower((string) ($door->side ?? 'top'));
                                $doorPerpX = -$doorDy / $doorLength;
                                $doorPerpY = $doorDx / $doorLength;
                                if (abs($doorDx) >= abs($doorDy)) {
                                    $wantPositive = $doorSide === 'bottom';
                                    $normalSign = (($doorPerpY >= 0) === $wantPositive) ? 1 : -1;
                                } else {
                                    $wantPositive = $doorSide === 'right';
                                    $normalSign = (($doorPerpX >= 0) === $wantPositive) ? 1 : -1;
                                }
                                $doorNormalX = $doorPerpX * $normalSign;
                                $doorNormalY = $doorPerpY * $normalSign;
                                if (strtolower((string) ($door->swing ?? '')) === 'out') {
                                    $doorNormalX *= -1;
                                    $doorNormalY *= -1;
                                }
                                $doorRotateX = (($doorX1 + $doorX2) / 2) + ($doorNormalX * ($doorLength + 12));
                                $doorRotateY = (($doorY1 + $doorY2) / 2) + ($doorNormalY * ($doorLength + 12));
                                $doorLeafX = $doorX1 + ($doorNormalX * $doorLength);
                                $doorLeafY = $doorY1 + ($doorNormalY * $doorLength);
                                $doorCross = ($doorDx * ($doorLeafY - $doorY1)) - ($doorDy * ($doorLeafX - $doorX1));
                                $doorSweep = $doorCross >= 0 ? 1 : 0;
                                $doorArc = 'M ' . $doorX2 . ' ' . $doorY2 . ' A ' . $doorLength . ' ' . $doorLength . ' 0 0 ' . $doorSweep . ' ' . $doorLeafX . ' ' . $doorLeafY;
                            @endphp
                            <g class="map-door-symbol bulk-map-selectable"
                               data-layer="door" data-floor="{{ $door->room?->floor ?? 'Lantai 1' }}"
                               data-bulk-type="door" data-bulk-id="{{ $door->id }}"
                               data-type="{{ strtolower((string) ($door->type ?? 'door')) }}" data-side="{{ $doorSide }}" data-swing="in"
                               data-x1="{{ $door->x1 }}" data-y1="{{ $door->y1 }}" data-x2="{{ $door->x2 }}" data-y2="{{ $door->y2 }}"
                               data-rotatable="1"
                               data-update-url="{{ route('admin.maps.doors.update', [$map, $door]) }}"
                               aria-label="{{ strtolower((string) ($door->type ?? 'door')) === 'gate' ? 'Gerbang' : 'Pintu' }} #{{ $door->id }}">
                                <title>Pintu{{ $door->room?->name ? ' — ' . $door->room->name : '' }}</title>
                                <line class="map-door-gap" x1="{{ $doorX1 }}" y1="{{ $doorY1 }}" x2="{{ $doorX2 }}" y2="{{ $doorY2 }}" />
                                <path class="map-door-arc" d="{{ $doorArc }}" />
                                <line class="map-door-leaf" x1="{{ $doorX1 }}" y1="{{ $doorY1 }}" x2="{{ $doorLeafX }}" y2="{{ $doorLeafY }}" />
                                <circle class="map-door-handle" cx="{{ $doorLeafX }}" cy="{{ $doorLeafY }}" r="2.2" />
                                <line class="map-door-hitarea" x1="{{ $doorX1 }}" y1="{{ $doorY1 }}" x2="{{ $doorX2 }}" y2="{{ $doorY2 }}" />
                                <circle class="gate-rotate-handle" cx="{{ $doorRotateX }}" cy="{{ $doorRotateY }}" r="5">
                                    <title>Tarik titik ini untuk memutar pintu/gerbang</title>
                                </circle>
                            </g>
                        @endforeach
                    </g>

                    {{-- Temporary drawing --}}
                    <g id="drawing-layer"></g>

                </svg>
                <div id="bulk-map-toolbar" class="hidden bulk-map-toolbar" role="toolbar" aria-label="Aksi item terpilih">
                    <button type="button" id="bulk-map-delete" aria-label="Hapus item terpilih" title="Hapus pilihan">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>
                    </button>
                    <button type="button" id="bulk-map-clear" data-bulk-action="clear" aria-label="Batalkan semua pilihan" title="Batal pilih">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="digital-zoom-controls" role="group" aria-label="Kontrol zoom denah">
                    <button id="digital-zoom-out" type="button" title="Perkecil" aria-label="Perkecil">−</button>
                    <span id="digital-zoom-level">100%</span>
                    <button id="digital-zoom-in" type="button" title="Perbesar" aria-label="Perbesar">+</button>
                    <button id="digital-zoom-reset" type="button" title="Pas seluruh lantai" aria-label="Pas seluruh lantai">↺</button>
                </div>
            </div>

            {{-- Legend --}}
            <div class="mt-3 flex flex-wrap gap-4 text-sm text-gray-600">
                <div class="flex items-center gap-2"><span class="h-4 w-4 rounded border-2 border-blue-600 bg-blue-200"></span> Room digital</div>
                <div class="flex items-center gap-2"><span class="h-4 w-4 rounded border-2 border-blue-400 border-dashed bg-blue-100"></span> Room belum digital</div>
                <div class="flex items-center gap-2"><span class="h-4 w-4 rounded border-2 border-green-600 bg-green-200"></span> Area luar</div>
                <div class="flex items-center gap-2"><span class="h-1 w-5 rounded bg-gray-700"></span> Wall</div>
                <div class="flex items-center gap-2"><svg viewBox="0 0 28 18" width="25" height="17" aria-hidden="true"><path d="M3 15 A12 12 0 0 1 15 3" fill="none" stroke="#159957" stroke-width="1.5" stroke-dasharray="2 2.5"/><path d="M3 15V3" stroke="#159957" stroke-width="2.2" stroke-linecap="round"/><path d="M3 15H15" stroke="#fff" stroke-width="4"/></svg> Bukaan</div>
                <div class="flex items-center gap-2"><svg viewBox="0 0 28 18" width="25" height="17" aria-hidden="true"><path d="M3 15 A12 12 0 0 1 15 3" fill="none" stroke="#1682c4" stroke-width="1.5" stroke-dasharray="2 2.5"/><path d="M3 15V3" stroke="#1f456c" stroke-width="2.2" stroke-linecap="round"/><path d="M3 15H15" stroke="#fff" stroke-width="4"/></svg> Door</div>
            </div>

        </main>
    </div>
</div>


<script>
    const svg = document.getElementById('digital-map');
    const status = document.getElementById('editor-status');
    const tools = document.querySelectorAll('.digital-tool');


    const roomToolPanel = document.getElementById('room-tool-panel');
    const roomSelect = document.getElementById('room-select');
    const saveRoomButton = document.getElementById('save-room-button');

    const drawingLayer = document.getElementById('drawing-layer');
    const elementsLayer = document.getElementById('elements-layer');
    const mapContainer = document.getElementById('digital-map-container');
    const legacyRoomsToggle = document.getElementById('toggle-legacy-rooms');
    const floorFilter = document.getElementById('digital-floor-filter');
    const roomSearchInput = document.getElementById('digital-room-search');
    const roomSearchButton = document.getElementById('digital-room-search-button');
    const snapToggle = document.getElementById('digital-snap-toggle');
    const zoomLevel = document.getElementById('digital-zoom-level');
    const undoButton = document.getElementById('digital-undo');
    const redoButton = document.getElementById('digital-redo');
    const wallToolPanel = document.getElementById('wall-tool-panel');
    const wallWidthInput = document.getElementById('wall-width');
    const saveWallButton = document.getElementById('save-wall-button');

    let activeTool = null;
    let isDrawing = false;
    let startPoint = null;
    let temporaryRect = null;
    let pendingRoom = null;
    let selectedDigitalRoom = null;
    let interaction = null;

    const bulkMapSelection = new Map();
    const bulkMapToolbar = document.getElementById('bulk-map-toolbar');
    const bulkMapDelete = document.getElementById('bulk-map-delete');
    const bulkMapClear = document.getElementById('bulk-map-clear');
    const selectToolButton = document.getElementById('select-tool');
    let gateRotationInteraction = null;

    function bulkMapKey(type, id) { return `${type}:${Number(id)}`; }

    function positionBulkMapToolbar(event = null, fallbackElement = null) {
        if (!bulkMapToolbar || !mapContainer) return;
        const containerRect = mapContainer.getBoundingClientRect();
        let clientX = Number.isFinite(event?.clientX) ? event.clientX : null;
        let clientY = Number.isFinite(event?.clientY) ? event.clientY : null;

        if ((clientX === null || clientY === null) && fallbackElement) {
            const rect = fallbackElement.getBoundingClientRect();
            clientX = rect.left + rect.width / 2;
            clientY = rect.top + rect.height / 2;
        }
        if (clientX === null || clientY === null) return;

        const width = bulkMapToolbar.offsetWidth || 84;
        const height = bulkMapToolbar.offsetHeight || 44;
        const multiOffset = bulkMapSelection.size > 1 ? 24 : 0;
        const margin = 8;
        const left = Math.max(width / 2 + margin, Math.min(
            containerRect.width - width / 2 - margin,
            clientX - containerRect.left + multiOffset
        ));
        let top = clientY - containerRect.top - (bulkMapSelection.size > 1 ? 18 : 8);

        if (top < height + margin) {
            top = Math.min(containerRect.height - height - margin, clientY - containerRect.top + 12);
            bulkMapToolbar.style.transform = 'translate(-50%, 0)';
        } else {
            bulkMapToolbar.style.transform = 'translate(-50%, -115%)';
        }

        bulkMapToolbar.style.left = `${left}px`;
        bulkMapToolbar.style.top = `${Math.max(margin, top)}px`;
    }

    function refreshBulkMapSelection(event = null, fallbackElement = null) {
        if (!bulkMapSelection.size) {
            bulkMapToolbar?.classList.add('hidden');
        } else {
            bulkMapToolbar?.classList.remove('hidden');
            positionBulkMapToolbar(event, fallbackElement);
        }

        document.querySelectorAll('.bulk-map-selectable').forEach(element => {
            const key = bulkMapKey(element.dataset.bulkType, element.dataset.bulkId);
            element.classList.toggle('bulk-map-selected', bulkMapSelection.has(key));
        });
    }

    function selectBulkMapElement(element, additive = false, event = null) {
        if (activeTool !== null) return;
        const type = element?.dataset.bulkType;
        const id = Number(element?.dataset.bulkId);
        if (!type || !Number.isInteger(id) || id < 1) return;

        clearDigitalSelection();
        const key = bulkMapKey(type, id);
        if (additive) {
            if (bulkMapSelection.has(key)) bulkMapSelection.delete(key);
            else bulkMapSelection.set(key, { type, id, elementType: element.dataset.elementType || '' });
        } else {
            bulkMapSelection.clear();
            bulkMapSelection.set(key, { type, id, elementType: element.dataset.elementType || '' });
        }
        refreshBulkMapSelection(event, element);
        if (element.dataset.rotatable === '1') {
            const label = element.dataset.type === 'gate' ? 'Gerbang' : (element.dataset.type === 'opening' ? 'Bukaan' : 'Pintu');
            status.textContent = `${label} dipilih. Tarik titik biru pada simbol untuk memutar posisinya.`;
        }
    }

    function clearAllDigitalSelections() {
        bulkMapSelection.clear();
        clearDigitalSelection();
        refreshBulkMapSelection();
    }

    bulkMapClear?.addEventListener('click', () => {
        clearAllDigitalSelections();
        status.textContent = 'Pilihan dibatalkan.';
    });

    const deleteIconMarkup = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>';

    bulkMapDelete?.addEventListener('click', async () => {
        const items = Array.from(bulkMapSelection.values()).map(({ type, id }) => ({ type, id }));
        if (!items.length) return;
        if (!window.confirm(`Yakin ingin menghapus ${items.length} elemen terpilih? Elemen terkait yang tidak dipilih tidak ikut dihapus.`)) return;
        bulkMapDelete.disabled = true;
        try {
            const result = await requestBulkMapDelete(items);
            if (!result.undo_token) throw new Error('Penghapusan berhasil, tetapi token Undo tidak diterima server.');

            pushRoomGeometryHistory({ kind: 'bulk-delete', items, undoToken: result.undo_token, undone: false });
            items.forEach(item => {
                document.querySelectorAll('.bulk-map-selectable').forEach(node => {
                    if (node.dataset.bulkType === item.type && Number(node.dataset.bulkId) === Number(item.id)) node.remove();
                });
            });

            clearAllDigitalSelections();
            if (selectedDigitalRoom && !selectedDigitalRoom.isConnected) selectedDigitalRoom = null;
            status.textContent = result.message || 'Objek berhasil dihapus. Tekan Undo untuk memulihkan.';
        } catch (error) {
            alert(error.message || 'Gagal menghapus pilihan.');
        } finally {
            bulkMapDelete.disabled = false;
            bulkMapDelete.innerHTML = deleteIconMarkup;
        }
    });

    async function requestBulkMapDelete(items) {
        const response = await fetch('{{ route('admin.maps.bulk-elements.destroy', $map) }}', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json', 'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ items })
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Penghapusan gagal.');
        return result;
    }

    async function requestBulkMapRestore(undoToken) {
        const response = await fetch('{{ route('admin.maps.bulk-elements.restore', $map) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json', 'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ undo_token: undoToken })
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Pemulihan penghapusan gagal.');
        return result;
    }

    function bindBulkMapSelectable(element) {
        if (!element || element.dataset.bulkSelectionBound === '1') return;
        element.dataset.bulkSelectionBound = '1';
        if (element.dataset.bulkType === 'map_element') {
            element.dataset.elementType = element.classList.contains('saved-digital-wall') ? 'wall' : 'room';
        }
        if (element.classList.contains('saved-digital-room')) return;

        element.addEventListener('pointerdown', event => {
            if (activeTool !== null || event.target.closest('.gate-rotate-handle')) return;
            event.preventDefault();
            event.stopPropagation();
            selectBulkMapElement(element, event.ctrlKey || event.metaKey, event);
        });
    }

    document.querySelectorAll('.bulk-map-selectable').forEach(bindBulkMapSelectable);
    document.querySelectorAll('.map-door-symbol[data-rotatable="1"]').forEach(bindGateRotation);

    function rawSvgPoint(event) {
        const point = svg.createSVGPoint();
        point.x = event.clientX;
        point.y = event.clientY;
        const matrix = svg.getScreenCTM();
        if (!matrix) return null;
        const transformed = point.matrixTransform(matrix.inverse());
        return { x: transformed.x, y: transformed.y };
    }

    function getDoorNormal(dx, dy, side = 'top', swing = 'in') {
        const length = Math.max(0.001, Math.hypot(dx, dy));
        let nx = -dy / length;
        let ny = dx / length;
        if (Math.abs(dx) >= Math.abs(dy)) {
            const wantsPositive = side === 'bottom';
            if ((ny >= 0) !== wantsPositive) { nx *= -1; ny *= -1; }
        } else {
            const wantsPositive = side === 'right';
            if ((nx >= 0) !== wantsPositive) { nx *= -1; ny *= -1; }
        }
        if (swing === 'out') { nx *= -1; ny *= -1; }
        return { x: nx, y: ny, length };
    }

    function paintDoorSymbol(group, x1, y1, x2, y2, side, swing) {
        const dx = x2 - x1;
        const dy = y2 - y1;
        const normal = getDoorNormal(dx, dy, side, swing);
        const length = Math.max(9, normal.length);
        const leafX = x1 + normal.x * length;
        const leafY = y1 + normal.y * length;
        const cross = (dx * (leafY - y1)) - (dy * (leafX - x1));
        const sweep = cross >= 0 ? 1 : 0;
        const arc = `M ${x2} ${y2} A ${length} ${length} 0 0 ${sweep} ${leafX} ${leafY}`;

        const setLine = (selector, ax, ay, bx, by) => {
            const node = group.querySelector(selector);
            if (!node) return;
            node.setAttribute('x1', ax); node.setAttribute('y1', ay);
            node.setAttribute('x2', bx); node.setAttribute('y2', by);
        };
        setLine('.map-door-gap', x1, y1, x2, y2);
        setLine('.map-door-leaf', x1, y1, leafX, leafY);
        setLine('.map-door-hitarea', x1, y1, x2, y2);
        group.querySelector('.map-door-arc')?.setAttribute('d', arc);
        const handle = group.querySelector('.map-door-handle');
        if (handle) { handle.setAttribute('cx', leafX); handle.setAttribute('cy', leafY); }
        const rotateHandle = group.querySelector('.gate-rotate-handle');
        if (rotateHandle) {
            const midX = (x1 + x2) / 2, midY = (y1 + y2) / 2;
            rotateHandle.setAttribute('cx', midX + normal.x * (length + 12));
            rotateHandle.setAttribute('cy', midY + normal.y * (length + 12));
        }
        group.dataset.side = side;
        group.dataset.swing = swing || 'in';
    }

    function bindGateRotation(group) {
        if (!group || group.dataset.rotatable !== '1' || group.dataset.rotationBound === '1') return;
        const handle = group.querySelector('.gate-rotate-handle');
        if (!handle) return;
        group.dataset.rotationBound = '1';
        handle.addEventListener('pointerdown', event => {
            if (activeTool !== null) return;
            event.preventDefault();
            event.stopPropagation();
            const x1 = Number(group.dataset.x1) * 12;
            const y1 = Number(group.dataset.y1) * 7;
            const x2 = Number(group.dataset.x2) * 12;
            const y2 = Number(group.dataset.y2) * 7;
            if (![x1, y1, x2, y2].every(Number.isFinite)) return;
            gateRotationInteraction = {
                group, midX: (x1 + x2) / 2, midY: (y1 + y2) / 2,
                length: Math.max(10, Math.hypot(x2 - x1, y2 - y1)),
                start: { x1, y1, x2, y2, side: group.dataset.side || 'top' },
                swing: group.dataset.swing || 'in',
                pointerId: event.pointerId
            };
            try { svg.setPointerCapture(event.pointerId); } catch (_) {}
            status.textContent = 'Putar gerbang dengan menggeser titik biru di sekitar gerbang.';
        });
    }

    svg.addEventListener('pointermove', event => {
        if (!gateRotationInteraction) return;
        const point = rawSvgPoint(event);
        if (!point) return;
        const state = gateRotationInteraction;
        const vx = point.x - state.midX;
        const vy = point.y - state.midY;
        const distance = Math.hypot(vx, vy);
        if (distance < 3) return;
        let nx = vx / distance;
        let ny = vy / distance;
        if (state.swing === 'out') { nx *= -1; ny *= -1; }
        const tangentX = ny;
        const tangentY = -nx;
        const half = state.length / 2;
        const x1 = state.midX - tangentX * half;
        const y1 = state.midY - tangentY * half;
        const x2 = state.midX + tangentX * half;
        const y2 = state.midY + tangentY * half;
        const dx = x2 - x1, dy = y2 - y1;
        const side = Math.abs(dx) >= Math.abs(dy) ? (ny >= 0 ? 'bottom' : 'top') : (nx >= 0 ? 'right' : 'left');
        state.current = { x1, y1, x2, y2, side };
        paintDoorSymbol(state.group, x1, y1, x2, y2, side, state.swing);
    });

    svg.addEventListener('pointerup', async event => {
        if (!gateRotationInteraction) return;
        const state = gateRotationInteraction;
        gateRotationInteraction = null;
        const final = state.current;
        if (!final) return;
        const group = state.group;
        const endpointData = {
            x1: Number((final.x1 / 12).toFixed(4)), y1: Number((final.y1 / 7).toFixed(4)),
            x2: Number((final.x2 / 12).toFixed(4)), y2: Number((final.y2 / 7).toFixed(4)),
            side: final.side, swing: state.swing, type: group.dataset.type || 'gate'
        };
        const url = group.dataset.updateUrl;
        if (!url) {
            status.textContent = 'URL penyimpanan gerbang tidak ditemukan.';
            return;
        }
        try {
            const response = await fetch(url, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json', 'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify(endpointData)
            });
            const result = await response.json();
            if (!response.ok || result.success === false) throw new Error(result.message || 'Gagal menyimpan rotasi gerbang.');
            group.dataset.x1 = endpointData.x1; group.dataset.y1 = endpointData.y1;
            group.dataset.x2 = endpointData.x2; group.dataset.y2 = endpointData.y2;
            status.textContent = 'Posisi dan arah gerbang berhasil disimpan.';
        } catch (error) {
            paintDoorSymbol(group, state.start.x1, state.start.y1, state.start.x2, state.start.y2, state.start.side, state.swing);
            status.textContent = error.message || 'Gagal menyimpan rotasi gerbang.';
        }
    });

    let isDrawingWall = false;
    let wallStartPoint = null;
    let temporaryWall = null;
    let pendingWall = null;


    /*
    |--------------------------------------------------------------------------
    | Tool selection
    |--------------------------------------------------------------------------
    */

    function setActiveDigitalTool(activeButton) {
        [...tools, selectToolButton].filter(Boolean).forEach(button => {
            button.classList.remove('bg-blue-50', 'border-blue-300', 'text-blue-700', 'is-active');
            button.setAttribute('aria-pressed', button === activeButton ? 'true' : 'false');
            button.style.backgroundColor = '';
            button.style.color = '';
            button.style.borderColor = '';
        });
        if (activeButton) {
            activeButton.classList.add('is-active');
            activeButton.style.backgroundColor = '#eff6ff';
            activeButton.style.color = '#1d4ed8';
            activeButton.style.borderColor = '#bfdbfe';
            activeButton.blur();
        }
    }

    // Mode Select memang aktif saat pertama kali editor dibuka.
    activeTool = null;
    setActiveDigitalTool(selectToolButton);

    tools.forEach(button => {
        button.addEventListener('click', () => {
            clearAllDigitalSelections();
            clearDigitalSelection();
            setActiveDigitalTool(button);
            mapContainer?.classList.add('is-tool-active');
            activeTool = button.dataset.tool;

            if (activeTool === 'room') {
                roomToolPanel.classList.remove('hidden');
                wallToolPanel.classList.add('hidden');

                status.textContent =
                    'Klik dan drag pada canvas untuk membuat Room.';
            } else if (activeTool === 'wall') {
                roomToolPanel.classList.add('hidden');
                wallToolPanel.classList.remove('hidden');

                status.textContent =
                    'Klik dan drag pada canvas untuk membuat Wall.';
            } else {
                roomToolPanel.classList.add('hidden');
                wallToolPanel.classList.add('hidden');

                status.textContent =
                    `Tool "${activeTool}" belum aktif.`;
            }
        });
    });


    /*
    |--------------------------------------------------------------------------
    | Select tool
    |--------------------------------------------------------------------------
    */

    document.getElementById('select-tool').addEventListener('click', () => {
        activeTool = null;
        mapContainer?.classList.remove('is-tool-active');
        clearAllDigitalSelections();

        roomToolPanel.classList.add('hidden');
        wallToolPanel.classList.add('hidden');

        setActiveDigitalTool(selectToolButton);
        clearDigitalSelection();

        status.textContent = 'Mode Select aktif.';
    });


    /*
    |--------------------------------------------------------------------------
    | SVG coordinate
    |--------------------------------------------------------------------------
    */

    function getSvgPoint(event) {
        const point = svg.createSVGPoint();

        point.x = event.clientX;
        point.y = event.clientY;

        const matrix = svg.getScreenCTM();
        const svgPoint = point.matrixTransform(matrix.inverse());

        return {
            x: snapCoordinate(svgPoint.x),
            y: snapCoordinate(svgPoint.y)
        };
    }


    /*
    |--------------------------------------------------------------------------
    | Clear selection
    |--------------------------------------------------------------------------
    */

    function clearDigitalSelection() {
        document.querySelectorAll('.digital-room-element.selected').forEach(room => {
            room.classList.remove('selected');
            room.querySelector('.resize-handle')?.remove();
        });
        selectedDigitalRoom = null;
    }


    /*
    |--------------------------------------------------------------------------
    | Update room visual
    |--------------------------------------------------------------------------
    */

    /**
     * Menata label di dalam batas room. Jika nama terlalu panjang untuk
     * ukuran room, label dipotong secara visual (nama lengkap tetap tersedia
     * melalui tooltip) agar tidak menabrak label room di sebelahnya.
     */
    function fitRoomLabel(textElement, rectElement, label) {
        if (!textElement || !rectElement) return;

        const x = Number(rectElement.getAttribute('x') || 0);
        const y = Number(rectElement.getAttribute('y') || 0);
        const width = Math.max(0, Number(rectElement.getAttribute('width') || 0));
        const height = Math.max(0, Number(rectElement.getAttribute('height') || 0));
        const centerX = x + width / 2;
        const centerY = y + height / 2;
        const fullLabel = String(label || textElement.textContent || '').trim().replace(/\s+/g, ' ');
        if (!fullLabel || width <= 0 || height <= 0) return;

        textElement.setAttribute('font-family', 'Arial, sans-serif');
        textElement.setAttribute('font-weight', '650');
        textElement.setAttribute('text-anchor', 'middle');
        textElement.setAttribute('dominant-baseline', 'central');
        textElement.setAttribute('aria-label', fullLabel);
        textElement.dataset.fullLabel = fullLabel;

        const measure = (value, fontSize) => {
            textElement.setAttribute('font-size', String(fontSize));
            textElement.style.fontSize = `${fontSize}px`;
            textElement.textContent = value;
            return textElement.getComputedTextLength
                ? textElement.getComputedTextLength()
                : value.length * fontSize * 0.56;
        };

        const buildLines = (maxWidth, fontSize) => {
            const output = [];
            let line = '';
            const words = fullLabel.split(' ');

            for (const word of words) {
                // Pecah kata yang panjang agar tidak memaksa keluar dari kotak.
                if (measure(word, fontSize) > maxWidth) {
                    if (line) {
                        output.push(line);
                        line = '';
                    }
                    let chunk = '';
                    for (const character of word) {
                        const next = chunk + character;
                        if (chunk && measure(next, fontSize) > maxWidth) {
                            output.push(chunk);
                            chunk = character;
                        } else {
                            chunk = next;
                        }
                    }
                    line = chunk;
                    continue;
                }

                const candidate = line ? `${line} ${word}` : word;
                if (!line || measure(candidate, fontSize) <= maxWidth) {
                    line = candidate;
                } else {
                    output.push(line);
                    line = word;
                }
            }
            if (line) output.push(line);
            return output;
        };

        const tryLayout = (vertical, minFontSize = 5.5) => {
            const availableWidth = Math.max(5, (vertical ? height : width) - 9);
            const availableHeight = Math.max(5, (vertical ? width : height) - 7);

            for (let fontSize = Math.min(11, availableWidth / 2.5, availableHeight / 1.2); fontSize >= minFontSize; fontSize -= 0.5) {
                const lineHeight = fontSize * 1.12;
                const maxLines = Math.max(1, Math.floor(availableHeight / lineHeight));
                const lines = buildLines(availableWidth, fontSize);
                if (lines.length <= maxLines && lines.every(line => measure(line, fontSize) <= availableWidth + 0.5)) {
                    return { vertical, fontSize, lines, lineHeight };
                }
            }
            return null;
        };

        // Utamakan horizontal. Bila tidak muat pada ukuran yang masih nyaman,
        // putar label 90 derajat; jika ruang tetap sempit, kecilkan font lagi.
        let layout = tryLayout(false, 5.5)
            || tryLayout(true, 5.5)
            || tryLayout(false, 4)
            || tryLayout(true, 4);

        if (!layout) {
            const vertical = height > width;
            const availableWidth = Math.max(5, (vertical ? height : width) - 9);
            const fontSize = 4;
            let shortened = fullLabel;
            while (shortened.length > 1 && measure(`${shortened}…`, fontSize) > availableWidth) {
                shortened = shortened.slice(0, -1).trimEnd();
            }
            layout = {
                vertical,
                fontSize,
                lines: [`${shortened}${shortened.length < fullLabel.length ? '…' : ''}`],
                lineHeight: fontSize * 1.12
            };
        }

        textElement.replaceChildren();
        textElement.setAttribute('font-size', String(layout.fontSize));
        textElement.style.fontSize = `${layout.fontSize}px`;
        textElement.style.fontWeight = '650';
        textElement.setAttribute('x', String(centerX));
        textElement.setAttribute('y', String(centerY));
        textElement.setAttribute('text-anchor', 'middle');
        textElement.setAttribute('dominant-baseline', 'central');
        if (layout.vertical) {
            textElement.setAttribute('transform', `rotate(90 ${centerX} ${centerY})`);
        } else {
            textElement.removeAttribute('transform');
        }

        const firstY = centerY - ((layout.lines.length - 1) * layout.lineHeight) / 2;
        layout.lines.forEach((line, index) => {
            const tspan = document.createElementNS('http://www.w3.org/2000/svg', 'tspan');
            tspan.setAttribute('x', String(centerX));
            tspan.setAttribute('y', String(firstY + index * layout.lineHeight));
            tspan.textContent = line;
            textElement.appendChild(tspan);
        });

        const title = document.createElementNS('http://www.w3.org/2000/svg', 'title');
        title.textContent = fullLabel;
        textElement.appendChild(title);
    }

    function updateDigitalRoomVisual(group, x, y, width, height) {
        const rect = group.querySelector('rect');
        const text = group.querySelector('text');
        const handle = group.querySelector('.resize-handle');

        rect.setAttribute('x', x);
        rect.setAttribute('y', y);
        rect.setAttribute('width', width);
        rect.setAttribute('height', height);

        if (text) {
            fitRoomLabel(text, rect, text.dataset.fullLabel || text.textContent);
        }

        if (handle) {
            handle.setAttribute('cx', Number(x) + Number(width));
            handle.setAttribute('cy', Number(y) + Number(height));
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Select digital room
    |--------------------------------------------------------------------------
    */

    function selectDigitalRoom(group) {
        clearDigitalSelection();

        selectedDigitalRoom = group;
        group.classList.add('selected');

        const rect = group.querySelector('rect');

        const handle = document.createElementNS(
            'http://www.w3.org/2000/svg',
            'circle'
        );

        handle.classList.add('resize-handle');
        handle.setAttribute('r', '7');
        handle.setAttribute('fill', '#2563eb');
        handle.setAttribute('stroke', '#ffffff');
        handle.setAttribute('stroke-width', '2');

        handle.setAttribute(
            'cx',
            Number(rect.getAttribute('x')) +
            Number(rect.getAttribute('width'))
        );

        handle.setAttribute(
            'cy',
            Number(rect.getAttribute('y')) +
            Number(rect.getAttribute('height'))
        );

        group.appendChild(handle);

        status.textContent =
            `${group.dataset.roomName} dipilih — drag untuk memindahkan, handle biru untuk resize.`;
    }


    /*
    |--------------------------------------------------------------------------
    | Undo / Redo untuk perpindahan dan perubahan ukuran Room digital
    |--------------------------------------------------------------------------
    */

    const digitalHistoryStorageKey = 'digital-map-history-{{ $map->id }}';
    let storedDigitalHistory = { entries: [], index: -1 };
    try {
        const saved = JSON.parse(sessionStorage.getItem(digitalHistoryStorageKey) || 'null');
        if (saved && Array.isArray(saved.entries)) {
            storedDigitalHistory = saved;
        }
    } catch (error) {
        console.warn('Riwayat editor sebelumnya tidak dapat dibaca.', error);
    }

    const roomGeometryHistory = storedDigitalHistory.entries;
    let roomGeometryHistoryIndex = Number.isInteger(storedDigitalHistory.index)
        ? Math.max(-1, Math.min(storedDigitalHistory.index, roomGeometryHistory.length - 1))
        : -1;
    let roomGeometryHistoryBusy = false;

    function persistDigitalHistory() {
        try {
            sessionStorage.setItem(digitalHistoryStorageKey, JSON.stringify({
                entries: roomGeometryHistory,
                index: roomGeometryHistoryIndex
            }));
        } catch (error) {
            console.warn('Riwayat editor tidak dapat disimpan di tab ini.', error);
        }
    }

    function refreshRoomGeometryHistoryButtons() {
        if (undoButton) {
            undoButton.disabled = roomGeometryHistoryBusy || roomGeometryHistoryIndex < 0;
            undoButton.classList.toggle('text-gray-400', undoButton.disabled);
            undoButton.classList.toggle('text-gray-700', !undoButton.disabled);
            undoButton.title = 'Undo perubahan terakhir, termasuk penghapusan';
        }
        if (redoButton) {
            redoButton.disabled = roomGeometryHistoryBusy || roomGeometryHistoryIndex >= roomGeometryHistory.length - 1;
            redoButton.classList.toggle('text-gray-400', redoButton.disabled);
            redoButton.classList.toggle('text-gray-700', !redoButton.disabled);
            redoButton.title = 'Redo perubahan terakhir, termasuk penghapusan';
        }
    }

    function pushRoomGeometryHistory(entry) {
        if (!entry.kind) entry.kind = 'room-geometry';
        roomGeometryHistory.splice(roomGeometryHistoryIndex + 1);
        roomGeometryHistory.push(entry);
        if (roomGeometryHistory.length > 50) roomGeometryHistory.shift();
        roomGeometryHistoryIndex = roomGeometryHistory.length - 1;
        persistDigitalHistory();
        refreshRoomGeometryHistoryButtons();
    }

    async function applyRoomGeometryHistory(entry, geometry) {
        const group = document.querySelector(`.saved-digital-room[data-element-id="${entry.elementId}"]`);
        if (!group) {
            status.textContent = 'Room untuk riwayat perubahan tidak ditemukan.';
            return false;
        }

        const rect = group.querySelector('rect');
        const previous = {
            x: Number(rect.getAttribute('x')),
            y: Number(rect.getAttribute('y')),
            width: Number(rect.getAttribute('width')),
            height: Number(rect.getAttribute('height'))
        };

        updateDigitalRoomVisual(group, geometry.x, geometry.y, geometry.width, geometry.height);
        const saved = await saveDigitalRoomGeometry(group, geometry.x, geometry.y, geometry.width, geometry.height);
        if (!saved) {
            updateDigitalRoomVisual(group, previous.x, previous.y, previous.width, previous.height);
            return false;
        }
        return true;
    }

    async function undoRoomGeometry() {
        if (roomGeometryHistoryBusy || roomGeometryHistoryIndex < 0) return;
        const entry = roomGeometryHistory[roomGeometryHistoryIndex];
        roomGeometryHistoryBusy = true;
        refreshRoomGeometryHistoryButtons();
        try {
            if (entry.kind === 'bulk-delete') {
                await requestBulkMapRestore(entry.undoToken);
                entry.undone = true;
                roomGeometryHistoryIndex--;
                persistDigitalHistory();
                status.textContent = 'Penghapusan dibatalkan. Objek dikembalikan.';
                window.location.reload();
                return;
            }

            const success = await applyRoomGeometryHistory(entry, entry.before);
            if (success) {
                roomGeometryHistoryIndex--;
                persistDigitalHistory();
                status.textContent = 'Perubahan posisi/ukuran Room dibatalkan.';
            }
        } catch (error) {
            status.textContent = error.message || 'Undo gagal dilakukan.';
        } finally {
            roomGeometryHistoryBusy = false;
            refreshRoomGeometryHistoryButtons();
        }
    }

    async function redoRoomGeometry() {
        if (roomGeometryHistoryBusy || roomGeometryHistoryIndex >= roomGeometryHistory.length - 1) return;
        const entry = roomGeometryHistory[roomGeometryHistoryIndex + 1];
        roomGeometryHistoryBusy = true;
        refreshRoomGeometryHistoryButtons();
        try {
            if (entry.kind === 'bulk-delete') {
                const result = await requestBulkMapDelete(entry.items);
                entry.undoToken = result.undo_token;
                entry.undone = false;
                roomGeometryHistoryIndex++;
                persistDigitalHistory();
                status.textContent = 'Penghapusan diterapkan kembali.';
                window.location.reload();
                return;
            }

            const success = await applyRoomGeometryHistory(entry, entry.after);
            if (success) {
                roomGeometryHistoryIndex++;
                persistDigitalHistory();
                status.textContent = 'Perubahan posisi/ukuran Room diterapkan kembali.';
            }
        } catch (error) {
            status.textContent = error.message || 'Redo gagal dilakukan.';
        } finally {
            roomGeometryHistoryBusy = false;
            refreshRoomGeometryHistoryButtons();
        }
    }

    undoButton?.addEventListener('click', undoRoomGeometry);
    redoButton?.addEventListener('click', redoRoomGeometry);
    window.addEventListener('keydown', event => {
        const targetTag = event.target?.tagName?.toLowerCase();
        if (['input', 'textarea', 'select'].includes(targetTag)) return;
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'z' && !event.shiftKey) {
            event.preventDefault();
            undoRoomGeometry();
        } else if ((event.ctrlKey || event.metaKey) && (event.key.toLowerCase() === 'y' || (event.key.toLowerCase() === 'z' && event.shiftKey))) {
            event.preventDefault();
            redoRoomGeometry();
        }
    });
    persistDigitalHistory();
    refreshRoomGeometryHistoryButtons();

    /*
    |--------------------------------------------------------------------------
    | Save geometry
    |--------------------------------------------------------------------------
    */

    async function saveDigitalRoomGeometry(group, x, y, width, height) {
        const elementId = group.dataset.elementId;

        try {
            const response = await fetch(
                "{{ url('/admin/maps/' . $map->id . '/digital/elements') }}/" + elementId,
                {
                    method: 'PUT',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document
                            .querySelector('meta[name="csrf-token"]')
                            .getAttribute('content')
                    },

                    body: JSON.stringify({
                        type: 'room',
                        room_id: Number(group.dataset.roomId),
                        floor: currentFloor,
                        x: x,
                        y: y,
                        width: width,
                        height: height
                    })
                }
            );

            const data = await response.json();

            if (!response.ok) {
                throw new Error(
                    data.message || 'Gagal menyimpan geometry.'
                );
            }

            status.textContent = 'Perubahan Room berhasil disimpan.';
            return true;
        } catch (error) {
            console.error(error);

            status.textContent =
                error.message || 'Gagal menyimpan perubahan Room.';
            return false;
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Draw new room
    |--------------------------------------------------------------------------
    */

    svg.addEventListener('pointerdown', event => {
        if (activeTool !== 'room') {
            return;
        }

        if (
            event.target.closest('.saved-digital-room') ||
            event.target.closest('.legacy-room')
        ) {
            return;
        }

        const point = getSvgPoint(event);

        startPoint = point;
        isDrawing = true;
        pendingRoom = null;

        saveRoomButton.classList.add('hidden');
        roomSelect.value = '';

        temporaryRect = document.createElementNS(
            'http://www.w3.org/2000/svg',
            'rect'
        );

        temporaryRect.setAttribute('fill', '#93c5fd');
        temporaryRect.setAttribute('fill-opacity', '0.35');
        temporaryRect.setAttribute('stroke', '#2563eb');
        temporaryRect.setAttribute('stroke-width', '2');
        temporaryRect.setAttribute('stroke-dasharray', '6 4');

        temporaryRect.setAttribute('x', point.x);
        temporaryRect.setAttribute('y', point.y);
        temporaryRect.setAttribute('width', 0);
        temporaryRect.setAttribute('height', 0);

        drawingLayer.appendChild(temporaryRect);

        svg.setPointerCapture(event.pointerId);
    });


    svg.addEventListener('pointermove', event => {
        if (!isDrawing || !temporaryRect) {
            return;
        }

        const point = getSvgPoint(event);

        const x = Math.min(startPoint.x, point.x);
        const y = Math.min(startPoint.y, point.y);
        const width = Math.abs(point.x - startPoint.x);
        const height = Math.abs(point.y - startPoint.y);

        temporaryRect.setAttribute('x', x);
        temporaryRect.setAttribute('y', y);
        temporaryRect.setAttribute('width', width);
        temporaryRect.setAttribute('height', height);
    });


    svg.addEventListener('pointerup', () => {
        if (!isDrawing || !temporaryRect) {
            return;
        }

        isDrawing = false;

        const x = parseFloat(temporaryRect.getAttribute('x'));
        const y = parseFloat(temporaryRect.getAttribute('y'));
        const width = parseFloat(temporaryRect.getAttribute('width'));
        const height = parseFloat(temporaryRect.getAttribute('height'));

        if (width < 10 || height < 10) {
            temporaryRect.remove();
            temporaryRect = null;

            status.textContent = 'Kotak terlalu kecil.';
            return;
        }

        pendingRoom = { x, y, width, height };

        saveRoomButton.classList.remove('hidden');

        status.textContent =
            'Kotak dibuat. Pilih Room lalu klik Simpan Room.';
    });


    /*
    |--------------------------------------------------------------------------
    | Draw Wall
    |--------------------------------------------------------------------------
    */

    svg.addEventListener('pointerdown', event => {
        if (activeTool !== 'wall') {
            return;
        }

        if (
            event.target.closest('.saved-digital-room') ||
            event.target.closest('.saved-digital-wall') ||
            event.target.closest('.legacy-room')
        ) {
            return;
        }

        wallStartPoint = getSvgPoint(event);
        isDrawingWall = true;
        pendingWall = null;

        saveWallButton.classList.add('hidden');

        temporaryWall = document.createElementNS(
            'http://www.w3.org/2000/svg',
            'line'
        );

        temporaryWall.setAttribute('x1', wallStartPoint.x);
        temporaryWall.setAttribute('y1', wallStartPoint.y);
        temporaryWall.setAttribute('x2', wallStartPoint.x);
        temporaryWall.setAttribute('y2', wallStartPoint.y);
        temporaryWall.setAttribute('stroke', '#374151');
        temporaryWall.setAttribute('stroke-width', wallWidthInput.value || 3.5);
        temporaryWall.setAttribute('stroke-linecap', 'round');
        temporaryWall.setAttribute('stroke-dasharray', '8 5');
        temporaryWall.setAttribute('opacity', '0.75');

        drawingLayer.appendChild(temporaryWall);

        svg.setPointerCapture(event.pointerId);
    });


    svg.addEventListener('pointermove', event => {
        if (!isDrawingWall || !temporaryWall) {
            return;
        }

        const point = getSvgPoint(event);

        temporaryWall.setAttribute('x2', point.x);
        temporaryWall.setAttribute('y2', point.y);
    });


    svg.addEventListener('pointerup', () => {
        if (!isDrawingWall || !temporaryWall) {
            return;
        }

        isDrawingWall = false;

        const x1 = Number(temporaryWall.getAttribute('x1'));
        const y1 = Number(temporaryWall.getAttribute('y1'));
        const x2 = Number(temporaryWall.getAttribute('x2'));
        const y2 = Number(temporaryWall.getAttribute('y2'));

        const distance = Math.sqrt(
            Math.pow(x2 - x1, 2) +
            Math.pow(y2 - y1, 2)
        );

        if (distance < 10) {
            temporaryWall.remove();
            temporaryWall = null;

            status.textContent =
                'Wall terlalu pendek. Coba drag lebih jauh.';

            return;
        }

        pendingWall = {
            points: [[x1, y1], [x2, y2]],
            stroke_width: Number(wallWidthInput.value || 3.5)
        };

        saveWallButton.classList.remove('hidden');

        status.textContent = 'Wall dibuat. Klik Simpan Wall.';
    });


    /*
    |--------------------------------------------------------------------------
    | Save Wall
    |--------------------------------------------------------------------------
    */

    saveWallButton.addEventListener('click', async () => {
        if (!pendingWall) {
            status.textContent = 'Buat Wall terlebih dahulu.';
            return;
        }

        saveWallButton.disabled = true;
        saveWallButton.textContent = 'Menyimpan...';

        try {
            const response = await fetch(
                "{{ route('admin.maps.digital.elements.store', $map) }}",
                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document
                            .querySelector('meta[name="csrf-token"]')
                            .getAttribute('content')
                    },

                    body: JSON.stringify({
                        type: 'wall',
                        floor: currentFloor,
                        points: pendingWall.points,
                        stroke: '#374151',
                        stroke_width: pendingWall.stroke_width,
                        fill: 'none',
                        z_index: 5
                    })
                }
            );

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Gagal menyimpan Wall.');
            }

            const element = data.element;
            const points = element.points;

            const line = document.createElementNS(
                'http://www.w3.org/2000/svg',
                'line'
            );

            line.classList.add('saved-digital-wall', 'bulk-map-selectable');
            line.dataset.elementId = element.id;
            line.dataset.bulkType = 'map_element';
            line.dataset.bulkId = element.id;
            line.dataset.elementType = 'wall';
            line.dataset.floor = element.floor || currentFloor;
            line.dataset.layer = 'wall';
            bindBulkMapSelectable(line);

            line.setAttribute('x1', points[0][0]);
            line.setAttribute('y1', points[0][1]);
            line.setAttribute('x2', points[1][0]);
            line.setAttribute('y2', points[1][1]);
            line.setAttribute('stroke', element.stroke || '#374151');
            line.setAttribute('stroke-width', Math.min(Number(element.stroke_width || 3.5), 3.5));
            line.setAttribute('stroke-linecap', 'round');

            elementsLayer.appendChild(line);
            applyElementVisibility(line);

            if (temporaryWall) {
                temporaryWall.remove();
            }

            temporaryWall = null;
            pendingWall = null;

            saveWallButton.classList.add('hidden');
            saveWallButton.disabled = false;
            saveWallButton.textContent = 'Simpan Wall';

            status.textContent = 'Wall berhasil disimpan.';
        } catch (error) {
            console.error(error);

            status.textContent =
                error.message || 'Gagal menyimpan Wall.';

            saveWallButton.disabled = false;
            saveWallButton.textContent = 'Simpan Wall';
        }
    });


    /*
    |--------------------------------------------------------------------------
    | Save new room
    |--------------------------------------------------------------------------
    */

    saveRoomButton.addEventListener('click', async () => {
        const roomId = roomSelect.value;

        if (!roomId) {
            status.textContent = 'Pilih ruangan terlebih dahulu.';
            roomSelect.focus();
            return;
        }

        if (!pendingRoom) {
            status.textContent = 'Buat kotak terlebih dahulu.';
            return;
        }

        saveRoomButton.disabled = true;
        saveRoomButton.textContent = 'Menyimpan...';

        try {
            const response = await fetch(
                "{{ route('admin.maps.digital.elements.store', $map) }}",
                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document
                            .querySelector('meta[name="csrf-token"]')
                            .getAttribute('content')
                    },

                    body: JSON.stringify({
                        type: 'room',
                        room_id: Number(roomId),
                        floor: currentFloor,
                        x: pendingRoom.x,
                        y: pendingRoom.y,
                        width: pendingRoom.width,
                        height: pendingRoom.height,
                        fill: '#bfdbfe',
                        stroke: '#2563eb',
                        stroke_width: 2,
                        z_index: 10
                    })
                }
            );

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Gagal menyimpan room.');
            }

            const element = data.element;

            const group = document.createElementNS(
                'http://www.w3.org/2000/svg',
                'g'
            );

            group.classList.add(
                'saved-digital-room',
                'digital-room-element',
                'bulk-map-selectable'
            );

            group.dataset.bulkType = 'map_element';
            group.dataset.bulkId = element.id;
            group.dataset.elementType = 'room';
            group.dataset.elementId = element.id;
            group.dataset.roomId = element.room_id;
            group.dataset.roomName = element.name;
            group.dataset.floor = element.floor || currentFloor;
            group.dataset.layer = 'room';

            const rect = document.createElementNS(
                'http://www.w3.org/2000/svg',
                'rect'
            );

            rect.setAttribute('x', element.x);
            rect.setAttribute('y', element.y);
            rect.setAttribute('width', element.width);
            rect.setAttribute('height', element.height);
            rect.setAttribute('rx', '4');
            rect.setAttribute('fill', '#bfdbfe');
            rect.setAttribute('fill-opacity', '.86');
            rect.setAttribute('stroke', '#2563eb');
            rect.setAttribute('stroke-width', 2);

            const text = document.createElementNS(
                'http://www.w3.org/2000/svg',
                'text'
            );

            text.setAttribute('x', Number(element.x) + Number(element.width) / 2);
            text.setAttribute('y', Number(element.y) + Number(element.height) / 2);
            text.setAttribute('font-size', '12');
            text.setAttribute('font-weight', '600');
            text.setAttribute('fill', '#334155');
            text.setAttribute('pointer-events', 'none');
            const displayRoomLabel = element.room?.code || element.room?.name || element.name;
            text.textContent = displayRoomLabel;

            group.appendChild(rect);
            group.appendChild(text);
            fitRoomLabel(text, rect, displayRoomLabel);

            elementsLayer.appendChild(group);
            applyElementVisibility(group);

            bindDigitalRoom(group);
            refreshBulkMapSelection();

            if (temporaryRect) {
                temporaryRect.remove();
            }

            temporaryRect = null;
            pendingRoom = null;

            const option = roomSelect.querySelector(
                `option[value="${roomId}"]`
            );

            if (option) {
                option.remove();
            }

            roomSelect.value = '';

            saveRoomButton.classList.add('hidden');
            saveRoomButton.disabled = false;
            saveRoomButton.textContent = 'Simpan Room';

            status.textContent =
                `Room "${element.name}" berhasil disimpan.`;
        } catch (error) {
            console.error(error);

            status.textContent =
                error.message || 'Terjadi kesalahan saat menyimpan.';

            saveRoomButton.disabled = false;
            saveRoomButton.textContent = 'Simpan Room';
        }
    });


    /*
    |--------------------------------------------------------------------------
    | Bind room interaction
    |--------------------------------------------------------------------------
    */

    function bindDigitalRoom(group) {
        group.addEventListener('pointerdown', event => {
            if (activeTool !== null) return;
            if (event.ctrlKey || event.metaKey) {
                event.preventDefault();
                event.stopPropagation();
                selectBulkMapElement(group, true, event);
                return;
            }

            selectBulkMapElement(group, false, event);

            if (event.target.classList.contains('resize-handle')) {
                const rect = group.querySelector('rect');
                const point = getSvgPoint(event);

                interaction = {
                    type: 'resize',
                    group: group,
                    startPointerX: point.x,
                    startPointerY: point.y,
                    startX: Number(rect.getAttribute('x')),
                    startY: Number(rect.getAttribute('y')),
                    startWidth: Number(rect.getAttribute('width')),
                    startHeight: Number(rect.getAttribute('height'))
                };

                svg.setPointerCapture(event.pointerId);
                event.preventDefault();

                return;
            }

            selectDigitalRoom(group);

            const point = getSvgPoint(event);
            const rect = group.querySelector('rect');

            interaction = {
                type: 'move',
                group: group,
                startPointerX: point.x,
                startPointerY: point.y,
                startX: Number(rect.getAttribute('x')),
                startY: Number(rect.getAttribute('y')),
                startWidth: Number(rect.getAttribute('width')),
                startHeight: Number(rect.getAttribute('height'))
            };

            svg.setPointerCapture(event.pointerId);
            event.preventDefault();
        });
    }


    /*
    |--------------------------------------------------------------------------
    | Move / resize
    |--------------------------------------------------------------------------
    */

    svg.addEventListener('pointermove', event => {
        if (!interaction) {
            return;
        }

        const point = getSvgPoint(event);
        const group = interaction.group;

        if (interaction.type === 'move') {
            let x = interaction.startX +
                (point.x - interaction.startPointerX);

            let y = interaction.startY +
                (point.y - interaction.startPointerY);

            x = Math.max(0, Math.min(
                x,
                1200 - interaction.startWidth
            ));

            y = Math.max(0, Math.min(
                y,
                700 - interaction.startHeight
            ));

            updateDigitalRoomVisual(
                group,
                x,
                y,
                interaction.startWidth,
                interaction.startHeight
            );
        }

        if (interaction.type === 'resize') {
            let width = interaction.startWidth +
                (point.x - interaction.startPointerX);

            let height = interaction.startHeight +
                (point.y - interaction.startPointerY);

            width = Math.max(20, width);
            height = Math.max(20, height);

            width = Math.min(
                width,
                1200 - interaction.startX
            );

            height = Math.min(
                height,
                700 - interaction.startY
            );

            updateDigitalRoomVisual(
                group,
                interaction.startX,
                interaction.startY,
                width,
                height
            );
        }
    });


    /*
    |--------------------------------------------------------------------------
    | Finish move / resize
    |--------------------------------------------------------------------------
    */

    svg.addEventListener('pointerup', async event => {
        if (!interaction) {
            return;
        }

        const finishedInteraction = interaction;
        const group = finishedInteraction.group;
        const rect = group.querySelector('rect');

        const before = {
            x: finishedInteraction.startX,
            y: finishedInteraction.startY,
            width: finishedInteraction.startWidth,
            height: finishedInteraction.startHeight
        };
        const after = {
            x: Number(rect.getAttribute('x')),
            y: Number(rect.getAttribute('y')),
            width: Number(rect.getAttribute('width')),
            height: Number(rect.getAttribute('height'))
        };
        const changed = Object.keys(before).some(key => Math.abs(before[key] - after[key]) > 0.001);

        interaction = null;

        try {
            svg.releasePointerCapture(event.pointerId);
        } catch (error) {
            // Pointer capture mungkin sudah lepas.
        }

        if (changed) {
            const saved = await saveDigitalRoomGeometry(
                group,
                after.x,
                after.y,
                after.width,
                after.height
            );
            if (saved) {
                pushRoomGeometryHistory({
                    elementId: group.dataset.elementId,
                    before,
                    after
                });
            } else {
                updateDigitalRoomVisual(group, before.x, before.y, before.width, before.height);
            }
        }
    });


    /*
    |--------------------------------------------------------------------------
    | Klik background
    |--------------------------------------------------------------------------
    */

    svg.addEventListener('click', event => {
        if (event.target.dataset.canvasBackground === 'true') {
            clearDigitalSelection();

            status.textContent =
                'Tidak ada Room yang dipilih.';
        }
    });


    /*
    |--------------------------------------------------------------------------
    | Existing digital rooms
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('.saved-digital-room').forEach(group => {
        const rect = group.querySelector('rect');
        const text = group.querySelector('text');
        fitRoomLabel(text, rect, text?.textContent);
        bindDigitalRoom(group);
    });

    document.querySelectorAll('.legacy-room').forEach(group => {
        const rect = group.querySelector('rect');
        const text = group.querySelector('text');
        fitRoomLabel(text, rect, text?.textContent);
    });

    document.querySelectorAll('.saved-digital-facility, .saved-digital-corridor, .saved-digital-stairs').forEach(group => {
        const rect = group.querySelector('rect');
        const text = group.querySelector('text');
        if (rect && text) fitRoomLabel(text, rect, text.textContent);
    });


    /*
    |--------------------------------------------------------------------------
    | Legacy rooms
    |--------------------------------------------------------------------------
    */

    document.querySelectorAll('.legacy-room').forEach(room => {
        room.addEventListener('click', () => {
            status.textContent =
                `Room #${room.dataset.roomId}: ${room.dataset.roomName} belum memiliki geometry digital.`;
        });
    });

</script>

</body>
</html>