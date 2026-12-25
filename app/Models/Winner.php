<?php

namespace App\Models;

use Database\Factories\WinnerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Number;

#[Fillable(['entry_id', 'place', 'bill_verified_at', 'follow_verified_at', 'notified_at', 'disqualified_at'])]
class Winner extends Model
{
    /** @use HasFactory<WinnerFactory> */
    use HasFactory;

    /**
     * The claim checklist staff complete for each winner.
     *
     * @var array<string, string>
     */
    public const CHECKLIST = [
        'notified_at' => 'WhatsApp message sent',
        'bill_verified_at' => 'Bill checked',
        'follow_verified_at' => 'Follows two pages',
    ];

    /**
     * @return BelongsTo<Entry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class);
    }

    /**
     * Winners who still hold their place.
     *
     * @param  Builder<Winner>  $query
     */
    #[Scope]
    protected function standing(Builder $query): void
    {
        $query->whereNull('disqualified_at');
    }

    /**
     * Winners staff have started to work with: messaged, checked off or replaced.
     *
     * @param  Builder<Winner>  $query
     */
    #[Scope]
    protected function handledByStaff(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNotNull('notified_at')
            ->orWhereNotNull('bill_verified_at')
            ->orWhereNotNull('follow_verified_at')
            ->orWhereNotNull('disqualified_at'));
    }

    public function prize(): string
    {
        return config('kiosk.prizes')[$this->place];
    }

    public function canClaim(): bool
    {
        return $this->bill_verified_at !== null && $this->follow_verified_at !== null;
    }

    /**
     * A WhatsApp link that opens a chat with the winner and the message already written.
     */
    public function whatsappUrl(): string
    {
        $message = implode("\n\n", [
            "Merry Christmas {$this->entry->name}! 🎄",
            'You won '.Number::ordinal($this->place)." place in the Seven Waves Christmas draw: {$this->prize()}.",
            "To claim your prize, please show us bill {$this->entry->bill_number} and that you like or follow at least two of our pages: Instagram, TikTok or Facebook.",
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
            'bill_verified_at' => 'datetime',
            'follow_verified_at' => 'datetime',
            'notified_at' => 'datetime',
            'disqualified_at' => 'datetime',
        ];
    }
}
