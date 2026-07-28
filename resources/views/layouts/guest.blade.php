<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Novos — Custom Sports Jersey')</title>
        <link rel="icon" href="{{ asset('images/favicon.png') }}" type="image/png">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        <style>
            * { font-family: 'Poppins', sans-serif; }
        </style>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 text-[#212121] antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center px-4 py-8 bg-slate-50">
            <div class="mb-6">
                <a href="{{ route('beranda') }}">
                    <x-application-logo />
                </a>
            </div>

            <div class="w-full sm:max-w-md bg-white shadow-xl border border-gray-100 rounded-2xl p-6 sm:p-8">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
