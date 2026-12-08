<x-layouts.admin title="Leads">
    <div class="flex flex-col gap-1">
        <h1 class="text-2xl font-bold">Leads</h1>
        <p class="text-slate-600">{{ number_format($totalGuests) }} {{ Str::plural('guest', $totalGuests) }}, {{ number_format($entries->total()) }} {{ Str::plural('entry', $entries->total()) }}{{ $filters === [] ? '' : ' matching your filters' }}</p>
    </div>

    <form method="GET" action="{{ route('admin.leads.index') }}" class="flex flex-wrap items-end gap-3">
        <label class="flex flex-col gap-1 text-sm font-semibold">
            From
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-base font-normal">
        </label>
        <label class="flex flex-col gap-1 text-sm font-semibold">
            To
            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-base font-normal">
        </label>
        <label class="flex grow flex-col gap-1 text-sm font-semibold sm:max-w-64">
            Search
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="100" placeholder="Name, number or bill" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-base font-normal">
        </label>
        <button class="cursor-pointer rounded-lg bg-white px-4 py-2 font-semibold ring-1 ring-slate-300 ring-inset">Filter</button>
        @if ($filters !== [])
            <a href="{{ route('admin.leads.index') }}" class="py-2 underline">Clear</a>
        @endif
        <div class="flex items-center gap-4 sm:ml-auto">
            <a href="{{ route('admin.settings.edit') }}#export" class="py-2 text-slate-600 underline">CSV settings</a>
            <button formaction="{{ route('admin.leads.export') }}" class="cursor-pointer rounded-lg bg-night px-4 py-2 font-semibold text-white">Export CSV</button>
        </div>
    </form>
    @if ($errors->any())
        <p class="text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="w-full text-left">
            <thead class="border-b border-slate-200 text-sm text-slate-600">
                <tr>
                    <th class="px-4 py-3 font-semibold">Name</th>
                    <th class="px-4 py-3 font-semibold">WhatsApp</th>
                    <th class="px-4 py-3 font-semibold">Bill number</th>
                    <th class="px-4 py-3 font-semibold">Entered</th>
                    <th class="px-4 py-3 font-semibold">Photo</th>
                    <th class="px-4 py-3"><span class="sr-only">Delete</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($entries as $entry)
                    <tr>
                        <td class="px-4 py-3 font-semibold">{{ $entry->name }}</td>
                        <td class="px-4 py-3 whitespace-nowrap tabular-nums"><a href="https://wa.me/{{ $entry->whatsapp }}" target="_blank" rel="noopener" class="underline">+{{ $entry->whatsapp }}</a></td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $entry->bill_number }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $entry->created_at->format('j M, g:i a') }}</td>
                        <td class="px-4 py-3">
                            @if ($entry->photo_path)
                                <a href="{{ route('photos.show', $entry) }}" target="_blank" class="underline">View</a>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if ($entry->winner)
                                <span class="text-sm text-slate-600">Drawn</span>
                            @else
                                <details class="group inline-block">
                                    <summary class="cursor-pointer list-none text-slate-600 underline group-open:hidden">Delete</summary>
                                    <form method="POST" action="{{ route('admin.leads.destroy', $entry) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="cursor-pointer rounded-lg bg-red-700 px-3 py-1.5 font-semibold text-white">Delete for good</button>
                                    </form>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-slate-600">{{ $filters === [] ? 'No leads yet. They appear here as guests use the kiosk.' : 'No leads match your filters.' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $entries->links() }}
</x-layouts.admin>
