<?php

namespace App\Http\Requests;

use App\Models\Entry;
use App\Support\WhatsAppNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreEntryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Str::squish((string) $this->string('name')),
            'whatsapp' => filled($this->input('whatsapp'))
                ? WhatsAppNumber::normalize((string) $this->string('whatsapp')) ?? 'invalid'
                : null,
            'bill_number' => Str::of((string) $this->string('bill_number'))
                ->replaceMatches('/\s+/', '')
                ->ltrim('#')
                ->upper()
                ->toString(),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'whatsapp' => ['required', 'digits_between:8,15'],
            'bill_number' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9\/-]*$/', Rule::unique(Entry::class)->ignore($this->reusableEntry())],
        ];
    }

    /**
     * A guest who spun the prize wheel first is already in the draw, but can still take their photo.
     */
    public function reusableEntry(): ?Entry
    {
        return $this->entryForSameGuest()->has('spin')->whereNull('photo_path')->first();
    }

    /**
     * @return Builder<Entry>
     */
    protected function entryForSameGuest(): Builder
    {
        return Entry::query()
            ->where('bill_number', $this->input('bill_number'))
            ->where('whatsapp', $this->input('whatsapp'));
    }

    /**
     * Get the error messages shown to the guest on the kiosk.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter your name.',
            'name.min' => 'Enter your name.',
            'name.max' => 'Use a shorter name.',
            'whatsapp.required' => 'Enter your WhatsApp number.',
            'whatsapp.digits_between' => 'Check the number, for example 077 123 4567.',
            'bill_number.required' => 'Enter the number printed on your bill.',
            'bill_number.max' => 'Check the number printed on your bill.',
            'bill_number.regex' => 'Check the number printed on your bill.',
            'bill_number.unique' => 'This bill is already in the draw. Please ask our staff if that looks wrong.',
        ];
    }
}
