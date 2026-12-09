<?php

use App\Enums\UserRole;
use App\Models\User;

test('login screen offers English Amharic and Afaan Oromoo', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('English')
        ->assertSee('Amharic')
        ->assertSee('Afaan Oromoo')
        ->assertSee('lang="en"', false);
});

test('selected locale persists on public and authenticated pages', function () {
    $this->from(route('login'))->post(route('locale.update'), ['locale' => 'am'])
        ->assertRedirect(route('login'));

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('lang="am"', false)
        ->assertSee('መግባት');

    $user = User::factory()->create(['role' => UserRole::PoliceOfficer]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('lang="am"', false)
        ->assertSee('ዳሽቦርድ');
});

test('incident location map strings are localized', function () {
    expect(__('Incident location map', [], 'en'))->toBe('Incident location map')
        ->and(__('Incident location map', [], 'am'))->toBe('የክስተት ቦታ ካርታ')
        ->and(__('Incident location map', [], 'om'))->toBe("Kaartaa bakka tasa'a");
});

test('unsupported locales are rejected without changing the locale', function () {
    $this->from(route('login'))->post(route('locale.update'), ['locale' => 'fr'])
        ->assertSessionHasErrors('locale');

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('lang="en"', false);
});
