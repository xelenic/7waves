@php
    $awards = collect(config('kiosk.prizes'))
        ->chunkWhile(fn (string $prize, int $place, $sharedPlaces): bool => $prize === $sharedPlaces->last())
        ->map(fn ($sharedPlaces): array => ['places' => $sharedPlaces->keys(), 'label' => $sharedPlaces->first()]);
    $isCompact = $awards->count() > 4 || $awards->contains(fn (array $award): bool => mb_strlen($award['label']) > 40);
@endphp

{{-- The Christmas draw prizes, each place on a numbered bauble. Places that share a prize share one card. --}}
<ul @class(['awards', 'awards-compact' => $isCompact]) style="--prizes: {{ $awards->count() }}">
    @foreach ($awards as $award)
        <li @class(['award', 'award-shared' => $award['places']->count() > 1]) data-place="{{ $award['places']->first() }}" style="--index: {{ $loop->index }}">
            <span class="flex gap-[0.5rem]" aria-hidden="true">
                @foreach ($award['places'] as $place)
                    <b class="bauble" data-place="{{ $place }}">{{ $place }}</b>
                @endforeach
            </span>
            <span class="award-text">
                <span class="award-place">{{ $award['places']->only([0, $award['places']->count() - 1])->map(fn (int $place): string => Number::ordinal($place))->join(' to ') }} place</span>
                <span class="award-label">{{ $award['label'] }}</span>
            </span>
        </li>
    @endforeach
</ul>
