<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Admin - Digital School Map</title>

    @vite(['resources/css/app.css'])
</head>

<body class="login-page min-h-screen bg-gray-100 flex items-center justify-center">

    <div class="w-full max-w-md px-6">

        <div class="bg-white rounded-2xl shadow-lg p-8">

            <div class="text-center mb-8">
                <div class="text-4xl mb-3">
                    🗺️
                </div>

                <h1 class="text-2xl font-bold text-gray-800">
                    Digital School Map
                </h1>

                <p class="text-sm text-gray-500 mt-1">
                    Login Administrator
                </p>
            </div>


            @if ($errors->any())
                <div class="mb-5 p-4 bg-red-50 border border-red-200
                            text-red-700 rounded-xl text-sm">

                    {{ $errors->first() }}

                </div>
            @endif


            <form method="POST" action="{{ route('login') }}">

                @csrf

                <div class="mb-5">
                    <label
                        for="email"
                        class="block text-sm font-semibold text-gray-700 mb-2"
                    >
                        Email
                    </label>

                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="Masukkan email"
                        class="w-full px-4 py-3 border border-gray-300
                               rounded-xl focus:outline-none
                               focus:ring-2 focus:ring-blue-500"
                    >
                </div>


                <div class="mb-6">
                    <label
                        for="password"
                        class="block text-sm font-semibold text-gray-700 mb-2"
                    >
                        Password
                    </label>

                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Masukkan password"
                        class="w-full px-4 py-3 border border-gray-300
                               rounded-xl focus:outline-none
                               focus:ring-2 focus:ring-blue-500"
                    >
                </div>


                <button
                    type="submit"
                    class="w-full py-3 bg-blue-700 text-white
                           rounded-xl font-semibold
                           hover:bg-blue-800 transition"
                >
                    Masuk
                </button>

            </form>


            <div class="text-center mt-6">
                <a
                    href="/"
                    class="text-sm text-gray-500 hover:text-blue-600"
                >
                    ← Kembali ke peta
                </a>
            </div>

        </div>

    </div>

<link rel="stylesheet" href="{{ asset('css/site-refresh.css') }}?v=20261125-02">
</body>
</html>
```
