<?php

use App\Models\Entry;
use App\Models\User;

it('exports one row per guest by default', function () {
    $this->travelTo('2026-12-20 10:00:00');
    Entry::factory()->create(['name' => 'Nimal', 'whatsapp' => '94771234567', 'bill_number' => 'SW-1', 'created_at' => '2026-12-05 19:30:00']);
    Entry::factory()->create(['name' => 'Nimal Perera', 'whatsapp' => '94771234567', 'bill_number' => 'SW-2', 'created_at' => '2026-12-12 20:15:00']);

    $response = $this->actingAs(User::factory()->create())->get('/admin/leads.csv');

    $response->assertDownload('seven-waves-leads-2026-12-20.csv');
    expect($response->streamedContent())->toBe(
        "\u{FEFF}Name,WhatsApp,Entries,\"Bill numbers\",\"Last entry\"\n".
        "\"Nimal Perera\",94771234567,2,\"SW-2 SW-1\",\"2026-12-12 20:15\"\n"
    );
});

it('exports the rows and columns chosen in settings', function () {
    config(['kiosk.export' => ['rows' => 'entry', 'columns' => ['bill_numbers', 'name']]]);
    Entry::factory()->create(['name' => 'Nimal', 'whatsapp' => '94771234567', 'bill_number' => 'SW-1', 'created_at' => '2026-12-05 19:30:00']);
    Entry::factory()->create(['name' => 'Nimal', 'whatsapp' => '94771234567', 'bill_number' => 'SW-2', 'created_at' => '2026-12-12 20:15:00']);

    $response = $this->actingAs(User::factory()->create())->get('/admin/leads.csv');

    expect($response->streamedContent())->toBe("\u{FEFF}Name,\"Bill numbers\"\nNimal,SW-2\nNimal,SW-1\n");
});

it('exports only the leads that match the filters', function () {
    Entry::factory()->create(['name' => 'Nimal', 'created_at' => '2026-12-10 19:00:00']);
    Entry::factory()->create(['name' => 'Kamala', 'created_at' => '2026-12-12 19:00:00']);

    $response = $this->actingAs(User::factory()->create())->get('/admin/leads.csv?from=2026-12-11&to=&search=');

    expect($response->streamedContent())->toContain('Kamala')->not->toContain('Nimal');
});

it('does not export a name as a spreadsheet formula', function () {
    Entry::factory()->create(['name' => '=1+1']);

    $response = $this->actingAs(User::factory()->create())->get('/admin/leads.csv');

    expect($response->streamedContent())->toContain("\n'=1+1,");
});
