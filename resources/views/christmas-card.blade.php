@use('App\Http\Controllers\GreetingController')

@php
    $cardConfig = [
        'counts' => $reactionCounts,
        'startedAt' => $greetingFormStartedAt,
        'confirmation' => GreetingController::CONFIRMATION,
        'endpoints' => [
            'state' => route('reactions.index'),
            'reactions' => route('reactions.store'),
            'greetings' => route('greetings.store'),
        ],
    ];

    $reactions = [
        ['type' => 'like', 'emoji' => '❤️', 'label' => 'Like', 'name' => 'Like'],
        ['type' => 'merry', 'emoji' => '🎄', 'label' => 'Merry Christmas!', 'name' => 'Merry Christmas'],
        ['type' => 'love', 'emoji' => '✨', 'label' => 'Love it!', 'name' => 'Love it'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F8F1E7">
    <meta name="description" content="A little Christmas card from print('wen') — cut-paper cheer, a snowy tune and a place to leave a little Christmas love.">

    <title>print('wen') — Merry Christmas!</title>

    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23762F3B'/%3E%3Cpath d='M32 10c3 14 7 19 21 22-14 3-18 8-21 22-3-14-7-19-21-22 14-3 18-8 21-22Z' fill='%23D8AF68'/%3E%3C/svg%3E">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main">Skip to the card</a>

    @include('partials.icons')

    <div x-data="christmasCard({{ Js::from($cardConfig) }})">
        @include('partials.music-player')

        <div class="gazette">
            <canvas class="snow-canvas" data-snow aria-hidden="true"></canvas>

            <div class="gazette__frame">
                {{-- Masthead: signature, folio, double rule --}}
                <header class="masthead">
                    <a class="signature" href="{{ route('card') }}" aria-label="print('wen') — back to the Christmas card">print('wen')</a>
                    <span class="masthead__line" aria-hidden="true"></span>
                    <p class="masthead__folio">
                        <span>The Merry Gazette</span>
                        <span class="masthead__star" aria-hidden="true">✦</span>
                        <span class="folio__edition">Holiday Edition</span>
                        <span class="masthead__star folio__vol" aria-hidden="true">✦</span>
                        <span class="folio__vol">Vol. XII · No. 25</span>
                    </p>
                </header>
                <div class="rule-double" aria-hidden="true"></div>

                {{-- One cover composition: oversized headline, cut-paper collage, greeting, copy, CTA --}}
                <main class="cover-grid" id="main">
                    <p class="kicker">
                        <span class="kicker__flake" aria-hidden="true">✦</span>
                        A little Christmas hello, printed with love
                    </p>

                    <h1 class="headline" aria-label="Merry Christmas!">
                        <span class="headline__line headline__line--merry" aria-hidden="true">
                            @foreach (mb_str_split('Merry') as $index => $letter)
                                <span class="headline__char" style="--i: {{ $index }}">{{ $letter }}</span>
                            @endforeach
                            <svg class="headline__star" viewBox="-20 -20 40 40" aria-hidden="true">
                                <path d="M0-18C2-6 6-2 18 0C6 2 2 6 0 18C-2 6-6 2-18 0C-6-2-2-6 0-18Z" fill="currentColor"/>
                            </svg>
                            <svg class="headline__swash" viewBox="0 0 300 26" preserveAspectRatio="none" aria-hidden="true">
                                <path d="M4 17C46 5 108 4 160 11C206 17 254 17 296 6" fill="none" stroke="currentColor" stroke-width="7" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <span class="headline__line headline__line--christmas" aria-hidden="true">
                            @foreach (mb_str_split('Christmas') as $index => $letter)
                                <span class="headline__char" style="--i: {{ $index + 5 }}">{{ $letter }}</span>
                            @endforeach
                            <span class="headline__char headline__bang" style="--i: 14">!</span>
                        </span>
                    </h1>

                    <div class="collage">
                        @include('partials.collage')
                    </div>

                    <p class="deck">
                        <span class="deck__lead">Pahingi naman ng <span class="deck__mark">Graham Cake</span> at <span class="deck__mark deck__mark--blush">Salad</span></span>
                        niyo.
                    </p>

                    <div class="hero-actions">
                        <button
                            type="button"
                            class="cta"
                            id="greeting-cta"
                            x-ref="greetingTrigger"
                            @click="openGreeting()"
                        >
                            <svg class="cta__icon" aria-hidden="true"><use href="#icon-mail"></use></svg>
                            <span>Send a greeting</span>
                            <svg class="cta__arrow" aria-hidden="true"><use href="#icon-arrow"></use></svg>
                        </button>

                        <span class="cta-note" aria-hidden="true">
                            <svg viewBox="0 0 40 30" fill="none">
                                <path d="M4 23C10 11 20 7 28 13C32 16 34 20 33 24" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/>
                                <path d="m27 19 6 6 5-7" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            a few kind words, sealed with love
                        </span>
                    </div>
                </main>

                {{-- Reader's poll: reactions near the bottom, above the colophon --}}
                <section class="reaction-region" aria-labelledby="reaction-heading">
                    <div class="reaction-copy">
                        <p class="reaction-copy__kicker" id="reaction-heading">Reader's poll</p>
                        <p class="reaction-copy__title">Did this make you smile? <em>Leave a little Christmas love!</em></p>
                    </div>

                    <div class="reaction-bar" role="group" aria-label="Leave a reaction to the card">
                        <div class="reaction-bar__buttons">
                            @foreach ($reactions as $reaction)
                                <button
                                    type="button"
                                    class="reaction-btn"
                                    data-type="{{ $reaction['type'] }}"
                                    aria-pressed="false"
                                    aria-label="{{ $reaction['name'] }} — {{ $reactionCounts[$reaction['type']] }} {{ $reactionCounts[$reaction['type']] === 1 ? 'reaction' : 'reactions' }}"
                                    :aria-pressed="isReacted('{{ $reaction['type'] }}') ? 'true' : 'false'"
                                    :aria-label="`{{ $reaction['name'] }} — ${counts['{{ $reaction['type'] }}']} ${counts['{{ $reaction['type'] }}'] === 1 ? 'reaction' : 'reactions'}`"
                                    :disabled="pending === '{{ $reaction['type'] }}'"
                                    @click="react('{{ $reaction['type'] }}', $event)"
                                >
                                    <span class="reaction-btn__emoji" aria-hidden="true">{{ $reaction['emoji'] }}</span>
                                    <span class="reaction-btn__label">{{ $reaction['label'] }}</span>
                                    <span
                                        class="reaction-btn__count"
                                        :class="{ 'is-bumped': bumped === '{{ $reaction['type'] }}' }"
                                        x-text="counts['{{ $reaction['type'] }}']"
                                        aria-hidden="true"
                                    >{{ $reactionCounts[$reaction['type']] }}</span>
                                </button>
                            @endforeach
                        </div>

                        <p
                            class="reaction-bar__status"
                            :class="{ 'is-error': noticeIsError }"
                            x-text="notice"
                            role="status"
                            aria-live="polite"
                        ></p>
                    </div>
                </section>

                <footer class="colophon">
                    <span>Printed with care · <span class="colophon__mark">Christmas 2026</span></span>
                    <!-- <span class="colophon__center">A tiny corner of the internet, made warmer by you.</span> -->
                    <span>© 2026 print('wen')</span>
                </footer>
            </div>
        </div>

        @include('partials.greeting-modal')
    </div>
</body>
</html>
