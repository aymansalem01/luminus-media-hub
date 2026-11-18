<?php

use App\Models\Tool;
use App\Models\ToolGrant;
use App\Models\User;
use App\Support\AppToken;

beforeEach(function () {
    config(['hub.app_token.key_path' => storage_path('framework/testing/app-token-test.json')]);
    config(['hub.app_token.issuer' => 'http://hub.test']);
    AppToken::writeKey(config('hub.app_token.key_path'));
});

afterEach(function () {
    @unlink(config('hub.app_token.key_path'));
});

function appLogin(array $overrides = [])
{
    return test()->postJson('/api/app/login', array_merge(['password' => 'password', 'app' => 'filmsim', 'device_id' => 'dev-1'], $overrides));
}

it('signs in a school student and returns a OneAuth-compatible token', function () {
    $user = User::factory()->schoolStudent()->create(['email' => 'sara@example.com']);

    $response = appLogin(['username' => 'Sara@Example.com'])->assertOk()
        ->assertJsonStructure(['ok', 'token', 'expires_at', 'license_expires_at', 'user' => ['username', 'name']])
        ->assertJson(['ok' => true, 'license_expires_at' => null, 'user' => ['username' => 'sara@example.com']]);

    $claims = app(AppToken::class)->read($response->json('token'));
    expect($claims)->toMatchArray(['iss' => 'http://hub.test', 'sub' => (string) $user->id, 'app' => 'filmsim', 'dev' => 'dev-1'])
        ->and($claims['exp'] - $claims['iat'])->toBe(7 * 86400);
});

it('verifies with the public key it publishes', function () {
    User::factory()->schoolStudent()->create(['email' => 'a@example.com']);
    $token = appLogin(['username' => 'a@example.com'])->json('token');

    [$h, $p, $s] = explode('.', $token);
    $pub = base64_decode($this->getJson('/api/app/public-key')->json('ed25519_raw_base64'));
    $sig = base64_decode(strtr($s, '-_', '+/'));

    expect(sodium_crypto_sign_verify_detached($sig, "$h.$p", $pub))->toBeTrue();
});

it('caps the token at the end of a time-limited grant', function () {
    $buyer = User::factory()->buyer()->create(['email' => 'b@example.com']);
    ToolGrant::create(['user_id' => $buyer->id, 'tool_id' => Tool::findByCode('filmsim')->id, 'source' => 'purchase', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(2)]);

    $json = appLogin(['username' => 'b@example.com'])->assertOk()->json();
    expect($json['license_expires_at'])->not->toBeNull();

    $claims = app(AppToken::class)->read($json['token']);
    expect($claims['exp'])->toBeLessThanOrEqual(now()->addDays(2)->getTimestamp());
});

it('refuses wrong passwords, unknown apps, people without access and inactive accounts', function () {
    User::factory()->schoolStudent()->create(['email' => 's@example.com']);
    User::factory()->buyer()->create(['email' => 'nobuy@example.com']);
    User::factory()->schoolStudent()->inactive()->create(['email' => 'off@example.com']);

    appLogin(['username' => 's@example.com', 'password' => 'nope'])->assertStatus(401)->assertJson(['ok' => false]);
    appLogin(['username' => 's@example.com', 'app' => 'nothing'])->assertStatus(400);
    appLogin(['username' => 'nobuy@example.com'])->assertStatus(403);
    appLogin(['username' => 'off@example.com'])->assertStatus(403);
});

it('locks out after repeated failures', function () {
    User::factory()->schoolStudent()->create(['email' => 'l@example.com']);
    foreach (range(1, 5) as $i) {
        appLogin(['username' => 'l@example.com', 'password' => 'wrong']);
    }

    appLogin(['username' => 'l@example.com'])->assertStatus(429);
});

it('refreshes a valid token and refuses it once access is gone', function () {
    $user = User::factory()->schoolStudent()->create(['email' => 'r@example.com']);
    $token = appLogin(['username' => 'r@example.com'])->json('token');

    $this->postJson('/api/app/check', [], ['Authorization' => "Bearer $token"])->assertOk()->assertJson(['ok' => true]);

    $user->forceFill(['is_active' => false])->save();
    $this->postJson('/api/app/check', [], ['Authorization' => "Bearer $token"])->assertStatus(403);

    $this->postJson('/api/app/check', [], ['Authorization' => 'Bearer forged.token.here'])->assertStatus(401);
});

it('allows only configured web origins', function () {
    $this->call('OPTIONS', '/api/app/login', [], [], [], ['HTTP_ORIGIN' => 'http://127.0.0.1:8900'])
        ->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:8900');

    $this->call('OPTIONS', '/api/app/login', [], [], [], ['HTTP_ORIGIN' => 'https://evil.example'])->assertForbidden();
});

it('issues under the address the request came in on, only if it is one of the hub\'s approved addresses', function () {
    config(['hub.app_token.extra_issuers' => ['http://localhost:8300']]);
    User::factory()->schoolStudent()->create(['email' => 'a@example.com']);

    // A build made for the old OneAuth address talks to the hub on that address.
    $old = test()->postJson('http://localhost:8300/api/app/login', ['username' => 'a@example.com', 'password' => 'password', 'app' => 'filmsim', 'device_id' => 'd'])->assertOk()->json('token');
    expect(app(AppToken::class)->read($old)['iss'])->toBe('http://localhost:8300');
    test()->postJson('http://localhost:8300/api/app/check', ['app' => 'filmsim'], ['Authorization' => 'Bearer '.$old])->assertOk();

    // Any other address (a forged Host header) gets the main address, never its own.
    $forged = test()->postJson('http://evil.example/api/app/login', ['username' => 'a@example.com', 'password' => 'password', 'app' => 'filmsim', 'device_id' => 'd'])->json('token');
    expect(app(AppToken::class)->read($forged)['iss'])->toBe('http://hub.test');

    // A token claiming an address that is not approved is not ours.
    config(['hub.app_token.extra_issuers' => []]);
    expect(app(AppToken::class)->read($old))->toBeNull();
});
