<x-layouts.kiosk title="Christmas draw" mode="draw">
    <x-slot:head>
        @vite(['resources/css/kiosk.css', 'resources/js/draw.js'])
    </x-slot:head>

    <main id="draw" data-draw-url="{{ route('admin.draw.store', absolute: false) }}" @if ($alreadyDrawn) data-already-drawn @endif
        class="grid h-dvh grid-rows-[1fr_auto] gap-8 overflow-hidden p-12 landscape:grid-cols-[1fr_46rem] landscape:grid-rows-1 landscape:gap-12">
        <section class="relative flex min-h-0 flex-col items-center justify-between gap-6 text-center">
            <canvas id="tree" class="absolute inset-x-0 bottom-0 -z-10 h-3/4 w-full opacity-45" aria-hidden="true"></canvas>

            <div class="flex flex-col items-center gap-4">
                <img src="{{ asset('images/logo.png') }}" alt="Seven Waves Restaurant" class="h-48">
                <h1 class="font-script text-8xl leading-none text-gold">Christmas Draw</h1>
                @if ($isRehearsal)
                    <p class="rounded-full bg-berry px-8 py-2 text-2xl font-semibold">Rehearsal with sample names. Nothing is saved.</p>
                @endif
            </div>

            <div class="flex flex-col items-center gap-4" aria-live="polite">
                <p id="reveal-place" class="text-4xl font-semibold text-gold"></p>
                <p id="reveal-name" class="font-display text-8xl leading-tight text-balance">{{ count($prizes) }} winners</p>
                <p id="reveal-whatsapp" class="text-4xl tabular-nums"></p>
                <p id="reveal-bill" class="text-3xl font-semibold text-gold"></p>
                <p id="reveal-prize" class="text-4xl text-cream/85"></p>
            </div>

            <div class="flex flex-col items-center gap-5">
                <p id="draw-error" class="text-2xl font-semibold text-[#ffb4ab]" role="alert" hidden></p>
                <div class="flex gap-6">
                    <button type="button" id="reveal-next" class="btn btn-primary">Start the draw</button>
                    <button type="button" id="reveal-all" class="btn btn-quiet" @if (! $alreadyDrawn) hidden @endif>Show all winners</button>
                </div>
            </div>
        </section>

        <ol class="flex min-h-0 flex-col justify-center gap-2.5">
            @foreach ($prizes as $place => $prize)
                <li data-place="{{ $place }}" data-label="{{ Number::ordinal($place) }}" data-prize="{{ $prize }}"
                    class="flex items-center gap-6 rounded-2xl bg-cream/8 px-7 py-2.5 data-revealed:bg-cream/16">
                    <span class="w-20 shrink-0 font-display text-4xl text-gold">{{ Number::ordinal($place) }}</span>
                    <span class="flex min-w-0 grow flex-col">
                        <span data-name class="truncate text-2xl font-semibold">&nbsp;</span>
                        <span class="truncate text-xl text-cream/75">{{ $prize }}</span>
                    </span>
                    <span class="flex shrink-0 flex-col items-end">
                        <span data-whatsapp class="text-xl tabular-nums"></span>
                        <span data-bill class="max-w-60 truncate text-lg text-cream/75"></span>
                    </span>
                </li>
            @endforeach
        </ol>

        <x-kiosk.fullscreen />
    </main>
</x-layouts.kiosk>
