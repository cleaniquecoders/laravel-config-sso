<?php

use CleaniqueCoders\ConfigSso\Livewire\SsoProviders;
use CleaniqueCoders\ConfigSso\Models\SsoProvider;
use Livewire\Livewire;

it('creates a provider through the livewire component', function () {
    Livewire::test(SsoProviders::class)
        ->call('openCreateModal')
        ->set('name', 'Company Google')
        ->set('driver', 'google')
        ->set('client_id', 'client-id')
        ->set('client_secret', 'client-secret')
        ->set('is_active', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('toast');

    expect(SsoProvider::count())->toBe(1);
    expect(SsoProvider::first())
        ->name->toBe('Company Google')
        ->is_active->toBeTrue();
});

it('validates required fields', function () {
    Livewire::test(SsoProviders::class)
        ->call('save')
        ->assertHasErrors(['driver', 'client_id', 'client_secret']);
});

it('requires the driver-specific config fields to be present in the form', function () {
    Livewire::test(SsoProviders::class)
        ->set('driver', 'keycloak')
        ->assertSet('driver', 'keycloak')
        ->call('save')
        ->assertHasErrors(['client_id']);
});

it('needs only a driver, client id and secret, and names the provider after its driver', function () {
    Livewire::test(SsoProviders::class)
        ->set('driver', 'google')
        ->assertSee('Callback URL')
        ->assertDontSee('Sort Order')
        ->set('client_id', 'client-id')
        ->set('client_secret', 'client-secret')
        ->call('save')
        ->assertHasNoErrors();

    expect(SsoProvider::sole())->name->toBe('Google')->show_logo->toBeTrue();
});

it('renames a default-named provider when its driver changes, and keeps a custom name', function (string $name, string $expected) {
    $provider = SsoProvider::create(['name' => $name, 'driver' => 'google', 'client_id' => 'c', 'client_secret' => 's']);

    Livewire::test(SsoProviders::class)
        ->call('openEditModal', $provider->uuid)
        ->set('driver', 'github')
        ->call('save')
        ->assertHasNoErrors();

    expect($provider->fresh())->name->toBe($expected)->client_secret->toBe('s');
})->with([['Google', 'GitHub'], ['Company Login', 'Company Login']]);

it('shows the advanced fields when switched on or when one has an error', function () {
    Livewire::test(SsoProviders::class)
        ->set('showAdvanced', true)
        ->assertSee('Sort Order')
        ->set('showAdvanced', false)
        ->assertDontSee('Sort Order')
        ->set('redirect_url', 'not a url')
        ->call('save')
        ->assertHasErrors('redirect_url')
        ->assertSee('Sort Order');
});

it('toggles a provider active state', function () {
    $provider = SsoProvider::create([
        'name' => 'GitHub', 'driver' => 'github', 'client_id' => 'c', 'client_secret' => 's', 'is_active' => false,
    ]);

    Livewire::test(SsoProviders::class)
        ->call('toggleActive', $provider->uuid)
        ->assertDispatched('toast');

    expect($provider->fresh()->is_active)->toBeTrue();
});

it('deletes a provider', function () {
    $provider = SsoProvider::create([
        'name' => 'GitHub', 'driver' => 'github', 'client_id' => 'c', 'client_secret' => 's',
    ]);

    Livewire::test(SsoProviders::class)
        ->call('confirmDelete', $provider->uuid)
        ->assertSet('showDeleteModal', true)
        ->call('delete')
        ->assertDispatched('toast');

    expect(SsoProvider::count())->toBe(0);
});

it('enforces the authorization gate when configured', function () {
    config()->set('config-sso.gate', 'config-sso.manage');

    Livewire::test(SsoProviders::class)->assertForbidden();
});
