@props(['label', 'name', 'value' => null])
@php($errorKey = str_replace(['][', '[', ']'], ['.', '.', ''], $name))

<input name="{{ $name }}" value="{{ old($errorKey, $value) }}" aria-label="{{ $label }}" @error($errorKey) aria-invalid="true" @enderror
    {{ $attributes->merge(['type' => 'text', 'class' => 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 aria-invalid:border-red-600']) }}>
@error($errorKey)
    <p class="mt-1 text-red-700" role="alert">{{ $message }}</p>
@enderror
