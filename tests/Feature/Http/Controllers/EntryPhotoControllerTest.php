<?php

use App\Models\Entry;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('stores the photo and returns a QR code', function () {
    Storage::fake();
    $entry = Entry::factory()->create();

    $response = $this->postJson("/entries/{$entry->token}/photo", ['photo' => UploadedFile::fake()->image('photo.jpg')]);

    $response->assertCreated();
    expect($response->json('qr'))->toStartWith('<svg');
    Storage::assertExists($entry->refresh()->photo_path);
});

it('replaces the earlier photo when a guest retakes it', function () {
    Storage::fake();
    $entry = Entry::factory()->withPhoto()->create();
    $earlierPath = $entry->photo_path;

    $this->postJson("/entries/{$entry->token}/photo", ['photo' => UploadedFile::fake()->image('photo.jpg')])->assertCreated();

    Storage::assertMissing($earlierPath);
    Storage::assertExists($entry->refresh()->photo_path);
});

it('rejects a file that is not a JPEG photo', function () {
    Storage::fake();
    $entry = Entry::factory()->create();

    $this->postJson("/entries/{$entry->token}/photo", ['photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('photo');

    expect($entry->refresh()->photo_path)->toBeNull();
});
