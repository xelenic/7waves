<x-layouts.kiosk title="Your Seven Waves Christmas photo" mode="phone">
    <x-slot:head>
        @vite(['resources/css/kiosk.css', 'resources/js/photo.js'])
    </x-slot:head>

    <main class="mx-auto flex min-h-dvh max-w-md flex-col items-center justify-center gap-5 p-5 text-center">
        <img id="photo" src="{{ route('photos.image', $entry, absolute: false) }}" data-filename="{{ $filename }}" alt="Your Seven Waves Christmas photo" width="1080" height="1350" class="w-full rounded-2xl">
        <div class="flex w-full flex-col gap-3">
            <a href="{{ route('photos.image', [$entry, 'download' => 1], absolute: false) }}" class="rounded-xl bg-berry px-6 py-4 text-lg font-bold">Save photo</a>
            <button type="button" id="share" class="rounded-xl px-6 py-4 text-lg font-bold ring-2 ring-cream/40 ring-inset" hidden>Share</button>
        </div>
        <p class="text-cream/80">Share it with <strong class="text-gold">#sevenwaves</strong>. On an iPhone, press and hold the photo to add it to Photos.</p>
    </main>
</x-layouts.kiosk>
