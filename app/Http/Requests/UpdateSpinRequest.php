<?php

namespace App\Http\Requests;

use App\Models\Entry;
use App\Models\Spin;
use App\Support\WhatsAppNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSpinRequest extends FormRequest
{
    /**
     * Tidy what staff typed the same way the kiosk does, so edited entries match new ones.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'prize' => filled($this->input('prize')) ? $this->input('prize') : null,
            'handed_over_at' => filled($this->input('handed_over_at')) ? $this->input('handed_over_at') : null,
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
            'prize' => ['nullable', 'string', Rule::in(self::prizeOptionsFor($this->spin())->all())],
            'handed_over' => ['boolean'],
            'handed_over_at' => ['nullable', 'date', 'before_or_equal:now'],
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'whatsapp' => ['required', 'digits_between:8,15'],
            'bill_number' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9\/-]*$/', Rule::unique(Entry::class)->ignore($this->spin()->entry_id)],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->boolean('handed_over') && $this->input('prize') === null) {
                    $validator->errors()->add('handed_over', 'A spin without a prize cannot be handed over.');
                }
            },
        ];
    }

    /**
     * The prizes this spin can be given: every winning slice on the wheel, plus the prize it already has.
     *
     * @return Collection<int, string>
     */
    public static function prizeOptionsFor(Spin $spin): Collection
    {
        return collect(config('kiosk.wheel.slices'))
            ->filter(fn (array $slice): bool => filled($slice['label']) && $slice['wins'])
            ->pluck('label')
            ->push($spin->prize)
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * When the prize was handed over: the time staff entered, now if they left it empty, or null if it was not handed over.
     */
    public function handedOverAt(): ?Carbon
    {
        if (! $this->boolean('handed_over')) {
            return null;
        }

        return $this->date('handed_over_at') ?? now();
    }

    private function spin(): Spin
    {
        return $this->route('spin');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'handed_over_at' => 'hand-over time',
            'whatsapp' => 'WhatsApp number',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prize.in' => 'Choose a prize from the wheel.',
            'handed_over_at.before_or_equal' => 'The hand-over time cannot be in the future.',
            'name.required' => 'Enter the guest\'s name.',
            'name.min' => 'Enter the guest\'s name.',
            'name.max' => 'Use a shorter name.',
            'whatsapp.required' => 'Enter the guest\'s WhatsApp number.',
            'whatsapp.digits_between' => 'Check the number, for example 077 123 4567.',
            'bill_number.required' => 'Enter the bill number.',
            'bill_number.max' => 'Check the bill number.',
            'bill_number.regex' => 'Use only letters, numbers, "-" and "/".',
            'bill_number.unique' => 'Another entry already uses this bill number.',
        ];
    }
}
