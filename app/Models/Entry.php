<?php

namespace App\Models;

use App\Support\Campaign;
use App\Support\WhatsAppNumber;
use Database\Factories\EntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['name', 'whatsapp', 'bill_number', 'photo_path'])]
class Entry extends Model
{
    /** @use HasFactory<EntryFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Entry $entry): void {
            $entry->token ??= Str::random(40);
        });

        static::deleted(function (Entry $entry): void {
            if ($entry->photo_path !== null) {
                Storage::delete($entry->photo_path);
            }
        });
    }

    /**
     * @return HasOne<Winner, $this>
     */
    public function winner(): HasOne
    {
        return $this->hasOne(Winner::class);
    }

    /**
     * @return HasOne<Spin, $this>
     */
    public function spin(): HasOne
    {
        return $this->hasOne(Spin::class);
    }

    /**
     * Narrow the leads list by search text and entry date. Both dates are included.
     *
     * @param  Builder<Entry>  $query
     * @param  array{search?: string|null, from?: string|null, to?: string|null}  $filters
     */
    /**
     * Entries made while the campaign was open, which are the ones in the draw.
     *
     * @param  Builder<Entry>  $query
     */
    #[Scope]
    protected function inDraw(Builder $query): void
    {
        $query->where('created_at', '>=', Campaign::opensAt())->where('created_at', '<', Campaign::closesAt());
    }

    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(fn (Builder $query) => $query
                    ->whereAny(['name', 'whatsapp', 'bill_number'], 'like', "%{$search}%")
                    ->orWhere('whatsapp', WhatsAppNumber::normalize($search)));
            })
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query
                ->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query
                ->where('created_at', '<', Carbon::parse($to)->addDay()->startOfDay()));
    }

    public function maskedWhatsapp(): string
    {
        return WhatsAppNumber::mask($this->whatsapp);
    }
}
