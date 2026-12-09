@props(['spin'])

<dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-900 ring-1 ring-slate-200">
    <dt class="text-slate-600">Guest</dt>
    <dd class="font-semibold">{{ $spin->entry->name }}</dd>
    <dt class="text-slate-600">Bill</dt>
    <dd>{{ $spin->entry->bill_number }}</dd>
    <dt class="text-slate-600">Prize</dt>
    <dd>{{ $spin->prize ?? 'No prize' }}{{ $spin->claimed_at ? ', handed over '.$spin->claimed_at->format('j M, g:i a') : '' }}</dd>
</dl>
