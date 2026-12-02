@extends('layouts.app')

@section('title', 'Kelola Ruangan - ' . $map->name)

@section('content')

<style>
    .room-editor {
        position: relative;
        width: 100%;
        overflow: hidden;
        border-radius: 12px;
        background: #f3f4f6;
    }

    .room-editor img {
        display: block;
        width: 100%;
        height: auto;
        user-select: none;
        -webkit-user-drag: none;
    }

    /* =========================
       AI DETECTION BOX
    ========================= */
    .ai-room-box {
        position: absolute;
        border: 2px solid #9333ea;
        background: rgba(168, 85, 247, 0.18);
        pointer-events: auto;
        cursor: pointer;
        z-index: 20;
        transition: 0.15s;
    }

    .ai-room-box:hover {
        background: rgba(168, 85, 247, 0.30);
        border-color: #7e22ce;
    }

    .ai-room-box.selected {
        border-color: #16a34a;
        background: rgba(34, 197, 94, 0.25);
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.25);
    }

    .ai-room-label {
        position: absolute;
        top: -26px;
        left: 0;
        padding: 4px 8px;
        background: #9333ea;
        color: white;
        font-size: 11px;
        font-weight: 700;
        border-radius: 5px;
        white-space: nowrap;
        box-shadow: 0 2px 5px rgba(0,0,0,.15);
    }

    /* =========================
       SAVED ROOM BOX
    ========================= */
    .saved-room {
        position: absolute;
        z-index: 30;
        border: 2px solid #2563eb;
        background: rgba(59, 130, 246, 0.30);
        border-radius: 8px;
        cursor: move;
        touch-action: none;
        user-select: none;
    }

    .saved-room:hover {
        background: rgba(59, 130, 246, 0.40);
    }

    .saved-room.selected {
        border-color: #16a34a;
        background: rgba(34, 197, 94, 0.30);
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.25);
    }

    .saved-room-label {
        position: absolute;
        top: -27px;
        left: 0;
        padding: 4px 8px;
        background: #2563eb;
        color: white;
        font-size: 11px;
        font-weight: 700;
        border-radius: 5px;
        white-space: nowrap;
        box-shadow: 0 2px 5px rgba(0,0,0,.15);
        pointer-events: none;
    }

    .resize-handle {
        z-index: 40;
    }

    .room-editor.hide-room-labels .saved-room-label,
    .room-editor.hide-room-labels .ai-room-label {
        visibility: hidden;
    }

    .room-editor.hide-control-points .resize-handle,
    .room-editor.hide-control-points .ai-wall-handle {
        opacity: 0 !important;
    }

    /* =========================
       EDIT FORM
    ========================= */
    .room-edit-form {
        display: none;
    }

    .room-edit-form.active {
        display: block;
    }

    /* =========================
       AI WALL
    ========================= */
    .ai-wall-layer {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 0;
        z-index: 10;
        pointer-events: none;
        display: block;
        overflow: visible;
    }

    .ai-wall-line {
        pointer-events: stroke;
        cursor: pointer;
        stroke: #ef4444;
        stroke-width: 2.5;
        vector-effect: non-scaling-stroke;
        stroke-linecap: round;
        stroke-linejoin: round;
        fill: none;
        opacity: 0.95;
        filter: drop-shadow(0 1px 2px rgba(0,0,0,.55));
    }

    .ai-wall-line:hover {
        stroke: #dc2626;
        stroke-width: 3.5;
    }

    .ai-wall-clean-info {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 10px;
    }

    .ai-wall-clean-badge {
        display: inline-flex;
        align-items: center;
        padding: 5px 9px;
        border-radius: 999px;
        background: #f3f4f6;
        color: #4b5563;
        font-size: 12px;
        font-weight: 600;
    }

    /* =========================
       WALL EDITOR
       ========================= */
    .ai-wall-layer.editor-mode {
        pointer-events: auto;
        cursor: crosshair;
    }

    .ai-wall-layer.editor-mode .ai-wall-line {
        pointer-events: stroke;
        cursor: pointer;
    }

    .ai-wall-line.selected {
        stroke: #2563eb !important;
        stroke-width: 3.5 !important;
        filter: drop-shadow(0 1px 3px rgba(37,99,235,.55));
    }

    .ai-wall-handle {
        fill: white;
        stroke: #2563eb;
        stroke-width: 1.2;
        vector-effect: non-scaling-stroke;
        cursor: grab;
        pointer-events: all;
    }

    .ai-wall-handle:active {
        cursor: grabbing;
    }

    .ai-wall-editor-info {
        min-height: 42px;
    }

    .ai-wall-editor-active {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1d4ed8;
    }

    /* =========================
       DOOR / OPENING EDITOR
       ========================= */

    .opening-layer {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 120;
        pointer-events: none;
        display: block;
        overflow: visible;
    }


    .opening-layer.editor-mode {
        pointer-events: auto;
        cursor: crosshair;
    }

    .opening-line {
        stroke: #16a34a;
        stroke-width: 3;
        vector-effect: non-scaling-stroke;
        stroke-linecap: round;
        pointer-events: stroke;
        cursor: pointer;
    }

    /* AI Opening previews use black for consistent contrast on the floor plan. */
    .opening-line.ai-preview {
        stroke: #111111 !important;
        stroke-width: 4.5 !important;
        stroke-linecap: round;
        filter: drop-shadow(0 0 2px rgba(255,255,255,.98)) drop-shadow(0 1px 2px rgba(0,0,0,.78));
    }

    /* A selected candidate stays black; only its thickness/halo changes. */
    .opening-line.ai-preview.ai-preview-selected {
        stroke: #000000 !important;
        stroke-width: 6 !important;
        filter: drop-shadow(0 0 2.5px rgba(255,255,255,1)) drop-shadow(0 1px 3px rgba(0,0,0,.9));
    }

    .opening-line.selected {
        stroke: #7c3aed !important;
        stroke-width: 4 !important;
    }

    /* Multi-select hanya berlaku untuk data yang benar-benar tersimpan. */
    /* Seleksi Room memakai outline tipis; Wall/Opening/Door hanya mewarnai garisnya. */
    .bulk-selected:not(.ai-wall-line):not(.opening-line):not(.door-line) {
        outline: 2px solid #f59e0b !important;
        outline-offset: 1px;
        filter: none !important;
    }

    .ai-wall-line.bulk-selected,
    .opening-line.bulk-selected,
    .door-line.bulk-selected {
        stroke: #f59e0b !important;
        stroke-width: 3.5 !important;
        filter: none !important;
    }

    .door-layer {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        z-index: 125;
        pointer-events: none;
        overflow: visible;
    }

    .door-line {
        stroke: #0ea5e9;
        stroke-width: 3;
        vector-effect: non-scaling-stroke;
        stroke-linecap: round;
        pointer-events: stroke;
        cursor: pointer;
    }

    .bulk-editor-toolbar {
        position: absolute;
        top: 0;
        left: 0;
        z-index: 100;
        transform: translate(-50%, -115%);
        pointer-events: auto;
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 5px;
        border: 1px solid #e2e8f0;
        border-radius: 11px;
        background: rgba(255,255,255,.96);
        box-shadow: 0 4px 14px rgba(15,23,42,.16);
    }
    .bulk-editor-toolbar.hidden { display: none !important; }
    .room-editor.bulk-moving, .room-editor.bulk-moving * { cursor: grabbing !important; user-select: none !important; }
    .bulk-editor-toolbar button {
        display: inline-flex; align-items: center; justify-content: center;
        width: 34px; height: 34px; border: 1px solid #fecaca;
        border-radius: 8px; color: #dc2626; background: #fef2f2; cursor: pointer;
    }
    .bulk-editor-toolbar button[data-bulk-action="clear"] {
        color: #475569; border-color: #cbd5e1; background: #f1f5f9;
    }

    /* Aksi multi-pilih berada di samping kontrol Pilih Semua. */
    #bulk-selection-toolbar {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-left: 4px;
    }
    #bulk-selection-toolbar.hidden { display: none !important; }
    #bulk-selection-toolbar button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        padding: 0;
        border: 1px solid transparent;
        border-radius: 8px;
        cursor: pointer;
        transition: background .15s ease, border-color .15s ease;
    }
    #bulk-selection-edit-rooms {
        color: #1d4ed8;
        background: #eff6ff;
        border-color: #bfdbfe !important;
    }
    #bulk-selection-edit-rooms:hover:not(:disabled) { background: #dbeafe; }
    #bulk-selection-delete {
        color: #dc2626;
        background: #fef2f2;
        border-color: #fecaca !important;
    }
    #bulk-selection-delete:hover { background: #fee2e2; }
    #bulk-selection-clear {
        color: #475569;
        background: #f1f5f9;
        border-color: #cbd5e1 !important;
    }
    #bulk-selection-clear:hover { background: #e2e8f0; }
    #bulk-selection-toolbar button:disabled { opacity: .5; cursor: not-allowed; }

    .bulk-room-checkbox {
        width: 17px;
        height: 17px;
        accent-color: #2563eb;
        flex: 0 0 auto;
    }

    .opening-arc {
        fill: none;
        stroke: #16a34a;
        stroke-width: 2;
        vector-effect: non-scaling-stroke;
        pointer-events: none;
    }

    .opening-handle {
        fill: white;
        stroke: #16a34a;
        stroke-width: 1.2;
        vector-effect: non-scaling-stroke;
        cursor: grab;
        pointer-events: all;
    }

    .opening-handle:active {
        cursor: grabbing;
    }

    .admin-foldout { overflow:hidden; border:1px solid #dbe5f1; border-radius:18px; background:linear-gradient(145deg,#fff 0%,#f8fbff 100%); box-shadow:0 12px 30px rgba(22,45,80,.06); }
    .admin-foldout-summary { display:flex; align-items:center; gap:13px; min-height:78px; padding:16px 18px; cursor:pointer; list-style:none; }
    .admin-foldout-summary::-webkit-details-marker { display:none; }
    .admin-foldout-icon { display:grid; place-items:center; width:42px; height:42px; flex:0 0 auto; border-radius:14px; color:#2857bc; background:#eaf1ff; font-size:20px; }
    .admin-foldout-heading { display:flex; min-width:0; flex:1; flex-direction:column; gap:4px; }
    .admin-foldout-heading strong { color:#1e3354; font-size:14px; font-weight:850; }
    .admin-foldout-heading small { color:#7c8ca4; font-size:11px; line-height:1.45; }
    .admin-foldout-action { display:inline-flex; align-items:center; gap:7px; padding:8px 11px; border:1px solid #d8e4f7; border-radius:10px; color:#315db6; background:#fff; font-size:11px; font-weight:800; white-space:nowrap; }
    .admin-foldout[open] .admin-foldout-action span { transform:rotate(180deg); }
    .admin-foldout-action span { display:inline-block; transition:transform .18s ease; }
    .admin-foldout-body { display:grid; gap:13px; padding:0 15px 15px; }
    .admin-foldout-body > div { margin:0 !important; border-radius:15px; box-shadow:0 5px 16px rgba(25,45,75,.045); }
    .room-admin-page { padding-bottom:32px; }
    .room-admin-page > .mb-6:first-child { padding:19px 21px; border:1px solid #e1e8f2; border-radius:18px; background:linear-gradient(110deg,#fff,#f4f8ff); box-shadow:0 10px 26px rgba(26,48,79,.055); }
    .room-admin-page input:focus, .room-admin-page select:focus, .room-admin-page textarea:focus { outline:none; border-color:#82a6ed; box-shadow:0 0 0 3px rgba(59,130,246,.12); }
    @media (max-width:640px) { .admin-foldout-summary { align-items:flex-start; padding:13px; gap:10px; } .admin-foldout-icon { width:36px;height:36px;border-radius:11px; } .admin-foldout-heading strong { font-size:13px; } .admin-foldout-action { padding:7px 8px; font-size:10px; } .admin-foldout-body { padding:0 9px 9px; } .room-admin-page { padding-left:10px !important; padding-right:10px !important; } }

    /* Keep all drawing handles inside the room canvas stacking context. Without
       isolation, the large z-index of Opening SVGs can paint above the sticky nav. */
    .app-admin-nav { position:sticky !important; top:0 !important; z-index:2147483000 !important; isolation:isolate !important; }
    .room-admin-page { position:relative; z-index:0; isolation:isolate; }
    #room-editor, .room-editor { position:relative !important; z-index:0 !important; isolation:isolate !important; overflow:hidden !important; }
    #room-editor .opening-layer { z-index:36 !important; overflow:hidden !important; }
    #room-editor .door-layer { z-index:38 !important; overflow:hidden !important; }
    #room-editor .ai-wall-layer { z-index:24 !important; }
</style>


<div class="room-admin-page max-w-7xl mx-auto px-4 py-6">

    {{-- =========================
         HEADER
    ========================= --}}
    <div class="mb-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    Kelola Ruangan
                </h1>

                <p class="text-sm text-gray-500 mt-1">
                    {{ $map->name }}
                    @if($map->year)
                        · Tahun {{ $map->year }}
                    @endif
                </p>
            </div>

        </div>
    </div>


    {{-- =========================
         SUCCESS MESSAGE
    ========================= --}}
    @if(session('success'))
        <div class="mb-5 rounded-lg bg-green-50 border border-green-200
                    px-4 py-3 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif


    {{-- =========================
         ERROR MESSAGE
    ========================= --}}
    @if($errors->any())
        <div class="mb-5 rounded-lg bg-red-50 border border-red-200
                    px-4 py-3 text-sm text-red-700">

            <p class="font-semibold mb-1">
                Terjadi kesalahan:
            </p>

            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

        </div>
    @endif


    <details id="ai-analysis-details" class="admin-foldout mb-6">
        <summary class="admin-foldout-summary">
            <span class="admin-foldout-icon" aria-hidden="true">✦</span>
            <span class="admin-foldout-heading">
                <strong>Analisis AI & otomatisasi</strong>
                <small>Room · Wall · Door / Opening · Informasi ruangan</small>
            </span>
            <span class="admin-foldout-action">Buka fitur <span aria-hidden="true">⌄</span></span>
        </summary>
        <div class="admin-foldout-body">
    {{-- =========================
         AI MAP ANALYSIS
    ========================= --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-6">

        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

            <div>
                <h2 class="text-lg font-semibold text-gray-800">
                    🤖 AI Map Analysis
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Gunakan AI untuk mendeteksi ruangan pada denah secara otomatis.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">

                <form
                    id="ai-analyze-form"
                    method="POST"
                    action="{{ route('admin.maps.ai.analyze', $map) }}"
                >
                    @csrf

                    <button
                        id="ai-analyze-button"
                        type="submit"
                        class="px-4 py-2 rounded-lg bg-purple-600 hover:bg-purple-700
                            text-white text-sm font-semibold transition"
                    >
                        🤖 Analisis Denah
                    </button>
                </form>

                

            </div>
        </div>

        {{-- HASIL AI DINAMIS --}}
        <div
            id="ai-result-area"
            class="hidden mt-5 border-t pt-5"
        >

            <div class="flex items-center justify-between mb-3">

                <div>
                    <h3 class="font-semibold text-gray-800">
                        Hasil Deteksi AI
                    </h3>

                    <p
                        id="ai-result-message"
                        class="text-sm text-gray-500 mt-1"
                    ></p>
                </div>

                <button
                    type="button"
                    id="ai-apply-button"
                    class="hidden px-4 py-2 rounded-lg
                        bg-green-600 hover:bg-green-700
                        text-white text-sm font-semibold transition"
                >
                    ✓ Terapkan Hasil AI
                </button>

            </div>

            <div
                id="ai-detection-list"
                class="space-y-2 max-h-96 overflow-y-auto"
            ></div>

        </div>

        <div
            id="ai-error"
            class="hidden mt-4 rounded-lg
                bg-red-50 border border-red-200
                px-4 py-3 text-sm text-red-700"
        ></div>

    </div>

    {{-- =========================
         AI WALL ANALYSIS
    ========================= --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-6">

        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">

            <div>
                <h2 class="text-lg font-semibold text-gray-800">
                    🧱 AI Wall Analysis
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Room box menjadi baseline wall. AI memvalidasi sisi room dan mencari wall tambahan dari gambar denah asli.
                </p>
            </div>

            <button
                type="button"
                id="ai-wall-analyze-button"
                class="px-4 py-2 rounded-lg
                       bg-orange-600 hover:bg-orange-700
                       text-white text-sm font-semibold transition"
            >
                🧱 Analisis Wall
            </button>

        </div>

        {{-- HASIL WALL --}}
        <div
            id="ai-wall-result-area"
            class="hidden mt-5 border-t border-gray-200 pt-5"
        >

            <div class="flex flex-col md:flex-row md:items-center
                        md:justify-between gap-3">

                <div>
                    <h3 class="font-semibold text-gray-800">
                        Hasil Analisis Wall
                    </h3>

                    <p
                        id="ai-wall-result-message"
                        class="text-sm text-gray-500 mt-1"
                    ></p>

                    <div id="ai-wall-clean-info" class="ai-wall-clean-info"></div>
                </div>

                <button
                    type="button"
                    id="ai-wall-apply-button"
                    class="hidden px-4 py-2 rounded-lg
                           bg-green-600 hover:bg-green-700
                           text-white text-sm font-semibold transition"
                >
                    ✓ Terapkan Wall
                </button>

            </div>

            <div
                id="ai-wall-error"
                class="hidden mt-4 rounded-lg
                       bg-red-50 border border-red-200
                       px-4 py-3 text-sm text-red-700"
                role="alert"
            ></div>
            <p id="ai-wall-apply-status" class="mt-3 text-sm" aria-live="polite"></p>

            <div
                id="ai-wall-list"
                class="mt-4 space-y-2 max-h-64 overflow-y-auto"
            ></div>
            <div id="ai-wall-review-area" class="hidden mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
                <h4 class="text-sm font-semibold text-amber-900">Kandidat Wall Tambahan — Perlu Diperiksa</h4>
                <p class="mt-1 text-xs text-amber-800">Kandidat AI tidak langsung dimasukkan ke denah karena bisa berupa garis dekoratif, batas gambar, atau duplikasi sisi Room. Centang hanya garis yang benar-benar terlihat sebagai dinding pada gambar asli.</p>
                <div id="ai-wall-review-list" class="mt-3 space-y-2"></div>
            </div>

        </div>

    </div>

    {{-- =========================
         AI OPENING ANALYSIS
    ========================= --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-gray-800">🚪 AI Door / Opening Analysis</h2>
                <p class="text-sm text-gray-500 mt-1">Analisis pintu dari gambar, ditambah saran posisi berdasarkan hubungan Room dan Wall tersimpan.</p>
            </div>
            <button type="button" id="ai-opening-analyze-button" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold transition">
                🚪 Analisis Door
            </button>
        </div>
        <div id="ai-opening-result-area" class="hidden mt-5 border-t border-gray-200 pt-5">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <h3 class="font-semibold text-gray-800">Hasil Analisis Door / Opening</h3>
                    <p id="ai-opening-result-message" class="text-sm text-gray-500 mt-1"></p>
                    <p class="text-xs text-violet-700 mt-2">Preview Opening hitam = kandidat belum dipilih. Kandidat terpilih ditampilkan sedikit lebih tebal dengan halo putih. Saran geometri adalah posisi awal, bukan deteksi visual pintu.</p>
                </div>
                <button type="button" id="ai-opening-apply-button" class="hidden px-4 py-2 rounded-lg bg-green-600 hover:bg-green-700 text-white text-sm font-semibold transition">
                    ✓ Terapkan Opening
                </button>
            </div>
            <div id="ai-opening-error" class="hidden mt-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700" role="alert"></div>
            <div id="ai-opening-review-confirmation" class="hidden mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3">
                <label class="flex items-start gap-2 text-sm text-amber-900">
                    <input id="ai-opening-review-ack" type="checkbox" class="mt-0.5 rounded border-amber-400 text-amber-700 focus:ring-amber-500">
                    <span>Saya memahami saran geometri dibuat sebagai posisi awal dari empat sisi Wall, bukan bukti visual pintu. Setelah diterapkan, saya akan memeriksa denah dan menghapus kandidat yang ternyata bukan pintu.</span>
                </label>
                <p class="mt-2 text-xs text-amber-800">Satu kandidat awal dibuat untuk setiap Room yang memiliki empat sisi Wall. Ruangan yang ternyata tidak memiliki pintu dapat dihapus manual setelah diterapkan. Deteksi visual AI tetap perlu diperiksa terpisah.</p>
            </div>
            <p id="ai-opening-apply-status" class="mt-3 text-sm" aria-live="polite"></p>
            <div id="ai-opening-list" class="mt-4 space-y-2 max-h-64 overflow-y-auto"></div>
        </div>
    </div>

    {{-- =========================
         AI ROOM INFORMATION
    ========================= --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-gray-800">📝 AI Pengisi Informasi Ruangan</h2>
                <p class="text-sm text-gray-500 mt-1">AI membuat draf fungsi, deskripsi, kapasitas, dan fasilitas berdasarkan label serta bukti pada denah. Semua saran bisa diedit dan diperiksa sebelum disimpan.</p>
            </div>
            <button type="button" id="ai-room-info-analyze-button" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition">
                📝 Analisis Informasi Room
            </button>
        </div>

        <div id="ai-room-info-error" class="hidden mt-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700" role="alert"></div>
        <div id="ai-room-info-global-status" class="hidden mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800" role="status" aria-live="polite"></div>

        <div id="ai-room-info-result-area" class="hidden mt-5 border-t border-gray-200 pt-5">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4">
                <div class="min-w-0">
                    <h3 class="font-semibold text-gray-800">Pratinjau Informasi Room</h3>
                    <p id="ai-room-info-result-message" class="text-sm text-gray-500 mt-1"></p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-600 rounded-lg border border-gray-200 px-3 py-2">
                        <input id="ai-room-info-overwrite" type="checkbox" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        Timpa informasi yang sudah ada
                    </label>
                    <button type="button" id="ai-room-info-apply-button" class="px-4 py-2 rounded-lg bg-green-600 hover:bg-green-700 text-white text-sm font-semibold transition">
                        ✓ Terapkan Informasi Terpilih
                    </button>
                </div>
            </div>
            <p class="text-xs text-amber-700 mb-2">Kapasitas hanya diisi jika angka terlihat/tersedia. Saran fasilitas AI dapat berasal dari fungsi ruangan, bukan bukti bahwa fasilitas sudah tersedia. Periksa dan sesuaikan sebelum menerapkan.</p>
            <p id="ai-room-info-apply-status" class="text-xs text-gray-500 mb-3" aria-live="polite"></p>
            <div id="ai-room-info-suggestion-list" class="space-y-3 max-h-[640px] overflow-y-auto pr-1"></div>
        </div>
    </div>

        </div>
    </details>

    {{-- =========================
        TAMBAH RUANGAN
    ========================= --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-6">

        {{-- HEADER --}}
        <div class="flex items-center justify-between gap-4">

            <div>
                <h2 class="text-lg font-semibold text-gray-800">
                    ➕ Tambah Ruangan
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Tambahkan ruangan baru secara manual.
                </p>
            </div>

            <button
                type="button"
                onclick="toggleAddRoomForm()"
                id="add-room-toggle"
                class="inline-flex items-center gap-2
                    px-4 py-2 rounded-lg
                    bg-blue-600 hover:bg-blue-700
                    text-white text-sm font-semibold
                    transition"
            >
                ➕ Tambah
            </button>

        </div>


        {{-- FORM TAMBAH --}}
        <div
            id="add-room-form"
            class="room-edit-form mt-5 border-t border-gray-200 pt-5"
        >

            <form
                method="POST"
                enctype="multipart/form-data"
                action="{{ route('admin.maps.rooms.store', $map) }}"
            >
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                    {{-- NAMA --}}
                    <div>
                        <label
                            for="name"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Nama Ruangan
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Contoh: Ruang 28"
                            required
                            class="w-full rounded-lg border border-gray-300
                                px-3 py-2 text-sm
                                focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>


                    {{-- KODE --}}
                    <div>
                        <label
                            for="code"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Kode Ruangan
                        </label>

                        <input
                            type="text"
                            id="code"
                            name="code"
                            value="{{ old('code') }}"
                            placeholder="Contoh: R28"
                            class="w-full rounded-lg border border-gray-300
                                px-3 py-2 text-sm
                                focus:border-blue-500 focus:ring-blue-500"
                        >
                        <p class="mt-1 text-[10px] text-gray-500">Kode harus unik dalam denah ini.</p>
                    </div>


                    {{-- LANTAI --}}
                    <div>
                        <label
                            for="floor"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Lantai
                        </label>

                        <input
                            type="text"
                            id="floor"
                            name="floor"
                            value="{{ old('floor') }}"
                            placeholder="Contoh: Lantai 2"
                            class="w-full rounded-lg border border-gray-300
                                px-3 py-2 text-sm
                                focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>


                    {{-- FUNGSI --}}
                    <div>
                        <label
                            for="function"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Fungsi Ruangan
                        </label>

                        <input
                            type="text"
                            id="function"
                            name="function"
                            value="{{ old('function') }}"
                            placeholder="Contoh: Ruang Kelas"
                            class="w-full rounded-lg border border-gray-300
                                px-3 py-2 text-sm
                                focus:border-blue-500 focus:ring-blue-500"
                        >
                    </div>


                    {{-- KAPASITAS --}}
                    <div>
                        <label
                            for="capacity"
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Kapasitas
                        </label>

                        <input
                            type="number"
                        id="capacity"
                        name="capacity"
                        value="{{ old('capacity') }}"
                        min="0"
                        placeholder="Contoh: 32"
                        class="w-full rounded-lg border border-gray-300
                               px-3 py-2 text-sm
                               focus:border-blue-500 focus:ring-blue-500"
                    >
                </div>


                {{-- DESKRIPSI --}}
                <div class="md:col-span-2">
                    <label
                        for="description"
                        class="block text-sm font-medium text-gray-700 mb-1"
                    >
                        Deskripsi
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        placeholder="Deskripsi tambahan tentang ruangan..."
                        class="w-full rounded-lg border border-gray-300
                               px-3 py-2 text-sm
                               focus:border-blue-500 focus:ring-blue-500"
                    >{{ old('description') }}</textarea>
                </div>

            </div>


            <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2" data-room-facility-field>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Fasilitas Ruangan</label>
                    @php
                        $createSelectedFacilities = collect(preg_split('/[\r\n,;]+/', (string) old('facilities_text', '')) ?: [])->map(fn ($value) => trim($value))->filter()->values()->all();
                    @endphp
                    <details class="room-facility-picker rounded-lg border border-gray-200 bg-white" data-room-facility-picker open>
                        <summary class="room-facility-summary cursor-pointer select-none px-3 py-2.5 text-sm font-semibold text-gray-700">Pilih fasilitas</summary>
                        <div class="room-facility-options flex max-h-52 flex-wrap gap-2 overflow-y-auto border-t border-gray-100 p-3">
                            @foreach ($facilityOptions as $facilityOption)
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-700 hover:border-blue-300 hover:bg-blue-50">
                                    <input type="checkbox" name="facility_options[]" value="{{ $facilityOption }}" @checked(in_array($facilityOption, $createSelectedFacilities, true)) class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span>{{ $facilityOption }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="flex flex-col gap-2 border-t border-gray-100 p-3 sm:flex-row">
                            <input type="text" maxlength="80" class="room-facility-custom-input min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Tambah fasilitas yang belum ada di pilihan">
                            <button type="button" class="room-facility-add-button rounded-lg bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100">+ Tambah fasilitas</button>
                        </div>
                    </details>
                    <textarea id="facilities_text" name="facilities_text" rows="2" placeholder="Contoh: Proyektor, AC, Wi-Fi (pisahkan dengan koma atau baris baru)" class="room-facilities-value sr-only" aria-hidden="true">{{ old('facilities_text') }}</textarea>
                    <p class="mt-1 text-xs text-gray-500">Centang fasilitas yang benar-benar tersedia. Gunakan tombol tambah untuk memasukkan fasilitas yang belum ada di daftar.</p>
                </div>
                <div class="md:col-span-2">
                    @include('admin.rooms.partials.custom-fields-editor', ['customFields' => old('custom_fields', $sharedRoomIdentityFields ?? [])])
                </div>
                <div class="md:col-span-2">
                    <label for="room-photo-create" class="block text-sm font-medium text-gray-700 mb-1">Foto Ruangan / Fasilitas</label>
                    <input id="room-photo-create" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-gray-500">JPG, PNG, atau WEBP. Maksimal 5 MB.</p>
                    <div id="room-photo-create-preview-wrap" class="mt-2 hidden">
                        <img id="room-photo-create-preview" class="h-28 w-44 rounded-lg border border-gray-200 object-cover" alt="Pratinjau foto ruangan">
                    </div>
                    @error('photo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- INFO POSISI --}}
            <div class="mt-5 rounded-lg bg-blue-50 border border-blue-100 p-4">

                <div class="flex gap-3">

                    <div class="text-blue-600 text-lg">
                        ℹ️
                    </div>

                    <div>
                        <p class="text-sm font-medium text-blue-800">
                            Posisi awal otomatis
                        </p>

                        <p class="text-xs text-blue-700 mt-1">
                            Setelah ditambahkan, ruangan akan muncul sebagai
                            kotak di denah. Kamu bisa memilih, menggeser,
                            dan mengubah ukurannya secara manual.
                        </p>
                    </div>

                </div>

            </div>


            {{-- BUTTON --}}
            <div class="mt-5 flex justify-end gap-2">

                <button
                    type="button"
                    onclick="toggleAddRoomForm()"
                    class="px-4 py-2 rounded-lg
                           bg-gray-200 hover:bg-gray-300
                           text-gray-700 text-sm font-semibold"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="inline-flex items-center gap-2
                           px-5 py-2.5 rounded-lg
                           bg-green-600 hover:bg-green-700
                           text-white text-sm font-semibold
                           transition"
                >
                    💾 Simpan Ruangan
                </button>

            </div>

        </form>

    </div>

    </div>

    {{-- =========================
         MAP EDITOR
    ========================= --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-6">

        <div class="mb-5">
            <h2 class="text-lg font-semibold text-gray-800">
                🗺️ Editor Denah
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                Pilih ruangan pada denah untuk melihat dan mengatur posisinya.
                Kotak biru adalah ruangan yang sudah tersimpan.
            </p>
            <p class="text-xs text-blue-700 bg-blue-50 border border-blue-100 rounded-lg px-3 py-2 mt-3">
                <strong>Pilih banyak objek:</strong> tahan <kbd class="px-1.5 py-0.5 rounded bg-white border border-blue-200">Ctrl</kbd> (Windows) atau <kbd class="px-1.5 py-0.5 rounded bg-white border border-blue-200">⌘ Command</kbd> (Mac), lalu klik Room, Wall, Opening, atau Door lainnya. Klik ikon silang untuk membatalkan semua pilihan.
            </p>

            <div class="mt-3 flex flex-wrap gap-2" aria-label="Visibilitas elemen editor">
                <button
                    type="button"
                    id="room-label-visibility-toggle"
                    aria-pressed="true"
                    class="px-3 py-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold transition"
                >
                    Label: Tampil
                </button>
                <button
                    type="button"
                    id="room-control-points-visibility-toggle"
                    aria-pressed="true"
                    class="px-3 py-2 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold transition"
                >
                    Titik Kontrol: Tampil
                </button>
            </div>
        </div>

        {{-- =========================
             MAP AREA
        ========================= --}}
        <div
            id="room-editor"
            class="room-editor"
        >
            <div id="bulk-selection-toolbar-editor" class="hidden bulk-editor-toolbar" role="toolbar" aria-label="Aksi pilihan pada denah">
                <button type="button" id="bulk-selection-delete-editor" data-bulk-action="delete" aria-label="Hapus item terpilih" title="Hapus pilihan">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>
                </button>
                <button type="button" id="bulk-selection-clear-editor" data-bulk-action="clear" aria-label="Batalkan semua pilihan" title="Batal pilih">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- DENAH --}}
            <img
                src="{{ asset($map->image) }}"
                alt="{{ $map->name }}"
                id="school-map"
            >

            {{-- LAYER WALL AI --}}
            <svg
                id="ai-wall-layer"
                class="ai-wall-layer"
                viewBox="0 0 100 100"
                preserveAspectRatio="none"
                xmlns="http://www.w3.org/2000/svg"
                aria-hidden="true"
            ></svg>

            {{-- LAYER DOOR / OPENING --}}
            <svg
                id="opening-layer"
                class="opening-layer"
                viewBox="0 0 100 100"
                preserveAspectRatio="none"
                xmlns="http://www.w3.org/2000/svg"
                aria-hidden="true"
            ></svg>

            {{-- DOOR TERSIMPAN DARI TABEL DOORS --}}
            <svg
                id="door-layer"
                class="door-layer"
                viewBox="0 0 100 100"
                preserveAspectRatio="none"
                xmlns="http://www.w3.org/2000/svg"
                aria-label="Door tersimpan"
            ></svg>

            {{-- =========================
                 SAVED ROOMS
            ========================= --}}
            @foreach($mapRooms as $room)

                @if(
                    $room->x !== null &&
                    $room->y !== null &&
                    $room->width !== null &&
                    $room->height !== null
                )

                    <div
                        id="saved-room-{{ $room->id }}"
                        class="saved-room"
                        data-room-id="{{ $room->id }}"
                        data-update-url="{{ route('admin.maps.rooms.update', [$map, $room]) }}"
                        data-name="{{ $room->name }}"
                        data-code="{{ $room->code }}"
                        data-floor="{{ $room->floor }}"
                        data-function="{{ $room->function }}"
                        data-capacity="{{ $room->capacity }}"
                        data-description="{{ $room->description }}"
                        style="
                            left: {{ $room->x }}%;
                            top: {{ $room->y }}%;
                            width: {{ $room->width }}%;
                            height: {{ $room->height }}%;
                        "
                    >

                        {{-- LABEL --}}
                        <span class="saved-room-label">
                            {{ $room->name }}
                        </span>


                        {{-- RESIZE HANDLE --}}
                        <div
                            class="resize-handle absolute -right-2 -bottom-2
                                   w-4 h-4 bg-white border-2
                                   border-blue-600 rounded-full
                                   cursor-se-resize"
                        ></div>

                    </div>

                @endif

            @endforeach

        </div>



        {{-- Wall editor is available on demand to keep the main room editor focused. --}}
        <details id="wall-editor-foldout" class="admin-foldout mt-5">
            <summary class="admin-foldout-summary">
                <span class="admin-foldout-icon" aria-hidden="true">🧱</span>
                <span class="admin-foldout-heading">
                    <strong>Wall Editor</strong>
                    <small>Pilih, geser endpoint, atau tambah Wall secara manual.</small>
                </span>
                <span class="admin-foldout-action">Buka editor <span aria-hidden="true">⌄</span></span>
            </summary>
            <div class="admin-foldout-body">
                <div
                    id="ai-wall-editor-panel"
                    class="rounded-xl border border-gray-200 bg-gray-50 p-4"
                >
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h3 class="font-semibold text-gray-800">
                        🧱 Wall Editor
                    </h3>
                    <p class="text-xs text-gray-500 mt-1">
                        Aktifkan editor untuk memilih, menggeser endpoint, atau menambah wall.
                        Penghapusan record dilakukan melalui toolbar Hapus Pilihan di denah.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        id="ai-wall-edit-toggle"
                        class="px-3 py-2 rounded-lg bg-gray-800 hover:bg-gray-900 text-white text-sm font-semibold transition"
                    >
                        ✏️ Aktifkan Editor
                    </button>

                    <button
                        type="button"
                        id="ai-wall-add-button"
                        disabled
                        class="px-3 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 disabled:bg-gray-300 disabled:cursor-not-allowed text-white text-sm font-semibold transition"
                    >
                        ＋ Tambah Wall
                    </button>

                    <button
                        type="button"
                        id="ai-wall-save-button"
                        disabled
                        class="px-3 py-2 rounded-lg bg-green-600 hover:bg-green-700 disabled:bg-gray-300 disabled:cursor-not-allowed text-white text-sm font-semibold transition"
                    >
                        💾 Simpan Wall
                    </button>
                </div>
            </div>

            <div
                id="ai-wall-editor-status"
                class="mt-3 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-600"
            >
                Editor belum aktif.
            </div>

            <div
                id="ai-wall-editor-controls"
                class="hidden mt-3 grid grid-cols-1 md:grid-cols-3 gap-3"
            >
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">
                        Wall terpilih
                    </label>
                    <div
                        id="ai-wall-selected-label"
                        class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700"
                    >
                        Belum ada
                    </div>
                </div>

                <div>
                    <label
                        for="ai-wall-type-select"
                        class="block text-xs font-semibold text-gray-600 mb-1"
                    >
                        Tipe Wall
                    </label>
                    <select
                        id="ai-wall-type-select"
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm"
                        disabled
                    >
                        <option value="room">Room</option>
                        <option value="corridor">Corridor</option>
                        <option value="building">Building</option>
                        <option value="area">Area</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">

                    <button
                        type="button"
                        id="ai-wall-cancel-add-button"
                        disabled
                        class="px-3 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 disabled:opacity-50 disabled:cursor-not-allowed text-gray-700 text-sm font-semibold transition"
                    >
                        Batal Tambah
                    </button>
                </div>
            </div>

            <div
                id="ai-wall-editor-help"
                class="hidden mt-3 rounded-lg bg-blue-50 border border-blue-100 px-3 py-2 text-xs text-blue-700"
            >
                <strong>Tips:</strong>
                klik garis untuk memilih. Setelah terpilih, tarik titik biru
                di ujung garis untuk mengubah posisi wall. Untuk membuat wall baru,
                klik <strong>＋ Tambah Wall</strong>, lalu klik dua titik pada denah.
            </div>
                </div>
            </div>
        </details>

        {{-- Door/Opening editor is also folded by default. --}}
        <details id="opening-editor-foldout" class="admin-foldout mt-3">
            <summary class="admin-foldout-summary">
                <span class="admin-foldout-icon" aria-hidden="true">🚪</span>
                <span class="admin-foldout-heading">
                    <strong>Door / Opening Editor</strong>
                    <small>Tambah dan atur geometri pintu atau bukaan secara manual.</small>
                </span>
                <span class="admin-foldout-action">Buka editor <span aria-hidden="true">⌄</span></span>
            </summary>
            <div class="admin-foldout-body">
                <div
                    id="opening-editor-panel"
                    class="rounded-xl border border-gray-200 bg-gray-50 p-4"
                >
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h3 class="font-semibold text-gray-800">
                        🚪 Door / Opening Editor
                    </h3>
                    <p class="text-xs text-gray-500 mt-1">
                        Tambahkan posisi pintu atau bukaan secara manual. Ini menjadi data digital yang nanti bisa dipakai SVG.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        id="opening-editor-toggle"
                        class="px-3 py-2 rounded-lg bg-gray-800 hover:bg-gray-900 text-white text-sm font-semibold transition"
                    >
                        ✏️ Aktifkan Editor
                    </button>

                    <button
                        type="button"
                        id="opening-add-button"
                        disabled
                        class="px-3 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 disabled:bg-gray-300 disabled:cursor-not-allowed text-white text-sm font-semibold transition"
                    >
                        ＋ Tambah Door
                    </button>

                    <button
                        type="button"
                        id="opening-save-button"
                        disabled
                        class="px-3 py-2 rounded-lg bg-green-600 hover:bg-green-700 disabled:bg-gray-300 disabled:cursor-not-allowed text-white text-sm font-semibold transition"
                    >
                        💾 Simpan Door
                    </button>
                </div>
            </div>

            <div
                id="opening-editor-status"
                class="mt-3 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-600"
            >
                Editor belum aktif.
            </div>

            <div
                id="opening-editor-controls"
                class="hidden mt-3 grid grid-cols-1 md:grid-cols-3 gap-3"
            >
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">
                        Opening terpilih
                    </label>
                    <div
                        id="opening-selected-label"
                        class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-700"
                    >
                        Belum ada
                    </div>
                </div>

                <div>
                    <label for="opening-type-select" class="block text-xs font-semibold text-gray-600 mb-1">
                        Tipe
                    </label>
                    <select
                        id="opening-type-select"
                        disabled
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm"
                    >
                        <option value="door">Door</option>
                        <option value="opening">Opening</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">

                    <button
                        type="button"
                        id="opening-cancel-add-button"
                        disabled
                        class="px-3 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 disabled:opacity-50 disabled:cursor-not-allowed text-gray-700 text-sm font-semibold transition"
                    >
                        Batal Tambah
                    </button>
                </div>
            </div>

            <div
                id="opening-editor-help"
                class="hidden mt-3 rounded-lg bg-green-50 border border-green-100 px-3 py-2 text-xs text-green-700"
            >
                <strong>Tips:</strong> aktifkan editor, klik <strong>Tambah Door</strong>, lalu klik 2 titik di ujung bukaan. Setelah dipilih, endpoint dapat digeser.
            </div>
                </div>
            </div>
        </details>

        {{-- =========================
             MAP LEGEND
        ========================= --}}
        <div class="mt-4 flex flex-wrap gap-4 text-xs text-gray-600">

            <div class="flex items-center gap-2">
                <span class="w-4 h-4 rounded border-2 border-blue-600 bg-blue-500/30"></span>
                <span>Ruangan tersimpan</span>
            </div>

            <div class="flex items-center gap-2">
                <span class="w-4 h-4 rounded border-2 border-purple-600 bg-purple-500/20"></span>
                <span>Hasil deteksi AI</span>
            </div>

            <div class="flex items-center gap-2">
                <span class="w-4 h-4 rounded border-2 border-green-600 bg-green-500/30"></span>
                <span>Ruangan dipilih</span>
            </div>

        </div>

    </div>

    {{-- =========================
         JAVASCRIPT MAP EDITOR
    ========================= --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('room-photo-create');
            const wrap = document.getElementById('room-photo-create-preview-wrap');
            const image = document.getElementById('room-photo-create-preview');
            input?.addEventListener('change', function () {
                const file = input.files?.[0];
                if (!file || !image || !wrap || !file.type.startsWith('image/')) return;
                if (image.dataset.previewUrl) URL.revokeObjectURL(image.dataset.previewUrl);
                const previewUrl = URL.createObjectURL(file);
                image.dataset.previewUrl = previewUrl;
                image.src = previewUrl;
                wrap.classList.remove('hidden');
            });
        });

        document.addEventListener('DOMContentLoaded', function () {

            /*
            |--------------------------------------------------------------------------
            | AI MAP ANALYSIS
            |--------------------------------------------------------------------------
            */

            const aiAnalyzeForm =
                document.getElementById('ai-analyze-form');

            const aiAnalyzeButton =
                document.getElementById('ai-analyze-button');

            const aiResultArea =
                document.getElementById('ai-result-area');

            const aiResultMessage =
                document.getElementById('ai-result-message');

            const aiDetectionList =
                document.getElementById('ai-detection-list');

            const aiApplyButton =
                document.getElementById('ai-apply-button');

            const aiError =
                document.getElementById('ai-error');

            let aiDetections = [];
            let aiBatchId = null;

    
            /* =========================================================
            AI WALL ANALYSIS
            ========================================================= */

            const aiWallAnalyzeButton =
                document.getElementById('ai-wall-analyze-button');

            const aiWallResultArea =
                document.getElementById('ai-wall-result-area');

            const aiWallResultMessage =
                document.getElementById('ai-wall-result-message');

            const aiWallApplyButton =
                document.getElementById('ai-wall-apply-button');

            const aiWallError =
                document.getElementById('ai-wall-error');

            const aiWallApplyStatus =
                document.getElementById('ai-wall-apply-status');

            const aiWallList =
                document.getElementById('ai-wall-list');

            const aiWallReviewArea = document.getElementById('ai-wall-review-area');
            const aiWallReviewList = document.getElementById('ai-wall-review-list');

            const aiWallCleanInfo =
                document.getElementById('ai-wall-clean-info');

            const aiWallLayer =
                document.getElementById('ai-wall-layer');

            const openingLayer =
                document.getElementById('opening-layer');

            const persistedWalls = @json($map->walls->values());

            const persistedOpenings = @json($map->openings->values());
            const persistedDoors = @json(\App\Models\Door::query()->where('map_id', $map->id)->orderBy('id')->get()->values());
            const doorLayer = document.getElementById('door-layer');

            let aiWalls = Array.isArray(persistedWalls) ? persistedWalls : [];
            let aiRawWalls = [];
            let aiBaselineWalls = [];
            let aiSuggestedExtraWalls = [];
            const aiSelectedExtraIndexes = new Set();

            // Gunakan batch ID dari wall yang sudah tersimpan.
            let aiWallBatchId =
                aiWalls.find(wall => wall.ai_batch_id)?.ai_batch_id || null;

            // Database AI openings use center x/y + width/height; editor uses line endpoints.
            let openings = (Array.isArray(persistedOpenings) ? persistedOpenings : []).map(opening => {
                if (Number.isFinite(Number(opening.x1)) && Number.isFinite(Number(opening.y1)) &&
                    Number.isFinite(Number(opening.x2)) && Number.isFinite(Number(opening.y2))) {
                    return { ...opening };
                }
                const x = Number(opening.x);
                const y = Number(opening.y);
                const width = Math.max(0.25, Number(opening.width) || 1.5);
                const height = Math.max(0.25, Number(opening.height) || 0.5);
                const side = String(opening.side || 'custom').toLowerCase();
                if (side === 'left' || side === 'right' || (side === 'custom' && height > width)) {
                    return { ...opening, x1: x, y1: y - height / 2, x2: x, y2: y + height / 2 };
                }
                return { ...opening, x1: x - width / 2, y1: y, x2: x + width / 2, y2: y };
            });

            // Selection hanya menerima record tersimpan dari empat tabel ini.
            const bulkSelection = new Map();
            const bulkToolbar = document.getElementById('bulk-selection-toolbar');
            const editorBulkToolbar = document.getElementById('bulk-selection-toolbar-editor');
            const bulkToolbars = [bulkToolbar, editorBulkToolbar].filter(Boolean);
            const bulkDeleteButton = document.getElementById('bulk-selection-delete');
            const bulkRoomEditButton = document.getElementById('bulk-selection-edit-rooms');
            const bulkRoomEditor = document.getElementById('bulk-room-metadata-editor');
            const bulkRoomRows = document.getElementById('bulk-room-metadata-rows');
            const bulkRoomCount = document.getElementById('bulk-room-metadata-count');
            const bulkRoomStatus = document.getElementById('bulk-room-metadata-status');
            const bulkRoomSave = document.getElementById('bulk-room-metadata-save');
            const bulkRoomCancel = document.getElementById('bulk-room-metadata-cancel');
            const bulkRoomUpdateUrl = @json(route('admin.maps.rooms.bulk-update', $map));

            function bulkKey(type, id) { return `${type}:${Number(id)}`; }

            // Toolbar mengikuti titik klik terakhir di dalam editor denah.
            // Koordinat dibatasi agar tombol tidak keluar dari area denah.
            function positionEditorBulkToolbar(event = null, fallbackElement = null) {
                if (!editorBulkToolbar || !editor) return;
                const editorRect = editor.getBoundingClientRect();
                let clientX = event && Number.isFinite(event.clientX) ? event.clientX : null;
                let clientY = event && Number.isFinite(event.clientY) ? event.clientY : null;

                if ((clientX === null || clientY === null) && fallbackElement) {
                    const targetRect = fallbackElement.getBoundingClientRect();
                    clientX = targetRect.left + targetRect.width / 2;
                    clientY = targetRect.top + targetRect.height / 2;
                }
                if (clientX === null || clientY === null) return;

                const toolbarWidth = editorBulkToolbar.offsetWidth || 82;
                const toolbarHeight = editorBulkToolbar.offsetHeight || 44;
                const margin = 10;
                const isMultiSelection = bulkSelection.size > 1;
                const multiOffsetX = isMultiSelection ? 38 : 0;
                const multiOffsetY = isMultiSelection ? -26 : 0;
                const localX = (clientX - editorRect.left) + multiOffsetX;
                const localY = (clientY - editorRect.top) + multiOffsetY;
                const minX = margin + toolbarWidth / 2;
                const maxX = Math.max(minX, editorRect.width - margin - toolbarWidth / 2);
                const minY = toolbarHeight + margin;
                const maxY = Math.max(minY, editorRect.height - margin);

                // Saat memilih beberapa objek, geser toolbar sedikit ke kanan-atas
                // dari klik terakhir agar tidak menutupi objek yang baru dipilih.
                editorBulkToolbar.style.left = `${Math.min(maxX, Math.max(minX, localX))}px`;
                editorBulkToolbar.style.top = `${Math.min(maxY, Math.max(minY, localY))}px`;
            }

            function updateBulkSelectionUI() {
                const count = bulkSelection.size;
                document.querySelectorAll('[data-bulk-type][data-bulk-id]').forEach(element => {
                    const key = bulkKey(element.dataset.bulkType, element.dataset.bulkId);
                    element.classList.toggle('bulk-selected', bulkSelection.has(key));
                });
                const roomCheckboxes = Array.from(document.querySelectorAll('.bulk-room-checkbox[data-room-id]'));
                roomCheckboxes.forEach(input => {
                    input.checked = bulkSelection.has(bulkKey('room', input.dataset.roomId));
                });
                const selectAllCheckbox = document.getElementById('bulk-room-select-all');
                if (selectAllCheckbox) {
                    const selectedRoomCount = roomCheckboxes.filter(input => input.checked).length;
                    selectAllCheckbox.checked = roomCheckboxes.length > 0 && selectedRoomCount === roomCheckboxes.length;
                    selectAllCheckbox.indeterminate = selectedRoomCount > 0 && selectedRoomCount < roomCheckboxes.length;
                }

                bulkToolbars.forEach(toolbar => toolbar.classList.toggle('hidden', count === 0));
                document.querySelectorAll('[data-bulk-action=delete], [data-bulk-action=clear]').forEach(button => {
                    button.disabled = count === 0;
                });
                if (bulkDeleteButton) bulkDeleteButton.disabled = count === 0;
                const selectedRooms = Array.from(bulkSelection.values()).filter(item => item.type === 'room');
                if (bulkRoomEditButton) {
                    bulkRoomEditButton.disabled = selectedRooms.length === 0;
                    bulkRoomEditButton.title = selectedRooms.length
                        ? `Edit seluruh data ${selectedRooms.length} Room terpilih`
                        : 'Pilih minimal satu Room untuk mengedit datanya';
                }
            }

            function setBulkSelection(type, id, additive = false, event = null, fallbackElement = null) {
                if (!id || !['room', 'wall', 'opening', 'door'].includes(type)) return;
                const key = bulkKey(type, id);
                if (additive) {
                    if (bulkSelection.has(key)) bulkSelection.delete(key);
                    else bulkSelection.set(key, { type, id: Number(id) });
                } else {
                    bulkSelection.clear();
                    bulkSelection.set(key, { type, id: Number(id) });
                }
                updateBulkSelectionUI();
                if (bulkSelection.size > 0) {
                    requestAnimationFrame(() => positionEditorBulkToolbar(event, fallbackElement));
                }
            }

            function clearBulkSelection() {
                bulkSelection.clear();
                updateBulkSelectionUI();
                bulkRoomEditor?.classList.add('hidden');
            }

            document.getElementById('bulk-selection-clear')?.addEventListener('click', () => {
                clearBulkSelection();
                bulkRoomEditor?.classList.add('hidden');
            });
            function createBulkRoomField(field, value, type = 'text') {
                let control;
                if (field === 'custom_fields') {
                    let fields = {};
                    try { const decoded = JSON.parse(value || '{}'); if (decoded && typeof decoded === 'object' && !Array.isArray(decoded)) fields = decoded; } catch (_) {}
                    control = window.createRoomCustomFieldsWidget(fields, { bulkRoomField: 'custom_fields' });
                } else if (field === 'floor') {
                    control = document.createElement('select');
                    control.className = 'w-28 rounded-md border border-gray-300 px-2 py-2 text-xs';
                    ['Lantai 1', 'Lantai 2'].forEach(optionValue => {
                        const option = document.createElement('option');
                        option.value = optionValue;
                        option.textContent = optionValue;
                        control.appendChild(option);
                    });
                    control.value = value || 'Lantai 1';
                } else if (field === 'facilities_text' || field === 'description') {
                    control = document.createElement('textarea');
                    control.rows = 2;
                    control.className = 'min-w-44 w-full rounded-md border border-gray-300 px-2 py-1.5 text-xs';
                    control.value = value || '';
                } else if (field === 'requires_door') {
                    control = document.createElement('input');
                    control.type = 'checkbox';
                    control.checked = Boolean(value);
                    control.className = 'rounded border-gray-300 text-blue-600';
                } else {
                    control = document.createElement('input');
                    control.type = type;
                    control.className = 'w-full min-w-24 rounded-md border border-gray-300 px-2 py-2 text-xs';
                    control.value = value ?? '';
                    if (field === 'capacity') { control.min = '0'; control.max = '5000'; }
                    if (field === 'name') control.required = true;
                }
                control.dataset.bulkRoomField = field;
                return control;
            }

            function openBulkRoomMetadataEditor() {
                const roomIds = Array.from(bulkSelection.values())
                    .filter(item => item.type === 'room')
                    .map(item => Number(item.id));
                if (!roomIds.length || !bulkRoomEditor || !bulkRoomRows) return;
                bulkRoomRows.replaceChildren();

                roomIds.forEach(id => {
                    const card = document.querySelector(`.room-list-item [data-room-id="${id}"]`)?.closest('.room-list-item')
                        || Array.from(document.querySelectorAll('.room-list-item')).find(item => item.querySelector(`.bulk-room-checkbox[data-room-id="${id}"]`));
                    const form = card?.querySelector(`form[data-room-id="${id}"]`) || card?.querySelector('form');
                    if (!card || !form) return;
                    const getValue = name => form.querySelector(`[name="${name}"]`)?.value ?? '';
                    const row = document.createElement('tr');
                    row.dataset.roomId = String(id);
                    const addCell = control => {
                        const cell = document.createElement('td');
                        cell.className = 'px-3 py-2 align-top';
                        cell.appendChild(control);
                        row.appendChild(cell);
                    };
                    const roomLabel = document.createElement('div');
                    roomLabel.className = 'min-w-40';
                    const roomName = document.createElement('strong');
                    roomName.className = 'block text-xs text-gray-800';
                    roomName.textContent = getValue('name') || `Room #${id}`;
                    const roomIdLabel = document.createElement('small');
                    roomIdLabel.className = 'text-[10px] text-gray-400';
                    roomIdLabel.textContent = `ID #${id}`;
                    roomLabel.append(roomName, roomIdLabel);
                    addCell(roomLabel);
                    addCell(createBulkRoomField('name', getValue('name')));
                    addCell(createBulkRoomField('code', getValue('code')));
                    addCell(createBulkRoomField('floor', getValue('floor')));
                    addCell(createBulkRoomField('function', getValue('function')));
                    addCell(createBulkRoomField('capacity', getValue('capacity'), 'number'));
                    addCell(createBulkRoomField('facilities_text', getValue('facilities_text')));
                    addCell(createBulkRoomField('description', getValue('description')));
                    addCell(createBulkRoomField('custom_fields', getValue('custom_fields') || card.dataset.roomCustomFields || '{}'));
                    addCell(createBulkRoomField('requires_door', card.dataset.roomRequiresDoor !== '0'));
                    bulkRoomRows.appendChild(row);
                });

                if (!bulkRoomRows.children.length) {
                    if (bulkRoomStatus) bulkRoomStatus.textContent = 'Data Room yang dipilih tidak ditemukan.';
                    return;
                }
                if (bulkRoomCount) bulkRoomCount.textContent = `${bulkRoomRows.children.length} Room dipilih.`;
                if (bulkRoomStatus) bulkRoomStatus.textContent = 'Setiap baris mengedit data Room masing-masing. Posisi dan ukuran denah tidak diubah.';
                bulkRoomEditor.classList.remove('hidden');
                requestAnimationFrame(() => bulkRoomEditor.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            }

            bulkRoomEditButton?.addEventListener('click', openBulkRoomMetadataEditor);
            bulkRoomCancel?.addEventListener('click', () => bulkRoomEditor?.classList.add('hidden'));
            bulkRoomSave?.addEventListener('click', async () => {
                const rows = Array.from(bulkRoomRows?.querySelectorAll('tr[data-room-id]') || []);
                if (!rows.length) return;
                const rooms = rows.map(row => {
                    const value = field => row.querySelector(`[data-bulk-room-field="${field}"]`);
                    return {
                        id: Number(row.dataset.roomId),
                        name: String(value('name')?.value || '').trim(),
                        code: value('code')?.value || null,
                        floor: value('floor')?.value || 'Lantai 1',
                        function: value('function')?.value || null,
                        capacity: value('capacity')?.value === '' ? null : Number(value('capacity')?.value),
                        facilities_text: value('facilities_text')?.value || '',
                        description: value('description')?.value || null,
                        custom_fields: window.serializeRoomCustomFieldsWidget?.(value('custom_fields')) || '{}',
                        requires_door: Boolean(value('requires_door')?.checked),
                    };
                });
                const invalid = rooms.find(room => !room.name);
                if (invalid) {
                    if (bulkRoomStatus) bulkRoomStatus.textContent = `Nama Room #${invalid.id} wajib diisi.`;
                    bulkRoomRows.querySelector(`tr[data-room-id="${invalid.id}"] [data-bulk-room-field="name"]`)?.focus();
                    return;
                }

                bulkRoomSave.disabled = true;
                bulkRoomSave.textContent = 'Menyimpan...';
                if (bulkRoomStatus) bulkRoomStatus.textContent = 'Menyimpan seluruh data Room...';
                try {
                    const response = await fetch(bulkRoomUpdateUrl, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        },
                        body: JSON.stringify({ rooms }),
                    });
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok || !result.success) throw new Error(result.message || `HTTP ${response.status}`);
                    if (bulkRoomStatus) bulkRoomStatus.textContent = result.message || 'Data Room berhasil diperbarui.';
                    window.location.reload();
                } catch (error) {
                    if (bulkRoomStatus) bulkRoomStatus.textContent = error.message || 'Gagal menyimpan data Room.';
                    bulkRoomSave.disabled = false;
                    bulkRoomSave.textContent = '💾 Simpan semua perubahan';
                }
            });
            document.getElementById('bulk-selection-delete-editor')?.addEventListener('click', () => bulkDeleteButton?.click());
            document.getElementById('bulk-selection-clear-editor')?.addEventListener('click', () => {
                clearBulkSelection();
                bulkRoomEditor?.classList.add('hidden');
            });

            window.setBulkRoomSelection = function(id, checked) {
                const key = bulkKey('room', id);
                if (checked) bulkSelection.set(key, { type: 'room', id: Number(id) });
                else bulkSelection.delete(key);
                updateBulkSelectionUI();
            };

            bulkDeleteButton?.addEventListener('click', async function() {
                const items = Array.from(bulkSelection.values());
                if (!items.length) return;
                const confirmed = window.confirm(`Hapus ${items.length} elemen yang dipilih?\n\nData yang dihapus tidak dapat dikembalikan.`);
                if (!confirmed) return;
                bulkDeleteButton.disabled = true;
                bulkDeleteButton.dataset.originalHtml = bulkDeleteButton.innerHTML;
                bulkDeleteButton.textContent = 'Menghapus...';
                try {
                    const response = await fetch('{{ route('admin.maps.bulk-elements.destroy', $map) }}', {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || aiAnalyzeForm?.querySelector('input[name="_token"]')?.value || ''
                        },
                        body: JSON.stringify({ items })
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) throw new Error(result.message || 'Penghapusan gagal.');
                    window.location.reload();
                } catch (error) {
                    alert(error.message || 'Gagal menghapus pilihan.');
                    bulkDeleteButton.disabled = false;
                    bulkDeleteButton.innerHTML = bulkDeleteButton.dataset.originalHtml || '🗑️ Hapus Pilihan';
                }
            });

            function renderDoors(items) {
                if (!doorLayer) return;
                doorLayer.innerHTML = '';
                (Array.isArray(items) ? items : []).forEach((door, index) => {
                    const values = [door.x1, door.y1, door.x2, door.y2].map(Number);
                    if (!values.every(Number.isFinite) || !door.id) return;
                    const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
                    line.setAttribute('x1', values[0]); line.setAttribute('y1', values[1]);
                    line.setAttribute('x2', values[2]); line.setAttribute('y2', values[3]);
                    line.classList.add('door-line');
                    line.dataset.bulkType = 'door';
                    line.dataset.bulkId = door.id;
                    line.setAttribute('aria-label', `Door #${door.id}`);
                    line.addEventListener('click', event => {
                        event.preventDefault(); event.stopPropagation();
                        setBulkSelection('door', door.id, event.ctrlKey || event.metaKey, event, line);
                    });
                    doorLayer.appendChild(line);
                });
                updateBulkSelectionUI();
            }

            // AI Opening preview/apply state is separate from manual editor state.
            const aiOpeningAnalyzeButton = document.getElementById('ai-opening-analyze-button');
            const aiOpeningResultArea = document.getElementById('ai-opening-result-area');
            const aiOpeningResultMessage = document.getElementById('ai-opening-result-message');
            const aiOpeningApplyButton = document.getElementById('ai-opening-apply-button');
            const aiOpeningError = document.getElementById('ai-opening-error');
            const aiOpeningList = document.getElementById('ai-opening-list');
            const aiOpeningReviewConfirmation = document.getElementById('ai-opening-review-confirmation');
            const aiOpeningReviewAck = document.getElementById('ai-opening-review-ack');
            const aiOpeningApplyStatus = document.getElementById('ai-opening-apply-status');
            let aiDetectedOpenings = [];
            let aiOpeningBatchId = null;


            /* =========================================================
            ANALISIS WALL
            ========================================================= */

            if (aiWallAnalyzeButton) {

                aiWallAnalyzeButton.addEventListener(
                    'click',
                    async function () {

                        aiWallAnalyzeButton.disabled = true;

                        aiWallAnalyzeButton.textContent =
                            '⏳ Menganalisis Wall...';

                        if (aiWallError) {
                            aiWallError.classList.add('hidden');
                            aiWallError.textContent = '';
                        }
                        if (aiWallApplyStatus) {
                            aiWallApplyStatus.textContent = '';
                            aiWallApplyStatus.className = 'mt-3 text-sm';
                        }

                        if (aiWallResultArea) {
                            aiWallResultArea.classList.add('hidden');
                        }

                        if (aiWallApplyButton) {
                            aiWallApplyButton.classList.add('hidden');
                        }
                        aiSelectedExtraIndexes.clear();
                        aiSuggestedExtraWalls = [];
                        aiBaselineWalls = [];
                        if (aiWallReviewArea) aiWallReviewArea.classList.add('hidden');
                        if (aiWallReviewList) aiWallReviewList.replaceChildren();


                        try {

                            /*
                            |--------------------------------------------------------------------------
                            | AMBIL CSRF TOKEN DARI FORM AI ROOM
                            |--------------------------------------------------------------------------
                            | Jangan ambil dari meta csrf-token.
                            | Form AI Room sudah memiliki @csrf dan terbukti bekerja.
                            */

                            const aiAnalyzeForm =
                                document.getElementById('ai-analyze-form');

                            const csrfToken =
                                aiAnalyzeForm
                                    ?.querySelector('input[name="_token"]')
                                    ?.value;


                            if (!csrfToken) {

                                throw new Error(
                                    'CSRF token tidak ditemukan. Pastikan form AI Map memiliki @csrf.'
                                );

                            }


                            /*
                            |--------------------------------------------------------------------------
                            | REQUEST AI WALL
                            |--------------------------------------------------------------------------
                            */

                            const response =
                                await fetch(
                                    '{{ route('admin.maps.ai.walls.analyze', $map) }}',
                                    {
                                        method: 'POST',

                                        headers: {
                                            'Accept':
                                                'application/json',

                                            'Content-Type':
                                                'application/json',

                                            'X-CSRF-TOKEN':
                                                csrfToken
                                        },

                                        body:
                                            JSON.stringify({})
                                    }
                                );


                            /*
                            |--------------------------------------------------------------------------
                            | BACA RESPONSE
                            |--------------------------------------------------------------------------
                            */

                            const result =
                                await response.json();


                            if (
                                !response.ok ||
                                !result.success
                            ) {

                                throw new Error(
                                    result.message ||
                                    `Gagal menganalisis wall. HTTP ${response.status}`
                                );

                            }


                            /*
                            |--------------------------------------------------------------------------
                            | SIMPAN HASIL
                            |--------------------------------------------------------------------------
                            */

                            aiRawWalls =
                                Array.isArray(result.walls)
                                    ? result.walls
                                    : [];

                            // Bersihkan hasil AI sebelum preview dan sebelum Apply.
                            // Backend sudah memvalidasi dan mendeduplikasi hasil.
                            // Jangan menghapus garis identik antar-Room: sisi bersama
                            // memang harus tersimpan sebagai dua record dengan room_id berbeda.
                            aiWalls = cleanWallSegments(aiRawWalls);
                            aiBaselineWalls = aiWalls.map(wall => ({ ...wall }));
                            aiSuggestedExtraWalls = cleanWallSegments(
                                Array.isArray(result.suggested_extra_walls) ? result.suggested_extra_walls : []
                            );
                            aiSelectedExtraIndexes.clear();

                            aiWallBatchId =
                                result.batch_id || null;


                            /*
                            |--------------------------------------------------------------------------
                            | TAMPILKAN HASIL
                            |--------------------------------------------------------------------------
                            */

                            if (aiWallResultMessage) {

                                const baselineCount = Number(result.baseline_count || 0);
                                const roomBoundBaselineCount = Number(result.room_bound_baseline_count ?? baselineCount);
                                const roomBoundExtraCount = Number(result.room_bound_extra_count || 0);
                                const unownedExtraCount = Number(result.unowned_extra_count || 0);
                                const reviewExtraCount = Number(result.review_extra_count ?? aiSuggestedExtraWalls.length);
                                const rejectedExtraCounts = result.rejected_extra_counts || {};
                                const filteredExtraCount = Object.values(rejectedExtraCounts)
                                    .reduce((total, count) => total + (Number(count) || 0), 0);
                                const providerLabel = result.provider ? `Provider: ${result.provider}. ` : '';
                                const providerWarning = result.provider_warning ? ` ${result.provider_warning}` : '';
                                const filteredNote = filteredExtraCount
                                    ? ` Sistem mengabaikan ${filteredExtraCount} kandidat yang berupa batas gambar, duplikat perimeter Room, atau geometri tidak valid.`
                                    : '';
                                aiWallResultMessage.textContent =
                                    `${baselineCount} perimeter Room siap dipreview; ${roomBoundBaselineCount} otomatis terhubung ke Room dan akan mengikuti posisi/lantainya. ${reviewExtraCount} kandidat tambahan AI menunggu pemeriksaan visual.${roomBoundExtraCount ? ` ${roomBoundExtraCount} kandidat tambahan memiliki pemilik Room yang cocok.` : ''}${unownedExtraCount ? ` ${unownedExtraCount} kandidat tambahan merupakan Wall umum karena tidak memiliki satu Room pemilik yang unik.` : ''}${filteredNote} ${providerLabel}${providerWarning}`;

                            }

                            if (aiWallCleanInfo) {
                                const deduplicatedCount = Number(result.deduplicated_count ?? 0);
                                const invalidCount = Math.max(0, aiRawWalls.length - aiWalls.length);
                                const baselineCount = Number(result.baseline_count || 0);
                                const reviewExtraCount = Number(result.review_extra_count ?? aiSuggestedExtraWalls.length);
                                const reviewCount = Number(result.review_count || 0);
                                const roomBoundBaselineCount = Number(result.room_bound_baseline_count ?? result.baseline_count ?? 0);
                                const roomBoundExtraCount = Number(result.room_bound_extra_count || 0);
                                const unownedExtraCount = Number(result.unowned_extra_count || 0);
                                const filteredExtraCount = Object.values(result.rejected_extra_counts || {})
                                    .reduce((total, count) => total + (Number(count) || 0), 0);
                                aiWallCleanInfo.innerHTML = `
                                    <span class="ai-wall-clean-badge">🏠 Baseline Room: ${baselineCount}</span>
                                    <span class="ai-wall-clean-badge">🔗 Terikat otomatis: ${roomBoundBaselineCount + roomBoundExtraCount}</span>
                                    <span class="ai-wall-clean-badge">🔎 Review sisi AI: ${reviewCount}</span>
                                    <span class="ai-wall-clean-badge">🟠 Extra perlu dicek: ${reviewExtraCount}</span>
                                    ${unownedExtraCount ? `<span class="ai-wall-clean-badge">↔️ Wall umum tanpa pemilik unik: ${unownedExtraCount}</span>` : ''}
                                    <span class="ai-wall-clean-badge">🧹 Siap dipreview: ${aiWalls.length}</span>
                                    <span class="ai-wall-clean-badge">✂️ Duplikat digabung: ${deduplicatedCount}</span>
                                    ${filteredExtraCount ? `<span class="ai-wall-clean-badge">🚫 Kandidat salah/border diabaikan: ${filteredExtraCount}</span>` : ''}
                                    ${invalidCount ? `<span class="ai-wall-clean-badge">⚠️ Data tidak valid: ${invalidCount}</span>` : ''}
                                `;
                            }

                            if (aiWallResultArea) {
                                aiWallResultArea.classList.remove('hidden');
                            }


                            // Tampilkan kandidat tambahan sebagai opsi manual. Kandidat tidak
                            // masuk ke aiWalls sampai admin mencentang garis yang cocok di denah.
                            if (aiWallReviewList) {
                                aiWallReviewList.replaceChildren();
                                aiSuggestedExtraWalls.forEach((wall, index) => {
                                    const row = document.createElement('label');
                                    row.className = 'flex cursor-pointer items-start gap-3 rounded-lg border border-amber-200 bg-white p-3 text-sm';

                                    const checkbox = document.createElement('input');
                                    checkbox.type = 'checkbox';
                                    checkbox.className = 'mt-0.5 rounded border-amber-400 text-amber-600 focus:ring-amber-500';
                                    checkbox.addEventListener('change', () => {
                                        if (checkbox.checked) aiSelectedExtraIndexes.add(index);
                                        else aiSelectedExtraIndexes.delete(index);

                                        aiWalls = [
                                            ...aiBaselineWalls.map(item => ({ ...item })),
                                            ...Array.from(aiSelectedExtraIndexes)
                                                .sort((a, b) => a - b)
                                                .map(selectedIndex => ({ ...aiSuggestedExtraWalls[selectedIndex] })),
                                        ];
                                        if (aiWallApplyButton) {
                                            aiWallApplyButton.textContent = `✓ Terapkan ${aiWalls.length} Wall (termasuk ${aiSelectedExtraIndexes.size} tambahan terpilih)`;
                                        }
                                        renderAiWalls(aiWalls);
                                    });

                                    const details = document.createElement('div');
                                    details.className = 'min-w-0 flex-1';
                                    const title = document.createElement('p');
                                    title.className = 'font-semibold text-gray-800';
                                    const ownerLabel = wall.room_id
                                        ? ` · ${String(wall.owner_name || `Room #${wall.room_id}`)} (${String(wall.floor || 'lantai Room')})`
                                        : ' · Wall umum (tidak terikat ke satu Room)';
                                    title.textContent = `Kandidat tambahan #${index + 1} · ${String(wall.type || 'building')}${ownerLabel}`;
                                    const reason = document.createElement('p');
                                    reason.className = 'mt-1 text-xs text-gray-600';
                                    reason.textContent = String(wall.reason || 'Tidak ada keterangan visual dari AI.');
                                    const coords = document.createElement('p');
                                    coords.className = 'mt-1 text-[11px] text-gray-400';
                                    coords.textContent = `(${Number(wall.x1).toFixed(2)}, ${Number(wall.y1).toFixed(2)}) → (${Number(wall.x2).toFixed(2)}, ${Number(wall.y2).toFixed(2)}) · keyakinan ${Math.round((Number(wall.confidence) || 0) * 100)}%`;
                                    details.append(title, reason, coords);
                                    row.append(checkbox, details);
                                    aiWallReviewList.append(row);
                                });
                            }
                            if (aiWallReviewArea) {
                                aiWallReviewArea.classList.toggle('hidden', aiSuggestedExtraWalls.length === 0);
                            }

                            /*
                            |--------------------------------------------------------------------------
                            | TAMPILKAN TOMBOL APPLY
                            |--------------------------------------------------------------------------
                            */

                            if (
                                aiWallApplyButton &&
                                aiWalls.length > 0
                            ) {

                                aiWallApplyButton.classList.remove(
                                    'hidden'
                                );

                                aiWallApplyButton.textContent =
                                    `✓ Terapkan ${aiWalls.length} Wall (baseline + tambahan terpilih)`;

                            }


                            /*
                            |--------------------------------------------------------------------------
                            | BERSIHKAN LIST
                            |--------------------------------------------------------------------------
                            */

                            if (aiWallList) {

                                aiWallList.innerHTML = '';


                                /*
                                |--------------------------------------------------------------------------
                                | TAMPILKAN SETIAP WALL
                                |--------------------------------------------------------------------------
                                */

                                aiWalls.forEach(
                                    function (wall, index) {

                                        const item =
                                            document.createElement('div');

                                        item.className =
                                            'border border-gray-200 rounded-lg p-3';


                                        const roomText =
                                            wall.room_id
                                                ? `Room ID ${wall.room_id}`
                                                : 'Wall umum';


                                        const typeText =
                                            wall.type ||
                                            'room';


                                        const confidence =
                                            wall.confidence !== null &&
                                            wall.confidence !== undefined
                                                ? `${(
                                                    Number(wall.confidence) * 100
                                                ).toFixed(0)}%`
                                                : '-';


                                        item.innerHTML = `
                                            <div class="flex items-center justify-between gap-3">

                                                <div>

                                                    <p class="text-sm font-medium text-gray-800">
                                                        Wall #${index + 1}
                                                    </p>

                                                    <p class="text-xs text-gray-500 mt-1">
                                                        ${escapeHtml(typeText)}
                                                        ·
                                                        ${escapeHtml(roomText)}
                                                    </p>

                                                </div>

                                                <div class="text-xs text-gray-500">
                                                    Confidence ${confidence}
                                                </div>

                                            </div>
                                        `;


                                        aiWallList.appendChild(item);

                                    }
                                );

                            }


                            /*
                            |--------------------------------------------------------------------------
                            | GAMBAR WALL KE DENAH
                            |--------------------------------------------------------------------------
                            */

                            renderAiWalls(aiWalls);


                        } catch (error) {

                            console.error(
                                'AI WALL V2 ANALYSIS ERROR:',
                                error
                            );


                            if (aiWallError) {

                                aiWallError.textContent =
                                    error.message ||
                                    'Terjadi kesalahan saat menganalisis wall.';

                                aiWallError.classList.remove(
                                    'hidden'
                                );

                            }

                        } finally {

                            aiWallAnalyzeButton.disabled =
                                false;

                            aiWallAnalyzeButton.textContent =
                                '🧱 Analisis Wall';

                        }

                    }
                );

            }


            /* =========================================================
            AI WALL CLEANER
            ========================================================= */

            function wallLength(wall) {
                const dx = Number(wall.x2) - Number(wall.x1);
                const dy = Number(wall.y2) - Number(wall.y1);
                return Math.sqrt((dx * dx) + (dy * dy));
            }

            function normalizeWall(wall) {
                const x1 = Number(wall.x1);
                const y1 = Number(wall.y1);
                const x2 = Number(wall.x2);
                const y2 = Number(wall.y2);

                if (![x1, y1, x2, y2].every(Number.isFinite)) {
                    return null;
                }

                const a = { x: x1, y: y1 };
                const b = { x: x2, y: y2 };

                // Semua segment disimpan dengan orientasi yang konsisten.
                if (a.x > b.x || (Math.abs(a.x - b.x) < 0.0001 && a.y > b.y)) {
                    [a.x, b.x] = [b.x, a.x];
                    [a.y, b.y] = [b.y, a.y];
                }

                return {
                    ...wall,
                    x1: a.x,
                    y1: a.y,
                    x2: b.x,
                    y2: b.y,
                };
            }

            function cleanWallSegments(walls) {
                if (!Array.isArray(walls)) {
                    return [];
                }

                // Controller sudah memvalidasi panjang dan menggabungkan duplikat
                // milik owner yang sama. Di browser hanya normalisasi koordinat;
                // jangan deduplikasi lagi berdasarkan geometri saja karena dua
                // Room yang bertetangga memang memiliki sisi bersama dengan
                // room_id berbeda dan keduanya harus dipertahankan.
                return walls
                    .map(normalizeWall)
                    .filter(wall => wall && wallLength(wall) > 0.0001);
            }


            /* =========================================================
            RENDER AI WALL
            ========================================================= */

            function renderAiWalls(walls) {

                if (!aiWallLayer) {
                    console.warn('AI Wall layer tidak ditemukan.');
                    return;
                }

                aiWallLayer.innerHTML = '';

                if (!Array.isArray(walls) || walls.length === 0) {
                    return;
                }

                walls.forEach(function (wall, index) {

                    const x1 = Number(wall.x1);
                    const y1 = Number(wall.y1);
                    const x2 = Number(wall.x2);
                    const y2 = Number(wall.y2);

                    if (![x1, y1, x2, y2].every(Number.isFinite)) {
                        console.warn('Wall dengan koordinat tidak valid:', wall);
                        return;
                    }

                    const line = document.createElementNS(
                        'http://www.w3.org/2000/svg',
                        'line'
                    );

                    line.setAttribute('x1', String(x1));
                    line.setAttribute('y1', String(y1));
                    line.setAttribute('x2', String(x2));
                    line.setAttribute('y2', String(y2));
                    line.setAttribute('stroke', '#ef4444');
                    line.setAttribute('stroke-width', '2.5');
                    line.setAttribute('vector-effect', 'non-scaling-stroke');
                    line.setAttribute('stroke-linecap', 'round');
                    line.setAttribute('fill', 'none');
                    line.setAttribute(
                        'aria-label',
                        wall.reason || `Wall #${index + 1}`
                    );

                    line.classList.add('ai-wall-line');
                    line.dataset.wallIndex = index;
                    if (wall.room_id !== null && wall.room_id !== undefined) {
                        line.dataset.roomId = String(wall.room_id);
                    }
                    if (wall.id) {
                        line.dataset.bulkType = 'wall';
                        line.dataset.bulkId = wall.id;
                    }

                    line.addEventListener('pointerdown', function(event) {
                        if (wall.id && (event.ctrlKey || event.metaKey)) {
                            event.preventDefault();
                            event.stopPropagation();
                            setBulkSelection('wall', wall.id, true, event, line);
                            return;
                        }
                        if (wall.id) setBulkSelection('wall', wall.id, false, event, line);
                        if (!wallEditorEnabled || wallAddMode) return;

                        // Jika pointer berada pada titik ujung, gunakan drag endpoint.
                        if (event.target.classList.contains('ai-wall-handle')) return;

                        event.preventDefault();
                        event.stopPropagation();

                        selectedWallIndex = index;
                        wallDraggingHandle = null;

                        const point = svgPointFromEvent(event);
                        if (!point) return;

                        wallDraggingLine = {
                            index,
                            startX: point.x,
                            startY: point.y,
                            x1,
                            y1,
                            x2,
                            y2,
                            moved: false
                        };

                        renderAiWalls(aiWalls);
                        updateWallEditorControls();

                        setWallEditorStatus(
                            `Menggeser seluruh Wall #${index + 1}...`,
                            true
                        );

                        if (aiWallLayer.setPointerCapture) {
                            try {
                                aiWallLayer.setPointerCapture(event.pointerId);
                            } catch (_) {}
                        }
                    });

                    if (
                        wallEditorEnabled &&
                        selectedWallIndex === index
                    ) {
                        line.classList.add('selected');

                        const startHandle =
                            document.createElementNS(
                                'http://www.w3.org/2000/svg',
                                'circle'
                            );

                        startHandle.setAttribute('cx', String(x1));
                        startHandle.setAttribute('cy', String(y1));
                        startHandle.setAttribute('r', '1.25');
                        startHandle.classList.add('ai-wall-handle');
                        startHandle.dataset.wallIndex = index;
                        startHandle.dataset.endpoint = 'start';

                        startHandle.addEventListener(
                            'pointerdown',
                            handleWallPointerDown
                        );

                        const endHandle =
                            document.createElementNS(
                                'http://www.w3.org/2000/svg',
                                'circle'
                            );

                        endHandle.setAttribute('cx', String(x2));
                        endHandle.setAttribute('cy', String(y2));
                        endHandle.setAttribute('r', '1.25');
                        endHandle.classList.add('ai-wall-handle');
                        endHandle.dataset.wallIndex = index;
                        endHandle.dataset.endpoint = 'end';

                        endHandle.addEventListener(
                            'pointerdown',
                            handleWallPointerDown
                        );

                        aiWallLayer.appendChild(line);
                        aiWallLayer.appendChild(startHandle);
                        aiWallLayer.appendChild(endHandle);
                    } else {
                        aiWallLayer.appendChild(line);
                    }

                    if (wallEditorEnabled) {
                        line.addEventListener(
                            'click',
                            function (event) {
                                event.preventDefault();
                                event.stopPropagation();

                                selectWall(index);
                            }
                        );
                    }

                });

                console.log(
                    `AI WALL: ${aiWallLayer.querySelectorAll('line').length} garis bersih berhasil dirender.`
                );
                updateBulkSelectionUI();
            }


            /* =========================================================
            WALL EDITOR
            ========================================================= */

            const wallEditToggle =
                document.getElementById('ai-wall-edit-toggle');

            const wallAddButton =
                document.getElementById('ai-wall-add-button');

            const wallSaveButton =
                document.getElementById('ai-wall-save-button');

            const wallCancelAddButton =
                document.getElementById('ai-wall-cancel-add-button');

            const wallEditorStatus =
                document.getElementById('ai-wall-editor-status');

            const wallEditorControls =
                document.getElementById('ai-wall-editor-controls');

            const wallEditorHelp =
                document.getElementById('ai-wall-editor-help');

            const wallSelectedLabel =
                document.getElementById('ai-wall-selected-label');

            const wallTypeSelect =
                document.getElementById('ai-wall-type-select');

            let wallEditorEnabled = false;
            let selectedWallIndex = null;
            let wallAddMode = false;
            let wallAddPoints = [];
            let wallDraggingHandle = null;
            let wallDraggingLine = null;

            function setWallEditorStatus(message, active = false) {
                if (!wallEditorStatus) {
                    return;
                }

                wallEditorStatus.textContent = message;
                wallEditorStatus.classList.toggle(
                    'ai-wall-editor-active',
                    active
                );
            }

            function getWallTypeLabel(type) {
                const labels = {
                    room: 'Room',
                    corridor: 'Corridor',
                    building: 'Building',
                    area: 'Area',
                };

                return labels[type] || type || 'Room';
            }

            function updateWallEditorControls() {
                const hasSelection =
                    selectedWallIndex !== null &&
                    aiWalls[selectedWallIndex];

                if (wallEditorControls) {
                    wallEditorControls.classList.toggle(
                        'hidden',
                        !wallEditorEnabled
                    );
                }

                if (wallEditorHelp) {
                    wallEditorHelp.classList.toggle(
                        'hidden',
                        !wallEditorEnabled
                    );
                }


                if (wallTypeSelect) {
                    wallTypeSelect.disabled =
                        !wallEditorEnabled || !hasSelection;
                }

                if (wallCancelAddButton) {
                    wallCancelAddButton.disabled =
                        !wallEditorEnabled || !wallAddMode;
                }

                if (wallSelectedLabel) {
                    if (hasSelection) {
                        const wall = aiWalls[selectedWallIndex];

                        wallSelectedLabel.textContent =
                            `Wall #${selectedWallIndex + 1} · ${getWallTypeLabel(wall.type)}`;
                    } else {
                        wallSelectedLabel.textContent = 'Belum ada';
                    }
                }

                if (wallTypeSelect && hasSelection) {
                    wallTypeSelect.value =
                        aiWalls[selectedWallIndex].type || 'room';
                }
            }

            function selectWall(index) {
                if (
                    !wallEditorEnabled ||
                    !Number.isInteger(index) ||
                    !aiWalls[index]
                ) {
                    return;
                }

                selectedWallIndex = index;
                renderAiWalls(aiWalls);
                updateWallEditorControls();

                const wall = aiWalls[index];

                setWallEditorStatus(
                    `Wall #${index + 1} dipilih · ${getWallTypeLabel(wall.type)}. Tarik titik biru untuk mengubah posisi.`,
                    true
                );
            }

            function clearWallSelection() {
                selectedWallIndex = null;
                renderAiWalls(aiWalls);
                updateWallEditorControls();
            }

            function svgPointFromEvent(event) {
                if (!aiWallLayer) {
                    return null;
                }

                const rect =
                    aiWallLayer.getBoundingClientRect();

                if (
                    !rect.width ||
                    !rect.height
                ) {
                    return null;
                }

                return {
                    x: Math.max(
                        0,
                        Math.min(
                            100,
                            ((event.clientX - rect.left) / rect.width) * 100
                        )
                    ),
                    y: Math.max(
                        0,
                        Math.min(
                            100,
                            ((event.clientY - rect.top) / rect.height) * 100
                        )
                    ),
                };
            }

            function updateWallEndpoint(index, endpoint, point) {
                if (
                    !aiWalls[index] ||
                    !point
                ) {
                    return;
                }

                if (endpoint === 'start') {
                    aiWalls[index].x1 = Number(point.x.toFixed(4));
                    aiWalls[index].y1 = Number(point.y.toFixed(4));
                } else {
                    aiWalls[index].x2 = Number(point.x.toFixed(4));
                    aiWalls[index].y2 = Number(point.y.toFixed(4));
                }

                renderAiWalls(aiWalls);
                updateWallEditorControls();
            }

            function cancelWallAdd() {
                wallAddMode = false;
                wallAddPoints = [];

                if (wallAddButton) {
                    wallAddButton.textContent = '＋ Tambah Wall';
                }

                setWallEditorStatus(
                    selectedWallIndex !== null
                        ? `Wall #${selectedWallIndex + 1} dipilih.`
                        : 'Editor aktif. Klik garis untuk memilih wall.',
                    true
                );

                updateWallEditorControls();
            }

            function startWallAdd() {
                if (!wallEditorEnabled) {
                    return;
                }

                selectedWallIndex = null;
                wallAddMode = true;
                wallAddPoints = [];

                if (wallAddButton) {
                    wallAddButton.textContent = '📍 Klik 2 Titik';
                }

                setWallEditorStatus(
                    'Mode tambah aktif. Klik titik pertama pada denah.',
                    true
                );

                updateWallEditorControls();
                renderAiWalls(aiWalls);
            }

            function addManualWallPoint(event) {
                if (
                    !wallEditorEnabled ||
                    !wallAddMode ||
                    !aiWallLayer
                ) {
                    return;
                }

                /*
                 * Hanya background SVG yang memproses klik manual.
                 * Klik garis/handle ditangani oleh event masing-masing.
                 */
                if (event.target !== aiWallLayer) {
                    return;
                }

                const point = svgPointFromEvent(event);

                if (!point) {
                    return;
                }

                wallAddPoints.push(point);

                if (wallAddPoints.length === 1) {
                    setWallEditorStatus(
                        'Titik pertama tersimpan. Sekarang klik titik kedua.',
                        true
                    );
                    return;
                }

                const first = wallAddPoints[0];
                const second = wallAddPoints[1];

                const newWall = {
                    room_id: null,
                    x1: Number(first.x.toFixed(4)),
                    y1: Number(first.y.toFixed(4)),
                    x2: Number(second.x.toFixed(4)),
                    y2: Number(second.y.toFixed(4)),
                    type: 'room',
                    side: null,
                    confidence: 1,
                    reason: 'Wall ditambahkan manual oleh admin.',
                };

                aiWalls.push(newWall);

                const newIndex = aiWalls.length - 1;

                wallAddMode = false;
                wallAddPoints = [];
                selectedWallIndex = newIndex;

                if (wallAddButton) {
                    wallAddButton.textContent = '＋ Tambah Wall';
                }

                renderAiWalls(aiWalls);
                updateWallEditorControls();

                setWallEditorStatus(
                    `Wall #${newIndex + 1} berhasil ditambahkan dan dipilih.`,
                    true
                );
            }

            function handleWallPointerDown(event) {
                if (!wallEditorEnabled) {
                    return;
                }

                const handle =
                    event.currentTarget;

                const index =
                    Number(handle.dataset.wallIndex);

                const endpoint =
                    handle.dataset.endpoint;

                if (
                    !Number.isInteger(index) ||
                    !aiWalls[index]
                ) {
                    return;
                }

                event.preventDefault();
                event.stopPropagation();

                selectedWallIndex = index;
                wallDraggingHandle = {
                    index,
                    endpoint,
                };

                setWallEditorStatus(
                    `Menggeser Wall #${index + 1}...`,
                    true
                );
            }

            function handleWallPointerMove(event) {
                if (!wallEditorEnabled) return;

                const point = svgPointFromEvent(event);
                if (!point) return;

                // Geser satu titik ujung saja.
                if (wallDraggingHandle) {
                    updateWallEndpoint(
                        wallDraggingHandle.index,
                        wallDraggingHandle.endpoint,
                        point
                    );
                    return;
                }

                // Geser seluruh garis.
                if (wallDraggingLine) {
                    const drag = wallDraggingLine;
                    const wall = aiWalls[drag.index];

                    if (!wall) return;

                    const dx = point.x - drag.startX;
                    const dy = point.y - drag.startY;

                    const minDx = -Math.min(drag.x1, drag.x2);
                    const maxDx = 100 - Math.max(drag.x1, drag.x2);
                    const minDy = -Math.min(drag.y1, drag.y2);
                    const maxDy = 100 - Math.max(drag.y1, drag.y2);

                    const moveX = Math.max(minDx, Math.min(maxDx, dx));
                    const moveY = Math.max(minDy, Math.min(maxDy, dy));

                    wall.x1 = Number((drag.x1 + moveX).toFixed(4));
                    wall.y1 = Number((drag.y1 + moveY).toFixed(4));
                    wall.x2 = Number((drag.x2 + moveX).toFixed(4));
                    wall.y2 = Number((drag.y2 + moveY).toFixed(4));

                    drag.moved = drag.moved ||
                        Math.abs(dx) > 0.01 ||
                        Math.abs(dy) > 0.01;

                    renderAiWalls(aiWalls);
                    updateWallEditorControls();
                }
            }

            function handleWallPointerUp() {
                if (wallDraggingLine?.moved) {
                    setWallEditorStatus(
                        'Posisi wall diperbarui. Klik Simpan Wall untuk menyimpan.',
                        true
                    );
                } else if (wallDraggingHandle) {
                    setWallEditorStatus(
                        `Wall #${wallDraggingHandle.index + 1} diperbarui. Klik Simpan Wall untuk menyimpan.`,
                        true
                    );
                }

                wallDraggingHandle = null;
                wallDraggingLine = null;
            }

            function setWallEditorEnabled(enabled) {
                wallEditorEnabled = enabled;

                if (aiWallLayer) {
                    aiWallLayer.classList.toggle(
                        'editor-mode',
                        enabled
                    );
                }

                if (wallEditToggle) {
                    wallEditToggle.textContent =
                        enabled
                            ? '✓ Editor Aktif'
                            : '✏️ Aktifkan Editor';

                    wallEditToggle.classList.toggle(
                        'bg-blue-600',
                        enabled
                    );

                    wallEditToggle.classList.toggle(
                        'hover:bg-blue-700',
                        enabled
                    );

                    wallEditToggle.classList.toggle(
                        'bg-gray-800',
                        !enabled
                    );

                    wallEditToggle.classList.toggle(
                        'hover:bg-gray-900',
                        !enabled
                    );
                }

                if (wallAddButton) {
                    wallAddButton.disabled = !enabled;
                }

                if (wallSaveButton) {
                    wallSaveButton.disabled = !enabled || aiWalls.length === 0;
                }

                if (!enabled) {
                    wallAddMode = false;
                    wallAddPoints = [];
                    wallDraggingHandle = null;
                    selectedWallIndex = null;

                    if (wallAddButton) {
                        wallAddButton.textContent = '＋ Tambah Wall';
                    }

                    setWallEditorStatus(
                        'Editor belum aktif.',
                        false
                    );
                } else {
                    setWallEditorStatus(
                        'Editor aktif. Klik garis wall untuk memilihnya.',
                        true
                    );
                }

                renderAiWalls(aiWalls);
                updateWallEditorControls();
            }

            if (wallEditToggle) {
                wallEditToggle.addEventListener(
                    'click',
                    function () {
                        setWallEditorEnabled(
                            !wallEditorEnabled
                        );
                    }
                );
            }

            if (wallAddButton) {
                wallAddButton.addEventListener(
                    'click',
                    function () {
                        if (wallAddMode) {
                            cancelWallAdd();
                        } else {
                            startWallAdd();
                        }
                    }
                );
            }

            if (wallCancelAddButton) {
                wallCancelAddButton.addEventListener(
                    'click',
                    cancelWallAdd
                );
            }

            if (wallTypeSelect) {
                wallTypeSelect.addEventListener(
                    'change',
                    function () {
                        if (
                            selectedWallIndex === null ||
                            !aiWalls[selectedWallIndex]
                        ) {
                            return;
                        }

                        aiWalls[selectedWallIndex].type =
                            wallTypeSelect.value;

                        renderAiWalls(aiWalls);
                        updateWallEditorControls();

                        setWallEditorStatus(
                            `Tipe Wall #${selectedWallIndex + 1} diubah menjadi ${getWallTypeLabel(wallTypeSelect.value)}.`,
                            true
                        );
                    }
                );
            }

            if (aiWallLayer) {
                aiWallLayer.addEventListener(
                    'click',
                    addManualWallPoint
                );

                aiWallLayer.addEventListener(
                    'pointermove',
                    handleWallPointerMove
                );

                aiWallLayer.addEventListener(
                    'pointerup',
                    handleWallPointerUp
                );

                aiWallLayer.addEventListener(
                    'pointerleave',
                    handleWallPointerUp
                );
            }

            /* =========================================================
            SIMPAN WALL HASIL EDITOR
            ========================================================= */

            if (wallSaveButton) {
                wallSaveButton.addEventListener('click', async function () {
                    if (!aiWalls.length) {
                        alert('Tidak ada wall untuk disimpan.');
                        return;
                    }

                    console.log('AI Wall Batch ID:', aiWallBatchId);
                    console.log('Jumlah wall:', aiWalls.length);

                    if (!aiWallBatchId) {
                        alert('Batch ID kosong. Jalankan analisis AI Wall lagi sebelum menyimpan.');
                        return;
                    }

                    const csrfToken =
                        aiAnalyzeForm?.querySelector('input[name="_token"]')?.value;

                    if (!csrfToken) {
                        alert('CSRF token tidak ditemukan.');
                        return;
                    }

                    wallSaveButton.disabled = true;
                    wallSaveButton.textContent = '⏳ Menyimpan Wall...';

                    try {
                        const response = await fetch(
                            '{{ route('admin.maps.ai.walls.apply', $map) }}',
                            {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                                body: JSON.stringify({
                                    walls: aiWalls,
                                    batch_id: aiWallBatchId,
                                }),
                            }
                        );

                        const result = await response.json();

                        if (!response.ok || !result.success) {
                            throw new Error(result.message || `Gagal menyimpan wall. HTTP ${response.status}`);
                        }

                        alert(result.message || 'Wall berhasil disimpan.');
                        window.location.reload();
                    } catch (error) {
                        console.error('WALL SAVE ERROR:', error);
                        alert(error.message || 'Gagal menyimpan wall.');
                        wallSaveButton.disabled = false;
                        wallSaveButton.textContent = '💾 Simpan Wall';
                    }
                });
            }

            /* =========================================================
            DOOR / OPENING EDITOR
            ========================================================= */

            const openingEditorToggle = document.getElementById('opening-editor-toggle');
            const openingAddButton = document.getElementById('opening-add-button');
            const openingSaveButton = document.getElementById('opening-save-button');
            const openingCancelAddButton = document.getElementById('opening-cancel-add-button');
            const openingEditorStatus = document.getElementById('opening-editor-status');
            const openingEditorControls = document.getElementById('opening-editor-controls');
            const openingEditorHelp = document.getElementById('opening-editor-help');
            const openingSelectedLabel = document.getElementById('opening-selected-label');
            const openingTypeSelect = document.getElementById('opening-type-select');

            let openingEditorEnabled = false;
            let selectedOpeningIndex = null;
            let openingAddMode = false;
            let openingAddPoints = [];
            let openingDraggingHandle = null;
            let openingDraggingLine = null;

            function setOpeningStatus(message, active = false) {
                if (!openingEditorStatus) return;
                openingEditorStatus.textContent = message;
                openingEditorStatus.classList.toggle('ai-wall-editor-active', active);
            }

            function updateOpeningControls() {
                const hasSelection =
                    selectedOpeningIndex !== null &&
                    openings[selectedOpeningIndex];

                openingEditorControls?.classList.toggle('hidden', !openingEditorEnabled);
                openingEditorHelp?.classList.toggle('hidden', !openingEditorEnabled);

                if (openingAddButton) {
                    openingAddButton.disabled = !openingEditorEnabled;
                }
                if (openingSaveButton) {
                    openingSaveButton.disabled = !openingEditorEnabled || openings.length === 0;
                }
                if (openingCancelAddButton) {
                    openingCancelAddButton.disabled = !openingEditorEnabled || !openingAddMode;
                }
                if (openingTypeSelect) {
                    openingTypeSelect.disabled = !openingEditorEnabled || !hasSelection;
                }
                if (openingSelectedLabel) {
                    openingSelectedLabel.textContent = hasSelection
                        ? `Opening #${selectedOpeningIndex + 1} · ${openings[selectedOpeningIndex].type || 'door'}`
                        : 'Belum ada';
                }
                if (openingTypeSelect && hasSelection) {
                    openingTypeSelect.value = openings[selectedOpeningIndex].type || 'door';
                }
            }

            function moveOpeningLine(index, dx, dy) {
                const opening = openings[index];
                if (!opening) return;

                const clamp = value => Math.max(0, Math.min(100, value));

                const x1 = Number(opening.x1);
                const y1 = Number(opening.y1);
                const x2 = Number(opening.x2);
                const y2 = Number(opening.y2);

                // Batasi perpindahan agar seluruh garis tetap di dalam denah.
                const minDx = -Math.min(x1, x2);
                const maxDx = 100 - Math.max(x1, x2);
                const minDy = -Math.min(y1, y2);
                const maxDy = 100 - Math.max(y1, y2);

                dx = Math.max(minDx, Math.min(maxDx, dx));
                dy = Math.max(minDy, Math.min(maxDy, dy));

                opening.x1 = Number(clamp(x1 + dx).toFixed(4));
                opening.y1 = Number(clamp(y1 + dy).toFixed(4));
                opening.x2 = Number(clamp(x2 + dx).toFixed(4));
                opening.y2 = Number(clamp(y2 + dy).toFixed(4));

                renderOpenings(openings);
                updateOpeningControls();
            }

            function renderOpenings(items) {
                if (!openingLayer) return;

                openingLayer.innerHTML = '';

                (Array.isArray(items) ? items : []).forEach((opening, index) => {
                    const x1 = Number(opening.x1);
                    const y1 = Number(opening.y1);
                    const x2 = Number(opening.x2);
                    const y2 = Number(opening.y2);

                    if (![x1, y1, x2, y2].every(Number.isFinite)) return;

                    const line = document.createElementNS(
                        'http://www.w3.org/2000/svg',
                        'line'
                    );

                    line.setAttribute('x1', x1);
                    line.setAttribute('y1', y1);
                    line.setAttribute('x2', x2);
                    line.setAttribute('y2', y2);
                    line.classList.add('opening-line');
                    if (opening._aiPreview === true) {
                        line.classList.add('ai-preview');
                        if (opening._applySelected === true) {
                            line.classList.add('ai-preview-selected');
                        }
                    }
                    line.dataset.openingIndex = index;
                    if (opening.id) {
                        line.dataset.bulkType = 'opening';
                        line.dataset.bulkId = opening.id;
                    }

                    if (openingEditorEnabled && selectedOpeningIndex === index) {
                        line.classList.add('selected');
                    }

                    // Pilih garis tanpa memulai drag. Ctrl/Command ditangani
                    // pada pointerdown agar tidak terjadi toggle dua kali.
                    line.addEventListener('click', function(event) {
                        if (opening.id && !event.ctrlKey && !event.metaKey) {
                            setBulkSelection('opening', opening.id, false, event, line);
                        }
                        if (!openingEditorEnabled || event.ctrlKey || event.metaKey) return;

                        event.preventDefault();
                        event.stopPropagation();

                        selectedOpeningIndex = index;
                        renderOpenings(openings);
                        updateOpeningControls();

                        setOpeningStatus(`Opening #${index + 1} dipilih.`, true);
                    });

                    // Ctrl/Command+klik hanya menambah/mengurangi selection;
                    // jangan sampai sekaligus memulai drag.
                    line.addEventListener('pointerdown', function(event) {
                        if (opening.id && (event.ctrlKey || event.metaKey)) {
                            event.preventDefault();
                            event.stopPropagation();
                            setBulkSelection('opening', opening.id, true, event, line);
                            return;
                        }

                        if (opening.id) setBulkSelection('opening', opening.id, false, event, line);
                        if (!openingEditorEnabled || openingAddMode) return;

                        event.preventDefault();
                        event.stopPropagation();

                        selectedOpeningIndex = index;
                        openingDraggingHandle = null;

                        const point = svgPointFromEvent(event);
                        if (!point) return;

                        openingDraggingLine = {
                            index,
                            startX: point.x,
                            startY: point.y,
                            x1,
                            y1,
                            x2,
                            y2,
                            moved: false
                        };

                        renderOpenings(openings);
                        updateOpeningControls();

                        setOpeningStatus(
                            `Menggeser seluruh garis Opening #${index + 1}...`,
                            true
                        );

                        if (openingLayer.setPointerCapture) {
                            try {
                                openingLayer.setPointerCapture(event.pointerId);
                            } catch (_) {}
                        }
                    });

                    openingLayer.appendChild(line);
                    updateBulkSelectionUI();

                    // Titik ujung tetap dapat digeser secara terpisah.
                    if (openingEditorEnabled && selectedOpeningIndex === index) {
                        ['start', 'end'].forEach(endpoint => {
                            const handle = document.createElementNS(
                                'http://www.w3.org/2000/svg',
                                'circle'
                            );

                            handle.setAttribute(
                                'cx',
                                endpoint === 'start' ? x1 : x2
                            );
                            handle.setAttribute(
                                'cy',
                                endpoint === 'start' ? y1 : y2
                            );
                            handle.setAttribute('r', '1.35');
                            handle.classList.add('opening-handle');
                            handle.dataset.openingIndex = index;
                            handle.dataset.endpoint = endpoint;

                            handle.addEventListener('pointerdown', function(event) {
                                if (!openingEditorEnabled) return;

                                event.preventDefault();
                                event.stopPropagation();

                                selectedOpeningIndex = index;
                                openingDraggingLine = null;
                                openingDraggingHandle = { index, endpoint };

                                if (openingLayer.setPointerCapture) {
                                    try {
                                        openingLayer.setPointerCapture(event.pointerId);
                                    } catch (_) {}
                                }
                            });

                            openingLayer.appendChild(handle);
                        });
                    }
                });
            }

            function updateOpeningEndpoint(index, endpoint, point) {
                if (!openings[index] || !point) return;

                if (endpoint === 'start') {
                    openings[index].x1 = Number(point.x.toFixed(4));
                    openings[index].y1 = Number(point.y.toFixed(4));
                } else {
                    openings[index].x2 = Number(point.x.toFixed(4));
                    openings[index].y2 = Number(point.y.toFixed(4));
                }

                renderOpenings(openings);
                updateOpeningControls();
            }

            function startOpeningAdd() {
                if (!openingEditorEnabled) return;
                selectedOpeningIndex = null;
                openingAddMode = true;
                openingAddPoints = [];
                openingAddButton.textContent = '📍 Klik 2 Titik';
                setOpeningStatus('Mode tambah aktif. Klik titik pertama pada denah.', true);
                updateOpeningControls();
            }

            function cancelOpeningAdd() {
                openingAddMode = false;
                openingAddPoints = [];
                if (openingAddButton) openingAddButton.textContent = '＋ Tambah Door';
                setOpeningStatus(
                    selectedOpeningIndex !== null
                        ? `Opening #${selectedOpeningIndex + 1} dipilih.`
                        : 'Editor aktif. Klik Tambah Door untuk membuat bukaan.',
                    true
                );
                updateOpeningControls();
            }

            if (openingEditorToggle) {
                openingEditorToggle.addEventListener('click', function() {
                    openingEditorEnabled = !openingEditorEnabled;
                    openingLayer?.classList.toggle('editor-mode', openingEditorEnabled);
                    openingEditorToggle.textContent = openingEditorEnabled
                        ? '✓ Editor Aktif'
                        : '✏️ Aktifkan Editor';
                    openingEditorToggle.classList.toggle('bg-blue-600', openingEditorEnabled);
                    openingEditorToggle.classList.toggle('hover:bg-blue-700', openingEditorEnabled);
                    openingEditorToggle.classList.toggle('bg-gray-800', !openingEditorEnabled);
                    openingEditorToggle.classList.toggle('hover:bg-gray-900', !openingEditorEnabled);

                    if (!openingEditorEnabled) {
                        openingAddMode = false;
                        openingAddPoints = [];
                        openingDraggingHandle = null;
                        selectedOpeningIndex = null;
                        if (openingAddButton) openingAddButton.textContent = '＋ Tambah Door';
                        setOpeningStatus('Editor belum aktif.', false);
                    } else {
                        setOpeningStatus('Editor aktif. Pilih door atau tambah door baru.', true);
                    }

                    renderOpenings(openings);
                    updateOpeningControls();
                });
            }

            if (openingAddButton) {
                openingAddButton.addEventListener('click', function() {
                    openingAddMode ? cancelOpeningAdd() : startOpeningAdd();
                });
            }

            if (openingCancelAddButton) {
                openingCancelAddButton.addEventListener('click', cancelOpeningAdd);
            }

            if (openingTypeSelect) {
                openingTypeSelect.addEventListener('change', function() {
                    if (selectedOpeningIndex === null || !openings[selectedOpeningIndex]) return;
                    openings[selectedOpeningIndex].type = openingTypeSelect.value;
                    renderOpenings(openings);
                    updateOpeningControls();
                });
            }

            if (openingLayer) {
                openingLayer.addEventListener('click', function(event) {
                    if (!openingEditorEnabled || !openingAddMode || event.target !== openingLayer) return;
                    const point = svgPointFromEvent(event);
                    if (!point) return;
                    openingAddPoints.push(point);

                    if (openingAddPoints.length === 1) {
                        setOpeningStatus('Titik pertama tersimpan. Klik titik kedua.', true);
                        return;
                    }

                    const first = openingAddPoints[0];
                    const second = openingAddPoints[1];
                    openings.push({
                        id: null,
                        room_id: null,
                        x1: Number(first.x.toFixed(4)),
                        y1: Number(first.y.toFixed(4)),
                        x2: Number(second.x.toFixed(4)),
                        y2: Number(second.y.toFixed(4)),
                        type: 'door',
                        swing: null,
                        confidence: 1,
                        reason: 'Door ditambahkan manual oleh admin.',
                    });

                    selectedOpeningIndex = openings.length - 1;
                    openingAddMode = false;
                    openingAddPoints = [];
                    openingAddButton.textContent = '＋ Tambah Door';
                    renderOpenings(openings);
                    updateOpeningControls();
                    setOpeningStatus(`Door #${selectedOpeningIndex + 1} berhasil ditambahkan.`, true);
                });


                openingLayer.addEventListener('pointermove', function(event) {
                    const point = svgPointFromEvent(event);
                    if (!point) return;

                    // Geser salah satu ujung garis.
                    if (openingDraggingHandle) {
                        updateOpeningEndpoint(
                            openingDraggingHandle.index,
                            openingDraggingHandle.endpoint,
                            point
                        );
                        return;
                    }

                    // Geser seluruh garis dengan mempertahankan panjang dan arah.
                    if (openingDraggingLine) {
                        const drag = openingDraggingLine;
                        const opening = openings[drag.index];

                        if (!opening) return;

                        const dx = point.x - drag.startX;
                        const dy = point.y - drag.startY;

                        const minDx = -Math.min(drag.x1, drag.x2);
                        const maxDx = 100 - Math.max(drag.x1, drag.x2);
                        const minDy = -Math.min(drag.y1, drag.y2);
                        const maxDy = 100 - Math.max(drag.y1, drag.y2);

                        const moveX = Math.max(minDx, Math.min(maxDx, dx));
                        const moveY = Math.max(minDy, Math.min(maxDy, dy));

                        opening.x1 = Number((drag.x1 + moveX).toFixed(4));
                        opening.y1 = Number((drag.y1 + moveY).toFixed(4));
                        opening.x2 = Number((drag.x2 + moveX).toFixed(4));
                        opening.y2 = Number((drag.y2 + moveY).toFixed(4));

                        drag.moved = drag.moved || Math.abs(dx) > 0.01 || Math.abs(dy) > 0.01;

                        renderOpenings(openings);
                        updateOpeningControls();
                    }
                });

                function stopOpeningDrag() {
                    if (openingDraggingLine?.moved) {
                        setOpeningStatus(
                            'Posisi garis diperbarui. Klik Simpan Door untuk menyimpan.',
                            true
                        );
                    }

                    openingDraggingHandle = null;
                    openingDraggingLine = null;
                }

                openingLayer.addEventListener('pointerup', stopOpeningDrag);
                openingLayer.addEventListener('pointercancel', stopOpeningDrag);
                openingLayer.addEventListener('lostpointercapture', stopOpeningDrag);
            }

            if (openingSaveButton) {
                openingSaveButton.addEventListener('click', async function() {
                    const csrfToken = aiAnalyzeForm?.querySelector('input[name="_token"]')?.value;
                    if (!csrfToken) {
                        alert('CSRF token tidak ditemukan.');
                        return;
                    }

                    openingSaveButton.disabled = true;
                    openingSaveButton.textContent = '⏳ Menyimpan Door...';

                    try {
                        const response = await fetch(
                            '{{ route('admin.maps.openings.sync', $map) }}',
                            {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                                body: JSON.stringify({ openings }),
                            }
                        );


                        const result = await response.json();

                        if (!response.ok || !result.success) {
                            const detail = result.error ? ` | Detail: ${result.error}` : '';
                            throw new Error(
                                (result.message || `Gagal menyimpan door. HTTP ${response.status}`) + detail
                            );
                        }


                        alert(result.message || 'Door berhasil disimpan.');
                        window.location.reload();
                    } catch (error) {
                        console.error('OPENING SAVE ERROR:', error);
                        alert(error.message || 'Gagal menyimpan door.');
                        openingSaveButton.disabled = false;
                        openingSaveButton.textContent = '💾 Simpan Door';
                    }
                });
            }

            /* =========================================================
            AI OPENING ANALYSIS + APPLY
            ========================================================= */
            function openingToEditorLine(opening) {
                const x = Number(opening.x);
                const y = Number(opening.y);
                const width = Math.max(0.25, Number(opening.width) || 1.5);
                const height = Math.max(0.25, Number(opening.height) || 0.5);
                const side = String(opening.side || 'custom').toLowerCase();
                const vertical = side === 'left' || side === 'right' || (side === 'custom' && height > width);
                return {
                    ...opening,
                    x1: Number((vertical ? x : x - width / 2).toFixed(4)),
                    y1: Number((vertical ? y - height / 2 : y).toFixed(4)),
                    x2: Number((vertical ? x : x + width / 2).toFixed(4)),
                    y2: Number((vertical ? y + height / 2 : y).toFixed(4)),
                };
            }

            function selectedAiOpeningCandidates() {
                return aiDetectedOpenings.filter(opening => opening._applySelected === true);
            }

            function syncAiOpeningApplyControls() {
                if (!aiOpeningApplyButton) return;
                const selectedCount = selectedAiOpeningCandidates().length;
                const acknowledged = aiOpeningReviewAck?.checked === true;
                aiOpeningApplyButton.disabled = selectedCount === 0 || !acknowledged;
                aiOpeningApplyButton.textContent = selectedCount === 0
                    ? `Pilih kandidat Opening untuk diterapkan (${aiDetectedOpenings.length} tersedia)`
                    : (acknowledged
                        ? `✓ Terapkan ${selectedCount} Opening terpilih`
                        : `✓ Konfirmasi ${selectedCount} Opening terpilih`);
                aiOpeningApplyButton.classList.toggle('bg-green-600', acknowledged && selectedCount > 0);
                aiOpeningApplyButton.classList.toggle('hover:bg-green-700', acknowledged && selectedCount > 0);
                aiOpeningApplyButton.classList.toggle('bg-gray-400', !(acknowledged && selectedCount > 0));
                aiOpeningApplyButton.classList.toggle('cursor-not-allowed', !(acknowledged && selectedCount > 0));
            }

            if (aiOpeningAnalyzeButton) {
                aiOpeningAnalyzeButton.addEventListener('click', async function () {
                    const csrfToken = aiAnalyzeForm?.querySelector('input[name="_token"]')?.value;
                    if (!csrfToken) {
                        if (aiOpeningError) {
                            aiOpeningError.textContent = 'CSRF token tidak ditemukan. Pastikan form AI Map memiliki @csrf.';
                            aiOpeningError.classList.remove('hidden');
                        }
                        return;
                    }

                    aiOpeningAnalyzeButton.disabled = true;
                    aiOpeningAnalyzeButton.textContent = '⏳ Menganalisis Door...';
                    aiOpeningError?.classList.add('hidden');
                    aiOpeningResultArea?.classList.add('hidden');
                    aiOpeningApplyButton?.classList.add('hidden');
                    aiOpeningApplyStatus && (aiOpeningApplyStatus.textContent = '');
                    aiOpeningReviewConfirmation?.classList.add('hidden');
                    if (aiOpeningReviewAck) aiOpeningReviewAck.checked = false;

                    try {
                        const response = await fetch('{{ route('admin.maps.ai.openings.analyze', $map) }}', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({}),
                        });
                        const result = await response.json();
                        if (!response.ok || !result.success) {
                            throw new Error(result.message || `Gagal menganalisis opening. HTTP ${response.status}`);
                        }

                        aiDetectedOpenings = Array.isArray(result.openings)
                            ? result.openings.map(opening => ({
                                ...opening,
                                // User requested a first-pass candidate for every
                                // four-sided Room; geometry suggestions are selected
                                // by default and can be unchecked before applying.
                                _applySelected: opening.source === 'room_wall_recommendation',
                            }))
                            : [];
                        aiOpeningBatchId = result.batch_id || null;
                        if (aiOpeningResultMessage) {
                            const coverage = result.coverage || {};
                            const diagnostics = result.diagnostics || {};
                            const areas = coverage.areas || {};
                            const coverageLabels = {
                                provider_failed_room_wall_recommendations_only: 'Provider AI gagal; yang tersedia hanya saran geometri Room–Wall.',
                                partial_provider_scan: 'Pemindaian provider parsial.',
                                suspiciously_sparse_result: 'Jumlah hasil mencurigakan sedikit; kelengkapan deteksi belum dapat dipastikan.',
                                provider_reported_gaps: 'Provider melaporkan area yang belum terverifikasi.',
                            };
                            const coverageLabel = coverageLabels[coverage.status]
                                || 'Pemindaian provider selesai; deteksi tetap perlu ditinjau secara visual.';
                            const coverageNotes = Array.isArray(coverage.notes)
                                ? coverage.notes.filter(note => typeof note === 'string').join(' ')
                                : '';
                            const normalization = coverage.normalization || {};
                            const coverageCounts = `Crop Groq: ${areas.completed || 0}/${areas.planned || 0} selesai, ${areas.failed || 0} gagal, ${areas.unattempted || 0} belum dicoba. Gemini: ${coverage.gemini?.status || 'tidak dicoba'} (request gambar penuh; bukan jaminan semua Opening ditemukan). Kandidat: ${diagnostics.raw_candidates || 0} mentah, ${diagnostics.normalized_candidates || 0} ternormalisasi, ${diagnostics.normalization_failed_candidates || 0} gagal normalisasi; room_id kosong ${normalization.room_id_missing_before || 0}→${normalization.room_id_missing_after || 0}, wall_id kosong ${normalization.wall_id_missing_before || 0}→${normalization.wall_id_missing_after || 0}; ${diagnostics.geometry_valid_candidates || 0} lolos geometri, ${diagnostics.geometry_rejected_candidates || 0} ditolak geometri, ${diagnostics.duplicate_candidates_merged || 0} duplikat digabung, ${diagnostics.unverified_candidates || 0} belum terverifikasi.`;
                            const recoveredWallCount = Number(diagnostics.wall_ids_recovered_after_geometry || 0);
                            const rejectedGeometryDetails = Array.isArray(diagnostics.rejected_geometry_details)
                                ? diagnostics.rejected_geometry_details.slice(0, 3).map(detail => {
                                    const distance = Number.isFinite(Number(detail.distance)) ? `jarak ${Number(detail.distance).toFixed(2)}%` : 'jarak tidak tersedia';
                                    const tolerance = Number.isFinite(Number(detail.tolerance)) ? `toleransi ${Number(detail.tolerance).toFixed(2)}%` : 'toleransi tidak tersedia';
                                    return `Room ${detail.room_id || '-'} / Wall ${detail.wall_id || '-'}: ${detail.reason || 'geometri ditolak'} (${distance}, ${tolerance})`;
                                }).join('; ')
                                : '';
                            const openingGeometryNotes = `${recoveredWallCount ? `Wall yang berhasil dicocokkan ulang: ${recoveredWallCount}. ` : ''}${rejectedGeometryDetails ? `Contoh kandidat yang ditolak: ${rejectedGeometryDetails}. ` : ''}`;
                            const visualCount = Number(diagnostics.visual_final_candidates ?? (aiDetectedOpenings.length - Number(coverage.room_wall_recommendations || 0)));
                            const recommendationCount = Number(coverage.room_wall_recommendations ?? diagnostics.room_wall_recommendations_merged ?? 0);
                            aiOpeningResultMessage.textContent = `${aiDetectedOpenings.length} kandidat tersedia: ${visualCount} deteksi visual + ${recommendationCount} kandidat geometri Room–Wall. Semua kandidat geometri dipilih otomatis; deteksi visual tetap perlu dipilih setelah diperiksa. ${coverageLabel} ${coverageCounts} ${openingGeometryNotes}${coverageNotes} Preview Opening hitam; kandidat terpilih tampil lebih tebal dengan halo putih.`;
                        }
                        if (aiOpeningList) {
                            aiOpeningList.innerHTML = '';
                            aiDetectedOpenings.forEach((opening, index) => {
                                const item = document.createElement('div');
                                const isGeometrySuggestion = opening.source === 'room_wall_recommendation';
                                item.className = `border rounded-lg p-3 ${isGeometrySuggestion ? 'border-violet-200 bg-violet-50/30' : 'border-gray-200'}`;
                                const selectionLabel = document.createElement('label');
                                selectionLabel.className = 'flex items-center gap-2 mb-2 text-xs font-semibold text-gray-700 cursor-pointer';
                                const selectionCheckbox = document.createElement('input');
                                selectionCheckbox.type = 'checkbox';
                                selectionCheckbox.checked = opening._applySelected === true;
                                selectionCheckbox.className = 'rounded border-gray-300 text-teal-700 focus:ring-teal-600';
                                const selectionText = document.createElement('span');
                                selectionText.textContent = isGeometrySuggestion
                                    ? 'Dipilih otomatis sebagai kandidat pintu awal (hapus centang bila tidak diperlukan)'
                                    : 'Saya sudah memeriksa dan ingin menerapkan kandidat ini';
                                selectionLabel.append(selectionCheckbox, selectionText);
                                selectionCheckbox.addEventListener('change', function () {
                                    opening._applySelected = selectionCheckbox.checked;
                                    if (aiOpeningReviewAck) aiOpeningReviewAck.checked = false;
                                    openings[index] = openingToEditorLine({ ...opening, _aiPreview: true });
                                    renderOpenings(openings);
                                    syncAiOpeningApplyControls();
                                });

                                const sourceBadge = document.createElement('p');
                                sourceBadge.className = isGeometrySuggestion
                                    ? 'text-xs font-bold text-violet-700 mb-1'
                                    : 'text-xs font-bold text-teal-700 mb-1';
                                sourceBadge.textContent = isGeometrySuggestion
                                    ? (opening.recommendation_kind === 'floor2_double_wall'
                                        ? 'Saran geometri: pasangan Wall lantai 2 ↔ lantai 1'
                                        : (opening.recommendation_kind === 'nearby_outer_wall'
                                            ? 'Saran geometri: Wall tetangga di luar Room'
                                            : 'Saran geometri: pilihan sisi dari empat Wall Room'))
                                    : 'Deteksi visual dari AI';

                                const type = String(opening.type || 'door');
                                const side = String(opening.side || 'custom');
                                const room = opening.room_id
                                    ? `${opening.room_label || `Room ID ${opening.room_id}`} · ${opening.floor || 'lantai belum tercatat'}`
                                    : 'Ruangan belum dipastikan';
                                const hasConfidence = opening.confidence !== null && opening.confidence !== undefined
                                    && Number.isFinite(Number(opening.confidence));
                                const confidenceText = hasConfidence
                                    ? `Confidence ${Math.round(Number(opening.confidence) * 100)}%`
                                    : (isGeometrySuggestion ? 'Saran geometri' : 'Confidence tidak tersedia');
                                const details = document.createElement('div');
                                details.innerHTML = `<div class="flex items-center justify-between gap-3"><div><p class="text-sm font-semibold text-gray-800">${escapeHtml(type)} #${index + 1}</p><p class="text-xs text-gray-500 mt-1">${escapeHtml(room)} · sisi ${escapeHtml(side)}</p><p class="text-xs text-gray-500 mt-1">${escapeHtml(String(opening.reason || ''))}</p></div><span class="text-xs text-gray-500">${escapeHtml(confidenceText)}</span></div>`;
                                item.append(selectionLabel, sourceBadge, details);
                                if (opening.evidence_type || opening.evidence_description || (opening.evidence_x != null && opening.evidence_y != null)) {
                                    const evidence = document.createElement('p');
                                    evidence.className = 'text-xs text-slate-600 mt-1';
                                    const candidatePoint = `titik kandidat (${Number(opening.x).toFixed(2)}%, ${Number(opening.y).toFixed(2)}%)`;
                                    const hasEvidencePoint = opening.evidence_x != null && opening.evidence_y != null
                                        && Number.isFinite(Number(opening.evidence_x)) && Number.isFinite(Number(opening.evidence_y));
                                    const evidencePoint = hasEvidencePoint
                                        ? `titik bukti (${Number(opening.evidence_x).toFixed(2)}%, ${Number(opening.evidence_y).toFixed(2)}%)`
                                        : 'titik bukti tidak diberikan';
                                    const evidenceDelta = hasEvidencePoint
                                        ? `; jarak titik bukti ${Math.hypot(Number(opening.evidence_x) - Number(opening.x), Number(opening.evidence_y) - Number(opening.y)).toFixed(2)}%`
                                        : '';
                                    const evidenceStatus = String(opening.visual_evidence_status || 'missing_or_generic');
                                    evidence.textContent = `Klaim bukti provider [${evidenceStatus}] ${String(opening.evidence_type || 'visual')}: ${String(opening.evidence_description || 'Tidak ada deskripsi bentuk fisik')}. ${candidatePoint}; ${evidencePoint}${evidenceDelta}. Belum diverifikasi piksel.`;
                                    item.appendChild(evidence);
                                }
                                if (opening.review_required === true) {
                                    const review = document.createElement('p');
                                    review.className = 'text-xs font-semibold text-amber-700 mb-2';
                                    review.textContent = isGeometrySuggestion
                                        ? (opening.recommendation_kind === 'perimeter_default'
                                            ? 'Perlu pemeriksaan sisi pintu awal'
                                            : 'Perlu pemeriksaan posisi Room–Wall')
                                        : 'Perlu pemeriksaan visual';
                                    item.prepend(review);

                                    const reviewFlags = Array.isArray(opening.review_flags) ? opening.review_flags : [];
                                    const reviewDetails = [];
                                    if (reviewFlags.includes('nearby_same_wall_predictions_need_separate_visual_confirmation')) {
                                        reviewDetails.push('Prediksi berdekatan pada wall yang sama; pastikan simbolnya berbeda.');
                                    }
                                    if (reviewFlags.includes('reason_direction_conflicts_with_horizontal_position')) {
                                        reviewDetails.push('Arah pada alasan perlu dicocokkan dengan posisi di gambar.');
                                    }
                                    if (reviewFlags.includes('room_floor_unknown_review_required')) {
                                        reviewDetails.push('Lantai room belum tercatat; periksa sebelum menerapkan.');
                                    }
                                    if (reviewFlags.includes('room_wall_geometry_suggestion')) {
                                        reviewDetails.push('Posisi ini disarankan dari pasangan/kedekatan Wall. Sistem belum membuktikan bahwa pintu benar-benar ada pada gambar.');
                                    }
                                    if (reviewFlags.includes('four_sided_perimeter_initial_suggestion')) {
                                        reviewDetails.push('Sisi ini dipilih sebagai posisi pintu awal dari empat Wall Room. Sistem belum membuktikan bahwa pintu terlihat pada denah; hapus manual bila tidak sesuai.');
                                    }
                                    if (reviewFlags.includes('pixel_verification_unavailable')) {
                                        reviewDetails.push('Bukti dari AI belum diverifikasi piksel; pastikan tanda fisiknya benar-benar pintu atau bukaan, bukan panah/teks/garis lain.');
                                    }
                                    if (reviewFlags.some(flag => flag.startsWith('visual_evidence_'))) {
                                        reviewDetails.push('Bukti visual provider tidak cukup spesifik atau titik buktinya tidak berimpit dengan kandidat.');
                                    }
                                    reviewDetails.forEach(detail => {
                                        const note = document.createElement('p');
                                        note.className = 'text-xs text-amber-700 mb-1';
                                        note.textContent = detail;
                                        item.insertBefore(note, item.children[1] || null);
                                    });
                                }
                                aiOpeningList.appendChild(item);
                            });
                        }
                        // Overlay AI ditampilkan sementara; editor manual tetap bisa dipakai setelah preview.
                        openings = aiDetectedOpenings.map(opening => openingToEditorLine({
                            ...opening,
                            _aiPreview: true,
                            _applySelected: opening._applySelected === true,
                        }));
                        selectedOpeningIndex = null;
                        renderOpenings(openings);
                        updateOpeningControls();
                        aiOpeningResultArea?.classList.remove('hidden');
                        if (aiDetectedOpenings.length > 0 && aiOpeningBatchId) {
                            aiOpeningApplyButton?.classList.remove('hidden');
                            aiOpeningReviewConfirmation?.classList.remove('hidden');
                            if (aiOpeningReviewAck) aiOpeningReviewAck.checked = false;
                            syncAiOpeningApplyControls();
                        }
                    } catch (error) {
                        console.error('AI OPENING ANALYSIS ERROR:', error);
                        if (aiOpeningError) {
                            aiOpeningError.textContent = error.message || 'Terjadi kesalahan saat menganalisis door/opening.';
                            aiOpeningError.classList.remove('hidden');
                        }
                    } finally {
                        aiOpeningAnalyzeButton.disabled = false;
                        aiOpeningAnalyzeButton.textContent = '🚪 Analisis Door';
                    }
                });
            }

            if (aiOpeningReviewAck) {
                aiOpeningReviewAck.addEventListener('change', syncAiOpeningApplyControls);
            }

            if (aiOpeningApplyButton) {
                aiOpeningApplyButton.addEventListener('click', async function () {
                    const csrfToken = aiAnalyzeForm?.querySelector('input[name="_token"]')?.value;
                    const selectedOpenings = selectedAiOpeningCandidates();
                    if (!csrfToken || !aiOpeningBatchId || aiDetectedOpenings.length === 0) {
                        if (aiOpeningApplyStatus) {
                            aiOpeningApplyStatus.className = 'mt-3 text-sm font-semibold text-red-700';
                            aiOpeningApplyStatus.textContent = !csrfToken
                                ? 'CSRF token tidak ditemukan. Muat ulang halaman sebelum mencoba lagi.'
                                : 'Batch Opening tidak valid. Jalankan analisis ulang sebelum menerapkan.';
                        }
                        return;
                    }
                    if (selectedOpenings.length === 0) {
                        if (aiOpeningApplyStatus) {
                            aiOpeningApplyStatus.className = 'mt-3 text-sm font-semibold text-amber-700';
                            aiOpeningApplyStatus.textContent = 'Centang setidaknya satu kandidat yang sudah diperiksa.';
                        }
                        return;
                    }
                    if (!aiOpeningReviewAck?.checked) {
                        if (aiOpeningApplyStatus) {
                            aiOpeningApplyStatus.className = 'mt-3 text-sm font-semibold text-amber-700';
                            aiOpeningApplyStatus.textContent = 'Periksa kandidat pada denah dan centang konfirmasi terlebih dahulu.';
                        }
                        return;
                    }

                    aiOpeningApplyButton.disabled = true;
                    aiOpeningApplyButton.textContent = `⏳ Menyimpan ${selectedOpenings.length} Opening...`;
                    if (aiOpeningApplyStatus) {
                        aiOpeningApplyStatus.className = 'mt-3 text-sm text-gray-600';
                        aiOpeningApplyStatus.textContent = 'Menyimpan hasil Opening...';
                    }

                    try {
                        const response = await fetch('{{ route('admin.maps.ai.openings.apply', $map) }}', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                batch_id: aiOpeningBatchId,
                                review_confirmed: true,
                                openings: selectedOpenings.map(opening => ({
                                    room_id: opening.room_id ?? null,
                                    wall_id: opening.wall_id ?? null,
                                    x: opening.x,
                                    y: opening.y,
                                    width: opening.width,
                                    height: opening.height,
                                    type: opening.type,
                                    side: opening.side,
                                    swing: opening.swing,
                                    confidence: opening.confidence,
                                    reason: opening.reason,
                                })),
                            }),
                        });
                        const result = await response.json();
                        if (!response.ok || !result.success) {
                            throw new Error(result.message || `Gagal menerapkan opening. HTTP ${response.status}`);
                        }

                        if (aiOpeningApplyStatus) {
                            aiOpeningApplyStatus.className = 'mt-3 text-sm font-semibold text-green-700';
                            aiOpeningApplyStatus.textContent = `${result.message || 'Opening berhasil diterapkan.'} Memperbarui tampilan denah...`;
                        }
                        window.setTimeout(() => {
                            const target = new URL(window.location.href);
                            target.searchParams.set('_opening_updated', String(Date.now()));
                            window.location.replace(target.toString());
                        }, 650);
                    } catch (error) {
                        console.error('AI OPENING APPLY ERROR:', error);
                        if (aiOpeningApplyStatus) {
                            aiOpeningApplyStatus.className = 'mt-3 text-sm font-semibold text-red-700';
                            aiOpeningApplyStatus.textContent = error.message || 'Gagal menerapkan opening.';
                        }
                        syncAiOpeningApplyControls();
                    }
                });
            }

            /* =========================================================
            TERAPKAN WALL
            ========================================================= */

            if (aiWallApplyButton) {

                aiWallApplyButton.addEventListener(
                    'click',
                    async function () {

                        if (
                            !aiWalls ||
                            aiWalls.length === 0
                        ) {

                            return;

                        }


                        /*
                        |--------------------------------------------------------------------------
                        | AMBIL CSRF TOKEN
                        |--------------------------------------------------------------------------
                        */

                        const aiAnalyzeForm =
                            document.getElementById('ai-analyze-form');

                        const csrfToken =
                            aiAnalyzeForm
                                ?.querySelector('input[name="_token"]')
                                ?.value;


                        if (!csrfToken) {
                            if (aiWallError) {
                                aiWallError.textContent = 'CSRF token tidak ditemukan.';
                                aiWallError.classList.remove('hidden');
                            }
                            return;
                        }


                        aiWallApplyButton.disabled =
                            true;

                        aiWallApplyButton.textContent =
                            `⏳ Menyimpan ${aiWalls.length} Wall...`;
                        if (aiWallApplyStatus) {
                            aiWallApplyStatus.className = 'mt-3 text-sm text-gray-600';
                            aiWallApplyStatus.textContent = 'Menyimpan hasil Wall...';
                        }

                        try {

                            const response =
                                await fetch(
                                    '{{ route('admin.maps.ai.walls.apply', $map) }}',
                                    {
                                        method: 'POST',

                                        headers: {

                                            'Content-Type':
                                                'application/json',

                                            'Accept':
                                                'application/json',

                                            'X-CSRF-TOKEN':
                                                csrfToken

                                        },

                                        body:
                                            JSON.stringify({

                                                walls:
                                                    aiWalls,

                                                batch_id:
                                                    aiWallBatchId

                                            })

                                    }
                                );


                            const result =
                                await response.json();


                            if (
                                !response.ok ||
                                !result.success
                            ) {

                                throw new Error(
                                    result.message ||
                                    `Gagal menyimpan wall. HTTP ${response.status}`
                                );

                            }


                            /*
                            |--------------------------------------------------------------------------
                            | BERHASIL
                            |--------------------------------------------------------------------------
                            */

                            if (aiWallApplyStatus) {
                                aiWallApplyStatus.className = 'mt-3 text-sm font-semibold text-green-700';
                                aiWallApplyStatus.textContent = `${result.message || 'Wall berhasil disimpan.'} Memperbarui tampilan denah...`;
                            }

                            window.setTimeout(() => {
                                const target = new URL(window.location.href);
                                target.searchParams.set('_wall_updated', String(Date.now()));
                                window.location.replace(target.toString());
                            }, 650);


                        } catch (error) {

                            console.error(
                                'AI WALL APPLY ERROR:',
                                error
                            );


                            if (aiWallApplyStatus) {
                                aiWallApplyStatus.className = 'mt-3 text-sm font-semibold text-red-700';
                                aiWallApplyStatus.textContent = error.message || 'Gagal menyimpan wall.';
                            }

                            aiWallApplyButton.disabled = false;
                            aiWallApplyButton.textContent = `✓ Terapkan ${aiWalls.length} Wall (baseline + tambahan terpilih)`;

                        }

                    }
                );

            }

            /*
            |--------------------------------------------------------------------------
            | ANALISIS DENAH
            |--------------------------------------------------------------------------
            */

            if (aiAnalyzeForm) {

                aiAnalyzeForm.addEventListener('submit', async function (event) {

                    event.preventDefault();

                    aiAnalyzeButton.disabled = true;

                    aiAnalyzeButton.textContent =
                        '⏳ Menganalisis...';

                    aiError.classList.add('hidden');

                    aiResultArea.classList.add('hidden');

                    try {

                        const formData =
                            new FormData(aiAnalyzeForm);

                        const response =
                            await fetch(
                                aiAnalyzeForm.action,
                                {
                                    method: 'POST',

                                    headers: {
                                        'Accept':
                                            'application/json'
                                    },

                                    body: formData
                                }
                            );

                        const result =
                            await response.json();

                        if (!response.ok || !result.success) {

                            throw new Error(
                                result.message ||
                                'Gagal menganalisis denah.'
                            );

                        }

                        /*
                        | Simpan hasil AI
                        */

                        aiDetections =
                            result.detections || [];
                        aiBatchId = result.batch_id;


                        /*
                        | Tampilkan hasil
                        */

                        aiResultMessage.textContent =
                            result.message;

                        aiResultArea.classList.remove(
                            'hidden'
                        );

                        aiApplyButton.classList.remove(
                            'hidden'
                        );


                        /*
                        | Bersihkan daftar lama
                        */

                        aiDetectionList.innerHTML = '';


                        /*
                        | Tampilkan setiap hasil
                        */

                        aiDetections.forEach(
                            function (room, index) {

                                const item =
                                    document.createElement('button');

                                item.type = 'button';

                                item.className =
                                    'ai-detection-item w-full text-left ' +
                                    'border border-gray-200 rounded-lg p-3 ' +
                                    'hover:bg-purple-50 hover:border-purple-300 ' +
                                    'transition';

                                item.dataset.aiIndex =
                                    index;


                                item.innerHTML = `
                                    <div class="flex items-center justify-between gap-3">

                                        <div class="min-w-0">

                                            <p class="font-medium text-gray-800 truncate">
                                                ${escapeHtml(room.name || 'Ruangan')}
                                            </p>

                                            ${
                                                room.code
                                                    ? `
                                                        <p class="text-xs text-gray-500">
                                                            ${escapeHtml(room.code)}
                                                        </p>
                                                    `
                                                    : ''
                                            }

                                        </div>

                                        <div class="text-xs text-gray-500 whitespace-nowrap">

                                            X ${Number(room.x || 0).toFixed(2)}%
                                            ·
                                            Y ${Number(room.y || 0).toFixed(2)}%

                                        </div>

                                    </div>
                                `;


                                item.addEventListener(
                                    'click',
                                    function () {

                                        selectAiBox(index);

                                    }
                                );


                                aiDetectionList.appendChild(
                                    item
                                );

                            }
                        );


                        /*
                        | Tampilkan bounding box
                        */

                        renderAiBoxes(aiDetections);


                    } catch (error) {

                        console.error(
                            'AI ANALYSIS ERROR:',
                            error
                        );

                        aiError.textContent =
                            error.message ||
                            'Terjadi kesalahan saat menganalisis denah.';

                        aiError.classList.remove(
                            'hidden'
                        );

                    } finally {

                        aiAnalyzeButton.disabled =
                            false;

                        aiAnalyzeButton.textContent =
                            '🤖 Analisis Denah';

                    }

                });

            }


            /*
            |--------------------------------------------------------------------------
            | RENDER AI BOX
            |--------------------------------------------------------------------------
            */

            function renderAiBoxes(detections) {

                /*
                | Hapus box AI lama
                */

                document
                    .querySelectorAll('.ai-room-box')
                    .forEach(function (box) {

                        box.remove();

                    });


                /*
                | Buat box baru
                */

                detections.forEach(
                    function (room, index) {

                        const box =
                            document.createElement('div');

                        box.className =
                            'ai-room-box';

                        box.dataset.aiIndex =
                            index;


                        box.style.left =
                            `${room.x || 0}%`;

                        box.style.top =
                            `${room.y || 0}%`;

                        box.style.width =
                            `${room.width || 0}%`;

                        box.style.height =
                            `${room.height || 0}%`;


                        const label =
                            document.createElement('span');

                        label.className =
                            'ai-room-label';

                        label.textContent =
                            `🤖 ${room.name || 'Ruangan'}`;


                        box.appendChild(label);


                        box.addEventListener(
                            'click',
                            function (event) {

                                event.stopPropagation();

                                selectAiBox(index);

                            }
                        );


                        editor.appendChild(box);

                    }
                );

            }


            /*
            |--------------------------------------------------------------------------
            | SELECT AI BOX
            |--------------------------------------------------------------------------
            */

            function selectAiBox(index) {

                document
                    .querySelectorAll('.ai-room-box')
                    .forEach(function (box) {

                        box.classList.remove(
                            'selected'
                        );

                    });


                const target =
                    document.querySelector(
                        `.ai-room-box[data-ai-index="${index}"]`
                    );


                if (!target) {
                    return;
                }


                target.classList.add(
                    'selected'
                );


                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });

            }


            /*
            |--------------------------------------------------------------------------
            | APPLY HASIL AI
            |--------------------------------------------------------------------------
            */

            if (aiApplyButton) {

                aiApplyButton.addEventListener(
                    'click',
                    async function () {

                        if (
                            !aiDetections ||
                            aiDetections.length === 0
                        ) {

                            return;

                        }


                        const csrfToken =
                            aiAnalyzeForm.querySelector(
                                'input[name="_token"]'
                            )?.value;


                        aiApplyButton.disabled =
                            true;

                        aiApplyButton.textContent =
                            '⏳ Menyimpan...';


                        try {

                            const response =
                                await fetch(
                                    '{{ route('admin.maps.ai.apply', $map) }}',
                                    {
                                        method: 'POST',

                                        headers: {
                                            'Content-Type':
                                                'application/json',

                                            'Accept':
                                                'application/json',

                                            'X-CSRF-TOKEN':
                                                csrfToken
                                        },

                                        body:
                                            JSON.stringify({
                                                detections: aiDetections,
                                                batch_id: aiBatchId
                                            })
                                    }
                                );


                            const result =
                                await response.json();


                            if (
                                !response.ok ||
                                !result.success
                            ) {

                                throw new Error(
                                    result.message ||
                                    'Gagal menerapkan hasil AI.'
                                );

                            }


                            /*
                            | Berhasil
                            */

                            alert(
                                result.message
                            );


                            /*
                            | Reload supaya ruangan yang baru
                            | tersimpan muncul sebagai saved room
                            */

                            window.location.reload();


                        } catch (error) {

                            console.error(
                                'AI APPLY ERROR:',
                                error
                            );

                            alert(
                                error.message ||
                                'Gagal menerapkan hasil AI.'
                            );


                            aiApplyButton.disabled =
                                false;

                            aiApplyButton.textContent =
                                '✓ Terapkan Hasil AI';

                        }

                    }
                );

            }


            /*
            |--------------------------------------------------------------------------
            | ESCAPE HTML
            |--------------------------------------------------------------------------
            */

            function escapeHtml(value) {

                const div =
                    document.createElement('div');

                div.textContent =
                    value ?? '';

                return div.innerHTML;

            }

            const editor = document.getElementById('room-editor');
            const mapImage = document.getElementById('school-map');
            const aiWallLayerElement = document.getElementById('ai-wall-layer');
            const roomLabelVisibilityToggle = document.getElementById('room-label-visibility-toggle');
            const roomControlPointsVisibilityToggle = document.getElementById('room-control-points-visibility-toggle');

            if (!editor || !mapImage) {
                return;
            }

            // Pertahankan preferensi tampilan saat halaman reload setelah penghapusan.
            const labelVisibilityKey = 'school-map-labels-visible-{{ $map->id }}';
            const controlVisibilityKey = 'school-map-control-points-visible-{{ $map->id }}';
            const savedLabelVisibility = sessionStorage.getItem(labelVisibilityKey);
            const savedControlVisibility = sessionStorage.getItem(controlVisibilityKey);
            if (savedLabelVisibility === 'false') editor.classList.add('hide-room-labels');
            if (savedControlVisibility === 'false') editor.classList.add('hide-control-points');
            const syncVisibilityButtons = () => {
                const labelsVisible = !editor.classList.contains('hide-room-labels');
                const controlsVisible = !editor.classList.contains('hide-control-points');
                if (roomLabelVisibilityToggle) {
                    roomLabelVisibilityToggle.textContent = `Label: ${labelsVisible ? 'Tampil' : 'Sembunyi'}`;
                    roomLabelVisibilityToggle.setAttribute('aria-pressed', String(labelsVisible));
                }
                if (roomControlPointsVisibilityToggle) {
                    roomControlPointsVisibilityToggle.textContent = `Titik Kontrol: ${controlsVisible ? 'Tampil' : 'Sembunyi'}`;
                    roomControlPointsVisibilityToggle.setAttribute('aria-pressed', String(controlsVisible));
                }
            };
            syncVisibilityButtons();

            roomLabelVisibilityToggle?.addEventListener('click', function () {
                const visible = editor.classList.toggle('hide-room-labels') === false;
                sessionStorage.setItem(labelVisibilityKey, String(visible));
                syncVisibilityButtons();
            });

            roomControlPointsVisibilityToggle?.addEventListener('click', function () {
                const visible = editor.classList.toggle('hide-control-points') === false;
                sessionStorage.setItem(controlVisibilityKey, String(visible));
                syncVisibilityButtons();
            });


            /*
            |--------------------------------------------------------------------------
            | SYNC UKURAN SVG WALL DENGAN GAMBAR DENAH
            |--------------------------------------------------------------------------
            | Room editor mengikuti tinggi gambar secara otomatis. SVG absolute
            | tidak boleh mengandalkan height:100% karena parent memiliki height:auto.
            | Kita samakan ukuran SVG dengan ukuran gambar secara langsung.
            */

            function syncAiWallLayerSize() {

                if (!aiWallLayerElement || !mapImage) {
                    return;
                }

                const imageWidth = mapImage.clientWidth;
                const imageHeight = mapImage.clientHeight;

                if (!imageWidth || !imageHeight) {
                    return;
                }

                aiWallLayerElement.style.width = imageWidth + 'px';
                aiWallLayerElement.style.height = imageHeight + 'px';
                aiWallLayerElement.style.left = '0px';
                aiWallLayerElement.style.top = '0px';

                console.log(
                    `AI WALL LAYER: ${imageWidth}x${imageHeight}px`
                );
            }

            syncAiWallLayerSize();

            if (mapImage.complete) {
                syncAiWallLayerSize();
            } else {
                mapImage.addEventListener('load', syncAiWallLayerSize);
            }

            window.addEventListener('resize', syncAiWallLayerSize);

            // Muat wall + door yang sudah tersimpan setelah halaman direfresh.
            renderAiWalls(aiWalls);
            renderOpenings(openings);
            renderDoors(persistedDoors);
            updateWallEditorControls();
            updateOpeningControls();


            /*
            |--------------------------------------------------------------------------
            | SAVED ROOMS
            |--------------------------------------------------------------------------
            */

            const savedRooms = document.querySelectorAll('.saved-room');

            let selectedRoom = null;
            let isDragging = false;
            let isResizing = false;

            let startMouseX = 0;
            let startMouseY = 0;

            let startLeft = 0;
            let startTop = 0;

            let startWidth = 0;
            let startHeight = 0;
            let roomWallDragSnapshot = null;

            // Ubah geometri AI Wall yang dimiliki Room secara langsung di SVG
            // ketika Room digeser/di-resize pada halaman Rooms. Tanpa preview ini,
            // database sudah berubah saat pointerup tetapi garis di halaman ini
            // masih memakai koordinat lama sampai reload.
            function mapRoomWallAxis(value, oldOrigin, oldSize, newOrigin, newSize) {
                if (!Number.isFinite(oldSize) || Math.abs(oldSize) < 0.000001) return value;
                const relative = (value - oldOrigin) / oldSize;
                return Number((newOrigin + (relative * newSize)).toFixed(4));
            }

            function captureRoomOwnedWalls(roomId, bounds) {
                const numericRoomId = Number(roomId);
                const walls = [];

                aiWalls.forEach((wall, index) => {
                    if (Number(wall.room_id) !== numericRoomId) return;
                    const coordinates = [wall.x1, wall.y1, wall.x2, wall.y2].map(Number);
                    if (!coordinates.every(Number.isFinite)) return;
                    walls.push({ index, wall: { ...wall } });
                });

                return {
                    roomId: numericRoomId,
                    bounds: { ...bounds },
                    walls,
                };
            }

            function updateRoomOwnedWallSvg(index, wall) {
                if (!aiWallLayer) return;
                const line = aiWallLayer.querySelector(`line.ai-wall-line[data-wall-index="${index}"]`);
                if (line) {
                    line.setAttribute('x1', String(wall.x1));
                    line.setAttribute('y1', String(wall.y1));
                    line.setAttribute('x2', String(wall.x2));
                    line.setAttribute('y2', String(wall.y2));
                }

                aiWallLayer.querySelectorAll(`.ai-wall-handle[data-wall-index="${index}"]`).forEach(handle => {
                    const isStart = handle.dataset.endpoint === 'start';
                    handle.setAttribute('cx', String(isStart ? wall.x1 : wall.x2));
                    handle.setAttribute('cy', String(isStart ? wall.y1 : wall.y2));
                });
            }

            function previewRoomOwnedWalls(snapshot, nextBounds) {
                if (!snapshot || !snapshot.walls?.length) return;
                const old = snapshot.bounds;

                snapshot.walls.forEach(({ index, wall: originalWall }) => {
                    const transformed = {
                        ...originalWall,
                        x1: mapRoomWallAxis(Number(originalWall.x1), old.x, old.width, nextBounds.x, nextBounds.width),
                        y1: mapRoomWallAxis(Number(originalWall.y1), old.y, old.height, nextBounds.y, nextBounds.height),
                        x2: mapRoomWallAxis(Number(originalWall.x2), old.x, old.width, nextBounds.x, nextBounds.width),
                        y2: mapRoomWallAxis(Number(originalWall.y2), old.y, old.height, nextBounds.y, nextBounds.height),
                    };
                    aiWalls[index] = transformed;
                    updateRoomOwnedWallSvg(index, transformed);
                });
            }

            function applyServerRoomWalls(serverWalls) {
                if (!Array.isArray(serverWalls) || !serverWalls.length) return;
                const byId = new Map(serverWalls.map(wall => [Number(wall.id), wall]));
                aiWalls = aiWalls.map(wall => {
                    const updated = byId.get(Number(wall.id));
                    return updated ? { ...wall, ...updated } : wall;
                });

                aiWalls.forEach((wall, index) => {
                    if (byId.has(Number(wall.id))) updateRoomOwnedWallSvg(index, wall);
                });
            }

            // Kirim hasil simpan Room ke tab Digital Map dan Welcome.
            // BroadcastChannel untuk tab modern; localStorage storage-event sebagai
            // fallback agar pesan tetap diterima walau channel tidak tersedia.
            function broadcastRoomGeometrySaved(result) {
                if (!result || !result.success) return;

                const payload = {
                    type: 'room-geometry-saved',
                    source: 'rooms-index',
                    syncId: `${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`,
                    mapId: Number(result.mapId || @json($map->id)),
                    roomId: Number(result.room?.id || 0),
                    room: result.room || null,
                    roomElement: result.roomElement || null,
                    roomGeometry: result.roomGeometry || null,
                    syncedElements: Array.isArray(result.syncedElements) ? result.syncedElements : [],
                    roomSync: result.roomSync || null,
                    savedAt: Date.now(),
                };

                try {
                    localStorage.setItem('dsm-map-room-sync-event', JSON.stringify(payload));
                } catch (storageError) {
                    console.warn('Fallback sinkronisasi browser tidak tersedia.', storageError);
                }

                if ('BroadcastChannel' in window) {
                    try {
                        const channel = new BroadcastChannel('dsm-map-room-sync');
                        channel.postMessage(payload);
                        window.setTimeout(() => channel.close(), 1000);
                    } catch (channelError) {
                        console.warn('BroadcastChannel tidak tersedia.', channelError);
                    }
                }
            }


            /*
            |--------------------------------------------------------------------------
            | SELECT ROOM
            |--------------------------------------------------------------------------
            */

            function selectRoom(room) {

                selectedRoom = room;

                savedRooms.forEach(function (item) {
                    item.classList.remove('selected');
                });

                room.classList.add('selected');
            }


            /*
            |--------------------------------------------------------------------------
            | SELECT ROOM BY ID
            |--------------------------------------------------------------------------
            */

            window.selectRoomById = function (roomId, scrollToMap = true) {

                const room = document.getElementById(
                    `saved-room-${roomId}`
                );

                if (!room) {
                    return;
                }

                selectRoom(room);
                setBulkSelection('room', room.dataset.roomId, false, event, room);

                if (scrollToMap) {

                    room.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });

                }
            };


            /*
            |--------------------------------------------------------------------------
            | POINTER DOWN
            |--------------------------------------------------------------------------
            */

            savedRooms.forEach(function (room) {

                room.dataset.bulkType = 'room';
                room.dataset.bulkId = room.dataset.roomId;
                room.addEventListener('pointerdown', function (event) {

                    event.preventDefault();

                    if (event.ctrlKey || event.metaKey) {
                        setBulkSelection('room', room.dataset.roomId, true, event, room);
                        return;
                    }

                    setBulkSelection('room', room.dataset.roomId, false, event, room);
                    selectRoom(room);

                    const rect = editor.getBoundingClientRect();

                    const mouseX =
                        event.clientX - rect.left;

                    const mouseY =
                        event.clientY - rect.top;


                    /*
                    |--------------------------------------------------------------------------
                    | RESIZE
                    |--------------------------------------------------------------------------
                    */

                    if (
                        event.target.classList.contains(
                            'resize-handle'
                        )
                    ) {

                        isResizing = true;

                    } else {

                        isDragging = true;

                    }


                    startMouseX = mouseX;
                    startMouseY = mouseY;

                    startLeft =
                        parseFloat(room.style.left) || 0;

                    startTop =
                        parseFloat(room.style.top) || 0;

                    startWidth =
                        parseFloat(room.style.width) || 10;

                    startHeight =
                        parseFloat(room.style.height) || 8;

                    roomWallDragSnapshot = captureRoomOwnedWalls(
                        room.dataset.roomId,
                        {
                            x: startLeft,
                            y: startTop,
                            width: startWidth,
                            height: startHeight,
                        }
                    );

                    room.setPointerCapture(event.pointerId);

                });

            });


            /*
            |--------------------------------------------------------------------------
            | POINTER MOVE
            |--------------------------------------------------------------------------
            */

            savedRooms.forEach(function (room) {

                room.addEventListener('pointermove', function (event) {

                    if (!isDragging && !isResizing) {
                        return;
                    }

                    if (selectedRoom !== room) {
                        return;
                    }


                    const rect = editor.getBoundingClientRect();

                    const currentX =
                        event.clientX - rect.left;

                    const currentY =
                        event.clientY - rect.top;


                    const deltaX =
                        ((currentX - startMouseX) / rect.width) * 100;

                    const deltaY =
                        ((currentY - startMouseY) / rect.height) * 100;


                    /*
                    |--------------------------------------------------------------------------
                    | DRAG
                    |--------------------------------------------------------------------------
                    */

                    if (isDragging) {

                        let newLeft =
                            startLeft + deltaX;

                        let newTop =
                            startTop + deltaY;


                        // Jangan sampai keluar denah
                        newLeft = Math.max(
                            0,
                            Math.min(
                                newLeft,
                                100 - startWidth
                            )
                        );

                        newTop = Math.max(
                            0,
                            Math.min(
                                newTop,
                                100 - startHeight
                            )
                        );


                        room.style.left =
                            `${newLeft}%`;

                        room.style.top =
                            `${newTop}%`;

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | RESIZE
                    |--------------------------------------------------------------------------
                    */

                    if (isResizing) {

                        let newWidth =
                            startWidth + deltaX;

                        let newHeight =
                            startHeight + deltaY;


                        // Ukuran minimum
                        newWidth =
                            Math.max(1, newWidth);

                        newHeight =
                            Math.max(1, newHeight);


                        // Jangan keluar dari denah
                        newWidth =
                            Math.min(
                                newWidth,
                                100 - startLeft
                            );

                        newHeight =
                            Math.min(
                                newHeight,
                                100 - startTop
                            );


                        room.style.width =
                            `${newWidth}%`;

                        room.style.height =
                            `${newHeight}%`;

                    }

                    // Preview Wall langsung pada halaman Rooms, dengan transformasi
                    // yang sama seperti yang nanti dijalankan RoomGeometrySynchronizer.
                    if (roomWallDragSnapshot && roomWallDragSnapshot.roomId === Number(room.dataset.roomId)) {
                        previewRoomOwnedWalls(roomWallDragSnapshot, {
                            x: parseFloat(room.style.left) || 0,
                            y: parseFloat(room.style.top) || 0,
                            width: parseFloat(room.style.width) || startWidth,
                            height: parseFloat(room.style.height) || startHeight,
                        });
                    }

                });


                /*
                |--------------------------------------------------------------------------
                | POINTER UP
                |--------------------------------------------------------------------------
                */

                room.addEventListener('pointerup', async function (event) {

                    const wasMoving =
                        isDragging || isResizing;
                    const wallSnapshot = roomWallDragSnapshot;

                    isDragging = false;
                    isResizing = false;
                    roomWallDragSnapshot = null;

                    try {
                        room.releasePointerCapture(
                            event.pointerId
                        );
                    } catch (error) {
                    }

                    /*
                    |--------------------------------------------------------------
                    | AUTO SAVE
                    |--------------------------------------------------------------
                    */

                    if (!wasMoving) {
                        return;
                    }

                    const updateUrl =
                        room.dataset.updateUrl;

                    if (!updateUrl) {
                        console.error(
                            'URL update ruangan tidak ditemukan.'
                        );
                        return;
                    }

                    /*
                    | Ambil form edit ruangan
                    |--------------------------------------------------------------
                    */

                    const form =
                        document.querySelector(
                            `#edit-room-${room.dataset.roomId} form`
                        );

                    if (!form) {
                        console.error(
                            'Form edit ruangan tidak ditemukan.'
                        );
                        return;
                    }

                    const csrfToken =
                        form.querySelector(
                            'input[name="_token"]'
                        )?.value;

                    /*
                    | Ambil data dari form
                    |--------------------------------------------------------------
                    */

                    const data = {

                        name:
                            form.querySelector(
                                '[name="name"]'
                            )?.value || '',

                        code:
                            form.querySelector(
                                '[name="code"]'
                            )?.value || '',

                        floor:
                            form.querySelector(
                                '[name="floor"]'
                            )?.value || '',

                        function:
                            form.querySelector(
                                '[name="function"]'
                            )?.value || '',

                        capacity:
                            form.querySelector(
                                '[name="capacity"]'
                            )?.value || '',

                        description:
                            form.querySelector(
                                '[name="description"]'
                            )?.value || '',

                        /*
                        | Posisi terbaru dari kotak
                        */

                        x:
                            parseFloat(
                                room.style.left
                            ) || 0,

                        y:
                            parseFloat(
                                room.style.top
                            ) || 0,

                        width:
                            parseFloat(
                                room.style.width
                            ) || 0,

                        height:
                            parseFloat(
                                room.style.height
                            ) || 0,

                        _token:
                            csrfToken
                    };

                    try {

                        const response =
                            await fetch(
                                updateUrl,
                                {
                                    method: 'PUT',

                                    headers: {
                                        'Content-Type':
                                            'application/json',

                                        'Accept':
                                            'application/json',

                                        'X-CSRF-TOKEN':
                                            csrfToken
                                    },

                                    body:
                                        JSON.stringify(data)
                                }
                            );

                        const result = await response.json().catch(() => ({}));
                        if (!response.ok || !result.success) {
                            throw new Error(result.message || `HTTP ${response.status}`);
                        }

                        // Ambil koordinat Wall final dari server agar preview lokal
                        // persis sama dengan data yang benar-benar tersimpan.
                        applyServerRoomWalls(result.syncedAiWalls);
                        broadcastRoomGeometrySaved(result);

                        console.log(
                            `✓ ${data.name} tersimpan; ${result.roomSync?.ai_walls ?? 0} AI Wall langsung mengikuti Room ini.`
                        );

                    } catch (error) {
                        // Jika penyimpanan gagal, kembalikan Room dan garis Wall ke
                        // posisi awal agar preview tidak tampak seperti sudah tersimpan.
                        if (wallSnapshot) {
                            room.style.left = `${wallSnapshot.bounds.x}%`;
                            room.style.top = `${wallSnapshot.bounds.y}%`;
                            room.style.width = `${wallSnapshot.bounds.width}%`;
                            room.style.height = `${wallSnapshot.bounds.height}%`;
                            previewRoomOwnedWalls(wallSnapshot, wallSnapshot.bounds);
                        }

                        console.error(
                            '✗ Gagal auto-save:',
                            error
                        );

                    }

                });

                room.addEventListener('pointercancel', function () {
                    if (roomWallDragSnapshot) {
                        room.style.left = `${roomWallDragSnapshot.bounds.x}%`;
                        room.style.top = `${roomWallDragSnapshot.bounds.y}%`;
                        room.style.width = `${roomWallDragSnapshot.bounds.width}%`;
                        room.style.height = `${roomWallDragSnapshot.bounds.height}%`;
                        previewRoomOwnedWalls(roomWallDragSnapshot, roomWallDragSnapshot.bounds);
                    }
                    roomWallDragSnapshot = null;
                    isDragging = false;
                    isResizing = false;
                });

            });

            /*
            |--------------------------------------------------------------------------
            | BULK MOVE — ROOM, WALL, OPENING, DOOR
            |--------------------------------------------------------------------------
            | Drag objek yang sudah termasuk seleksi untuk memindahkan seluruh
            | pilihan dengan delta yang sama. Simpan dilakukan satu kali melalui
            | endpoint massal agar semua perubahan bersifat atomik.
            */

            let activeBulkMove = null;
            let suppressBulkMoveClick = false;

            function getBulkMoveRecord(item) {
                const id = Number(item.id);

                if (item.type === 'room') {
                    const element = document.getElementById(`saved-room-${id}`);
                    if (!element) return null;

                    return {
                        item,
                        element,
                        x: Number.parseFloat(element.style.left) || 0,
                        y: Number.parseFloat(element.style.top) || 0,
                        width: Number.parseFloat(element.style.width) || 0,
                        height: Number.parseFloat(element.style.height) || 0,
                    };
                }

                const source = item.type === 'wall'
                    ? aiWalls
                    : item.type === 'opening'
                        ? openings
                        : persistedDoors;
                const record = source.find(value => Number(value.id) === id);
                if (!record) return null;

                const x1 = Number(record.x1);
                const y1 = Number(record.y1);
                const x2 = Number(record.x2);
                const y2 = Number(record.y2);
                if (![x1, y1, x2, y2].every(Number.isFinite)) return null;

                return {
                    item,
                    record,
                    x1,
                    y1,
                    x2,
                    y2,
                    centerX: Number.isFinite(Number(record.x)) ? Number(record.x) : null,
                    centerY: Number.isFinite(Number(record.y)) ? Number(record.y) : null,
                };
            }

            function getBulkMoveBounds(snapshot) {
                const points = [];

                snapshot.forEach(entry => {
                    if (entry.item.type === 'room') {
                        points.push(
                            [entry.x, entry.y],
                            [entry.x + entry.width, entry.y + entry.height]
                        );
                    } else {
                        points.push(
                            [entry.x1, entry.y1],
                            [entry.x2, entry.y2]
                        );
                    }
                });

                return {
                    minX: Math.min(...points.map(point => point[0])),
                    minY: Math.min(...points.map(point => point[1])),
                    maxX: Math.max(...points.map(point => point[0])),
                    maxY: Math.max(...points.map(point => point[1])),
                };
            }

            function renderBulkMovePreview(snapshot, dx, dy) {
                let wallsChanged = false;
                let openingsChanged = false;
                let doorsChanged = false;

                snapshot.forEach(entry => {
                    if (entry.item.type === 'room') {
                        entry.element.style.left = `${(entry.x + dx).toFixed(4)}%`;
                        entry.element.style.top = `${(entry.y + dy).toFixed(4)}%`;
                        return;
                    }

                    const record = entry.record;
                    record.x1 = Number((entry.x1 + dx).toFixed(4));
                    record.y1 = Number((entry.y1 + dy).toFixed(4));
                    record.x2 = Number((entry.x2 + dx).toFixed(4));
                    record.y2 = Number((entry.y2 + dy).toFixed(4));

                    // Opening pada database versi awal menyimpan titik tengah x/y,
                    // sedangkan layer editor menggambarnya sebagai garis x1/y1/x2/y2.
                    if (entry.item.type === 'opening') {
                        if (entry.centerX !== null) record.x = Number((entry.centerX + dx).toFixed(4));
                        if (entry.centerY !== null) record.y = Number((entry.centerY + dy).toFixed(4));
                        openingsChanged = true;
                    } else if (entry.item.type === 'wall') {
                        wallsChanged = true;
                    } else if (entry.item.type === 'door') {
                        doorsChanged = true;
                    }
                });

                if (wallsChanged) renderAiWalls(aiWalls);
                if (openingsChanged) renderOpenings(openings);
                if (doorsChanged) renderDoors(persistedDoors);
            }

            function beginBulkMove(event) {
                if (activeBulkMove || event.button !== 0 || event.ctrlKey || event.metaKey) return;
                if (event.target.closest('.resize-handle, .ai-wall-handle, .opening-handle')) return;

                const target = event.target.closest('[data-bulk-type][data-bulk-id]');
                if (!target) return;

                const type = target.dataset.bulkType;
                const id = Number(target.dataset.bulkId);
                const key = bulkKey(type, id);

                // Hanya drag objek yang sudah dipilih; klik Ctrl/Command tetap
                // khusus untuk menambah atau melepas objek dari seleksi.
                if (bulkSelection.size < 2 || !bulkSelection.has(key)) return;

                const snapshot = Array.from(bulkSelection.values()).map(getBulkMoveRecord);
                if (snapshot.length !== bulkSelection.size || snapshot.some(entry => !entry)) {
                    console.warn('Geser bersama dibatalkan: ada objek pilihan yang tidak ditemukan.');
                    return;
                }

                const bounds = getBulkMoveBounds(snapshot);
                const rect = editor.getBoundingClientRect();

                activeBulkMove = {
                    pointerId: event.pointerId,
                    startClientX: event.clientX,
                    startClientY: event.clientY,
                    rectWidth: rect.width,
                    rectHeight: rect.height,
                    snapshot,
                    bounds,
                    dx: 0,
                    dy: 0,
                    moved: false,
                };

                event.preventDefault();
                event.stopPropagation();
                event.stopImmediatePropagation();
                editor.classList.add('bulk-moving');

                try {
                    editor.setPointerCapture(event.pointerId);
                } catch (_) {}
            }

            function updateBulkMoveFromPointer(event) {
                const state = activeBulkMove;
                if (!state || event.pointerId !== state.pointerId) return;

                const rawDx = ((event.clientX - state.startClientX) / state.rectWidth) * 100;
                const rawDy = ((event.clientY - state.startClientY) / state.rectHeight) * 100;
                const minDx = -state.bounds.minX;
                const maxDx = 100 - state.bounds.maxX;
                const minDy = -state.bounds.minY;
                const maxDy = 100 - state.bounds.maxY;

                state.dx = Math.max(minDx, Math.min(maxDx, rawDx));
                state.dy = Math.max(minDy, Math.min(maxDy, rawDy));
                state.moved = Math.abs(state.dx) + Math.abs(state.dy) > 0.015;

                renderBulkMovePreview(state.snapshot, state.dx, state.dy);
                event.preventDefault();
            }

            async function finishBulkMove(event, cancelled = false) {
                const state = activeBulkMove;
                if (!state || (event && event.pointerId !== state.pointerId)) return;

                activeBulkMove = null;
                editor.classList.remove('bulk-moving');
                suppressBulkMoveClick = true;
                window.setTimeout(() => { suppressBulkMoveClick = false; }, 450);

                try {
                    editor.releasePointerCapture(state.pointerId);
                } catch (_) {}

                if (cancelled || !state.moved) {
                    if (cancelled) renderBulkMovePreview(state.snapshot, 0, 0);
                    return;
                }

                const saveButton = bulkDeleteButton;
                if (saveButton) saveButton.disabled = true;

                try {
                    const response = await fetch(
                        @json(route('admin.maps.bulk-elements.update-positions', $map)),
                        {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                                    || aiAnalyzeForm?.querySelector('input[name="_token"]')?.value
                                    || '',
                            },
                            body: JSON.stringify({
                                items: state.snapshot.map(entry => entry.item),
                                delta: {
                                    x: Number(state.dx.toFixed(4)),
                                    y: Number(state.dy.toFixed(4)),
                                },
                            }),
                        }
                    );

                    const result = await response.json().catch(() => ({}));
                    if (!response.ok || !result.success) {
                        const validationMessage = result.errors
                            ? Object.values(result.errors).flat()[0]
                            : null;
                        throw new Error(validationMessage || result.message || `Gagal menyimpan posisi (${response.status}).`);
                    }

                    console.info(result.message || 'Semua objek berhasil digeser dan disimpan.');
                } catch (error) {
                    renderBulkMovePreview(state.snapshot, 0, 0);
                    alert(error.message || 'Gagal menyimpan posisi objek. Posisi dikembalikan.');
                } finally {
                    if (saveButton) saveButton.disabled = bulkSelection.size === 0;
                }
            }

            editor.addEventListener('pointerdown', beginBulkMove, true);
            window.addEventListener('pointermove', updateBulkMoveFromPointer, { passive: false });
            window.addEventListener('pointerup', event => finishBulkMove(event, false));
            window.addEventListener('pointercancel', event => finishBulkMove(event, true));
            editor.addEventListener('click', function (event) {
                if (!suppressBulkMoveClick) return;
                event.preventDefault();
                event.stopPropagation();
                event.stopImmediatePropagation();
                suppressBulkMoveClick = false;
            }, true);

            /*
            |--------------------------------------------------------------------------
            | SAVE ROOM POSITION
            |--------------------------------------------------------------------------
            */

            window.saveRoomPosition = async function (roomId) {

                const room =
                    document.getElementById(
                        `saved-room-${roomId}`
                    );


                if (!room) {
                    return;
                }


                const updateUrl =
                    room.dataset.updateUrl;


                if (!updateUrl) {
                    alert('URL update ruangan tidak ditemukan.');
                    return;
                }


                const data = {

                    name:
                        room.dataset.name || '',

                    code:
                        room.dataset.code || '',

                    floor:
                        room.dataset.floor || '',

                    function:
                        room.dataset.function || '',

                    capacity:
                        room.dataset.capacity || '',

                    description:
                        room.dataset.description || '',

                    x:
                        parseFloat(room.style.left) || 0,

                    y:
                        parseFloat(room.style.top) || 0,

                    width:
                        parseFloat(room.style.width) || 0,

                    height:
                        parseFloat(room.style.height) || 0,

                    _token:
                        document
                            .querySelector('meta[name="csrf-token"]')
                            ?.getAttribute('content'),

                };


                /*
                |--------------------------------------------------------------------------
                | Karena edit form belum kita pasang,
                | posisi akan diambil dari atribut data.
                |--------------------------------------------------------------------------
                */

                try {

                    const response =
                        await fetch(updateUrl, {

                            method: 'PUT',

                            headers: {
                                'Content-Type':
                                    'application/json',

                                'Accept':
                                    'application/json',

                                'X-CSRF-TOKEN':
                                    document.querySelector(
                                        'meta[name="csrf-token"]'
                                    )?.getAttribute('content')
                            },

                            body:
                                JSON.stringify(data)

                        });


                    const result = await response.json().catch(() => ({}));
                    if (!response.ok || !result.success) {
                        throw new Error(result.message || `HTTP ${response.status}`);
                    }

                    broadcastRoomGeometrySaved(result);

                    const status = document.getElementById('room-save-status');
                    if (status) status.textContent = 'Posisi ruangan dan Wall terkait berhasil disimpan.';


                } catch (error) {

                    console.error(error);

                    alert(
                        'Gagal menyimpan posisi ruangan.'
                    );

                }

            };


            /*
            |--------------------------------------------------------------------------
            | CLEAR AI SELECTION WHEN CLICKING EMPTY MAP
            |--------------------------------------------------------------------------
            */

            editor.addEventListener('pointerdown', function (event) {

                if (
                    event.target === editor ||
                    event.target === mapImage
                ) {

                    document
                        .querySelectorAll('.ai-room-box')
                        .forEach(function (box) {
                            box.classList.remove('selected');
                        });

                    savedRooms.forEach(function (room) {
                        room.classList.remove('selected');
                    });

                    selectedRoom = null;
                }

            });

            /*
            |--------------------------------------------------------------------------
            | TOGGLE TAMBAH RUANGAN
            |--------------------------------------------------------------------------
            */

            window.toggleAddRoomForm = function () {

                const form = document.getElementById('add-room-form');
                const button = document.getElementById('add-room-toggle');

                if (!form || !button) {
                    return;
                }

                const isOpening =
                    !form.classList.contains('active');

                form.classList.toggle('active');

                if (isOpening) {

                    button.textContent = '✕ Tutup';

                    form.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });

                } else {

                    button.textContent = '➕ Tambah';

                }

            };

            /*
            |--------------------------------------------------------------------------
            | TOGGLE EDIT FORM
            |--------------------------------------------------------------------------
            */

            window.toggleRoomEdit = function (roomId) {

                const targetForm =
                    document.getElementById(
                        `edit-room-${roomId}`
                    );

                if (!targetForm) {
                    return;
                }


                /*
                |--------------------------------------------------------------------------
                | Tutup form edit ruangan lain
                |--------------------------------------------------------------------------
                */

                document
                    .querySelectorAll('.room-edit-form')
                    .forEach(function (form) {

                        if (form !== targetForm) {
                            form.classList.remove('active');
                        }

                    });


                /*
                |--------------------------------------------------------------------------
                | Buka / tutup form yang dipilih
                |--------------------------------------------------------------------------
                */

                const isOpening =
                    !targetForm.classList.contains('active');


                targetForm.classList.toggle('active');


                /*
                |--------------------------------------------------------------------------
                | Kalau dibuka:
                | - pilih ruangan di denah
                | - scroll ke form
                |--------------------------------------------------------------------------
                */

                if (isOpening) {

                    selectRoomById(
                        roomId,
                        false
                    );


                    targetForm.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });

                }

            };

        document
            .querySelectorAll('.room-edit-form form')
            .forEach(function (form) {

                form.addEventListener('submit', function () {

                    const roomId =
                        form.dataset.roomId;

                    const room =
                        document.getElementById(
                            `saved-room-${roomId}`
                        );

                    if (!room) {
                        return;
                    }

                    form.querySelector('.edit-x').value =
                        parseFloat(room.style.left) || 0;

                    form.querySelector('.edit-y').value =
                        parseFloat(room.style.top) || 0;

                    form.querySelector('.edit-width').value =
                        parseFloat(room.style.width) || 0;

                    form.querySelector('.edit-height').value =
                        parseFloat(room.style.height) || 0;

                });

            });

        });

    </script>

    {{-- =========================
         DAFTAR RUANGAN
    ========================= --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-6">

        <div class="mb-5">
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">
                        📋 Daftar Ruangan
                    </h2>

                    <p class="text-sm text-gray-500 mt-1">
                        Pilih ruangan untuk mengatur posisi atau mengedit informasinya.
                    </p>
                </div>

                {{-- SEARCH DAFTAR RUANGAN --}}
                <div class="w-full md:w-80">
                    <label
                        for="room-search"
                        class="block text-xs font-semibold text-gray-600 mb-1"
                    >
                        🔍 Cari Ruangan
                    </label>

                    <input
                        type="text"
                        id="room-search"
                        placeholder="Cari nama atau ID ruangan..."
                        autocomplete="off"
                        class="w-full rounded-lg border border-gray-300
                            bg-white px-3 py-2.5 text-sm
                            focus:border-blue-500 focus:ring-2
                            focus:ring-blue-100 outline-none"
                    >
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-600">
                        <input type="checkbox" id="bulk-room-select-all" class="bulk-room-checkbox">
                        Pilih semua ruangan di daftar ini
                    </label>
                    <div id="bulk-selection-toolbar" class="hidden" role="toolbar" aria-label="Aksi pilihan">
                        <button type="button" id="bulk-selection-edit-rooms" data-bulk-action="edit-rooms" aria-label="Edit data Room terpilih" title="Edit data Room terpilih" disabled>
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/><path d="M4 7h6"/><path d="M4 11h4"/></svg>
                        </button>
                        <button type="button" id="bulk-selection-delete" data-bulk-action="delete" aria-label="Hapus item terpilih" title="Hapus pilihan">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>
                        </button>
                        <button type="button" id="bulk-selection-clear" data-bulk-action="clear" aria-label="Batalkan semua pilihan" title="Batal pilih">
                            <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-1">
                    <p id="room-search-info" class="text-xs text-gray-500"></p>
                    
                </div>
            </div>
        </div>

        <section id="bulk-room-metadata-editor" class="hidden mt-5 rounded-xl border border-blue-200 bg-white p-4 sm:p-5" aria-labelledby="bulk-room-metadata-title">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 id="bulk-room-metadata-title" class="text-base font-semibold text-gray-900">Edit Data Ruangan Terpilih</h3>
                    <p id="bulk-room-metadata-count" class="mt-1 text-xs text-gray-600">0 Room dipilih.</p>
                    <p class="mt-1 text-xs text-gray-500">Ubah data setiap Room pada barisnya masing-masing. Posisi dan ukuran denah tidak berubah.</p>
                </div>
                <button type="button" id="bulk-room-metadata-cancel" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Tutup</button>
            </div>
            <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                <table class="min-w-[1260px] w-full text-left text-xs">
                    <thead class="bg-gray-50 text-gray-600"><tr>
                        <th class="px-3 py-3">Room</th><th class="px-3 py-3">Nama</th><th class="px-3 py-3">Kode</th><th class="px-3 py-3">Lantai</th><th class="px-3 py-3">Fungsi</th><th class="px-3 py-3">Kapasitas</th><th class="px-3 py-3">Fasilitas</th><th class="px-3 py-3">Deskripsi</th><th class="px-3 py-3">Pintu</th>
                    </tr></thead>
                    <tbody id="bulk-room-metadata-rows" class="divide-y divide-gray-100"></tbody>
                </table>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <p id="bulk-room-metadata-status" class="text-xs text-gray-500" role="status" aria-live="polite">Perubahan belum disimpan.</p>
                <button type="button" id="bulk-room-metadata-save" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">💾 Simpan semua perubahan</button>
            </div>
        </section>


        @if($rooms->count() > 0)

            <div class="space-y-3">

                @foreach($rooms as $room)

                        <div
                            class="room-list-item overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition hover:border-blue-200 hover:shadow-md"
                            data-room-requires-door="{{ ($room->requires_door ?? true) ? '1' : '0' }}"
                            data-room-custom-fields="{{ json_encode($room->custom_fields ?? [], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"
                            data-search="{{ strtolower(
                                $room->id . ' ' .
                                $room->name . ' ' .
                                ($room->code ?? '') . ' ' .
                                ($room->floor ?? '') . ' ' .
                                ($room->function ?? '') . ' ' .
                                ($room->capacity ?? '') . ' ' .
                                ($room->description ?? '') . ' ' .
                                implode(' ', $room->facilities ?? []) . ' ' .
                                implode(' ', array_map(fn ($fieldLabel, $fieldValue) => $fieldLabel . ' ' . $fieldValue, array_keys(is_array($room->custom_fields) ? $room->custom_fields : []), array_values(is_array($room->custom_fields) ? $room->custom_fields : [])))
                            ) }}"
                        >

                        {{-- =========================
                             ROOM HEADER
                        ========================= --}}
                        <div class="p-4">

                            <div class="flex flex-col md:flex-row md:items-center
                                        md:justify-between gap-3">

                                <div class="min-w-0">

                                    <div class="flex items-center gap-2">

                                        <input
                                            type="checkbox"
                                            class="bulk-room-checkbox mt-0.5 h-4 w-4 shrink-0 rounded border-gray-300 text-blue-600 focus:ring-2 focus:ring-blue-200"
                                            data-room-id="{{ $room->id }}"
                                            aria-label="Pilih Room {{ $room->name }} untuk tindakan massal"
                                        >

                                        @if ($room->photo_path)
                                            <img src="{{ asset('storage/' . $room->photo_path) }}" alt="" class="h-10 w-10 flex-none rounded-lg border border-gray-200 object-cover">
                                        @endif

                                        <h3 class="font-semibold text-gray-800">
                                            {{ $room->name }}
                                        </h3>

                                        @if($room->code)

                                            <span
                                                class="px-2 py-0.5 rounded-md
                                                       bg-blue-50 text-blue-700
                                                       text-xs font-medium"
                                            >
                                                {{ $room->code }}
                                            </span>

                                        @endif

                                    </div>


                                    <div class="mt-1 flex flex-wrap gap-x-3 gap-y-1
                                                text-xs text-gray-500">

                                        @if($room->floor)
                                            <span>
                                                🏢 {{ $room->floor }}
                                            </span>
                                        @endif

                                        @if($room->function)
                                            <span>
                                                📌 {{ $room->function }}
                                            </span>
                                        @endif

                                        @if($room->capacity !== null)
                                            <span>
                                                👥 {{ $room->capacity }} orang
                                            </span>
                                        @endif

                                    </div>


                                    {{-- POSISI --}}
                                    <p class="text-xs text-gray-500 mt-2">

                                        Posisi:

                                        X {{ number_format($room->x ?? 0, 2) }}%

                                        ·

                                        Y {{ number_format($room->y ?? 0, 2) }}%

                                        ·

                                        W {{ number_format($room->width ?? 0, 2) }}%

                                        ·

                                        H {{ number_format($room->height ?? 0, 2) }}%

                                    </p>
                                    @if (is_array($room->custom_fields) && count($room->custom_fields))
                                        <div class="mt-2 flex flex-wrap gap-1.5 text-[11px]" aria-label="Identitas tambahan">
                                            @foreach ($room->custom_fields as $fieldLabel => $fieldValue)
                                                <span class="rounded-md bg-indigo-50 px-2 py-1 text-indigo-700"><strong>{{ $fieldLabel }}:</strong> {{ filled($fieldValue) ? $fieldValue : '—' }}</span>
                                            @endforeach
                                        </div>
                                    @endif

                                </div>


                                {{-- =========================
                                     BUTTONS
                                ========================= --}}
                                <div class="flex flex-wrap gap-2">

                                    {{-- PILIH --}}
                                    <button
                                        type="button"
                                        onclick="selectRoomById({{ $room->id }})"
                                        class="px-3 py-2 rounded-lg
                                               bg-blue-50 hover:bg-blue-100
                                               text-blue-700 text-xs font-semibold
                                               transition"
                                    >
                                        📍 Pilih
                                    </button>


                                    {{-- EDIT --}}
                                    <button
                                        type="button"
                                        onclick="toggleRoomEdit({{ $room->id }})"
                                        class="px-3 py-2 rounded-lg
                                               bg-yellow-50 hover:bg-yellow-100
                                               text-yellow-700 text-xs font-semibold
                                               transition"
                                    >
                                        ✏️ Edit
                                    </button>
                                    {{-- PILIH UNTUK HAPUS MASSAL --}}

                                </div>

                            </div>

                        </div>


                        {{-- =========================
                             EDIT FORM
                        ========================= --}}
                        <div
                            id="edit-room-{{ $room->id }}"
                            class="room-edit-form border-t border-gray-200 bg-gray-50"
                        >

                            <form
                                method="POST"
                                enctype="multipart/form-data"
                                action="{{ route('admin.maps.rooms.update', [$map, $room]) }}"
                                data-room-id="{{ $room->id }}"
                                class="p-5"
                            >

                                @csrf
                                @method('PUT')


                                <div class="mb-4">

                                    <h4 class="font-semibold text-gray-800">
                                        ✏️ Edit {{ $room->name }}
                                    </h4>

                                    <p class="text-xs text-gray-500 mt-1">
                                        Data posisi akan mengikuti posisi kotak
                                        ruangan di denah saat disimpan.
                                    </p>

                                </div>


                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                                    {{-- NAMA --}}
                                    <div>

                                        <label
                                            class="block text-sm font-medium
                                                   text-gray-700 mb-1"
                                        >
                                            Nama Ruangan
                                        </label>

                                        <input
                                            type="text"
                                            name="name"
                                            value="{{ $room->name }}"
                                            required
                                            class="w-full rounded-lg border
                                                   border-gray-300 px-3 py-2
                                                   text-sm focus:border-blue-500
                                                   focus:ring-blue-500"
                                        >

                                    </div>


                                    {{-- KODE --}}
                                    <div>

                                        <label
                                            class="block text-sm font-medium
                                                   text-gray-700 mb-1"
                                        >
                                            Kode
                                        </label>

                                        <input
                                            type="text"
                                            name="code"
                                            value="{{ $room->code }}"
                                            class="w-full rounded-lg border
                                                   border-gray-300 px-3 py-2
                                                   text-sm focus:border-blue-500
                                                   focus:ring-blue-500"
                                        >
                                        <p class="mt-1 text-[10px] text-gray-500">Kode harus unik dalam denah ini.</p>

                                    </div>


                                    {{-- LANTAI --}}
                                    <div>

                                        <label
                                            class="block text-sm font-medium
                                                   text-gray-700 mb-1"
                                        >
                                            Lantai
                                        </label>

                                        <input
                                            type="text"
                                            name="floor"
                                            value="{{ $room->floor }}"
                                            class="w-full rounded-lg border
                                                   border-gray-300 px-3 py-2
                                                   text-sm focus:border-blue-500
                                                   focus:ring-blue-500"
                                        >

                                    </div>


                                    {{-- FUNGSI --}}
                                    <div>

                                        <label
                                            class="block text-sm font-medium
                                                   text-gray-700 mb-1"
                                        >
                                            Fungsi Ruangan
                                        </label>

                                        <input
                                            type="text"
                                            name="function"
                                            value="{{ $room->function }}"
                                            class="w-full rounded-lg border
                                                   border-gray-300 px-3 py-2
                                                   text-sm focus:border-blue-500
                                                   focus:ring-blue-500"
                                        >

                                    </div>


                                    {{-- KAPASITAS --}}
                                    <div>

                                        <label
                                            class="block text-sm font-medium
                                                   text-gray-700 mb-1"
                                        >
                                            Kapasitas
                                        </label>

                                        <input
                                            type="number"
                                            name="capacity"
                                            min="0"
                                            value="{{ $room->capacity }}"
                                            class="w-full rounded-lg border
                                                   border-gray-300 px-3 py-2
                                                   text-sm focus:border-blue-500
                                                   focus:ring-blue-500"
                                        >

                                    </div>


                                    {{-- DESKRIPSI --}}
                                    <div class="md:col-span-2">

                                        <label
                                            class="block text-sm font-medium
                                                   text-gray-700 mb-1"
                                        >
                                            Deskripsi
                                        </label>

                                        <textarea
                                            name="description"
                                            rows="3"
                                            class="w-full rounded-lg border
                                                   border-gray-300 px-3 py-2
                                                   text-sm focus:border-blue-500
                                                   focus:ring-blue-500"
                                        >{{ $room->description }}</textarea>

                                    </div>

                                </div>


                                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="md:col-span-2" data-room-facility-field>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Fasilitas Ruangan</label>
                                        <details class="room-facility-picker rounded-lg border border-gray-200 bg-white" data-room-facility-picker open>
                                            <summary class="room-facility-summary cursor-pointer select-none px-3 py-2.5 text-sm font-semibold text-gray-700">Pilih fasilitas</summary>
                                            <div class="room-facility-options flex max-h-52 flex-wrap gap-2 overflow-y-auto border-t border-gray-100 p-3">
                                                @foreach (array_values(array_unique(array_merge($facilityOptions, $room->facilities ?? []))) as $facilityOption)
                                                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-700 hover:border-blue-300 hover:bg-blue-50">
                                                        <input type="checkbox" name="facility_options[]" value="{{ $facilityOption }}" @checked(in_array($facilityOption, $room->facilities ?? [], true)) class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                                        <span>{{ $facilityOption }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                            <div class="flex flex-col gap-2 border-t border-gray-100 p-3 sm:flex-row">
                                                <input type="text" maxlength="80" class="room-facility-custom-input min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Tambah fasilitas yang belum ada di pilihan">
                                                <button type="button" class="room-facility-add-button rounded-lg bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100">+ Tambah fasilitas</button>
                                            </div>
                                        </details>
                                        <textarea name="facilities_text" rows="2" placeholder="Contoh: Proyektor, AC, Wi-Fi" class="room-facilities-value sr-only" aria-hidden="true">{{ implode(', ', $room->facilities ?? []) }}</textarea>
                                        <p class="mt-1 text-xs text-gray-500">Centang fasilitas yang benar-benar tersedia. Tambahkan sendiri fasilitas yang belum ada di daftar.</p>
                                    </div>
                                    <div class="md:col-span-2">
                                        @include('admin.rooms.partials.custom-fields-editor', ['customFields' => $room->custom_fields ?? []])
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Foto Ruangan / Fasilitas</label>
                                        @if ($room->photo_path)
                                            <div class="mb-3 flex flex-wrap items-center gap-3">
                                                <img src="{{ asset('storage/' . $room->photo_path) }}" alt="Foto {{ $room->name }}" class="h-24 w-36 rounded-lg border border-gray-200 object-cover">
                                                <label class="inline-flex items-center gap-2 text-xs text-red-700">
                                                    <input type="checkbox" name="remove_photo" value="1" class="rounded border-gray-300">
                                                    Hapus foto saat disimpan
                                                </label>
                                            </div>
                                        @endif
                                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                                        <p class="mt-1 text-xs text-gray-500">Pilih foto baru untuk mengganti foto saat ini. JPG, PNG, WEBP, maksimal 5 MB.</p>
                                        @error('photo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                {{-- =========================
                                     HIDDEN POSITION
                                ========================= --}}
                                <input
                                    type="hidden"
                                    name="x"
                                    class="edit-x"
                                    value="{{ $room->x ?? 0 }}"
                                >

                                <input
                                    type="hidden"
                                    name="y"
                                    class="edit-y"
                                    value="{{ $room->y ?? 0 }}"
                                >

                                <input
                                    type="hidden"
                                    name="width"
                                    class="edit-width"
                                    value="{{ $room->width ?? 10 }}"
                                >

                                <input
                                    type="hidden"
                                    name="height"
                                    class="edit-height"
                                    value="{{ $room->height ?? 8 }}"
                                >


                                {{-- =========================
                                     BUTTONS
                                ========================= --}}
                                <div class="mt-5 flex flex-wrap gap-2">

                                    <button
                                        type="submit"
                                        class="px-4 py-2 rounded-lg
                                               bg-green-600 hover:bg-green-700
                                               text-white text-sm font-semibold"
                                    >
                                        💾 Simpan Perubahan
                                    </button>


                                    <button
                                        type="button"
                                        onclick="toggleRoomEdit({{ $room->id }})"
                                        class="px-4 py-2 rounded-lg
                                               bg-gray-200 hover:bg-gray-300
                                               text-gray-700 text-sm font-semibold"
                                    >
                                        Batal
                                    </button>

                                </div>

                            </form>

                        </div>

                    </div>

                @endforeach

                {{--------------------------
                 PAGINATION 
                 --------------------------}}
                 <div id="room-pagination" class="mt-6 flex items-center justify-center gap-2"></div>


            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const searchInput = document.getElementById('room-search');
                    const searchInfo = document.getElementById('room-search-info');
                    const pagination = document.getElementById('room-pagination');

                    const roomItems = Array.from(
                        document.querySelectorAll('.room-list-item')
                    );
                    const roomCheckboxes = document.querySelectorAll('.bulk-room-checkbox[data-room-id]');
                    const selectAllRooms = document.getElementById('bulk-room-select-all');

                    roomCheckboxes.forEach(function (checkbox) {
                        checkbox.addEventListener('change', function () {
                            window.setBulkRoomSelection?.(checkbox.dataset.roomId, checkbox.checked);
                        });
                    });

                    selectAllRooms?.addEventListener('change', function () {
                        const shouldSelect = selectAllRooms.checked;
                        selectAllRooms.indeterminate = false;
                        roomCheckboxes.forEach(function (checkbox) {
                            checkbox.checked = shouldSelect;
                            window.setBulkRoomSelection?.(checkbox.dataset.roomId, shouldSelect);
                        });
                    });

                    const perPage = 5;
                    let currentPage = 1;
                    let filteredItems = [...roomItems];

                    function renderRooms() {
                        const total = filteredItems.length;
                        const totalPages = Math.max(1, Math.ceil(total / perPage));

                        if (currentPage > totalPages) {
                            currentPage = totalPages;
                        }

                        // Sembunyikan semua room terlebih dahulu
                        roomItems.forEach(item => {
                            item.style.display = 'none';
                        });

                        // Tentukan room yang tampil di halaman sekarang
                        const start = (currentPage - 1) * perPage;
                        const end = Math.min(start + perPage, total);

                        filteredItems
                            .slice(start, end)
                            .forEach(item => {
                                item.style.display = '';
                            });

                        // Informasi hasil
                        if (searchInfo) {
                            if (total === 0) {
                                searchInfo.textContent = 'Tidak ada ruangan yang ditemukan.';
                            } else if (searchInput.value.trim() === '') {
                                searchInfo.textContent =
                                    `Menampilkan ${start + 1}-${end} dari ${total} ruangan.`;
                            } else {
                                searchInfo.textContent =
                                    `Ditemukan ${total} ruangan. Menampilkan ${start + 1}-${end}.`;
                            }
                        }

                        renderPagination(totalPages);
                    }

                    function renderPagination(totalPages) {
                        if (!pagination) return;

                        pagination.innerHTML = '';

                        if (totalPages <= 1) {
                            return;
                        }

                        // Tombol sebelumnya
                        const previousButton = document.createElement('button');

                        previousButton.type = 'button';
                        previousButton.textContent = '‹';
                        previousButton.className =
                            'px-3 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed';

                        previousButton.disabled = currentPage === 1;

                        previousButton.addEventListener('click', function () {
                            if (currentPage > 1) {
                                currentPage--;
                                renderRooms();
                            }
                        });

                        pagination.appendChild(previousButton);

                        // Nomor halaman
                        for (let page = 1; page <= totalPages; page++) {
                            const button = document.createElement('button');

                            button.type = 'button';
                            button.textContent = page;

                            if (page === currentPage) {
                                button.className =
                                    'px-3 py-2 rounded-lg bg-blue-600 text-white font-semibold';
                            } else {
                                button.className =
                                    'px-3 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-100';
                            }

                            button.addEventListener('click', function () {
                                currentPage = page;
                                renderRooms();
                            });

                            pagination.appendChild(button);
                        }

                        // Tombol berikutnya
                        const nextButton = document.createElement('button');

                        nextButton.type = 'button';
                        nextButton.textContent = '›';
                        nextButton.className =
                            'px-3 py-2 rounded-lg border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed';

                        nextButton.disabled = currentPage === totalPages;

                        nextButton.addEventListener('click', function () {
                            if (currentPage < totalPages) {
                                currentPage++;
                                renderRooms();
                            }
                        });

                        pagination.appendChild(nextButton);
                    }

                    function searchRooms() {
                        const keyword = searchInput.value.trim().toLowerCase();

                        filteredItems = roomItems.filter(item => {
                            const searchData = item.dataset.search || '';
                            return searchData.includes(keyword);
                        });

                        // Setelah search, kembali ke halaman pertama
                        currentPage = 1;

                        renderRooms();
                    }

                    searchInput.addEventListener('input', searchRooms);

                    // Tampilan awal
                    renderRooms();
                });
            </script>

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const analyzeButton = document.getElementById('ai-room-info-analyze-button');
                    const applyButton = document.getElementById('ai-room-info-apply-button');
                    const resultArea = document.getElementById('ai-room-info-result-area');
                    const resultMessage = document.getElementById('ai-room-info-result-message');
                    const errorBox = document.getElementById('ai-room-info-error');
                    const list = document.getElementById('ai-room-info-suggestion-list');
                    const status = document.getElementById('ai-room-info-apply-status');
                    const overwrite = document.getElementById('ai-room-info-overwrite');
                    const csrf = document.querySelector('#ai-analyze-form input[name="_token"]')?.value;
                    const analyzeUrl = @json(route('admin.maps.ai.room-info.analyze', $map));
                    const applyUrl = @json(route('admin.maps.ai.room-info.apply', $map));
                    const restoreStateKey = @json('ai-room-info-apply-state-' . $map->id);
                    let suggestions = [];
                    const defaultFacilityOptions = [
                        'AC', 'Kipas Angin', 'Wi-Fi', 'Komputer', 'Laptop', 'Printer',
                        'Proyektor', 'Layar Proyektor', 'Papan Tulis', 'Meja', 'Kursi',
                        'Lemari', 'Rak Buku', 'Rak Barang', 'Etalase', 'Speaker', 'Mikrofon', 'TV/Monitor',
                        'Meja Praktikum', 'Peralatan Laboratorium', 'Wastafel', 'Toilet',
                        'Tempat Tidur Periksa', 'Lemari Obat', 'Kotak P3K', 'CCTV',
                        'Tempat Sampah', 'Peralatan Olahraga', 'Ring Basket', 'Tiang Bendera',
                        'Pengeras Suara', 'Marka Parkir', 'Rambu Parkir',
                    ];
                    const customFacilityStorageKey = 'digital-school-map-room-facility-options-v1';
                    let customFacilityOptions = [];
                    try {
                        const savedOptions = JSON.parse(localStorage.getItem(customFacilityStorageKey) || '[]');
                        if (Array.isArray(savedOptions)) {
                            customFacilityOptions = savedOptions
                                .filter(value => typeof value === 'string' && value.trim() !== '')
                                .map(value => value.trim().slice(0, 80));
                        }
                    } catch (storageError) {
                        console.warn('Daftar fasilitas tambahan tidak dapat dibaca:', storageError);
                    }

                    const uniqueFacilities = values => {
                        const seen = new Set();
                        return (Array.isArray(values) ? values : [])
                            .filter(value => typeof value === 'string' && value.trim() !== '')
                            .map(value => value.trim().slice(0, 80))
                            .filter(value => {
                                const key = value.toLocaleLowerCase('id-ID');
                                if (seen.has(key)) return false;
                                seen.add(key);
                                return true;
                            });
                    };

                    const getFacilityOptions = () => uniqueFacilities([
                        ...defaultFacilityOptions,
                        ...customFacilityOptions,
                    ]);

                    function getSelectedFacilities(card) {
                        return Array.from(card.querySelectorAll('.ai-room-info-facility-option:checked'))
                            .map(input => input.value);
                    }

                    function renderFacilityPicker(card, selectedValues = []) {
                        const optionWrap = card.querySelector('.ai-room-info-facility-options');
                        const summary = card.querySelector('.ai-room-info-facility-summary');
                        if (!optionWrap || !summary) return;

                        const selected = new Set(uniqueFacilities(selectedValues).map(value => value.toLocaleLowerCase('id-ID')));
                        const options = uniqueFacilities([...getFacilityOptions(), ...selectedValues]);
                        optionWrap.replaceChildren();

                        options.forEach(option => {
                            const label = document.createElement('label');
                            label.className = 'inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-700 hover:border-indigo-300 hover:bg-indigo-50 cursor-pointer';
                            const checkbox = document.createElement('input');
                            checkbox.type = 'checkbox';
                            checkbox.value = option;
                            checkbox.checked = selected.has(option.toLocaleLowerCase('id-ID'));
                            checkbox.className = 'ai-room-info-facility-option rounded border-gray-300 text-indigo-600 focus:ring-indigo-500';
                            checkbox.addEventListener('change', () => {
                                summary.textContent = `Pilih fasilitas (${getSelectedFacilities(card).length} dipilih)`;
                            });
                            const text = document.createElement('span');
                            text.textContent = option;
                            label.append(checkbox, text);
                            optionWrap.append(label);
                        });

                        summary.textContent = `Pilih fasilitas (${selected.size} dipilih)`;
                    }

                    function addFacilityOption(value, currentCard) {
                        const facility = String(value || '').trim().slice(0, 80);
                        if (!facility) return false;

                        const existing = getFacilityOptions().find(option => option.toLocaleLowerCase('id-ID') === facility.toLocaleLowerCase('id-ID'));
                        const canonical = existing || facility;
                        if (!existing) {
                            customFacilityOptions = uniqueFacilities([...customFacilityOptions, facility]);
                            try {
                                localStorage.setItem(customFacilityStorageKey, JSON.stringify(customFacilityOptions));
                            } catch (storageError) {
                                console.warn('Fasilitas tambahan hanya tersimpan untuk sesi ini:', storageError);
                            }
                        }

                        list.querySelectorAll('[data-suggestion-index]').forEach(card => {
                            const selected = getSelectedFacilities(card);
                            if (card === currentCard) selected.push(canonical);
                            renderFacilityPicker(card, selected);
                        });
                        return true;
                    }

                    // Apply menyimpan ke database lalu memuat ulang view agar kartu Room,
                    // form edit, teks denah, dan data pencarian menampilkan nilai terbaru.
                    // Pencarian dan posisi scroll dipulihkan setelah reload.
                    try {
                        const savedState = sessionStorage.getItem(restoreStateKey);
                        if (savedState) {
                            sessionStorage.removeItem(restoreStateKey);
                            const state = JSON.parse(savedState);
                            const globalStatus = document.getElementById('ai-room-info-global-status');
                            if (globalStatus && typeof state.successMessage === 'string' && state.successMessage.trim() !== '') {
                                globalStatus.textContent = state.successMessage;
                                globalStatus.classList.remove('hidden');
                            }
                            const roomSearch = document.getElementById('room-search');
                            if (roomSearch && typeof state.search === 'string') {
                                roomSearch.value = state.search;
                                roomSearch.dispatchEvent(new Event('input', { bubbles: true }));
                            }
                            const savedScroll = Number(state.scrollY);
                            if (Number.isFinite(savedScroll) && savedScroll >= 0) {
                                window.setTimeout(() => window.scrollTo({ top: savedScroll, behavior: 'auto' }), 120);
                            }
                        }
                    } catch (restoreError) {
                        console.warn('Tidak dapat memulihkan posisi daftar Room:', restoreError);
                    }

                    // Fallback status berasal dari query URL agar pesan sukses tetap
                    // terlihat meskipun sessionStorage tidak tersedia/diblokir.
                    try {
                        const currentUrl = new URL(window.location.href);
                        const queryMessage = currentUrl.searchParams.get('_room_info_message');
                        const globalStatus = document.getElementById('ai-room-info-global-status');
                        if (globalStatus && queryMessage && globalStatus.classList.contains('hidden')) {
                            globalStatus.textContent = queryMessage;
                            globalStatus.classList.remove('hidden');
                        }
                        const hadTransientParams = currentUrl.searchParams.has('_room_info_updated')
                            || currentUrl.searchParams.has('_room_info_message');
                        currentUrl.searchParams.delete('_room_info_updated');
                        currentUrl.searchParams.delete('_room_info_message');
                        if (hadTransientParams) {
                            window.history.replaceState(window.history.state, '', currentUrl.toString());
                        }
                    } catch (urlStateError) {
                        console.warn('Tidak dapat memulihkan status Apply Room Info dari URL:', urlStateError);
                    }

                    const makeField = (labelText, value, className, multiline = false, placeholder = '') => {
                        const wrapper = document.createElement('label');
                        wrapper.className = 'block min-w-0';
                        const label = document.createElement('span');
                        label.className = 'block text-xs font-semibold text-gray-600 mb-1';
                        label.textContent = labelText;
                        const field = document.createElement(multiline ? 'textarea' : 'input');
                        if (!multiline) field.type = 'text';
                        field.className = `w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 ${className}`;
                        field.value = value ?? '';
                        field.placeholder = placeholder;
                        if (multiline) field.rows = 3;
                        wrapper.append(label, field);
                        return { wrapper, field };
                    };

                    function renderSuggestions() {
                        list.replaceChildren();
                        suggestions.forEach((item, index) => {
                            const card = document.createElement('section');
                            card.className = 'rounded-xl border border-gray-200 bg-gray-50 p-4';
                            card.dataset.suggestionIndex = String(index);

                            const header = document.createElement('div');
                            header.className = 'flex flex-wrap items-start justify-between gap-3 mb-3';
                            const title = document.createElement('div');
                            const name = document.createElement('h4');
                            name.className = 'font-semibold text-gray-800';
                            name.textContent = item.name || `Room #${item.room_id}`;
                            const meta = document.createElement('p');
                            meta.className = 'text-xs text-gray-500 mt-1';
                            const confidenceAvailable = item.confidence !== null
                                && item.confidence !== undefined
                                && Number.isFinite(Number(item.confidence));
                            const confidenceText = confidenceAvailable
                                ? `Keyakinan AI ${Math.round(Number(item.confidence) * 100)}%`
                                : 'Keyakinan AI tidak tersedia';
                            meta.textContent = `${item.code || item.current_code || 'Tanpa kode'} · ${item.floor || 'Lantai belum diketahui'} · ${confidenceText}`;
                            title.append(name, meta);
                            const selectedLabel = document.createElement('label');
                            selectedLabel.className = 'inline-flex items-center gap-2 text-xs font-semibold text-indigo-700';
                            const checkbox = document.createElement('input');
                            checkbox.type = 'checkbox';
                            checkbox.className = 'ai-room-info-selected rounded border-gray-300 text-indigo-600 focus:ring-indigo-500';
                            checkbox.checked = true;
                            checkbox.dataset.roomId = String(item.room_id);
                            const checkboxText = document.createElement('span');
                            checkboxText.textContent = 'Pilih untuk diterapkan';
                            selectedLabel.append(checkbox, checkboxText);
                            header.append(title, selectedLabel);

                            const grid = document.createElement('div');
                            grid.className = 'grid grid-cols-1 md:grid-cols-2 gap-3';
                            const functionField = makeField('Fungsi ruangan', item.function, 'ai-room-info-function', false, 'Contoh: Kegiatan belajar mengajar');
                            const codeField = makeField('Kode ruangan (jika terbaca)', item.code ?? item.current_code ?? '', 'ai-room-info-code', false, 'Contoh: R28');
                            const capacityField = makeField('Kapasitas (kosongkan jika tidak diketahui)', item.capacity ?? '', 'ai-room-info-capacity', false, 'Tidak diketahui');
                            const descriptionField = makeField('Deskripsi', item.description, 'ai-room-info-description', true, 'Draf deskripsi ruangan');
                            capacityField.field.inputMode = 'numeric';
                            grid.append(functionField.wrapper, codeField.wrapper, capacityField.wrapper, descriptionField.wrapper);

                            const facilityDetails = document.createElement('details');
                            facilityDetails.className = 'mt-3 rounded-lg border border-gray-200 bg-white';
                            const facilitySummary = document.createElement('summary');
                            facilitySummary.className = 'ai-room-info-facility-summary cursor-pointer select-none px-3 py-2 text-sm font-semibold text-gray-700';
                            const facilityOptions = document.createElement('div');
                            facilityOptions.className = 'ai-room-info-facility-options flex flex-wrap gap-2 px-3 pb-3';
                            const customFacilityRow = document.createElement('div');
                            customFacilityRow.className = 'flex flex-col sm:flex-row gap-2 px-3 pb-3';
                            const customFacilityInput = document.createElement('input');
                            customFacilityInput.type = 'text';
                            customFacilityInput.maxLength = 80;
                            customFacilityInput.placeholder = 'Tambah fasilitas yang belum ada di pilihan';
                            customFacilityInput.className = 'min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-indigo-500 focus:ring-indigo-500';
                            const customFacilityButton = document.createElement('button');
                            customFacilityButton.type = 'button';
                            customFacilityButton.className = 'rounded-lg bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100';
                            customFacilityButton.textContent = '+ Tambah fasilitas';
                            const addCustomFacility = () => {
                                const value = customFacilityInput.value.trim();
                                if (!value) return;
                                if (addFacilityOption(value, card)) customFacilityInput.value = '';
                            };
                            customFacilityButton.addEventListener('click', addCustomFacility);
                            customFacilityInput.addEventListener('keydown', event => {
                                if (event.key === 'Enter') {
                                    event.preventDefault();
                                    addCustomFacility();
                                }
                            });
                            customFacilityRow.append(customFacilityInput, customFacilityButton);
                            facilityDetails.append(facilitySummary, facilityOptions, customFacilityRow);
                            const initialFacilities = uniqueFacilities([
                                ...(Array.isArray(item.current_facilities) ? item.current_facilities : []),
                                ...(Array.isArray(item.facilities) ? item.facilities : []),
                            ]);

                            const note = document.createElement('p');
                            note.className = 'mt-3 text-xs text-amber-700';
                            note.textContent = item.evidence_notes || 'Tidak ada catatan bukti tambahan dari AI. Tetap periksa kebenaran informasi.';
                            card.append(header, grid, facilityDetails, note);
                            renderFacilityPicker(card, initialFacilities);
                            list.append(card);
                        });
                    }

                    analyzeButton?.addEventListener('click', async function () {
                        if (!csrf) {
                            errorBox.textContent = 'CSRF token tidak ditemukan.';
                            errorBox.classList.remove('hidden');
                            return;
                        }
                        analyzeButton.disabled = true;
                        analyzeButton.textContent = '⏳ Menganalisis informasi...';
                        errorBox.classList.add('hidden');
                        status.className = 'text-xs text-gray-500';
                        status.textContent = '';
                        try {
                            const response = await fetch(analyzeUrl, {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                                body: JSON.stringify({}),
                            });
                            const result = await response.json();
                            if (!response.ok || !result.success) throw new Error(result.message || `AI gagal. HTTP ${response.status}`);
                            suggestions = Array.isArray(result.suggestions) ? result.suggestions : [];
                            renderSuggestions();
                            const failedBatches = Array.isArray(result.failed_batches) ? result.failed_batches : [];
                            const failedBatchCount = failedBatches.length;
                            const fallbackBatchCount = Array.isArray(result.successful_batches)
                                ? result.successful_batches.filter(batch => String(batch.provider || '').startsWith('groq')).length
                                : 0;
                            const failedDetails = failedBatches
                                .slice(0, 3)
                                .map(batch => `Batch ${batch.batch}: ${batch.message || 'gagal diproses'}`)
                                .join(' | ');
                            resultMessage.textContent = `${result.suggestion_count || suggestions.length} draf tersedia dari ${result.room_count || suggestions.length} Room. ${fallbackBatchCount ? fallbackBatchCount + ' batch berhasil memakai fallback Groq. ' : ''}${result.missing_count ? result.missing_count + ' Room tidak mendapat saran dan perlu diperiksa manual. ' : ''}${failedBatchCount ? failedBatchCount + ' batch tetap gagal. ' + failedDetails : ''}`;
                            resultMessage.className = failedBatchCount
                                ? 'text-sm text-amber-700 mt-1'
                                : 'text-sm text-gray-500 mt-1';
                            resultArea.classList.remove('hidden');
                            applyButton.disabled = suggestions.length === 0;
                        } catch (error) {
                            errorBox.textContent = error.message || 'Gagal menganalisis informasi Room.';
                            errorBox.classList.remove('hidden');
                        } finally {
                            analyzeButton.disabled = false;
                            analyzeButton.textContent = '📝 Analisis Informasi Room';
                        }
                    });

                    applyButton?.addEventListener('click', async function () {
                        if (!csrf) return;
                        const rooms = [];
                        list.querySelectorAll('[data-suggestion-index]').forEach(card => {
                            const checkbox = card.querySelector('.ai-room-info-selected');
                            if (!checkbox?.checked) return;
                            const capacityText = card.querySelector('.ai-room-info-capacity')?.value.trim() ?? '';
                            rooms.push({
                                room_id: Number(checkbox.dataset.roomId),
                                code: card.querySelector('.ai-room-info-code')?.value.trim() ?? '',
                                function: card.querySelector('.ai-room-info-function')?.value ?? '',
                                description: card.querySelector('.ai-room-info-description')?.value ?? '',
                                capacity: capacityText === '' ? null : Number(capacityText),
                                facilities: getSelectedFacilities(card),
                            });
                        });
                        if (!rooms.length) {
                            status.className = 'text-xs font-medium text-amber-700';
                            status.textContent = 'Pilih minimal satu Room untuk diterapkan.';
                            return;
                        }
                        if (rooms.some(room => room.capacity !== null && (!Number.isInteger(room.capacity) || room.capacity < 0))) {
                            status.className = 'text-xs font-medium text-amber-700';
                            status.textContent = 'Kapasitas harus berupa bilangan bulat positif atau dikosongkan.';
                            return;
                        }
                        status.className = 'text-xs text-gray-500';
                        status.textContent = 'Sedang menyimpan informasi ke database...';
                        applyButton.disabled = true;
                        applyButton.textContent = '⏳ Menerapkan...';
                        let reloadScheduled = false;
                        try {
                            const response = await fetch(applyUrl, {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                                body: JSON.stringify({ overwrite: Boolean(overwrite?.checked), rooms }),
                            });
                            const result = await response.json();
                            if (!response.ok || !result.success) throw new Error(result.message || `Gagal menerapkan. HTTP ${response.status}`);
                            status.className = 'text-xs font-semibold text-green-700';
                            status.textContent = `${result.message || 'Informasi Room berhasil diterapkan.'} Memperbarui tampilan daftar...`;

                            try {
                                sessionStorage.setItem(restoreStateKey, JSON.stringify({
                                    search: document.getElementById('room-search')?.value ?? '',
                                    scrollY: window.scrollY,
                                    successMessage: result.message || `${rooms.length} Room berhasil diperbarui.`,
                                }));
                            } catch (storageError) {
                                console.warn('Tidak dapat menyimpan posisi daftar Room:', storageError);
                            }

                            // Muat ulang HTML terbaru (cache-buster) agar form, daftar Room,
                            // dan label denah langsung membaca nilai database yang baru.
                            // Tombol tetap terkunci sampai navigasi dimulai agar tidak ada
                            // request Apply ganda ketika halaman sedang diperbarui.
                            reloadScheduled = true;
                            window.setTimeout(() => {
                                const target = new URL(window.location.href);
                                target.searchParams.set('_room_info_updated', String(Date.now()));
                                target.searchParams.set('_room_info_message', result.message || `${rooms.length} Room berhasil diperbarui.`);
                                window.location.replace(target.toString());
                            }, 350);
                        } catch (error) {
                            status.className = 'text-xs font-semibold text-red-700';
                            status.textContent = error.message || 'Gagal menerapkan informasi Room.';
                        } finally {
                            if (!reloadScheduled) {
                                applyButton.disabled = false;
                                applyButton.textContent = '✓ Terapkan Informasi Terpilih';
                            }
                        }
                    });
                });
            </script>
            </div>

        @else

            <div class="text-center py-10">

                <div class="text-4xl mb-3">
                    🏫
                </div>

                <p class="text-gray-600 font-medium">
                    Belum ada ruangan.
                </p>

                <p class="text-sm text-gray-400 mt-1">
                    Tambahkan ruangan menggunakan form di atas.
                </p>

            </div>

        @endif

    </div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const facilityStorageKey = 'digital-school-map-room-facility-options-v1';
        const defaultFacilities = [
            'AC', 'Kipas Angin', 'Wi-Fi', 'Komputer', 'Laptop', 'Printer',
            'Proyektor', 'Layar Proyektor', 'Papan Tulis', 'Meja', 'Kursi',
            'Meja Siswa', 'Kursi Siswa', 'Meja Guru', 'Kursi Guru', 'Lemari',
            'Rak Buku', 'Rak Barang', 'Etalase', 'Speaker', 'Mikrofon', 'TV/Monitor',
            'Meja Praktikum', 'Peralatan Laboratorium', 'Mikroskop', 'Wastafel',
            'Toilet', 'Tempat Tidur Periksa', 'Lemari Obat', 'Kotak P3K',
            'CCTV', 'Tempat Sampah', 'Peralatan Olahraga', 'Ring Basket',
            'Tiang Bendera', 'Pengeras Suara', 'Marka Parkir', 'Rambu Parkir',
            'Jam Dinding', 'Stop Kontak', 'Dispenser', 'Lemari Es', 'Headset',
            'Papan Pengumuman', 'Rak Sepatu', 'Tempat Cuci Tangan', 'Panggung',
        ];

        const uniqueValues = values => {
            const seen = new Set();
            return values
                .filter(value => typeof value === 'string' && value.trim() !== '')
                .map(value => value.trim().slice(0, 80))
                .filter(value => {
                    const key = value.toLocaleLowerCase('id-ID');
                    if (seen.has(key)) return false;
                    seen.add(key);
                    return true;
                });
        };

        let customFacilities = [];
        try {
            const stored = JSON.parse(localStorage.getItem(facilityStorageKey) || '[]');
            if (Array.isArray(stored)) customFacilities = uniqueValues(stored);
        } catch (error) {
            console.warn('Daftar fasilitas tersimpan tidak dapat dibaca:', error);
        }

        const getOptions = selected => uniqueValues([
            ...defaultFacilities,
            ...customFacilities,
            ...(selected || []),
        ]);

        const saveCustomFacilities = () => {
            try {
                localStorage.setItem(facilityStorageKey, JSON.stringify(customFacilities));
            } catch (error) {
                console.warn('Fasilitas tambahan hanya tersimpan untuk sesi ini:', error);
            }
        };

        const facilityFields = Array.from(document.querySelectorAll('[data-room-facility-field]'));
        const existingFacilities = facilityFields.flatMap(field => {
            const valueField = field.querySelector('.room-facilities-value');
            return valueField ? uniqueValues((valueField.value || '').split(/[\r\n,;]+/)) : [];
        });
        const knownFacilities = new Set(getOptions([]).map(value => value.toLocaleLowerCase('id-ID')));
        const legacyFacilities = existingFacilities.filter(value => !knownFacilities.has(value.toLocaleLowerCase('id-ID')));
        if (legacyFacilities.length) {
            customFacilities = uniqueValues([...customFacilities, ...legacyFacilities]);
            saveCustomFacilities();
        }

        facilityFields.forEach(field => {
            const picker = field.querySelector('[data-room-facility-picker]');
            const valueField = field.querySelector('.room-facilities-value');
            const optionWrap = field.querySelector('.room-facility-options');
            const summary = field.querySelector('.room-facility-summary');
            const customInput = field.querySelector('.room-facility-custom-input');
            const addButton = field.querySelector('.room-facility-add-button');
            if (!picker || !valueField || !optionWrap || !summary || !customInput || !addButton) return;

            const parseSelected = () => uniqueValues((valueField.value || '').split(/[\r\n,;]+/));
            let selectedValues = parseSelected();

            const syncValue = () => {
                const checked = Array.from(optionWrap.querySelectorAll('input[type="checkbox"]:checked'))
                    .map(input => input.value);
                valueField.value = uniqueValues(checked).join(', ');
                summary.textContent = `Pilih fasilitas (${checked.length} dipilih)`;
            };

            const renderOptions = (valuesToSelect = selectedValues) => {
                const selectedSet = new Set(uniqueValues(valuesToSelect).map(value => value.toLocaleLowerCase('id-ID')));
                optionWrap.replaceChildren();

                getOptions(valuesToSelect).forEach(option => {
                    const label = document.createElement('label');
                    label.className = 'inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-700 hover:border-blue-300 hover:bg-blue-50';

                    const checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.name = 'facility_options[]';
                    checkbox.value = option;
                    checkbox.checked = selectedSet.has(option.toLocaleLowerCase('id-ID'));
                    checkbox.className = 'rounded border-gray-300 text-blue-600 focus:ring-blue-500';
                    checkbox.addEventListener('change', syncValue);

                    const text = document.createElement('span');
                    text.textContent = option;
                    label.append(checkbox, text);
                    optionWrap.append(label);
                });

                syncValue();
            };

            const addCustomFacility = () => {
                const value = customInput.value.trim().slice(0, 80);
                if (!value) return;

                const existing = getOptions([]).find(option => option.toLocaleLowerCase('id-ID') === value.toLocaleLowerCase('id-ID'));
                const canonical = existing || value;
                if (!existing) {
                    customFacilities = uniqueValues([...customFacilities, value]);
                    saveCustomFacilities();
                    window.dispatchEvent(new Event('room-facility-options-updated'));
                }

                const currentlySelected = Array.from(optionWrap.querySelectorAll('input[type="checkbox"]:checked'))
                    .map(input => input.value);
                renderOptions([...currentlySelected, canonical]);
                customInput.value = '';
                picker.open = true;
            };

            // Ketika fasilitas baru ditambahkan dari satu form, semua form Edit
            // lain yang sudah dirender langsung memperoleh opsi yang sama.
            window.addEventListener('room-facility-options-updated', () => {
                const currentlySelected = Array.from(optionWrap.querySelectorAll('input[type="checkbox"]:checked'))
                    .map(input => input.value);
                renderOptions(currentlySelected);
            });

            addButton.addEventListener('click', addCustomFacility);
            customInput.addEventListener('keydown', event => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    addCustomFacility();
                }
            });

            renderOptions(selectedValues);
            picker.hidden = false;
            valueField.classList.add('sr-only');
            valueField.setAttribute('aria-hidden', 'true');

            const form = field.closest('form');
            form?.addEventListener('submit', syncValue);
        });
    });
</script>

@include('admin.rooms.partials.custom-fields-script')

@endsection
