@php($isHandedOver = (bool) old('handed_over', $spin->claimed_at !== null))

<x-layouts.admin title="Edit spin">
    <div class="flex flex-col gap-2">
        <a href="{{ route('admin.spins.index') }}" class="self-start text-slate-600 underline">← Prize wheel</a>
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold">Edit spin</h1>
                <p class="text-slate-600">{{ $spin->entry->name }} spun the wheel on {{ $spin->created_at->format('j M Y \a\t g:i a') }}.</p>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <p class="rounded-lg bg-red-100 px-4 py-3 text-red-900" role="alert">Nothing was saved yet. Fix the fields marked in red and save again.</p>
    @endif

    <form method="POST" action="{{ route('admin.spins.update', $spin) }}" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <section class="flex flex-col gap-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-bold">Prize</h2>
                <p class="text-slate-600">Correct the prize if the wheel result was recorded wrongly. The list shows every winning slice in Wheel settings.</p>
            </div>
            <div class="grid gap-5 md:grid-cols-2">
                <label class="flex flex-col gap-1.5 font-semibold">
                    Prize won
                    <select name="prize" @error('prize') aria-invalid="true" @enderror class="rounded-lg border border-slate-300 bg-white px-3 py-2 font-normal aria-invalid:border-red-600">
                        <option value="" @selected(old('prize', $spin->prize) === null)>No prize</option>
                        @foreach ($prizes as $prize)
                            <option value="{{ $prize }}" @selected(old('prize', $spin->prize) === $prize)>{{ $prize }}</option>
                        @endforeach
                    </select>
                    @error('prize')
                        <span class="font-normal text-red-700" role="alert">{{ $message }}</span>
                    @enderror
                </label>
                <div class="flex flex-col gap-1.5">
                    <input type="hidden" name="handed_over" value="0">
                    <label class="flex items-center gap-3 font-semibold">
                        <input type="checkbox" name="handed_over" value="1" @checked($isHandedOver) class="size-4 accent-night">
                        Prize handed over
                    </label>
                    @error('handed_over')
                        <span class="text-red-700" role="alert">{{ $message }}</span>
                    @enderror
                    <x-admin.field label="Handed over at" name="handed_over_at" type="datetime-local" :max="now()->format('Y-m-d\TH:i')" :value="$spin->claimed_at?->format('Y-m-d\TH:i')" />
                    <p class="text-sm text-slate-600">Leave the time empty to use the current time.</p>
                </div>
            </div>
        </section>

        <section class="flex flex-col gap-5 rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-bold">Guest</h2>
                <p class="text-slate-600">These details also belong to the guest's lead{{ $spin->entry->winner ? ' and their Christmas draw win' : '' }}, so a change shows there too.</p>
            </div>
            <div class="grid gap-5 md:grid-cols-3">
                <x-admin.field label="Name" name="name" :value="$spin->entry->name" required maxlength="60" autocomplete="off" />
                <x-admin.field label="WhatsApp" name="whatsapp" type="tel" :value="'+'.$spin->entry->whatsapp" required autocomplete="off" />
                <x-admin.field label="Bill number" name="bill_number" :value="$spin->entry->bill_number" required maxlength="30" autocomplete="off" />
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <button class="cursor-pointer rounded-lg bg-night px-6 py-3 font-semibold text-white">Save changes</button>
            <a href="{{ route('admin.spins.index') }}" class="rounded-lg px-4 py-3 font-semibold text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>

    <section class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-white p-6 shadow-sm ring-1 ring-red-200">
        <div class="flex flex-col gap-1">
            <h2 class="text-lg font-bold text-red-800">Delete this spin</h2>
            <p class="text-slate-600">Removes the spin for good. The guest's lead stays, so they can spin the wheel again with this bill.</p>
        </div>
        <button type="button" data-dialog-open="delete-spin" class="cursor-pointer rounded-lg px-4 py-2 font-semibold text-red-700 ring-1 ring-red-300 ring-inset hover:bg-red-50">Delete spin</button>
    </section>

    <x-admin.confirm-delete id="delete-spin" title="Delete this spin?" :action="route('admin.spins.destroy', $spin)" confirm="Delete spin">
        <x-admin.spin-summary :spin="$spin" />
        <p>This cannot be undone.</p>
    </x-admin.confirm-delete>
</x-layouts.admin>
