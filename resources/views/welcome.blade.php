<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Digital School Map</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-100">

    <!-- Header -->
    <header class="h-16 bg-blue-700 text-white flex items-center justify-between px-6 shadow">
        <div>
            <h1 class="text-xl font-bold">
                Digital School Map
            </h1>

            <p class="text-sm text-blue-100">
                Peta Digital SMP
            </p>
        </div>

        <div class="text-sm">
            🏫 Nama Sekolah
        </div>
    </header>


    <!-- Main Content -->
    <div class="flex" style="height: calc(100vh - 4rem);">

        <!-- Sidebar -->
         <aside class="w-80 bg-white border-r shadow-sm p-5 h-full overflow-hidden flex flex-col">

            <h2 class="text-lg font-bold text-gray-800">
                Cari Lokasi
            </h2>

            <!-- Search -->
            <div class="mt-4">
                <input
                    id="room-search"
                    type="text"
                    placeholder="Cari ruangan..."
                    class="w-full px-4 py-3 border rounded-xl
                        focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
            </div>


            <!-- Location List -->
            <div class="mt-6 flex-1 min-h-0 flex flex-col">

                <p class="text-sm font-semibold text-gray-500 mb-3 shrink-0">
                    LOKASI
                </p>

                <div
                    id="room-list"
                    class="space-y-2 overflow-y-auto pr-2"
                >

                    @forelse ($map->rooms as $room)
                        <button
                            type="button"
                            class="room-list-item w-full text-left px-4 py-3 rounded-xl hover:bg-blue-50"
                            data-room-id="{{ $room->id }}"
                            data-room-name="{{ $room->name }}"
                            data-room-code="{{ $room->code }}"
                        >
                            🏫 {{ $room->name }}
                        </button>
                    @empty
                        <p class="text-sm text-gray-400">
                            Belum ada data lokasi.
                        </p>
                    @endforelse

                </div>

            </div>

        </aside>


        <!-- Map Area -->
        <main class="flex-1 p-6">

            <div
                id="map-container"
                class="relative w-full h-full bg-gray-200 rounded-2xl shadow-sm border overflow-hidden"
            >

                <!-- Tombol Zoom -->
                <div class="absolute top-4 right-4 z-10 flex flex-col gap-2">

                    <button
                        onclick="zoomIn()"
                        class="w-10 h-10 bg-white rounded-lg shadow text-xl font-bold hover:bg-gray-100"
                    >
                        +
                    </button>

                    <button
                        onclick="zoomOut()"
                        class="w-10 h-10 bg-white rounded-lg shadow text-xl font-bold hover:bg-gray-100"
                    >
                        −
                    </button>

                    <button
                        onclick="resetZoom()"
                        class="w-10 h-10 bg-white rounded-lg shadow text-sm font-bold hover:bg-gray-100"
                    >
                        ↺
                    </button>

                </div>


                <!-- Peta -->
                <div
                    id="map-wrapper"
                    class="w-full h-full flex items-center justify-center overflow-hidden"
                >

                    <div
                        id="map-stage"
                        class="relative"
                        style="width: 70%;"
                    >

                        <img
                            id="school-map"
                            src="{{ asset($map->image) }}"
                            alt="{{ $map->name }}"
                            class="w-full h-auto select-none"
                            draggable="false"
                        >

                        <!-- Overlay Lokasi -->
                        <!-- Room hotspots dari database -->
                        @foreach ($map->rooms as $room)
                            <button
                                type="button"
                                class="map-location"
                                style="
                                    left: {{ $room->x }}%;
                                    top: {{ $room->y }}%;
                                    width: {{ $room->width }}%;
                                    height: {{ $room->height }}%;
                                "
                                data-room-id="{{ $room->id }}"
                                data-room-name="{{ $room->name }}"
                                data-room-floor="{{ $room->floor }}"
                                data-room-function="{{ $room->function }}"
                                data-room-capacity="{{ $room->capacity }}"
                                data-room-description="{{ $room->description }}"
                            >
                                {{ $room->code ?? $room->name }}
                            </button>
                        @endforeach

                    </div>

                </div>

            </div>

            <!-- Popup Detail Lokasi -->
            <div
                id="location-popup"
                class="hidden absolute top-6 left-1/2 -translate-x-1/2 z-20
                    w-80 bg-white rounded-2xl shadow-xl border overflow-hidden"
            >

                <!-- Header Popup -->
                <div class="bg-blue-700 text-white px-5 py-4 flex items-center justify-between">

                    <div>
                        <p class="text-xs text-blue-100">
                            DETAIL LOKASI
                        </p>

                        <h3 id="popup-title" class="text-xl font-bold">
                            Ruang A
                        </h3>
                    </div>

                    <button
                        id="popup-close"
                        class="w-8 h-8 rounded-full hover:bg-blue-600 text-xl"
                    >
                        ×
                    </button>

                </div>


                <!-- Isi Popup -->
                <div class="p-5">

                    <div class="space-y-3 text-sm">

                        <div class="flex justify-between">
                            <span class="text-gray-500">
                                📍 Lokasi
                            </span>

                            <span id="popup-location" class="font-semibold text-gray-700">
                                Gedung Utama
                            </span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-gray-500">
                                🏢 Lantai
                            </span>

                            <span id="popup-floor" class="font-semibold text-gray-700">
                                1
                            </span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-gray-500">
                                📚 Fungsi
                            </span>

                            <span id="popup-function" class="font-semibold text-gray-700">
                                Ruang Kelas
                            </span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-gray-500">
                                👥 Kapasitas
                            </span>

                            <span id="popup-capacity" class="font-semibold text-gray-700">
                                32 siswa
                            </span>
                        </div>

                    </div>


                    <button
                        id="popup-close-bottom"
                        class="mt-5 w-full py-2.5 bg-gray-100
                            hover:bg-gray-200 rounded-xl text-sm font-semibold"
                    >
                        Tutup
                    </button>

                </div>

            </div>
            
        </main>

    </div>

</body>
</html>