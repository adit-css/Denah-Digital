<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        @yield('title', 'Digital School Map')
    </title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-100 text-gray-800">

    {{-- =========================
         NAVBAR
    ========================= --}}
    
    <nav class="sticky top-0 z-[100] bg-white border-b border-gray-200 shadow-sm">

        <div class="max-w-7xl mx-auto px-4">

            <div class="h-16 flex items-center justify-between">

                {{-- Logo / Nama aplikasi --}}
                <a
                    href="{{ url('/') }}"
                    class="font-bold text-lg text-blue-600"
                >
                    Digital School Map
                </a>

                {{-- Menu admin --}}
                @auth
                    <div class="flex items-center gap-4">

                        <span class="text-sm font-medium text-gray-600">
                            {{ auth()->user()->name }}
                        </span>

                        <form
                            method="POST"
                            action="{{ route('logout') }}"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="text-sm font-medium text-red-600
                                      hover:text-red-700
                                      transition"
                            >
                                Logout
                            </button>

                        </form>

                    </div>
                @endauth

            </div>

        </div>

    </nav>

    {{-- =========================
         MAIN CONTENT
    ========================= --}}
    <main>
        @yield('content')
    </main>


    {{-- =========================
         FOOTER
    ========================= --}}
    <footer class="py-6 text-center text-xs text-gray-400">

        Digital School Map
        ·
        {{ date('Y') }}

    </footer>

</body>

</html>