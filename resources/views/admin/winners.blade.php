<x-layouts.admin title="Winners">
    <div class="flex flex-col gap-1">
        <h1 class="text-2xl font-bold">Winners</h1>
        <p class="text-slate-600">
            @if ($hasDrawn)
                This page shows full WhatsApp numbers. Keep it off the livestream.
            @elseif ($hasEnded)
                Entries are closed. Open the draw screen to pick the winners.
            @else
                The draw unlocks when entries close. Until then, the draw screen runs a rehearsal.
            @endif
        </p>
    </div>

    @if ($hasDrawn)
        <ol class="flex flex-col gap-3">
            @foreach ($prizes as $place => $prize)
                @php($winner = $standingWinners->get($place))
                <li class="flex flex-wrap items-center gap-x-6 gap-y-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                    <span class="w-12 text-xl font-bold">{{ Number::ordinal($place) }}</span>
                    @if ($winner)
                        <div class="min-w-56 grow">
                            <p class="font-semibold">{{ $winner->entry->name }} @if ($winner->canClaim()) <span class="ml-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-sm text-emerald-900">Ready to claim</span> @endif</p>
                            <p class="text-slate-600">{{ $prize }}</p>
                            <p class="text-slate-600 tabular-nums">+{{ $winner->entry->whatsapp }}, bill {{ $winner->entry->bill_number }}, {{ $winner->entry->created_at->format('j M') }}</p>
                        </div>
                        <a href="{{ $winner->whatsappUrl() }}" target="_blank" rel="noopener" class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white">Open WhatsApp</a>
                        <div class="flex flex-wrap gap-2">
                            @foreach (App\Models\Winner::CHECKLIST as $item => $label)
                                <form method="POST" action="{{ route('admin.winners.update', $winner) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="item" value="{{ $item }}">
                                    <input type="hidden" name="done" value="{{ $winner->$item ? 0 : 1 }}">
                                    <button aria-pressed="{{ $winner->$item ? 'true' : 'false' }}" @class(['cursor-pointer rounded-lg px-3 py-2 ring-1 ring-inset', 'bg-emerald-50 font-semibold text-emerald-900 ring-emerald-300' => $winner->$item, 'ring-slate-300' => ! $winner->$item])>{{ $winner->$item ? '✓' : '○' }} {{ $label }}</button>
                                </form>
                            @endforeach
                        </div>
                        <details class="group">
                            <summary class="cursor-pointer list-none text-slate-600 underline group-open:hidden">Cannot claim</summary>
                            <form method="POST" action="{{ route('admin.winners.replacement.store', $winner) }}">
                                @csrf
                                <button class="cursor-pointer rounded-lg bg-red-700 px-3 py-2 font-semibold text-white">Disqualify and draw a backup</button>
                            </form>
                        </details>
                    @else
                        <p class="text-slate-600">{{ $prize }}: not enough entries to draw a winner</p>
                    @endif
                </li>
            @endforeach
        </ol>

        @if ($disqualifiedWinners->isNotEmpty())
            <section class="flex flex-col gap-2">
                <h2 class="text-lg font-bold">Disqualified</h2>
                <ul class="text-slate-600">
                    @foreach ($disqualifiedWinners as $winner)
                        <li>{{ Number::ordinal($winner->place) }} place: {{ $winner->entry->name }}, bill {{ $winner->entry->bill_number }}, {{ $winner->disqualified_at->format('j M, g:i a') }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endif
</x-layouts.admin>
