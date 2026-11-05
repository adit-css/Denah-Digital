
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
        .bulk-map-toolbar {
            position: fixed; right: 24px; bottom: 24px; z-index: 9999;
            box-shadow: 0 12px 35px rgba(15, 23, 42, .22);
        }
        .saved-opening, .saved-door {
            fill: none; stroke-width: 4; stroke-linecap: round;
            vector-effect: non-scaling-stroke; cursor: pointer;
            pointer-events: stroke;
        }
        .saved-opening { stroke: #16a34a; }
        .saved-door { stroke: #0ea5e9; }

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
            background: #e9eef5;
            border: 1px solid #dbe3ed;
            box-shadow: inset 0 1px 3px rgba(15, 23, 42, .05);
        }

        .saved-digital-area { pointer-events: none; }

        .saved-digital-room rect {
            stroke-linejoin: round;
            transition: fill .15s ease, stroke .15s ease;
        }

        .saved-digital-room:hover rect { fill: #eff6ff; }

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

        .legacy-room rect {
            fill: #e2e8f0;
            fill-opacity: .24;
            stroke: #94a3b8;
            stroke-width: 1.25;
            stroke-dasharray: 5 4;
        }

        .legacy-room text {
            fill: #64748b;
            font-size: 11px;
            font-weight: 600;
        }

        .digital-tool,
        #select-tool { transition: all .15s ease; }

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
                        Digital Map Editor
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

    {{-- Toolbar untuk hapus multi-select elemen tersimpan --}}
    <div id="bulk-map-toolbar" class="hidden bulk-map-toolbar rounded-xl bg-slate-900 text-white px-4 py-3 flex flex-wrap items-center gap-3" role="region" aria-live="polite">
        <div class="min-w-[160px]">
            <div class="text-sm font-semibold"><span id="bulk-map-count">0</span> item dipilih</div>
            <p id="bulk-map-summary" class="text-xs text-slate-300 mt-0.5">Room 0 · Wall 0 · Opening 0 · Door 0</p>
        </div>
        <button type="button" id="bulk-map-delete" class="px-3 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-sm font-semibold">🗑️ Hapus Pilihan</button>
        <button type="button" id="bulk-map-clear" class="px-3 py-2 rounded-lg bg-slate-700 hover:bg-slate-600 text-sm font-semibold">Batal Pilih</button>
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
                            <option value="{{ $room->id }}">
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
                    value="6"
                    min="1"
                    max="30"
                    step="1"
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
                        SVG digital map.
                    </p>
                </div>

                <div class="text-xs text-gray-400">
                    SVG · 1200 × 700
                </div>
            </div>

            <div
                id="digital-map-container"
                class="w-full overflow-auto rounded-xl border bg-gray-50"
            >
                <svg
                    id="digital-map"
                    viewBox="0 0 1200 700"
                    width="1200"
                    height="700"
                    xmlns="http://www.w3.org/2000/svg"
                    class="block mx-auto"
                >

                    {{-- Background --}}
                    <rect
                        x="0" y="0" width="1200" height="700"
                        fill="#f8fafc"
                        data-canvas-background="true"
                    />

                    {{-- Grid halus dengan garis utama setiap 125 unit --}}
                    <defs>
                        <pattern id="minor-grid" width="25" height="25" patternUnits="userSpaceOnUse">
                            <path d="M 25 0 L 0 0 0 25" fill="none" stroke="#e2e8f0" stroke-width="0.7" />
                        </pattern>
                        <pattern id="major-grid" width="125" height="125" patternUnits="userSpaceOnUse">
                            <rect width="125" height="125" fill="url(#minor-grid)" />
                            <path d="M 125 0 L 0 0 0 125" fill="none" stroke="#cbd5e1" stroke-width="1" />
                        </pattern>
                    </defs>

                    <rect
                        x="0" y="0" width="1200" height="700"
                        fill="url(#major-grid)"
                        data-canvas-background="true"
                    />

                    {{-- Legacy rooms --}}
                    <g id="rooms-layer">
                        @foreach ($legacyRooms as $room)
                            @php
                                $x = ((float) $room->x / 100) * 1200;
                                $y = ((float) $room->y / 100) * 700;
                                $width = ((float) $room->width / 100) * 1200;
                                $height = ((float) $room->height / 100) * 700;
                            @endphp

                            <g
                                class="legacy-room"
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
                                >
                                    <rect
                                        x="{{ $element->x ?? 0 }}"
                                        y="{{ $element->y ?? 0 }}"
                                        width="{{ $element->width ?? 100 }}"
                                        height="{{ $element->height ?? 60 }}"
                                        rx="4"
                                        fill="{{ $element->fill ?? '#bfdbfe' }}"
                                        stroke="{{ $element->stroke ?? '#2563eb' }}"
                                        stroke-width="{{ $element->stroke_width ?? 2 }}"
                                    />

                                    <text
                                        x="{{ ($element->x ?? 0) + ($element->width ?? 100) / 2 }}"
                                        y="{{ ($element->y ?? 0) + ($element->height ?? 60) / 2 }}"
                                        font-size="12"
                                        font-weight="600"
                                        fill="#334155"
                                        pointer-events="none"
                                    >
                                        {{ $element->name }}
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
                                        data-bulk-type="map_element"
                                        data-bulk-id="{{ $element->id }}"
                                        data-element-id="{{ $element->id }}"
                                        points="@foreach ($element->points as $point){{ $point[0] }},{{ $point[1] }} @endforeach"
                                        fill="{{ $element->fill ?? '#374151' }}"
                                        stroke="{{ $element->stroke ?? '#111827' }}"
                                        stroke-width="{{ $element->stroke_width ?? 1 }}"
                                    />
                                @else
                                    @php
                                        $p1 = $element->points[0];
                                        $p2 = $element->points[1];
                                    @endphp

                                    <line
                                        class="saved-digital-wall bulk-map-selectable"
                                        data-bulk-type="map_element"
                                        data-bulk-id="{{ $element->id }}"
                                        data-element-id="{{ $element->id }}"
                                        x1="{{ $p1[0] }}"
                                        y1="{{ $p1[1] }}"
                                        x2="{{ $p2[0] }}"
                                        y2="{{ $p2[1] }}"
                                        stroke="{{ $element->stroke ?? '#374151' }}"
                                        stroke-width="{{ $element->stroke_width ?? 6 }}"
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
                                    data-element-id="{{ $element->id }}"
                                    points="@foreach ($element->points as $point){{ $point[0] }},{{ $point[1] }} @endforeach"
                                    fill="rgba(245, 158, 11, 0.08)"
                                    stroke="{{ $element->stroke ?? '#d97706' }}"
                                    stroke-width="{{ $element->stroke_width ?? 2 }}"
                                    stroke-dasharray="8 5"
                                />
                            @endif

                        @endforeach

                        {{-- Persisted openings --}}
                        @foreach ($openings as $opening)
                            <line
                                class="saved-opening bulk-map-selectable"
                                data-bulk-type="opening"
                                data-bulk-id="{{ $opening->id }}"
                                x1="{{ $opening->x1 * 12 }}" y1="{{ $opening->y1 * 7 }}"
                                x2="{{ $opening->x2 * 12 }}" y2="{{ $opening->y2 * 7 }}"
                                aria-label="Opening #{{ $opening->id }}"
                            />
                        @endforeach

                        {{-- Persisted doors dari tabel doors --}}
                        @foreach ($doors as $door)
                            <line
                                class="saved-door bulk-map-selectable"
                                data-bulk-type="door"
                                data-bulk-id="{{ $door->id }}"
                                x1="{{ $door->x1 * 12 }}" y1="{{ $door->y1 * 7 }}"
                                x2="{{ $door->x2 * 12 }}" y2="{{ $door->y2 * 7 }}"
                                aria-label="Door #{{ $door->id }}"
                            />
                        @endforeach
                    </g>

                    {{-- Temporary drawing --}}
                    <g id="drawing-layer"></g>

                </svg>
            </div>

            {{-- Legend --}}
            <div class="mt-4 flex flex-wrap gap-4 text-sm text-gray-600">
                <div class="flex items-center gap-2">
                    <span class="w-4 h-4 rounded bg-blue-100 border-2 border-blue-600"></span>
                    Room digital
                </div>

                <div class="flex items-center gap-2">
                    <span class="w-4 h-4 rounded bg-sky-50 border border-blue-400 border-dashed"></span>
                    Room belum digital
                </div>
            </div>

        </main>
    </div>
</div>


<script>
    const svg = document.getElementById('digital-map');
    const status = document.getElementById('editor-status');
    const tools = document.querySelectorAll('.digital-tool');

    const currentFloor = 'Lantai 1'; // Kompatibilitas API; canvas menampilkan seluruh lantai.

    const roomToolPanel = document.getElementById('room-tool-panel');
    const roomSelect = document.getElementById('room-select');
    const saveRoomButton = document.getElementById('save-room-button');

    const drawingLayer = document.getElementById('drawing-layer');
    const elementsLayer = document.getElementById('elements-layer');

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
    const bulkMapCount = document.getElementById('bulk-map-count');
    const bulkMapSummary = document.getElementById('bulk-map-summary');
    const bulkMapDelete = document.getElementById('bulk-map-delete');
    const bulkMapClear = document.getElementById('bulk-map-clear');

    function bulkMapKey(type, id) { return `${type}:${Number(id)}`; }

    function refreshBulkMapSelection() {
        const counts = { room: 0, wall: 0, opening: 0, door: 0, map_element: 0 };
        bulkMapSelection.forEach(item => {
            if (item.type === 'map_element') counts.room += item.elementType === 'room' ? 1 : 0;
            if (item.type === 'map_element' && item.elementType === 'wall') counts.wall++;
            else if (counts[item.type] !== undefined) counts[item.type]++;
        });
        bulkMapToolbar?.classList.toggle('hidden', bulkMapSelection.size === 0);
        if (bulkMapCount) bulkMapCount.textContent = String(bulkMapSelection.size);
        if (bulkMapSummary) bulkMapSummary.textContent = `Room ${counts.room} · Wall ${counts.wall} · Opening ${counts.opening} · Door ${counts.door}`;
        document.querySelectorAll('.bulk-map-selectable').forEach(element => {
            const key = bulkMapKey(element.dataset.bulkType, element.dataset.bulkId);
            element.classList.toggle('bulk-map-selected', bulkMapSelection.has(key));
        });
    }

    function selectBulkMapElement(element, additive = false) {
        const type = element?.dataset.bulkType;
        const id = Number(element?.dataset.bulkId);
        if (!type || !Number.isInteger(id) || id < 1) return;
        const key = bulkMapKey(type, id);
        if (additive) {
            if (bulkMapSelection.has(key)) bulkMapSelection.delete(key);
            else bulkMapSelection.set(key, { type, id, elementType: element.dataset.elementType || '' });
        } else {
            bulkMapSelection.clear();
            bulkMapSelection.set(key, { type, id, elementType: element.dataset.elementType || '' });
        }
        refreshBulkMapSelection();
    }

    bulkMapClear?.addEventListener('click', () => {
        bulkMapSelection.clear();
        refreshBulkMapSelection();
    });

    bulkMapDelete?.addEventListener('click', async () => {
        const items = Array.from(bulkMapSelection.values()).map(({ type, id }) => ({ type, id }));
        if (!items.length) return;
        if (!window.confirm(`Yakin ingin menghapus ${items.length} elemen terpilih? Elemen terkait yang tidak dipilih tidak ikut dihapus.`)) return;
        bulkMapDelete.disabled = true;
        bulkMapDelete.textContent = 'Menghapus...';
        try {
            const response = await fetch('{{ route('admin.maps.bulk-elements.destroy', $map) }}', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({ items })
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Penghapusan gagal.');
            window.location.reload();
        } catch (error) {
            alert(error.message || 'Gagal menghapus pilihan.');
            bulkMapDelete.disabled = false;
            bulkMapDelete.textContent = '🗑️ Hapus Pilihan';
        }
    });

    function bindBulkMapSelectable(element) {
        if (!element || element.dataset.bulkSelectionBound === '1') return;
        element.dataset.bulkSelectionBound = '1';
        if (element.dataset.bulkType === 'map_element') {
            element.dataset.elementType = element.classList.contains('saved-digital-wall') ? 'wall' : 'room';
        }
        // Room memakai pointerdown sendiri agar pemilihan tidak mengganggu drag/resize.
        if (element.classList.contains('saved-digital-room')) return;
        element.addEventListener('click', event => {
            if (activeTool !== null) return;
            event.preventDefault();
            event.stopPropagation();
            selectBulkMapElement(element, event.ctrlKey || event.metaKey);
        });
    }

    document.querySelectorAll('.bulk-map-selectable').forEach(bindBulkMapSelectable);

    let isDrawingWall = false;
    let wallStartPoint = null;
    let temporaryWall = null;
    let pendingWall = null;


    /*
    |--------------------------------------------------------------------------
    | Tool selection
    |--------------------------------------------------------------------------
    */

    tools.forEach(button => {
        button.addEventListener('click', () => {
            tools.forEach(item => {
                item.classList.remove(
                    'bg-blue-50',
                    'border-blue-300',
                    'text-blue-700'
                );
            });

            button.classList.add(
                'bg-blue-50',
                'border-blue-300',
                'text-blue-700'
            );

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

        roomToolPanel.classList.add('hidden');
        wallToolPanel.classList.add('hidden');

        tools.forEach(item => {
            item.classList.remove(
                'bg-blue-50',
                'border-blue-300',
                'text-blue-700'
            );
        });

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

        return point.matrixTransform(matrix.inverse());
    }


    /*
    |--------------------------------------------------------------------------
    | Clear selection
    |--------------------------------------------------------------------------
    */

    function clearDigitalSelection() {
        if (!selectedDigitalRoom) {
            return;
        }

        selectedDigitalRoom.classList.remove('selected');

        const handle = selectedDigitalRoom.querySelector('.resize-handle');

        if (handle) {
            handle.remove();
        }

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
        const width = Number(rectElement.getAttribute('width') || 0);
        const height = Number(rectElement.getAttribute('height') || 0);
        const centerX = x + width / 2;
        const centerY = y + height / 2;
        const fullLabel = String(label || '').trim().replace(/\s+/g, ' ');

        if (!fullLabel) return;

        // Kotak yang tinggi dan sempit memakai label vertikal (rotasi 90°).
        // Kotak lain tetap horizontal agar mudah dibaca.
        const vertical = height > width * 1.25;
        const availableWidth = vertical ? height : width;
        const availableHeight = vertical ? width : height;
        const maxWidth = Math.max(8, availableWidth - 8);
        const maxHeight = Math.max(8, availableHeight - 6);

        let fontSize = Math.min(
            11,
            Math.max(6, Math.min(availableWidth / 7, availableHeight / 2.4))
        );
        const minFontSize = 5.5;
        let lines = [];

        textElement.setAttribute('font-family', 'Arial, sans-serif');
        textElement.setAttribute('text-anchor', 'middle');
        textElement.setAttribute('dominant-baseline', 'central');
        textElement.setAttribute('aria-label', fullLabel);
        textElement.replaceChildren();

        const measure = value => {
            textElement.textContent = value;
            return textElement.getComputedTextLength
                ? textElement.getComputedTextLength()
                : value.length * fontSize * 0.58;
        };

        while (fontSize >= minFontSize) {
            textElement.setAttribute('font-size', fontSize);
            const lineHeight = fontSize * 1.12;
            const maxLines = Math.max(1, Math.floor(maxHeight / lineHeight));
            const words = fullLabel.split(' ');
            const candidateLines = [];
            let current = '';

            for (const word of words) {
                const candidate = current ? `${current} ${word}` : word;
                if (!current || measure(candidate) <= maxWidth) {
                    current = candidate;
                } else {
                    candidateLines.push(current);
                    current = word;
                }
            }
            if (current) candidateLines.push(current);

            if (
                candidateLines.length <= maxLines &&
                candidateLines.every(line => measure(line) <= maxWidth)
            ) {
                lines = candidateLines;
                break;
            }

            fontSize -= 0.5;
        }

        if (!lines.length) {
            fontSize = minFontSize;
            textElement.setAttribute('font-size', fontSize);
            const maxLines = Math.max(
                1,
                Math.min(2, Math.floor(maxHeight / (fontSize * 1.12)))
            );
            const words = fullLabel.split(' ');
            lines = [];
            let current = '';

            for (const word of words) {
                const candidate = current ? `${current} ${word}` : word;
                if (!current || measure(candidate) <= maxWidth) {
                    current = candidate;
                } else if (lines.length < maxLines - 1) {
                    lines.push(current);
                    current = word;
                } else {
                    break;
                }
            }
            if (current && lines.length < maxLines) lines.push(current);

            const last = lines.length - 1;
            if (last >= 0) {
                let shortened = lines[last];
                while (
                    shortened.length > 1 &&
                    measure(`${shortened}…`) > maxWidth
                ) {
                    shortened = shortened.slice(0, -1).trimEnd();
                }
                lines[last] = `${shortened}…`;
            }
        }

        textElement.replaceChildren();
        textElement.setAttribute('font-size', fontSize);
        textElement.setAttribute('x', centerX);
        textElement.setAttribute('y', centerY);
        textElement.setAttribute('text-anchor', 'middle');
        textElement.setAttribute('dominant-baseline', 'central');

        if (vertical) {
            textElement.setAttribute(
                'transform',
                `rotate(90 ${centerX} ${centerY})`
            );
        } else {
            textElement.removeAttribute('transform');
        }

        const lineHeight = fontSize * 1.12;
        const firstY = centerY - ((lines.length - 1) * lineHeight) / 2;

        lines.forEach((line, index) => {
            const tspan = document.createElementNS(
                'http://www.w3.org/2000/svg',
                'tspan'
            );
            tspan.setAttribute('x', centerX);
            tspan.setAttribute('y', firstY + index * lineHeight);
            tspan.textContent = line;
            textElement.appendChild(tspan);
        });

        let title = textElement.querySelector('title');
        if (!title) {
            title = document.createElementNS(
                'http://www.w3.org/2000/svg',
                'title'
            );
            textElement.prepend(title);
        }
        title.textContent = fullLabel;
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
            fitRoomLabel(text, rect, group.dataset.roomName || text.textContent);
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
        } catch (error) {
            console.error(error);

            status.textContent =
                error.message || 'Gagal menyimpan perubahan Room.';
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
        temporaryWall.setAttribute('stroke-width', wallWidthInput.value || 6);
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
            stroke_width: Number(wallWidthInput.value || 6)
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
            bindBulkMapSelectable(line);

            line.setAttribute('x1', points[0][0]);
            line.setAttribute('y1', points[0][1]);
            line.setAttribute('x2', points[1][0]);
            line.setAttribute('y2', points[1][1]);
            line.setAttribute('stroke', element.stroke || '#374151');
            line.setAttribute('stroke-width', element.stroke_width || 6);
            line.setAttribute('stroke-linecap', 'round');

            elementsLayer.appendChild(line);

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
                        fill: '#f1f5f9',
                        stroke: '#64748b',
                        stroke_width: 1.5,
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

            const rect = document.createElementNS(
                'http://www.w3.org/2000/svg',
                'rect'
            );

            rect.setAttribute('x', element.x);
            rect.setAttribute('y', element.y);
            rect.setAttribute('width', element.width);
            rect.setAttribute('height', element.height);
            rect.setAttribute('rx', '4');
            rect.setAttribute('fill', element.fill || '#f1f5f9');
            rect.setAttribute('stroke', element.stroke || '#64748b');
            rect.setAttribute('stroke-width', element.stroke_width || 1.5);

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
            text.textContent = element.name;

            group.appendChild(rect);
            group.appendChild(text);
            fitRoomLabel(text, rect, element.name);

            elementsLayer.appendChild(group);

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
            if (event.ctrlKey || event.metaKey) {
                event.preventDefault();
                event.stopPropagation();
                selectBulkMapElement(group, true);
                return;
            }

            selectBulkMapElement(group, false);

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

        const group = interaction.group;
        const rect = group.querySelector('rect');

        const x = Number(rect.getAttribute('x'));
        const y = Number(rect.getAttribute('y'));
        const width = Number(rect.getAttribute('width'));
        const height = Number(rect.getAttribute('height'));

        interaction = null;

        try {
            svg.releasePointerCapture(event.pointerId);
        } catch (error) {
            // Pointer capture mungkin sudah lepas.
        }

        await saveDigitalRoomGeometry(
            group,
            x,
            y,
            width,
            height
        );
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
        fitRoomLabel(text, rect, group.dataset.roomName || text?.textContent);
        bindDigitalRoom(group);
    });

    document.querySelectorAll('.legacy-room').forEach(group => {
        const rect = group.querySelector('rect');
        const text = group.querySelector('text');
        fitRoomLabel(text, rect, text?.textContent);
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
