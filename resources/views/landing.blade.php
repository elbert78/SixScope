<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="motion-safe:scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SixScope | {{ __('landing.title') }}</title>
    <meta name="description" content="{{ __('landing.intro') }}">
    @fonts
    @vite('resources/css/app.css')
</head>
<body>
    <div class="relative isolate overflow-hidden">
        <img src="{{ asset('bromo.webp') }}" alt="" fetchpriority="high" width="1942" height="809"
             class="absolute inset-x-0 bottom-0 -z-20 h-[58%] w-full object-cover object-[76%_center] md:h-full md:object-[67%_center]">
        <div class="landing-shade absolute inset-0 -z-10"></div>
        <svg aria-hidden="true" viewBox="0 0 700 340" class="absolute right-0 bottom-[2%] -z-10 w-full text-accent md:top-[17%] md:w-[54%]">
            <defs>
                <linearGradient id="trace">
                    <stop stop-color="currentColor" stop-opacity="0"/>
                    <stop offset=".36" stop-color="currentColor"/>
                </linearGradient>
                <path id="trend" d="M0 304 23 296 36 300 51 281 65 289 80 276 92 280 108 252 121 256 136 231 150 239 159 228 171 245 184 239 196 251 209 236 220 241 236 210 246 214 258 192 270 195 284 169 296 181 308 172 323 193 336 189 349 204 361 191 373 196 390 161 401 170 415 144 427 148 441 116 454 122 469 101 481 119 495 114 512 142 523 131 535 137 550 107 564 110 579 85 591 92 605 64 616 71 632 41"/>
            </defs>
            @foreach ([[136, 231], [284, 169], [469, 101], [632, 41]] as [$x, $y])
                <path d="M{{ $x }} {{ $y }} V340" stroke="currentColor" stroke-opacity=".38" stroke-dasharray="3 6"/>
                <circle cx="{{ $x }}" cy="{{ $y }}" r="11" fill="currentColor" opacity=".16"/>
                <circle cx="{{ $x }}" cy="{{ $y }}" r="4" fill="currentColor"/>
            @endforeach
            <use href="#trend" stroke="url(#trace)" stroke-width="2.25" stroke-linejoin="round" fill="none" class="drop-shadow-[0_0_6px_currentColor]"/>
        </svg>
        <header class="mx-auto flex max-w-7xl items-center justify-between px-6 py-6 sm:px-10 lg:py-8">
            <x-logo class="gap-2 [&>span]:text-2xl"/>
            <nav class="hidden gap-9 text-sm font-medium text-white/80 md:flex" aria-label="{{ __('nav.primary') }}">
                @foreach (['features', 'demo', 'faq'] as $section)
                    <a class="hover:text-accent" href="#{{ $section }}">{{ __('landing.'.$section) }}</a>
                @endforeach
            </nav>
            <a class="btn-secondary border-white/35 bg-transparent py-2.5" href="{{ route('login') }}">
                {{ __('landing.login') }}
                <svg aria-hidden="true" class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 16 16 4M5 4h11v11"/></svg>
            </a>
        </header>
        <div class="mx-auto flex max-w-7xl flex-col justify-center px-6 pt-12 pb-[57vw] sm:px-10 md:min-h-[clamp(520px,65svh,760px)] md:pt-10 md:pb-24">
            <p class="flex items-center gap-3 text-[11px] font-semibold tracking-[.19em] text-accent uppercase sm:text-xs">
                <span class="h-px w-8 bg-current"></span>{{ __('landing.eyebrow') }}
            </p>
            <h1 class="mt-6 text-[clamp(2rem,9.7vw,5.25rem)] leading-[1.04] font-semibold tracking-[-.06em] md:text-[clamp(2.5rem,5.55vw,5.25rem)]">
                {{ __('landing.headline') }}
                <em class="block font-[Georgia,serif] text-[1.23em] font-normal tracking-[-.055em] text-accent">{{ __('landing.focus') }}</em>
            </h1>
            <p class="mt-6 max-w-md leading-relaxed text-white/75 md:w-[46%] lg:text-lg">{{ __('landing.intro') }}</p>
            <div class="mt-9 flex flex-wrap items-center gap-x-7 gap-y-5">
                <a href="#demo" class="btn gap-3 px-6 py-3.5 text-base">
                    {{ __('landing.try') }}
                    <svg aria-hidden="true" class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M2 10h15m-6-6 6 6-6 6"/></svg>
                </a>
                <a href="#access" class="inline-flex items-center gap-1 text-sm font-medium hover:text-accent">
                    {{ __('landing.access') }} <x-icon name="chevron-down" class="size-4"/>
                </a>
            </div>
        </div>
    </div>
    <main>
        <section id="features" aria-label="{{ __('landing.features') }}" class="border-y border-white/10 bg-navy-900">
            <div class="mx-auto grid max-w-7xl grid-cols-2 gap-y-8 px-6 py-10 sm:px-10 lg:grid-cols-4 lg:divide-x lg:divide-white/10 lg:py-12">
                @foreach (__('landing.tools') as $icon => [$title, $description])
                    <div class="pr-4 lg:px-8 lg:first:pl-0 lg:last:pr-0">
                        <x-icon :name="$icon" class="mb-4 size-7 text-accent"/>
                        <h2 class="font-semibold tracking-tight">{{ $title }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $description }}</p>
                    </div>
                @endforeach
            </div>
        </section>
        <section id="demo" class="mx-auto max-w-5xl px-6 py-20 sm:px-10 lg:py-28">
            <p class="text-xs font-semibold tracking-widest text-accent uppercase">{{ __('landing.sample') }}</p>
            <h2 class="mt-4 text-3xl font-semibold tracking-tight sm:text-4xl">{{ __('landing.demo_title') }}</h2>
            <p class="mt-3 text-muted">{{ __('landing.instructions') }}</p>
            <fieldset class="landing-demo mt-8">
                <legend class="sr-only">{{ __('landing.demo') }}</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (__('landing.filters') as $filter)
                        <label class="btn-secondary cursor-pointer has-checked:border-accent has-checked:text-accent has-focus-visible:ring-2">
                            <input class="sr-only" type="radio" name="filter" value="{{ $loop->index }}" @checked($loop->first)>
                            {{ $filter }}
                        </label>
                    @endforeach
                </div>
                <table class="mt-5 w-full text-right text-sm tabular-nums">
                    <thead>
                        <tr class="text-muted">
                            <th class="py-4 text-left font-medium">{{ __('landing.ticker') }}</th>
                            <th class="font-medium">P/E</th>
                            <th class="font-medium">{{ __('landing.yield') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ([['BBCA', 'Bank Central Asia', 21.4, 2.8], ['BBRI', 'Bank Rakyat Indonesia', 12.6, 6.1], ['ICBP', 'Indofood CBP', 14.2, 2.5], ['TLKM', 'Telkom Indonesia', 16.3, 5.2]] as [$ticker, $name, $pe, $yield])
                            <tr class="border-t border-line" data-high-yield="{{ (int) ($yield > 4) }}" data-low-pe="{{ (int) ($pe < 15) }}">
                                <th scope="row" class="py-4 text-left">{{ $ticker }} <span class="ml-3 hidden font-normal text-muted sm:inline">{{ $name }}</span></th>
                                <td>{{ $pe }}</td>
                                <td>{{ $yield }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </fieldset>
        </section>
        <section id="faq" class="mx-auto max-w-5xl px-6 pb-24 sm:px-10">
            <h2 class="mb-7 text-3xl font-semibold tracking-tight">{{ __('landing.questions') }}</h2>
            @foreach (__('landing.answers') as $question => $answer)
                <details class="group border-t border-line py-5" @if ($loop->first) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium">{{ $question }} <x-icon name="chevron-down" class="size-5 shrink-0 text-accent group-open:rotate-180"/></summary>
                    <p @if ($loop->first) id="access" @endif class="mt-3 max-w-2xl scroll-mt-24 leading-relaxed text-muted">{{ $answer }}</p>
                </details>
            @endforeach
        </section>
    </main>
    <footer class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-5 border-t border-line px-6 py-8 sm:px-10">
        <x-logo/>
        <p class="text-xs text-muted">{{ __('nav.disclaimer') }}</p>
    </footer>
</body>
</html>
