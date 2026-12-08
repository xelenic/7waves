<?php

namespace App\Http\Requests;

use App\Models\Winner;
use App\Support\LeadCsv;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * The dates, minimum bill and prizes are left out once winners have been
     * drawn, so the terms guests entered under cannot change afterwards.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $linkRules = ['nullable', 'url:http,https', 'max:500'];
        $slices = implode(',', array_keys(config('kiosk.wheel.slices')));

        $rules = [
            'export' => ['required', 'array:rows,columns'],
            'export.rows' => ['required', Rule::in(array_keys(LeadCsv::ROWS))],
            'export.columns' => ['required', 'array'],
            'export.columns.*' => [Rule::in(array_keys(LeadCsv::COLUMNS))],
            'review_url' => ['present', ...$linkRules],
            'social_urls' => ['required', 'array:Instagram,TikTok,Facebook', 'required_array_keys:Instagram,TikTok,Facebook'],
            'social_urls.*' => $linkRules,
            'wheel' => ['required', 'array:is_open,slices'],
            'wheel.is_open' => ['required', 'boolean'],
            'wheel.slices' => ['required', "array:{$slices}", "required_array_keys:{$slices}"],
            'wheel.slices.*' => ['array:label,wins,chance,stock', 'required_array_keys:label,wins,chance,stock'],
            'wheel.slices.*.label' => ['nullable', 'string', 'max:24', 'distinct:ignore_case'],
            'wheel.slices.*.wins' => ['required', 'boolean'],
            'wheel.slices.*.chance' => ['nullable', 'required_with:wheel.slices.*.label', 'integer', 'min:1', 'max:1000'],
            'wheel.slices.*.stock' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];

        if (Winner::query()->exists()) {
            return $rules;
        }

        $places = implode(',', array_keys(config('kiosk.prizes')));

        return [
            ...$rules,
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after:opens_at'],
            'minimum_bill' => ['required', 'integer', 'min:1', 'max:1000000'],
            'prizes' => ['required', "array:{$places}", "required_array_keys:{$places}"],
            'prizes.*' => ['required', 'string', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'export.columns.required' => 'Choose at least one column for the CSV.',
            'review_url.url' => 'Paste the full Google review link, starting with https://',
            'social_urls.*.url' => 'Paste the full page link, starting with https://',
            'wheel.slices.*.label.max' => 'Keep this under 25 characters so it fits on the wheel.',
            'wheel.slices.*.label.distinct' => 'Give every slice a different name.',
            'wheel.slices.*.chance.*' => 'Enter a whole number from 1 to 1000.',
            'wheel.slices.*.stock.*' => 'Enter a whole number, or leave it empty for no limit.',
            'closes_at.after' => 'Entries must close after they open.',
            'prizes.*.required' => 'Every place needs a prize.',
            'prizes.*.max' => 'Keep each prize under 60 characters so it fits on the kiosk.',
        ];
    }
}
