<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png?v=2') }}">
<link rel="shortcut icon" href="{{ asset('images/favicon.png?v=2') }}">
<link rel="apple-touch-icon" href="{{ asset('images/favicon.png?v=2') }}">

    <title>@yield('title', 'Authentication') — OCTAGONUSA</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">

    <main class="flex min-h-screen items-center justify-center px-5 py-12">
        <div class="w-full max-w-md">

            <div class="mb-8 text-center">
                <a
                    href="{{ url('/') }}"
                    class="inline-flex flex-col items-center gap-2"
                >
                    <img
                        src="{{ asset('images/Octagon.jpeg') }}"
                        alt="Logo OCTAGONUSA"
                        class="h-20 w-20 object-contain"
                    >

                    <span class="text-3xl font-extrabold tracking-tight text-slate-900">
                        OCTAGON<span class="text-blue-600">USA</span>
                    </span>
                </a>

                <p class="mt-2 text-sm text-slate-500">
                    One Platform, Multiple Businesses, One Connected Ecosystem.
                </p>
            </div>

            @if (session('success'))
                <div class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @yield('content')

            <p class="mt-8 text-center text-xs text-slate-400">
                &copy; {{ date('Y') }} OCTAGONUSA. All rights reserved.
            </p>

        </div>
    </main>

</body>
</html>
