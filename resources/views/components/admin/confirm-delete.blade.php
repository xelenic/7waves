@props(['id', 'title', 'action', 'confirm' => 'Delete'])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-0 text-left text-slate-900 shadow-2xl backdrop:bg-slate-950/50">
    <div class="flex flex-col gap-5 p-6">
        <div class="flex items-start gap-4">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-red-100 text-red-700" aria-hidden="true">
                <svg viewBox="0 0 20 20" fill="currentColor" class="size-5"><path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd" /></svg>
            </span>
            <div class="flex flex-col gap-2">
                <h2 id="{{ $id }}-title" class="text-lg font-bold">{{ $title }}</h2>
                <div class="flex flex-col gap-3 text-slate-600">{{ $slot }}</div>
            </div>
        </div>
        <form method="POST" action="{{ $action }}" class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            @csrf
            @method('DELETE')
            <button type="button" data-dialog-close autofocus class="cursor-pointer rounded-lg bg-white px-4 py-2 font-semibold ring-1 ring-slate-300 ring-inset hover:bg-slate-50">Cancel</button>
            <button class="cursor-pointer rounded-lg bg-red-700 px-4 py-2 font-semibold text-white hover:bg-red-800">{{ $confirm }}</button>
        </form>
    </div>
</dialog>
