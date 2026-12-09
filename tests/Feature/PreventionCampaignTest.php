<?php

use App\Enums\CampaignStatus;
use App\Enums\UserRole;
use App\Models\PreventionCampaign;
use App\Models\User;

function campaignUser(UserRole $role): User
{
    return User::factory()->create(['role' => $role]);
}

function campaignPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Community safety awareness drive',
        'description' => 'Fictional prevention activity for internal testing.',
        'area' => 'Downtown District',
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(7)->toDateString(),
        'status' => CampaignStatus::Planned->value,
    ], $overrides);
}

test('guests cannot access campaign routes', function (string $method, string $routeName) {
    $this->{$method}(route($routeName))->assertRedirect(route('login'));
})->with([
    'listing' => ['get', 'campaigns.index'],
    'creation form' => ['get', 'campaigns.create'],
]);

test('an officer can create a normalized campaign', function () {
    $officer = campaignUser(UserRole::PoliceOfficer);

    $this->actingAs($officer)
        ->post(route('campaigns.store'), campaignPayload())
        ->assertRedirect();

    $campaign = PreventionCampaign::query()->firstOrFail();

    expect($campaign->area_key)->toBe('downtown district')
        ->and($campaign->created_by)->toBe($officer->getKey())
        ->and($campaign->status)->toBe(CampaignStatus::Planned);
});

test('campaign creation validates the date range', function () {
    $officer = campaignUser(UserRole::PoliceOfficer);

    $this->actingAs($officer)
        ->post(route('campaigns.store'), campaignPayload([
            'start_date' => now()->toDateString(),
            'end_date' => now()->subDay()->toDateString(),
        ]))
        ->assertSessionHasErrors('end_date');

    expect(PreventionCampaign::query()->count())->toBe(0);
});

test('a judge cannot create campaigns', function () {
    $this->actingAs(campaignUser(UserRole::Judge))
        ->post(route('campaigns.store'), campaignPayload())
        ->assertForbidden();

    expect(PreventionCampaign::query()->count())->toBe(0);
});

test('an officer can update and delete a campaign', function () {
    $officer = campaignUser(UserRole::PoliceOfficer);
    $campaign = PreventionCampaign::factory()->create();

    $this->actingAs($officer)
        ->patch(route('campaigns.update', $campaign), campaignPayload([
            'title' => 'Updated campaign title',
            'area' => 'North Harbor',
            'status' => CampaignStatus::Active->value,
        ]))
        ->assertRedirect(route('campaigns.show', $campaign));

    expect($campaign->fresh()->title)->toBe('Updated campaign title')
        ->and($campaign->fresh()->area_key)->toBe('north harbor')
        ->and($campaign->fresh()->status)->toBe(CampaignStatus::Active);

    $this->delete(route('campaigns.destroy', $campaign))
        ->assertRedirect(route('campaigns.index'));

    $this->assertModelMissing($campaign);
});
