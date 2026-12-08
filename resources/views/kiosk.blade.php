@php
    $topPrize = config('kiosk.prizes')[1];
    $winnerCount = count(config('kiosk.prizes'));
    $minimumBill = 'LKR '.number_format(config('kiosk.minimum_bill'));
    $showMissingLinks = ! app()->isProduction();
@endphp

<x-layouts.kiosk title="Seven Waves Christmas">
    <x-slot:head>
        @vite(['resources/css/kiosk.css', 'resources/js/kiosk.js'])
    </x-slot:head>

    <main id="kiosk" data-current="welcome" data-entries-url="{{ route('entries.store', absolute: false) }}"
        class="fixed inset-0 m-auto h-[120rem] w-[67.5rem] overflow-hidden">
        <canvas id="tree" class="tree absolute inset-x-0 top-[30rem] h-[58rem] w-full" aria-hidden="true"></canvas>

        {{-- Step 1: welcome --}}
        <section class="screen justify-between text-center" data-screen="welcome">
            <div class="flex flex-col items-center gap-9">
                <img src="{{ asset('images/logo.png') }}" alt="Seven Waves Restaurant" class="h-52">
                <h1 class="font-script text-[9.5rem] leading-none text-gold">Merry Christmas</h1>
            </div>

            <div class="flex w-full flex-col items-center gap-9">
                @if ($isOpen)
                    <div class="flex flex-col gap-4">
                        <p class="font-display text-[3.6rem] leading-tight text-balance">Spend {{ $minimumBill }} or more and win a {{ $topPrize }}</p>
                        <p class="text-3xl text-cream/80">{{ $winnerCount }} winners, drawn on Christmas morning</p>
                    </div>
                    <button type="button" class="btn btn-primary w-full py-11 text-[3.5rem]" data-go="details">Enter to Game</button>
                @elseif ($hasEnded)
                    <p class="font-display pb-10 text-[3.6rem] leading-tight text-balance">Entries are closed. We message our winners on WhatsApp on Christmas morning.</p>
                @else
                    <p class="font-display pb-10 text-[3.6rem] leading-tight text-balance">Our Christmas draw opens soon.</p>
                @endif
            </div>
        </section>

        {{-- Step 2: guest details --}}
        <x-kiosk.details note="Seven Waves will use your number to contact you about this draw and our offers." />

        {{-- Step 3: photo --}}
        <section class="screen gap-9" data-screen="photo" hidden>
            <div id="photo-capture" class="flex w-full grow flex-col items-center justify-between gap-10">
                <div class="flex flex-col items-center gap-9">
                    <img src="{{ asset('images/logo.png') }}" alt="" class="h-60">
                    <h2 class="font-display text-6xl">Smile for your Christmas photo</h2>
                </div>
                <div class="relative aspect-[96/85] w-full overflow-hidden rounded-[2.5rem] bg-black/40 shadow-[0_0_0_0.4rem_var(--color-gold)]">
                    <video id="camera" class="size-full -scale-x-100 object-cover" autoplay playsinline muted></video>
                    <p id="countdown" class="countdown absolute inset-0 grid place-items-center font-display text-[22rem] leading-none text-cream" hidden></p>
                    <p id="camera-error" class="absolute inset-0 grid place-items-center p-16 text-center text-4xl leading-snug" hidden>The camera is not available right now. You can carry on without a photo.</p>
                </div>
                <div class="flex w-full gap-6">
                    <button type="button" class="btn btn-quiet" data-go="follow">Skip photo</button>
                    <button type="button" id="take-photo" class="btn btn-primary grow" disabled>Take photo</button>
                </div>
            </div>

            <div id="photo-result" class="flex w-full grow flex-col items-center justify-between gap-8" hidden>
                <img id="photo-preview" alt="Your Christmas photo" class="h-[74rem] rounded-2xl border-[0.75rem] border-cream">
                <div class="flex items-center gap-10">
                    <div id="photo-qr" class="qr size-72 shrink-0"></div>
                    <div class="flex max-w-[28rem] flex-col gap-3">
                        <p id="photo-status" class="font-display text-5xl leading-tight" role="status"></p>
                        <p class="text-3xl text-cream/80">Share it with <strong class="text-gold">#sevenwaves</strong></p>
                    </div>
                </div>
                <div class="flex w-full gap-6">
                    <button type="button" id="retake-photo" class="btn btn-quiet">Retake</button>
                    <button type="button" class="btn btn-primary grow" data-go="follow">Continue</button>
                </div>
            </div>
        </section>

        {{-- Step 4: review and follow --}}
        <section class="screen justify-between gap-10" data-screen="follow" hidden>
            <img src="{{ asset('images/logo.png') }}" alt="" class="h-56">

            <div class="flex w-full flex-col gap-10">
                <div class="flex flex-col gap-4 text-center">
                    <h2 class="font-display text-6xl">Follow Seven Waves</h2>
                    <p class="text-3xl text-cream/80">Winners must follow at least one page to claim a prize.</p>
                </div>
                <div class="flex justify-center gap-8">
                    @foreach ($socialQrs as $network => $qr)
                        @if ($qr || $showMissingLinks)
                            <div class="flex w-[17.5rem] flex-col items-center gap-5">
                                @if ($qr)
                                    <div class="qr w-full">{!! $qr !!}</div>
                                @else
                                    <div class="grid aspect-square w-full place-items-center rounded-3xl border-4 border-dashed border-cream/40 text-2xl text-cream/70">Link not set</div>
                                @endif
                                <p class="text-3xl font-semibold">{{ $network }}</p>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            @if ($reviewQr || $showMissingLinks)
                <div class="flex w-full items-center gap-10 rounded-[2.5rem] bg-cream/8 p-10">
                    @if ($reviewQr)
                        <div class="qr w-72 shrink-0">{!! $reviewQr !!}</div>
                    @else
                        <div class="grid size-72 shrink-0 place-items-center rounded-3xl border-4 border-dashed border-cream/40 text-2xl text-cream/70">Link not set</div>
                    @endif
                    <div class="flex flex-col gap-4">
                        <h3 class="font-display text-5xl leading-tight">How was your meal?</h3>
                        <p class="text-3xl leading-snug">Scan to leave a Google Maps review.</p>
                        <p class="text-2xl text-cream/70">Reviews are optional and do not affect the draw.</p>
                    </div>
                </div>
            @endif

            <button type="button" class="btn btn-primary w-full" data-go="done">Finish</button>
        </section>

        {{-- Step 5: confirmation --}}
        <section class="screen justify-between text-center" data-screen="done" hidden>
            <div class="flex flex-col items-center gap-8">
                <img src="{{ asset('images/logo.png') }}" alt="" class="h-44">
                <h2 class="flex flex-col gap-4">
                    <span class="font-script text-[8.5rem] leading-none text-gold">Congratulations!</span>
                    <span class="font-display text-[3.6rem] leading-tight">You are in the competition</span>
                </h2>
            </div>
            <div class="flex w-full flex-col items-center gap-9">
                <p class="text-4xl leading-snug text-balance">Good luck, <span id="guest-name"></span>. We draw {{ $winnerCount }} winners on the morning of 25 December and message them on WhatsApp.</p>
                <button type="button" class="btn btn-quiet w-full" data-go="welcome">Done</button>
            </div>
        </section>

        <x-kiosk.idle />
    </main>
</x-layouts.kiosk>
