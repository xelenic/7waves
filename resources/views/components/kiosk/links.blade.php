@php
    $qrCode = fn (?string $url): ?string => filled($url) ? App\Support\QrCode::svg($url) : null;
    $reviewQr = $qrCode(config('kiosk.review_url'));
    $showMissingLinks = ! app()->isProduction();
@endphp

<div class="flex w-full flex-col gap-10">
    {{ $slot }}
    <div class="flex justify-center gap-8">
        @foreach (array_map($qrCode, config('kiosk.social_urls')) as $network => $qr)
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
    <div class="flex w-full items-center gap-10 rounded-[2.5rem] bg-cream/8 p-10 text-left">
        @if ($reviewQr)
            <div class="qr w-72 shrink-0">{!! $reviewQr !!}</div>
        @else
            <div class="grid size-72 shrink-0 place-items-center rounded-3xl border-4 border-dashed border-cream/40 text-2xl text-cream/70">Link not set</div>
        @endif
        <div class="flex flex-col gap-4">
            <h3 class="font-display text-5xl leading-tight">How was your meal?</h3>
            <p class="text-3xl leading-snug">Please scan to leave us a Google review. It means a lot to our team.</p>
            <p class="text-2xl text-cream/70">Reviews are optional and do not affect the draw.</p>
        </div>
    </div>
@endif
