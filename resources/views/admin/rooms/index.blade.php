@extends('layouts.app')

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

    /* =========================
       EDIT FORM
    ========================= */
    .room-edit-form {
        display: none;
    }

    .room-edit-form.active {
        display: block;
    }
</style>


<div class="max-w-7xl mx-auto px-4 py-6">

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

            <a
                href="{{ route('admin.maps.index') }}"
                class="inline-flex items-center justify-center px-4 py-2 rounded-lg
                       bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium"
            >
                ← Kembali ke Maps
            </a>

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
        </div>

        {{-- =========================
             MAP AREA
        ========================= --}}
        <div
            id="room-editor"
            class="room-editor"
        >

            {{-- DENAH --}}
            <img
                src="{{ asset($map->image) }}"
                alt="{{ $map->name }}"
                id="school-map"
            >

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
                            {{ $room->code ?: $room->name }}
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

            if (!editor || !mapImage) {
                return;
            }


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

                room.addEventListener('pointerdown', function (event) {

                    event.preventDefault();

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

                });


                /*
                |--------------------------------------------------------------------------
                | POINTER UP
                |--------------------------------------------------------------------------
                */

                room.addEventListener('pointerup', async function (event) {

                    const wasMoving =
                        isDragging || isResizing;

                    isDragging = false;
                    isResizing = false;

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
                            csrfToken,

                        _method:
                            'PUT'
                    };

                    try {

                        const response =
                            await fetch(
                                updateUrl,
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
                                        JSON.stringify(data)
                                }
                            );

                        if (!response.ok) {

                            throw new Error(
                                `HTTP ${response.status}`
                            );

                        }

                        console.log(
                            `✓ ${data.name} otomatis tersimpan`
                        );

                    } catch (error) {

                        console.error(
                            '✗ Gagal auto-save:',
                            error
                        );

                    }

                });

                room.addEventListener('pointercancel', function () {

                    isDragging = false;
                    isResizing = false;

                });

            });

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

                    _method:
                        'PUT'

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

                            method: 'POST',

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


                    if (!response.ok) {

                        throw new Error(
                            `HTTP ${response.status}`
                        );

                    }


                    alert(
                        'Posisi ruangan berhasil disimpan.'
                    );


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

            <p
                id="room-search-info"
                class="text-xs text-gray-500 mt-3"
            ></p>            
        </div>


        @if($rooms->count() > 0)

            <div class="space-y-3">

                @foreach($rooms as $room)

                        <div
                            class="room-list-item border border-gray-200 rounded-xl overflow-hidden"
                            data-search="{{ strtolower(
                                $room->id . ' ' .
                                $room->name . ' ' .
                                ($room->code ?? '') . ' ' .
                                ($room->floor ?? '') . ' ' .
                                ($room->function ?? '') . ' ' .
                                ($room->capacity ?? '') . ' ' .
                                ($room->description ?? '')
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


                                    {{-- DELETE --}}
                                    <form
                                        method="POST"
                                        action="{{ route('admin.maps.rooms.destroy', [$map, $room]) }}"
                                        onsubmit="return confirm('Yakin ingin menghapus {{ $room->name }}?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="px-3 py-2 rounded-lg
                                                   bg-red-50 hover:bg-red-100
                                                   text-red-700 text-xs font-semibold
                                                   transition"
                                        >
                                            🗑️ Hapus
                                        </button>

                                    </form>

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
@endsection