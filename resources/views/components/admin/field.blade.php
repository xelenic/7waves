@props(['label', 'name', 'value' => null])
@php($errorKey = str_replace(['[', ']'], ['.', ''], $name))

<label class="flex flex-col gap-1.5 font-semibold">
    {{ $label }}
    <input name="{{ $name }}" value="{{ old($errorKey, $value) }}" @error($errorKey) aria-invalid="true" @enderror
        {{ $attributes->merge(['type' => 'text', 'class' => 'rounded-lg border border-slate-300 bg-white px-3 py-2 font-normal disabled:bg-slate-100 disabled:text-slate-600 aria-invalid:border-red-600']) }}>
    @error($errorKey)
        <span class="font-normal text-red-700" role="alert">{{ $message }}</span>
    @enderror
</label>
