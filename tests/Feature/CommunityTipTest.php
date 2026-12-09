<?php

use App\Enums\TipStatus;
use App\Enums\UserRole;
use App\Models\CommunityTip;
use App\Models\User;

function tipUser(UserRole $role): User
{
    return User::factory()->create(['role' => $role]);
}

test('a guest can submit a tip and receives a tracking code', function () {
    $payload = [
        'description' => 'A fictional vehicle was reported near the transit depot.',
        'location' => 'Downtown District',
        'contact' => '',
    ];

    $this->post(route('tips.store'), $payload)
        ->assertRedirect(route('tips.created'));

    $tip = CommunityTip::query()->firstOrFail();

    expect($tip->tracking_token)->not->toBeEmpty()
        ->and($tip->area_key)->toBe('downtown district')
        ->and($tip->status)->toBe(TipStatus::New);

    $this->get(route('tips.created'))
        ->assertOk()
        ->assertSee($tip->tracking_token);
});

test('a filled honeypot suppresses tip creation', function () {
    $this->post(route('tips.store'), [
        'description' => 'Automated submission.',
        'location' => 'Downtown District',
        'website' => 'https://example.test',
    ])->assertRedirect(route('tips.created'));

    expect(CommunityTip::query()->count())->toBe(0);
});

test('tip submission rejects empty required fields', function () {
    $this->from(route('tips.create'))->post(route('tips.store'), [
        'description' => '',
        'location' => '',
    ])->assertRedirect(route('tips.create'))
        ->assertSessionHasErrors([
            'description' => 'The tip description field is required.',
            'location' => 'The location field is required.',
        ]);

    expect(CommunityTip::query()->count())->toBe(0);
});

test('guests cannot access the internal tip register', function () {
    $this->get(route('tips.index'))->assertRedirect(route('login'));
});

test('the tip detail view escapes submitted content', function () {
    $tip = CommunityTip::factory()->create([
        'description' => '<script>alert("xss")</script>',
        'location' => 'Downtown District',
    ]);

    $this->actingAs(tipUser(UserRole::Administrator))
        ->get(route('tips.show', $tip))
        ->assertOk()
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee('<script>alert("xss")</script>', false);
});

test('an investigator can change tip status and the change is audited', function () {
    $investigator = tipUser(UserRole::Investigator);
    $tip = CommunityTip::factory()->create();

    $this->actingAs($investigator)
        ->patch(route('tips.update-status', $tip), [
            'status' => TipStatus::Reviewing->value,
            'note' => 'Assigned for review.',
        ])
        ->assertRedirect(route('tips.show', $tip));

    expect($tip->fresh()->status)->toBe(TipStatus::Reviewing);

    $this->assertDatabaseHas('community_tip_status_histories', [
        'tip_id' => $tip->getKey(),
        'previous_status' => TipStatus::New->value,
        'new_status' => TipStatus::Reviewing->value,
        'actor_id' => $investigator->getKey(),
        'note' => 'Assigned for review.',
    ]);
});

test('a police officer cannot change tip status', function () {
    $tip = CommunityTip::factory()->create();

    $this->actingAs(tipUser(UserRole::PoliceOfficer))
        ->patch(route('tips.update-status', $tip), ['status' => TipStatus::Closed->value])
        ->assertForbidden();

    expect($tip->fresh()->status)->toBe(TipStatus::New);
});
