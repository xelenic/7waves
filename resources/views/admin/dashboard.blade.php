@php
    $busiestDay = $dailyEntries->sortByDesc('count')->first();
    $highestCount = max(1, $busiestDay['count'] ?? 0);
@endphp

<x-layouts.admin title="Dashboard">
    <div class="flex flex-col gap-1">
        <h1 class="text-2xl font-bold">Dashboard</h1>
        <p class="text-slate-600">
            @if ($isOpen)
                Entries are open until {{ $closesAt->format('j F, g:i a') }}.
            @elseif (! $hasEnded)
                Entries open on {{ $opensAt->format('j F, g:i a') }}.
            @elseif ($hasDrawn)
                The winners have been drawn. <a href="{{ route('admin.winners.index') }}" class="underline">See the claim checklist</a>
            @else
                Entries are closed. <a href="{{ route('admin.draw.show') }}" target="_blank" class="underline">Open the draw screen</a> to pick the winners.
            @endif
        </p>
    </div>

    @if ($missingLinks !== [])
        <p class="rounded-lg bg-amber-100 px-4 py-3 text-amber-950">The kiosk has no QR code for {{ Arr::join($missingLinks, ', ', ' and ') }}. <a href="{{ route('admin.settings.edit') }}" class="font-semibold underline">Add the links in Settings</a></p>
    @endif

    <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach (['Leads' => $totalGuests, 'Entries' => $totalEntries, 'Entries today' => $entriesToday, 'Photos taken' => $totalPhotos] as $label => $value)
            <div class="flex flex-col gap-1 rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <dt class="text-slate-600">{{ $label }}</dt>
                <dd class="text-3xl font-semibold">{{ number_format($value) }}</dd>
            </div>
        @endforeach
    </dl>

    @if ($totalEntries > 0 && $dailyEntries->isNotEmpty())
        <section class="flex flex-col gap-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-bold">Entries per day</h2>
            <div class="flex h-48 border-b border-slate-300 pt-6" role="img" aria-label="Entries per day. The same numbers are in the table below.">
                @foreach ($dailyEntries as $day)
                    <div class="group relative flex min-w-0 flex-1 items-end justify-center px-px hover:bg-slate-100">
                        <div class="relative w-full max-w-6 rounded-t bg-blue-700 group-hover:bg-blue-600" style="height: {{ round($day['count'] / $highestCount * 100, 2) }}%">
                            @if ($day['count'] > 0 && $day['date']->is($busiestDay['date']))
                                <span class="absolute inset-x-0 bottom-full text-center text-sm font-semibold group-hover:invisible">{{ number_format($day['count']) }}</span>
                            @endif
                        </div>
                        <div class="pointer-events-none absolute bottom-full z-10 hidden rounded-lg bg-slate-900 px-3 py-1.5 text-sm whitespace-nowrap text-white group-hover:block">
                            <strong>{{ number_format($day['count']) }}</strong> {{ $day['date']->format('D j M') }}
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="-mt-2 flex text-center text-sm text-slate-600" aria-hidden="true">
                @foreach ($dailyEntries as $day)
                    <span class="min-w-0 flex-1 whitespace-nowrap">@if ($loop->first || $loop->last || ($loop->index % 5 === 0 && $loop->remaining >= 3)){{ $day['date']->format('j M') }}@endif</span>
                @endforeach
            </div>
            <details>
                <summary class="cursor-pointer text-slate-600">Show as a table</summary>
                <table class="mt-3 text-left tabular-nums">
                    <thead><tr><th class="pr-10 font-semibold">Day</th><th class="font-semibold">Entries</th></tr></thead>
                    <tbody>
                        @foreach ($dailyEntries as $day)
                            <tr><td class="pr-10">{{ $day['date']->format('D j M') }}</td><td>{{ number_format($day['count']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </section>
    @endif

    <section class="flex flex-col gap-3 rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-lg font-bold">Latest leads</h2>
            <a href="{{ route('admin.leads.index') }}" class="underline">View all leads</a>
        </div>
        @if ($latestEntries->isEmpty())
            <p class="text-slate-600">No leads yet. They appear here as guests use the kiosk.</p>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($latestEntries as $entry)
                    <li class="flex flex-wrap justify-between gap-x-6 py-2.5">
                        <span class="font-semibold">{{ $entry->name }}</span>
                        <span class="text-slate-600 tabular-nums">+{{ $entry->whatsapp }}, {{ $entry->created_at->format('j M, g:i a') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.admin>
