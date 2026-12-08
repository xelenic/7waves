<?php

namespace App\Support;

use App\Models\Entry;
use Illuminate\Support\Collection;

class LeadCsv
{
    /**
     * @var array<string, string>
     */
    public const ROWS = [
        'guest' => 'One row per guest',
        'entry' => 'One row per entry',
    ];

    /**
     * @var array<string, string>
     */
    public const COLUMNS = [
        'name' => 'Name',
        'whatsapp' => 'WhatsApp',
        'entries' => 'Entries',
        'bill_numbers' => 'Bill numbers',
        'last_entry' => 'Last entry',
    ];

    /**
     * Write the leads to a stream, using the rows and columns chosen in Settings.
     *
     * @param  resource  $stream
     * @param  Collection<int, Entry>  $entries  newest first, so a guest keeps the last name they gave
     */
    public static function write($stream, Collection $entries): void
    {
        $columns = array_intersect_key(self::COLUMNS, array_flip(config('kiosk.export.columns')));
        $rows = $entries->groupBy(config('kiosk.export.rows') === 'entry' ? 'id' : 'whatsapp');

        // Excel needs the byte order mark to read Sinhala and Tamil names correctly.
        fwrite($stream, "\u{FEFF}");
        fputcsv($stream, array_values($columns), escape: '');

        foreach ($rows as $rowEntries) {
            $latestEntry = $rowEntries->first();

            $values = [
                'name' => self::withoutFormula($latestEntry->name),
                'whatsapp' => $latestEntry->whatsapp,
                'entries' => $rowEntries->count(),
                'bill_numbers' => $rowEntries->implode('bill_number', ' '),
                'last_entry' => $latestEntry->created_at->format('Y-m-d H:i'),
            ];

            fputcsv($stream, array_values(array_intersect_key($values, $columns)), escape: '');
        }
    }

    /**
     * Stop spreadsheets from running a guest's name as a formula.
     */
    private static function withoutFormula(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
    }
}
