@use('App\Support\Format')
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
             class="absolute inset-x-0 bottom-0 -z-20 h-[min(116vw,70%)] mask-t-from-60% md:mask-none w-full object-cover object-[79%_center] md:h-full md:object-[67%_center]">
        <div class="landing-shade absolute inset-0 -z-10"></div>
        <svg aria-hidden="true" viewBox="0 0 700 340" class="absolute right-0 bottom-[11%] -z-10 w-full text-accent md:top-[17%] md:w-[54%]">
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
            <use href="#trend" stroke="url(#trace)" stroke-width="2.25" stroke-linejoin="round" fill="none" class="stroke-[3.6] drop-shadow-[0_1px_3px_var(--color-navy-950)] md:stroke-[2.25] md:drop-shadow-[0_0_6px_currentColor]"/>
        </svg>
        <header class="landing-container flex items-center justify-between py-6 lg:py-8">
            <x-logo class="gap-2 [&>span]:text-2xl"/>
            <nav class="hidden gap-9 text-sm font-medium text-white md:flex" aria-label="{{ __('nav.primary') }}">
                @foreach (['features', 'demo', 'faq'] as $section)
                    <a class="hover:text-accent" href="#{{ $section }}">{{ __('landing.'.$section) }}</a>
                @endforeach
            </nav>
            <a class="btn-secondary border-white/35 bg-transparent py-2.5" href="{{ route('login') }}">
                {{ __('landing.login') }}
                <svg aria-hidden="true" class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 16 16 4M5 4h11v11"/></svg>
            </a>
        </header>
        <div class="landing-container flex flex-col justify-center pt-8 pb-[min(80vw,30rem)] md:min-h-[clamp(520px,65svh,760px)] md:pt-10 md:pb-24">
            <p class="flex items-center gap-3 text-[11px] font-semibold tracking-[.19em] text-accent uppercase sm:text-xs">
                <span class="h-px w-8 bg-current"></span>{{ __('landing.eyebrow') }}
            </p>
            <h1 class="mt-6 text-[clamp(2rem,11vw,5.25rem)] leading-[1.04] font-semibold tracking-[-.06em] md:text-[clamp(2.5rem,5.75vw,5.25rem)]">
                {{ __('landing.headline') }}
                <em class="block font-[Georgia,serif] text-[1.23em] font-normal tracking-[-.055em] text-accent">{{ __('landing.focus') }}</em>
            </h1>
            <p class="mt-6 max-w-md leading-relaxed text-pretty text-white/85 md:w-[46%] lg:text-lg">{{ __('landing.intro') }}</p>
            <div class="mt-9 flex flex-wrap items-center gap-x-4 gap-y-4 sm:gap-x-7">
                <a href="#demo" class="btn gap-2 px-4 py-3.5 sm:gap-3 sm:px-6 sm:text-base">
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
        <section id="features" aria-label="{{ __('landing.features') }}" class="border-b border-white/10 bg-linear-to-b from-navy-950 to-navy-900/60">
            <div class="landing-container grid grid-cols-2 gap-y-8 py-10 lg:grid-cols-4 lg:divide-x lg:divide-white/10 lg:py-12">
                @foreach (__('landing.tools') as $icon => [$title, $description])
                    <div class="pr-2 sm:pr-4 lg:px-8 lg:first:pl-0 lg:last:pr-0">
                        <x-icon :name="$icon" class="mb-4 size-8 stroke-[1.7] text-accent"/>
                        <h2 class="font-semibold tracking-tight">{{ $title }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-white/75">{{ $description }}</p>
                    </div>
                @endforeach
            </div>
        </section>
        <section id="demo" class="landing-container py-14 lg:py-20">
            <h2 class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl">{{ __('landing.demo_title') }}</h2>
            <p class="mt-3 text-muted">{{ __('landing.instructions') }}</p>
            <fieldset class="landing-demo mt-7 min-w-0 rounded-card border border-line-strong bg-navy-900 px-3 shadow-[0_0_65px_--alpha(var(--color-accent)/6%)] sm:px-7">
                <legend class="sr-only">{{ __('landing.demo') }}</legend>
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line-strong py-5">
                    <div class="flex items-center gap-2 text-sm font-medium">
                        <x-icon name="funnel" class="size-5 text-accent"/>
                        {{ __('landing.tools.funnel.0') }}
                        <span class="rounded-md bg-accent/10 px-2 py-1 text-xs text-accent">{{ __('landing.sample') }}</span>
                    </div>
                    <div class="flex w-full rounded-xl border border-line-strong bg-navy-950 p-1 sm:w-auto">
                        @foreach (__('landing.filters') as $filter)
                            <label class="flex-1 cursor-pointer rounded-lg px-1 py-2 text-center text-xs font-medium whitespace-nowrap text-muted hover:text-white has-checked:bg-accent has-checked:text-navy-950 has-focus-visible:ring-2 has-focus-visible:ring-white sm:px-4 sm:text-sm">
                                <input class="sr-only" type="radio" name="filter" value="{{ $loop->index }}" @checked($loop->first)>
                                {{ $filter }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <table class="w-full text-right text-sm tabular-nums lg:table-fixed">
                    <thead>
                        <tr class="text-xs text-muted sm:text-sm">
                            <th class="py-4 text-left font-medium lg:w-[19%]">{{ __('landing.ticker') }}</th>
                            <th class="hidden w-[12%] text-left font-medium lg:table-cell">{{ __('landing.sector') }}</th>
                            <th class="hidden font-medium sm:table-cell">{{ __('landing.price') }}</th>
                            <th class="hidden font-medium sm:table-cell">{{ __('landing.day') }}</th>
                            <th class="hidden font-medium min-[430px]:table-cell">{{ __('landing.chart') }}</th>
                            <th class="font-medium">P/E</th>
                            <th class="w-14 pl-2 font-medium sm:w-auto">
                                <span class="sm:hidden">{{ __('landing.short_yield') }}</span>
                                <span class="hidden sm:inline">{{ __('landing.yield') }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $samples = [
                                ['BBCA', 'Bank Central Asia', 'bank', 9375, 1.35, 21.4, 2.8, '0,25 6,21 10,23 16,14 22,18 27,13 32,16 38,9 45,16 51,13 56,19 63,10 70,12 77,6 83,9 90,3'],
                                ['BBRI', 'Bank Rakyat Indonesia', 'bank', 4120, -0.96, 12.6, 6.1, '0,6 6,11 12,3 17,8 22,6 28,14 33,12 39,20 46,17 52,21 58,13 65,17 70,15 76,24 82,20 90,26'],
                                ['ICBP', 'Indofood CBP', 'food', 10950, 0.69, 14.2, 2.5, '0,20 6,17 12,24 18,20 24,22 30,16 36,18 42,8 47,13 54,9 60,15 67,12 72,16 78,6 83,10 90,4'],
                                ['TLKM', 'Telkom Indonesia', 'telecom', 2840, 1.79, 16.3, 5.2, '0,25 7,19 14,23 21,11 28,16 35,14 40,19 47,14 53,17 60,10 67,13 73,5 78,9 85,4 90,6'],
                            ];
                        @endphp
                        @foreach ($samples as [$ticker, $name, $sector, $price, $change, $pe, $yield, $points])
                            <tr class="border-t border-line" data-high-yield="{{ (int) ($yield > 4) }}" data-low-pe="{{ (int) ($pe < 15) }}">
                                <th scope="row" class="py-4 text-left font-semibold">
                                    {{ $ticker }}
                                    <span class="mt-1 block max-w-32 text-xs font-normal text-muted sm:max-w-none">{{ $name }}</span>
                                    <span class="mt-1 block text-xs font-medium sm:hidden">
                                        {{ Format::rupiah($price) }}
                                        <span class="sr-only">{{ __('landing.day') }}</span>
                                        <x-change :value="$change" class="ml-1"/>
                                    </span>
                                </th>
                                <td class="hidden text-left lg:table-cell"><span class="rounded-md bg-navy-700 px-2 py-1 text-xs">{{ __('landing.sectors.'.$sector) }}</span></td>
                                <td class="hidden sm:table-cell">{{ Format::rupiah($price) }}</td>
                                <td class="hidden sm:table-cell"><x-change :value="$change"/></td>
                                <td class="hidden min-[430px]:table-cell">
                                    <svg viewBox="0 0 90 30" class="ml-auto w-12 sm:w-20 {{ Format::changeClass($change) }}" aria-hidden="true">
                                        <polyline points="{{ $points }}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                                    </svg>
                                </td>
                                <td>{{ Format::number($pe, 1) }}</td>
                                <td>{{ Format::number($yield, 1) }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </fieldset>
        </section>
        <section id="faq" class="landing-container grid gap-6 pb-14 lg:grid-cols-[1fr_2fr] lg:pb-20">
            <h2 class="text-3xl font-semibold tracking-tight lg:pt-4">{{ __('landing.questions') }}</h2>
            <div class="border-b border-line-strong">
                @foreach (__('landing.answers') as $question => $answer)
                    <details class="group border-t border-line-strong py-5" @if ($loop->first) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-medium hover:text-accent">{{ $question }} <x-icon name="chevron-down" class="size-5 shrink-0 text-accent group-open:rotate-180"/></summary>
                        <p class="mt-3 max-w-2xl leading-relaxed text-muted">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
        <section id="access" class="relative isolate overflow-hidden border-t border-line-strong bg-radial-[ellipse_55%_65%_at_80%_40%] from-accent/20 to-navy-950">
            <svg aria-hidden="true" viewBox="0 0 760 340" preserveAspectRatio="xMaxYMid slice" class="absolute inset-y-0 right-0 -z-20 h-full w-full text-accent opacity-45 mask-b-from-70% sm:w-2/3 sm:opacity-35">
                <defs>
                    <path id="contour" d="M-30 275C115 315 80 160 214 183S405 267 463 144 578 90 640 34 750 64 820 -38"/>
                </defs>
                @for ($i = -15; $i <= 25; $i++)
                    <use href="#contour" fill="none" stroke="currentColor" stroke-width="0.85" transform="translate({{ $i * 3 }} {{ $i * 10 }}) rotate({{ $i * 0.55 }} 480 180)"/>
                @endfor
            </svg>
            <div class="absolute inset-0 -z-10 bg-linear-to-r from-navy-950 via-navy-950/95 to-navy-950/40 sm:to-transparent"></div>
            <div class="landing-container py-12 lg:py-16">
                <h2 class="text-3xl font-semibold tracking-tight">{{ __('landing.join') }}</h2>
                <p class="mt-3 max-w-md leading-relaxed text-white/80">{{ __('landing.invite') }}</p>
                <a class="btn mt-6 gap-3 px-8 py-3.5 text-base" href="{{ route('login') }}">{{ __('landing.login') }} <x-icon name="chevron-right" class="size-4"/></a>
            </div>
        </section>
    </main>
    <footer class="landing-container flex flex-wrap items-center justify-between gap-5 py-8">
        <x-logo/>
        <p class="text-xs text-muted">{{ __('nav.disclaimer') }}</p>
    </footer>
</body>
</html>
