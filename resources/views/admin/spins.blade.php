<x-layouts.admin title="Prize wheel">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold">Prize wheel</h1>
            <p class="text-slate-600">{{ number_format($totalSpins) }} {{ Str::plural('spin', $totalSpins) }}, {{ number_format($totalPrizes) }} {{ Str::plural('prize', $totalPrizes) }} won, {{ number_format($totalClaimed) }} handed over. Check the bill before you hand over a prize.</p>
        </div>
        <a href="{{ route('admin.settings.edit') }}#wheel" class="py-2 text-slate-600 underline">Wheel settings</a>
    </div>

    <form method="GET" action="{{ route('admin.spins.index') }}" class="flex flex-wrap items-end gap-3">
        <label class="flex grow flex-col gap-1 text-sm font-semibold sm:max-w-64">
            Search
            <input type="search" name="search" value="{{ $search }}" maxlength="100" placeholder="Name, number or bill" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-base font-normal">
        </label>
        <button class="cursor-pointer rounded-lg bg-white px-4 py-2 font-semibold ring-1 ring-slate-300 ring-inset">Search</button>
        @if ($search !== '')
            <a href="{{ route('admin.spins.index') }}" class="py-2 underline">Clear</a>
        @endif
    </form>

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="w-full text-left">
            <thead class="border-b border-slate-200 text-sm text-slate-600">
                <tr>
                    <th class="px-4 py-3 font-semibold">Prize</th>
                    <th class="px-4 py-3 font-semibold">Name</th>
                    <th class="px-4 py-3 font-semibold">WhatsApp</th>
                    <th class="px-4 py-3 font-semibold">Bill number</th>
                    <th class="px-4 py-3 font-semibold">Spun</th>
                    <th class="px-4 py-3 font-semibold">Handed over</th>
                    <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($spins as $spin)
                    <tr>
                        <td @class(['px-4 py-3', 'font-semibold' => $spin->prize, 'text-slate-600' => ! $spin->prize])>{{ $spin->prize ?? 'No prize' }}</td>
                        <td class="px-4 py-3">{{ $spin->entry->name }}</td>
                        <td class="px-4 py-3 whitespace-nowrap tabular-nums"><a href="{{ $spin->prize ? $spin->whatsappUrl() : 'https://wa.me/'.$spin->entry->whatsapp }}" target="_blank" rel="noopener" class="underline">+{{ $spin->entry->whatsapp }}</a></td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $spin->entry->bill_number }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $spin->created_at->format('j M, g:i a') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($spin->prize)
                                <form method="POST" action="{{ route('admin.spins.handover.update', $spin) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="claimed" value="{{ $spin->claimed_at ? 0 : 1 }}">
                                    <button aria-pressed="{{ $spin->claimed_at ? 'true' : 'false' }}" @class(['cursor-pointer rounded-lg px-3 py-2 ring-1 ring-inset', 'bg-emerald-50 font-semibold text-emerald-900 ring-emerald-300' => $spin->claimed_at, 'ring-slate-300' => ! $spin->claimed_at])>{{ $spin->claimed_at ? '✓ '.$spin->claimed_at->format('j M, g:i a') : '○ Hand over' }}</button>
                                </form>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.spins.edit', $spin) }}" class="rounded-lg px-3 py-1.5 font-semibold ring-1 ring-slate-300 ring-inset hover:bg-slate-50">Edit<span class="sr-only"> spin for {{ $spin->entry->name }}</span></a>
                                <button type="button" data-dialog-open="delete-spin-{{ $spin->id }}" class="cursor-pointer rounded-lg px-3 py-1.5 font-semibold text-red-700 ring-1 ring-red-200 ring-inset hover:bg-red-50">Delete<span class="sr-only"> spin for {{ $spin->entry->name }}</span></button>
                            </div>
                            <x-admin.confirm-delete id="delete-spin-{{ $spin->id }}" title="Delete this spin?" :action="route('admin.spins.destroy', $spin)" confirm="Delete spin">
                                <x-admin.spin-summary :spin="$spin" />
                                <p>The guest's lead stays, so they can spin the wheel again with this bill. This cannot be undone.</p>
                            </x-admin.confirm-delete>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center text-slate-600">{{ $search === '' ? 'No spins yet. They appear here as guests use the wheel.' : 'No spins match your search.' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $spins->links() }}
</x-layouts.admin>
