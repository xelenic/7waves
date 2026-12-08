<?php

namespace App\Models;

use Database\Factories\SpinFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One turn on the prize wheel. The prize is null when the guest landed on a slice without one.
 */
#[Fillable(['entry_id', 'prize', 'claimed_at'])]
class Spin extends Model
{
    /** @use HasFactory<SpinFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Entry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class);
    }

    /**
     * A WhatsApp link that opens a chat with the guest and the message already written.
     */
    public function whatsappUrl(): string
    {
        $message = implode("\n\n", [
            "Hi {$this->entry->name}! 🎉",
            "You won this on the Seven Waves prize wheel: {$this->prize}.",
            "To claim it, please show us bill {$this->entry->bill_number}.",
        ]);

        return "https://wa.me/{$this->entry->whatsapp}?text=".rawurlencode($message);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'claimed_at' => 'datetime',
        ];
    }
}
