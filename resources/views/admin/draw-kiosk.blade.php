@php
    $winnerCount = count($prizes);
@endphp

<x-layouts.kiosk title="Christmas draw">
    <x-slot:head>
        @vite(['resources/css/kiosk.css', 'resources/js/draw-kiosk.js'])
    </x-slot:head>

    <main id="draw-kiosk" data-current="start" data-draw-url="{{ route('admin.draw.store', absolute: false) }}"
        class="fixed inset-0 m-auto h-[120rem] w-[67.5rem] overflow-hidden">

        <div class="welcome-video absolute inset-0" aria-hidden="true">
            <video id="welcome-video" src="{{ asset('videos/welcome.mp4') }}" poster="{{ asset('videos/welcome.jpg') }}" class="size-full object-cover" autoplay muted loop playsinline preload="auto"></video>
        </div>

        {{-- Step 1: the prizes, before the draw starts --}}
        <section class="screen justify-between text-center" data-screen="start">
            <img src="{{ asset('images/logo.png') }}" alt="Seven Waves Restaurant" class="h-[18rem]">

            <div class="flex w-full flex-col items-center gap-8">
                <h1 class="font-script text-[9.5rem] leading-none text-gold text-shadow-lg">Christmas Draw</h1>
                @if ($isRehearsal)
                    <p class="-mt-4 rounded-full bg-berry px-8 py-2 text-2xl font-semibold">Rehearsal with sample names. Nothing is saved.</p>
                @endif
                <p class="-mt-6 font-display text-[3.2rem] leading-tight">{{ $winnerCount }} winners. Who will it be?</p>
                <x-kiosk.awards />
                <p class="text-2xl font-semibold text-[#ffb4ab]" role="alert" data-error hidden></p>
                <div class="flex w-full flex-col gap-5">
                    <button type="button" id="start" class="btn btn-primary w-full py-11 text-[3.5rem]">{{ $alreadyDrawn ? 'Reveal the winners' : 'Start the draw' }}</button>
                    @if ($alreadyDrawn)
                        <button type="button" id="show-all" class="btn btn-quiet w-full">Show all winners</button>
                    @endif
                </div>
            </div>
        </section>

        {{-- Step 2: one place at a time, from last place to first --}}
        <section class="screen justify-between text-center" data-screen="reveal" hidden>
            <div class="flex flex-col items-center gap-2">
                <img src="{{ asset('images/logo.png') }}" alt="" class="h-36">
                <p class="font-script text-[6rem] leading-none text-gold">Christmas Draw</p>
            </div>

            <div class="flex w-full flex-col items-center gap-6" aria-live="polite">
                <div id="stage" class="stage relative grid size-[34rem] place-items-center">
                    <i class="rays" aria-hidden="true"></i>
                    <b id="hero-bauble" class="bauble bauble-hero" aria-hidden="true"></b>
                </div>
                <p id="reveal-place" class="font-display text-[5.5rem] leading-none text-gold"></p>
                <p id="reveal-prize" class="text-[3.2rem] leading-tight font-semibold text-balance"></p>
                <div id="ticket" class="ticket" data-state="rolling">
                    <p id="reveal-name" class="font-display text-[6.5rem] leading-tight text-balance"></p>
                    <p id="reveal-number" class="text-[3.6rem] font-bold text-gold tabular-nums"></p>
                </div>
            </div>

            <div class="flex w-full flex-col items-center gap-8">
                <ol class="flex gap-3" aria-label="Places">
                    @foreach (array_keys($prizes) as $place)
                        <li class="bauble progress-bauble" data-place="{{ $place }}" data-state="waiting">{{ $place }}</li>
                    @endforeach
                </ol>
                <p class="text-2xl font-semibold text-[#ffb4ab]" role="alert" data-error hidden></p>
                <button type="button" id="reveal-next" class="btn btn-primary invisible w-full py-9 text-[3rem]">Reveal the next place</button>
            </div>
        </section>

        {{-- Step 3: every winner --}}
        <section class="screen justify-between gap-8 text-center" data-screen="board" hidden>
            <div class="flex flex-col items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="" class="h-28">
                <h2 class="font-script text-[7.5rem] leading-none text-gold">Our Winners</h2>
                <p class="text-3xl text-cream/85">Congratulations! We will message every winner on WhatsApp.</p>
            </div>

            <ol class="flex w-full grow flex-col justify-center gap-3">
                @foreach ($prizes as $place => $prize)
                    <li class="winner-row" data-place="{{ $place }}" data-label="{{ Number::ordinal($place) }}" data-prize="{{ $prize }}" style="--index: {{ $loop->index }}">
                        <b class="bauble" data-place="{{ $place }}" aria-hidden="true">{{ $place }}</b>
                        <span class="flex min-w-0 grow flex-col text-left">
                            <span data-name class="truncate text-[2.4rem] leading-tight font-bold">No winner drawn</span>
                            <span class="truncate text-[1.7rem] leading-tight text-cream/75"><span class="sr-only">{{ Number::ordinal($place) }} place: </span>{{ $prize }}</span>
                        </span>
                        <span data-whatsapp class="shrink-0 text-[2.2rem] font-semibold text-gold tabular-nums"></span>
                    </li>
                @endforeach
            </ol>

            <button type="button" class="btn btn-quiet w-full" data-go="start">Back to the start</button>
        </section>

        <x-kiosk.fullscreen />
    </main>
</x-layouts.kiosk>
