{{-- Guest layout: a single framed card on a canvas with a subtle green glow, no sidebar. Disclaimer sits outside the card. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'SixScope' }} - SixScope</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-backdrop flex min-h-screen flex-col items-center justify-center px-3 py-10 sm:px-4 sm:py-16">
    <main class="w-full max-w-[464px]">
        @if (session('error'))
            <div class="alert-error mb-4" role="alert">
                <x-icon name="exclamation-circle" class="size-5 shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{ $slot }}
    </main>

    <p class="mt-6 max-w-[464px] text-center text-xs text-subtle">{{ __('nav.disclaimer') }}</p>
</body>
</html>
