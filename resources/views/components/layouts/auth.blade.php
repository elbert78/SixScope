{{-- Guest layout: logo and a centered card, no sidebar. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'SixScope' }} - SixScope</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col items-center justify-center px-4 py-12">
    <main class="w-full max-w-md">
        @if (session('error'))
            <div class="alert-error mb-4" role="alert">{{ session('error') }}</div>
        @endif

        {{ $slot }}
    </main>

    <p class="mt-8 text-xs text-subtle">{{ __('nav.disclaimer') }}</p>
</body>
</html>
