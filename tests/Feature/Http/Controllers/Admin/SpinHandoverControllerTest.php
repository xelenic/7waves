<?php

use App\Models\Spin;
use App\Models\User;

it('marks a prize as handed over and back', function () {
    $this->freezeSecond();
    $spin = Spin::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->patch("/admin/spins/{$spin->id}/handover", ['claimed' => 1])->assertRedirect();
    expect($spin->refresh()->claimed_at)->toEqual(now());

    $this->patch("/admin/spins/{$spin->id}/handover", ['claimed' => 0])->assertRedirect();
    expect($spin->refresh()->claimed_at)->toBeNull();
});

it('returns 404 when handing over a spin without a prize', function () {
    $spin = Spin::factory()->withoutPrize()->create();

    $this->actingAs(User::factory()->create())->patch("/admin/spins/{$spin->id}/handover", ['claimed' => 1])->assertNotFound();
});
