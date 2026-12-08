<?php

namespace App\Http\Requests;

use App\Models\Entry;

class StoreSpinRequest extends StoreEntryRequest
{
    /**
     * A guest who already entered the draw at the Christmas kiosk can still spin once with that bill.
     */
    public function reusableEntry(): ?Entry
    {
        return $this->entryForSameGuest()->doesntHave('spin')->first();
    }

    /**
     * Get the error messages shown to the guest on the kiosk.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'bill_number.unique' => 'This bill has already been used. Please ask our staff if that looks wrong.',
        ];
    }
}
