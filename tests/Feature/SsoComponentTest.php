<?php

use CleaniqueCoders\ConfigSso\Models\SsoProvider;
use Illuminate\Support\Facades\Blade;

beforeEach(function () {
    SsoProvider::create(['name' => 'GitHub', 'driver' => 'github', 'client_id' => 'c', 'client_secret' => 's', 'is_active' => true, 'sort_order' => 1]);
    SsoProvider::create(['name' => 'Keycloak', 'driver' => 'keycloak', 'client_id' => 'c', 'client_secret' => 's', 'is_active' => true, 'sort_order' => 2]);
    SsoProvider::create(['name' => 'GitLab', 'driver' => 'gitlab', 'client_id' => 'c', 'client_secret' => 's', 'is_active' => true, 'sort_order' => 3]);
    SsoProvider::create(['name' => 'Disabled', 'driver' => 'bitbucket', 'client_id' => 'c', 'client_secret' => 's', 'is_active' => false]);
});

it('renders all active providers with <x-sso />', function () {
    $html = Blade::render('<x-sso />');

    expect($html)
        ->toContain('Continue with GitHub')
        ->toContain('Continue with Keycloak')
        ->toContain('Continue with GitLab')
        ->not->toContain('Disabled');
});

it('renders a single provider with <x-sso provider="github" />', function () {
    $html = Blade::render('<x-sso provider="github" />');

    expect($html)
        ->toContain('Continue with GitHub')
        ->toContain(route('sso.redirect', 'github'))
        ->not->toContain('Keycloak')
        ->not->toContain('GitLab');
});

it('renders a subset with <x-sso only="github,keycloak" />', function () {
    $html = Blade::render('<x-sso only="github,keycloak" />');

    expect($html)
        ->toContain('Continue with GitHub')
        ->toContain('Continue with Keycloak')
        ->not->toContain('GitLab');
});

it('honors the order given in only=', function () {
    $html = Blade::render('<x-sso only="keycloak,github" />');

    expect(strpos($html, 'Keycloak'))->toBeLessThan(strpos($html, 'GitHub'));
});

it('merges extra classes onto the wrapper', function () {
    expect(Blade::render('<x-sso class="mt-4" />'))->toContain('mt-4');
});

it('renders nothing when no provider matches', function () {
    expect(trim(Blade::render('<x-sso provider="nope" />')))->toBe('');
});

it('shows the logo of every shipped driver, and the OAuth one for any other', function () {
    foreach (array_keys(config('config-sso.drivers')) as $driver) {
        expect(view()->exists("config-sso::icons.{$driver}"))->toBeTrue($driver);
    }

    SsoProvider::create(['name' => 'Okta', 'driver' => 'okta', 'client_id' => 'c', 'client_secret' => 's', 'is_active' => true]);

    expect(Blade::render('<x-sso provider="github" />'))->toContain(trim(view('config-sso::icons.github')->render()))
        ->and(Blade::render('<x-sso provider="okta" />'))->toContain(trim(view('config-sso::icons.oauth')->render()));
});

it('prefers a custom logo and hides the logo when asked', function () {
    $github = SsoProvider::where('driver', 'github')->sole();

    $github->update(['icon' => '/logo.svg']);
    expect(Blade::render('<x-sso provider="github" />'))->toContain('src="/logo.svg"')->not->toContain('<svg');

    $github->update(['show_logo' => false]);
    expect(Blade::render('<x-sso provider="github" />'))->not->toContain('<img')->not->toContain('<svg');
});
