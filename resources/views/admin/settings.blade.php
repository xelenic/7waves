@php($selectedColumns = old('export.columns', $errors->any() ? [] : $settings['export']['columns']))

<x-layouts.admin title="Settings">
    <h1 class="text-2xl font-bold">Settings</h1>

    @if ($errors->any())
        <p class="rounded-lg bg-red-100 px-4 py-3 text-red-900" role="alert">Nothing was saved yet. Fix the fields marked in red and save again.</p>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <section id="export" class="flex scroll-mt-8 flex-col gap-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-bold">Leads CSV export</h2>
                <p class="text-slate-600">What you get when you press Export CSV on the Leads page.</p>
            </div>
            <fieldset class="flex flex-col gap-2">
                <legend class="mb-2 font-semibold">Rows</legend>
                @foreach (App\Support\LeadCsv::ROWS as $value => $label)
                    <label class="flex items-center gap-3">
                        <input type="radio" name="export[rows]" value="{{ $value }}" @checked(old('export.rows', $settings['export']['rows']) === $value) class="size-4 accent-night">
                        {{ $label }}
                    </label>
                @endforeach
            </fieldset>
            <fieldset class="flex flex-col gap-2">
                <legend class="mb-2 font-semibold">Columns</legend>
                <div class="flex flex-wrap gap-x-8 gap-y-2">
                    @foreach (App\Support\LeadCsv::COLUMNS as $value => $label)
                        <label class="flex items-center gap-3">
                            <input type="checkbox" name="export[columns][]" value="{{ $value }}" @checked(in_array($value, $selectedColumns, true)) class="size-4 accent-night">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('export.columns')
                    <p class="text-red-700" role="alert">{{ $message }}</p>
                @enderror
            </fieldset>
        </section>

        <section class="flex flex-col gap-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-bold">Kiosk QR codes</h2>
                <p class="text-slate-600">Paste the full link to each page. Guests do not see a QR code for an empty link.</p>
            </div>
            <div class="grid gap-5 md:grid-cols-2">
                <x-admin.field label="Google Maps review" name="review_url" type="url" :value="$settings['review_url']" placeholder="https://" />
                @foreach ($settings['social_urls'] as $network => $url)
                    <x-admin.field :label="$network" name="social_urls[{{ $network }}]" type="url" :value="$url" placeholder="https://" />
                @endforeach
            </div>
        </section>

        <section id="wheel" class="flex scroll-mt-8 flex-col gap-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-bold">Prize wheel</h2>
                <p class="text-slate-600">A slice with twice the chance comes up twice as often, but every slice looks the same size to guests. A chance of 0 keeps a slice on the wheel without it ever coming up. A prize leaves the wheel when its limit is reached. Clear a name to remove that slice.</p>
            </div>
            <fieldset class="flex flex-wrap gap-x-8 gap-y-2">
                <legend class="mb-2 font-semibold">Wheel kiosk</legend>
                @foreach ([1 => 'Open', 0 => 'Closed'] as $value => $label)
                    <label class="flex items-center gap-3">
                        <input type="radio" name="wheel[is_open]" value="{{ $value }}" @checked((int) old('wheel.is_open', $settings['wheel']['is_open']) === $value) class="size-4 accent-night">
                        {{ $label }}
                    </label>
                @endforeach
            </fieldset>
            <div class="overflow-x-auto">
                <table class="w-full min-w-2xl text-left">
                    <thead class="text-sm text-slate-600">
                        <tr>
                            <th class="pr-3 pb-2 font-semibold">Name on the wheel</th>
                            <th class="pr-3 pb-2 font-semibold">Type</th>
                            <th class="pr-3 pb-2 font-semibold">Chance</th>
                            <th class="pr-3 pb-2 font-semibold">Limit</th>
                            <th class="pb-2 font-semibold">Now</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($settings['wheel']['slices'] as $number => $slice)
                            @php($liveSlice = $liveSlices->firstWhere('label', $slice['label']))
                            <tr class="align-top">
                                <td class="pr-3 pb-3"><x-admin.cell label="Slice {{ $number }} name" name="wheel[slices][{{ $number }}][label]" :value="$slice['label']" maxlength="24" /></td>
                                <td class="pr-3 pb-3">
                                    <select name="wheel[slices][{{ $number }}][wins]" aria-label="Slice {{ $number }} type" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2">
                                        @foreach ([1 => 'Prize', 0 => 'No prize'] as $value => $label)
                                            <option value="{{ $value }}" @selected((int) old("wheel.slices.{$number}.wins", $slice['wins']) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="w-28 pr-3 pb-3"><x-admin.cell label="Slice {{ $number }} chance" name="wheel[slices][{{ $number }}][chance]" type="number" min="0" max="1000" :value="$slice['chance']" /></td>
                                <td class="w-32 pr-3 pb-3"><x-admin.cell label="Slice {{ $number }} limit" name="wheel[slices][{{ $number }}][stock]" type="number" min="0" :value="$slice['stock']" placeholder="No limit" /></td>
                                <td class="w-40 py-2 whitespace-nowrap text-slate-600 tabular-nums">
                                    @if ($liveSlice)
                                        {{ Number::percentage($liveSlices->sum('chance') > 0 ? $liveSlice['chance'] / $liveSlices->sum('chance') * 100 : 0, maxPrecision: 1) }}@if ($slice['wins']), {{ $wonCounts->get($slice['label'], 0) }} won @endif
                                    @elseif (filled($slice['label']))
                                        Limit reached
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <fieldset class="flex flex-col gap-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200" @disabled($hasDrawn)>
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-bold">Campaign</h2>
                <p class="text-slate-600">{{ $hasDrawn ? 'Locked because the winners have been drawn.' : 'The real draw unlocks as soon as entries close. These settings lock once winners are drawn.' }}</p>
            </div>
            <div class="grid gap-5 md:grid-cols-3">
                <x-admin.field label="Entries open" name="opens_at" type="datetime-local" :value="$opensAt->format('Y-m-d\TH:i')" required />
                <x-admin.field label="Entries close" name="closes_at" type="datetime-local" :value="$closesAt->format('Y-m-d\TH:i')" required />
                <x-admin.field label="Minimum bill (LKR)" name="minimum_bill" type="number" min="1" :value="$settings['minimum_bill']" required />
            </div>
            <div class="grid gap-5 md:grid-cols-2">
                @foreach ($settings['prizes'] as $place => $prize)
                    <x-admin.field label="{{ Number::ordinal($place) }} prize" name="prizes[{{ $place }}]" :value="$prize" maxlength="60" required />
                @endforeach
            </div>
        </fieldset>

        <button class="cursor-pointer self-start rounded-lg bg-night px-6 py-3 font-semibold text-white">Save settings</button>
    </form>
</x-layouts.admin>
