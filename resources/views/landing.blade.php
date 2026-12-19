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
    <div class="landing-gutter">
        <div class="landing-frame">
            <div class="landing-frame-clip">
                <img src="{{ asset('bromo.webp') }}" alt="" fetchpriority="high" width="1942" height="809"
                     class="landing-photo absolute inset-x-0 bottom-0 h-[min(118vw,62%)] w-full object-cover object-[79%_center] mask-t-from-60% md:h-full md:object-[64%_center] md:mask-none">
                <div class="landing-shade absolute inset-0"></div>
                <svg aria-hidden="true" viewBox="0 0 700 340" class="absolute right-0 bottom-[12%] w-full text-accent md:top-[19%] md:bottom-auto md:w-[56%]">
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
            </div>

            <header class="landing-inset flex h-[72px] items-center justify-between gap-4 md:h-20">
                <a href="{{ route('home') }}" class="flex min-h-11 items-center rounded-control"><x-logo class="gap-2.5 [&>span]:text-xl"/></a>
                <nav class="hidden items-center gap-1 rounded-full border border-line bg-canvas/60 p-1 text-sm font-medium backdrop-blur md:flex" aria-label="{{ __('nav.primary') }}">
                    @foreach (['features', 'demo', 'faq'] as $section)
                        <a class="rounded-full px-4 py-1.5 text-muted transition hover:bg-hover hover:text-primary" href="#{{ $section }}">{{ __('landing.'.$section) }}</a>
                    @endforeach
                </nav>
                <a class="btn-secondary h-11 bg-canvas/60 backdrop-blur md:h-10" href="{{ route('login') }}">
                    {{ __('landing.login') }}
                    <x-icon name="arrow-up-right" class="size-4"/>
                </a>
            </header>

            <div class="landing-inset flex flex-col justify-center pt-8 pb-[min(86vw,26rem)] md:min-h-[clamp(460px,58svh,520px)] md:pt-6 md:pb-20">
                <p class="inline-flex h-7 items-center gap-2 self-start rounded-full border border-accent/25 bg-canvas/70 px-3 text-xs font-medium tracking-wide text-accent backdrop-blur">
                    <span class="glow-dot" aria-hidden="true"></span>{{ __('landing.eyebrow') }}
                </p>
                <h1 class="mt-6 text-[clamp(2.25rem,10.5vw,2.75rem)] leading-[1.04] font-semibold tracking-[-.05em] sm:text-[3.5rem] md:text-[clamp(3.25rem,5.2vw,4.5rem)]">
                    {{ __('landing.headline') }}
                    <em class="block font-[Georgia,serif] text-[1.14em] font-normal tracking-[-.045em] text-accent">{{ __('landing.focus') }}</em>
                </h1>
                <p class="mt-5 max-w-[520px] text-base leading-relaxed text-pretty text-muted md:mt-6 md:w-[46%] lg:text-lg">{{ __('landing.intro') }}</p>
                <div class="mt-8 flex flex-wrap items-center gap-2.5 sm:gap-3">
                    <a href="#demo" class="btn h-11 px-4 sm:px-5">
                        {{ __('landing.try') }}
                        <x-icon name="arrow-down" class="size-4"/>
                    </a>
                    <a href="#access" class="btn-secondary h-11 bg-canvas/60 px-4 backdrop-blur sm:px-5">
                        {{ __('landing.access') }}
                        <x-icon name="chevron-down" class="size-4"/>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <main>
        <section id="features" aria-label="{{ __('landing.features') }}" class="landing-container scroll-mt-4 pt-8 md:pt-10">
            <div class="grid grid-cols-1 gap-3 min-[360px]:grid-cols-2 sm:gap-4 lg:grid-cols-4 lg:gap-5">
                @foreach (__('landing.tools') as $icon => [$title, $description])
                    <div class="landing-card p-4 sm:p-5">
                        <x-icon-tile :icon="$icon" :color="['green', 'orange', 'purple', 'blue'][$loop->index % 4]" class="size-8 rounded-[9px]"/>
                        <h2 class="mt-4 text-[15px] font-semibold tracking-tight">{{ $title }}</h2>
                        <p class="mt-1.5 text-[13px] leading-5 text-muted sm:text-sm">{{ $description }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section id="demo" class="landing-container scroll-mt-4 py-16 lg:py-24">
            <div class="max-w-2xl">
                <h2 class="text-[28px] leading-tight font-semibold tracking-[-0.025em] text-balance sm:text-4xl">{{ __('landing.demo_title') }}</h2>
                <p class="mt-3 text-muted">{{ __('landing.instructions') }}</p>
            </div>

            <div class="landing-frame mt-8 p-1.5 sm:p-2.5">
                <fieldset class="landing-demo shell-panel min-w-0 overflow-hidden has-[.landing-scroll:focus-visible]:outline-2 has-[.landing-scroll:focus-visible]:outline-offset-2 has-[.landing-scroll:focus-visible]:outline-accent">
                    <legend class="sr-only">{{ __('landing.demo') }}</legend>
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line px-4 py-4 max-[359px]:px-3 sm:px-6 sm:py-5">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-icon-tile icon="funnel" color="green" size="lg" class="max-[359px]:hidden"/>
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-2 text-base font-semibold tracking-tight">
                                    {{ __('landing.tools.funnel.0') }}
                                    <x-badge tone="accent">{{ __('landing.sample') }}</x-badge>
                                </p>
                                <p class="mt-0.5 text-[13px] text-muted max-[359px]:hidden">{{ __('landing.demo_subtitle') }}</p>
                            </div>
                        </div>
                        <div class="segmented h-auto w-full sm:h-[34px] sm:w-auto">
                            @foreach (__('landing.filters') as $filter)
                                <label class="segmented-item h-11 flex-1 cursor-pointer justify-center px-2 max-[359px]:flex-auto max-[359px]:px-1.5 has-checked:bg-accent has-checked:text-navy-950 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-accent sm:h-7 sm:flex-none sm:px-4">
                                    <input class="sr-only" type="radio" name="filter" value="{{ $loop->index }}" @checked($loop->first)>
                                    {{ $filter }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="landing-scroll focus:outline-none" tabindex="0" role="region" data-demo-scroll aria-label="{{ __('landing.table_label') }}">
                        <table class="w-full min-w-[560px] text-right text-[13px] tabular-nums">
                            <thead>
                                <tr class="table-head whitespace-nowrap">
                                    <th class="landing-pinned pl-4 font-medium sm:pl-6">{{ __('landing.ticker') }}</th>
                                    <th class="hidden px-4 text-left font-medium lg:table-cell">{{ __('landing.sector') }}</th>
                                    <th class="px-4 text-right font-medium">{{ __('landing.price') }}</th>
                                    <th class="px-4 text-right font-medium">{{ __('landing.day') }}</th>
                                    <th class="px-4 text-right font-medium">{{ __('landing.chart') }}</th>
                                    <th class="px-4 text-right font-medium">P/E</th>
                                    <th class="pr-4 pl-4 text-right font-medium max-[359px]:whitespace-normal sm:pr-6">{{ __('landing.yield') }}</th>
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
                                    <tr class="h-14 border-b border-line/70 transition-colors last:border-b-0 hover:bg-hover/40" data-high-yield="{{ (int) ($yield > 4) }}" data-low-pe="{{ (int) ($pe < 15) }}">
                                        <th scope="row" class="landing-pinned py-2 pr-3 pl-4 text-left font-normal sm:pl-6">
                                            <span class="flex items-center gap-3">
                                                <x-icon-tile :ticker="$ticker" class="hidden min-[400px]:inline-flex"/>
                                                <span class="min-w-0">
                                                    <span class="block text-sm font-semibold text-primary">{{ $ticker }}</span>
                                                    <span class="block w-32 text-xs leading-4 text-muted max-[359px]:w-20 sm:w-auto sm:whitespace-nowrap">{{ $name }}</span>
                                                </span>
                                            </span>
                                        </th>
                                        <td class="hidden px-4 text-left lg:table-cell"><x-badge>{{ __('landing.sectors.'.$sector) }}</x-badge></td>
                                        <td class="cell-num px-4 font-medium">{{ Format::rupiah($price) }}</td>
                                        <td class="cell-num px-4"><x-change :value="$change"/></td>
                                        <td class="px-4">
                                            <svg viewBox="0 0 90 30" class="ml-auto h-7 w-20 overflow-visible {{ Format::changeClass($change) }}" aria-hidden="true">
                                                <defs>
                                                    <linearGradient id="spark-{{ $ticker }}" x1="0" x2="0" y1="0" y2="1">
                                                        <stop stop-color="currentColor" stop-opacity=".24"/>
                                                        <stop offset="1" stop-color="currentColor" stop-opacity="0"/>
                                                    </linearGradient>
                                                </defs>
                                                <polygon points="0,30 {{ $points }} 90,30" fill="url(#spark-{{ $ticker }})"/>
                                                <polyline points="{{ $points }}" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round" stroke-linecap="round"/>
                                            </svg>
                                        </td>
                                        <td class="cell-num px-4">{{ Format::number($pe, 1) }}</td>
                                        <td class="cell-num pr-4 pl-4 sm:pr-6">{{ Format::number($yield, 1) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="flex items-center justify-end gap-1.5 border-t border-line px-4 py-2.5 text-xs text-subtle sm:hidden" aria-hidden="true" data-demo-hint>
                        {{ __('landing.swipe') }} <x-icon name="chevron-right" class="size-3.5"/>
                    </p>
                </fieldset>
            </div>
        </section>

        <section id="faq" class="landing-container grid scroll-mt-4 gap-6 pb-16 lg:grid-cols-[1fr_2fr] lg:gap-10 lg:pb-24">
            <div>
                <h2 class="text-[28px] leading-tight font-semibold tracking-[-0.025em] sm:text-4xl">{{ __('landing.questions') }}</h2>
                <p class="mt-3 max-w-sm text-muted">{{ __('landing.questions_intro') }}</p>
            </div>
            <div class="space-y-3">
                @foreach (__('landing.answers') as [$question, $answer])
                    <details class="landing-card group px-4 open:border-line-strong sm:px-5" @if ($loop->first) open @endif>
                        <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 py-3 font-medium transition-colors rounded-lg hover:text-accent focus-ring [&::-webkit-details-marker]:hidden">
                            {{ $question }}
                            <span class="icon-tile icon-tile-neutral size-7 group-open:text-accent">
                                <x-icon name="chevron-down" class="size-4 transition-transform group-open:rotate-180"/>
                            </span>
                        </summary>
                        <p class="-mt-1 max-w-2xl pb-5 text-sm leading-relaxed text-muted sm:text-[15px]">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        <section id="access" class="landing-container scroll-mt-4 pb-12 lg:pb-16">
            <div class="landing-frame overflow-hidden">
                <svg aria-hidden="true" viewBox="0 0 760 340" preserveAspectRatio="xMaxYMid slice" class="absolute inset-y-0 right-0 -z-20 h-full w-full text-accent opacity-40 mask-b-from-70% sm:w-2/3 sm:opacity-30">
                    <defs>
                        <path id="contour" d="M-30 275C115 315 80 160 214 183S405 267 463 144 578 90 640 34 750 64 820 -38"/>
                    </defs>
                    @for ($i = -15; $i <= 25; $i++)
                        <use href="#contour" fill="none" stroke="currentColor" stroke-width="0.85" transform="translate({{ $i * 3 }} {{ $i * 10 }}) rotate({{ $i * 0.55 }} 480 180)"/>
                    @endfor
                </svg>
                <div class="absolute inset-0 -z-10 bg-radial-[ellipse_60%_80%_at_85%_50%] from-accent/12 to-transparent"></div>
                <div class="absolute inset-0 -z-10 bg-linear-to-r from-shell via-shell/90 to-shell/30 sm:to-transparent"></div>
                <div class="flex flex-col gap-7 px-5 py-9 sm:px-10 md:py-12 lg:flex-row lg:items-center lg:justify-between lg:gap-10 lg:px-14 lg:py-10">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
                        <x-icon-tile icon="user-plus" color="green" size="lg" class="sm:mt-1"/>
                        <div>
                            <h2 class="text-[28px] leading-tight font-semibold tracking-[-0.025em] sm:text-4xl">{{ __('landing.join') }}</h2>
                            <p class="mt-3 max-w-md leading-relaxed text-muted">{{ __('landing.invite') }}</p>
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-wrap gap-3">
                        <a class="btn h-11 px-5" href="{{ route('login') }}">{{ __('landing.login') }} <x-icon name="chevron-right" class="size-4"/></a>
                        <a class="btn-secondary h-11 bg-canvas/60 px-5" href="#demo">{{ __('landing.try') }}</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="landing-container">
        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-line py-7">
            <x-logo class="[&>svg]:size-8"/>
            <p class="text-xs text-subtle">{{ __('nav.disclaimer') }}</p>
        </div>
    </footer>
    <script>
        {{-- Sample table: focusable only while it overflows (keyboard scrolling), swipe hint hidden once there is nothing left to scroll. --}}
        (() => {
            const scroller = document.querySelector('[data-demo-scroll]');
            const hint = document.querySelector('[data-demo-hint]');
            const update = () => {
                const overflows = scroller.scrollWidth > scroller.clientWidth + 1;
                overflows ? scroller.setAttribute('tabindex', '0') : scroller.removeAttribute('tabindex');
                hint.hidden = ! overflows || scroller.scrollLeft + scroller.clientWidth >= scroller.scrollWidth - 1;
            };
            scroller.addEventListener('scroll', update, { passive: true });
            new ResizeObserver(update).observe(scroller);
            update();
        })();
    </script>
</body>
</html>
