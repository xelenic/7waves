<?php

use App\Models\Entry;
use Illuminate\Support\Facades\Storage;

it('lets a guest view and download their photo without the kiosk key', function () {
    config(['kiosk.device_key' => 'secret-key']);
    Storage::fake();
    $entry = Entry::factory()->withPhoto()->create();

    $this->get("/photos/{$entry->token}")->assertOk()->assertSee('Save photo')->assertDontSee($entry->whatsapp);
    $this->get("/photos/{$entry->token}/image")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    $this->get("/photos/{$entry->token}/image?download=1")->assertDownload('seven-waves-christmas.jpg');
});

it('returns 404 when the guest skipped the photo', function () {
    $entry = Entry::factory()->create();

    $this->get("/photos/{$entry->token}")->assertNotFound();
    $this->get("/photos/{$entry->token}/image")->assertNotFound();
});

it('does not find photos by entry id', function () {
    Storage::fake();
    $entry = Entry::factory()->withPhoto()->create();

    $this->get("/photos/{$entry->id}")->assertNotFound();
});
