@php
    $minimumBill = 'LKR '.number_format(config('kiosk.minimum_bill'));
    $wheelPrizes = $slices->where('wins', true)->pluck('label');
    $prizes = $isDrawOpen
        ? collect(config('kiosk.prizes'))->countBy()->map(fn (int $count, string $prize): string => $count > 1 ? "{$count} × {$prize}" : $prize)->values()
        : $wheelPrizes;
@endphp

<x-layouts.kiosk title="Seven Waves Prize Wheel">
    <x-slot:head>
        @vite(['resources/css/kiosk.css', 'resources/js/wheel.js'])
    </x-slot:head>

    <main id="kiosk" data-current="welcome" data-spins-url="{{ route('spins.store', absolute: false) }}"
        class="fixed inset-0 m-auto h-[120rem] w-[67.5rem] overflow-hidden">

        <div class="welcome-video absolute inset-0" aria-hidden="true">
            <video id="welcome-video" src="{{ asset('videos/welcome.mp4') }}" poster="{{ asset('videos/welcome.jpg') }}" class="size-full object-cover" autoplay muted loop playsinline preload="auto"></video>
        </div>

        {{-- Step 1: start --}}
        <section class="screen justify-between text-center" data-screen="welcome">
            <img src="{{ asset('images/logo.png') }}" alt="Seven Waves Restaurant" class="h-[22rem]">

            @if ($isOpen)
                <div class="flex w-full flex-col items-center gap-8">
                    <h1 class="font-script text-[9.5rem] leading-none text-gold">Spin &amp; Win</h1>
                    @if ($isDrawOpen)
                        <p class="font-display text-[3.2rem] leading-tight">Our Christmas draw prizes</p>
                    @endif
                    <ul class="grid w-full grid-cols-2 gap-4" style="--prizes: {{ $prizes->count() }}">
                        @foreach ($prizes as $prize)
                            <li class="prize grid min-h-24 place-items-center rounded-2xl px-4 py-2 text-[2.2rem] leading-tight font-semibold text-balance last:odd:col-span-2" style="--index: {{ $loop->index }}">{{ $prize }}</li>
                        @endforeach
                    </ul>
                    <div class="flex flex-col gap-2">
                        <p class="font-display text-[3.2rem] leading-tight">Spend {{ $minimumBill }} or more to play</p>
                        <p class="text-2xl text-cream/80">One spin for every bill.@if ($isDrawOpen) Every spin enters your bill in the draw.@elseif ($wheelPrizes->count() < $slices->count()) Not every spin wins.@endif</p>
                    </div>
                    <button type="button" id="spin" class="btn btn-primary w-full py-11 text-[3.5rem]">Tap to spin</button>
                </div>
            @else
                <p class="font-display pb-10 text-[3.6rem] leading-tight text-balance">The prize wheel is closed right now. Please ask our staff when it opens again.</p>
            @endif
        </section>

        {{-- Step 2: the wheel spins --}}
        <section class="screen text-center" data-screen="spin" hidden>
            <img src="{{ asset('images/logo.png') }}" alt="" class="mb-6 h-56">
            <h2 class="font-display text-[5rem] leading-tight">Here we go!</h2>
        </section>

        {{-- Step 3: guest details, while the wheel keeps spinning --}}
        <x-kiosk.details title="Where will it stop?" intro="Enter your details to see your result." submit="See my result" :note="$isDrawOpen
            ? 'This also enters your bill in our Christmas draw. Seven Waves will use your number to contact you about your prizes and our offers.'
            : 'Seven Waves will use your number to contact you about your prize and our offers.'" />

        {{-- Step 4: the wheel stops --}}
        <section class="screen text-center" data-screen="stop" hidden>
            <img src="{{ asset('images/logo.png') }}" alt="" class="mb-6 h-56">
            <h2 class="font-display text-[5rem] leading-tight">Good luck!</h2>
        </section>

        {{-- Step 5: result --}}
        <section class="screen justify-between text-center" data-screen="done" hidden>
            <div class="flex flex-col items-center gap-2" role="status">
                <img src="{{ asset('images/logo.png') }}" alt="" class="mb-3 h-36">
                <h2 id="result-title" class="font-script text-[7rem] leading-none text-gold"></h2>
                <p id="result-prize" class="font-display text-[4.2rem] leading-tight text-balance"></p>
            </div>
            <div class="flex w-full flex-col items-center gap-7">
                <p id="result-claim" class="text-4xl leading-snug font-semibold text-balance">Show this screen and bill <span id="result-bill" class="whitespace-nowrap text-gold"></span> to our staff to claim your prize.</p>
                @if ($isDrawOpen)
                    <p class="text-3xl text-cream/80">Your bill is in our Christmas draw too. Good luck!</p>
                @endif
                <button type="button" class="btn btn-quiet w-full" data-go="welcome">Done</button>
            </div>
        </section>

        @if ($isOpen)
            <div id="wheel" data-slices="{{ $slices->toJson() }}" class="wheel absolute top-[32rem] left-1/2 size-[56rem] -translate-x-1/2" aria-hidden="true">
                <div class="wheel-rim absolute inset-0 rounded-full">
                    @for ($bulb = 0; $bulb < 24; $bulb++)
                        <i class="bulb" style="--turn: {{ $bulb * 15 }}deg"></i>
                    @endfor
                </div>
                <svg data-disc viewBox="-503 -503 1006 1006" class="absolute inset-[2.6rem] will-change-transform"></svg>
                <svg viewBox="-60 -60 120 120" class="absolute inset-0 m-auto size-[9rem]">
                    <circle r="56" fill="#0a1030" stroke="#e9c77b" stroke-width="6" />
                    <path fill="#fdf6e3" d="M0-36 8.9-12.2 34.2-11.1 14.4 4.7 21.2 29.1 0 15.1-21.2 29.1-14.4 4.7-34.2-11.1-8.9-12.2Z" />
                </svg>
                <svg data-pointer viewBox="0 0 60 90" class="absolute -top-[2.4rem] left-1/2 h-[7.5rem] w-[5rem] -ml-[2.5rem] origin-[50%_20%] overflow-visible drop-shadow-lg">
                    <path fill="#fdf6e3" stroke="#0a1030" stroke-width="6" d="M30 86 7 34a25 25 0 1 1 46 0Z" />
                    <circle cx="30" cy="25" r="8" fill="#b01e2e" />
                </svg>
            </div>
        @endif

        <x-kiosk.idle />
    </main>
</x-layouts.kiosk>
