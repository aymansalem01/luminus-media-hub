<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonInterface;
use RuntimeException;

/**
 * Compact JWS tokens signed with Ed25519 (alg EdDSA), byte-compatible with
 * the OneAuth server. Apps embed the public key, so they can trust a saved
 * token while offline and a fake server cannot mint one.
 */
class AppToken
{
    /** @var array{kid: string, d: string, x: string}|null */
    private ?array $key = null;

    /**
     * @return array{token: string, payload: array<string, mixed>}
     */
    public function issue(User $user, string $app, ?CarbonInterface $licenseExpiresAt, ?string $deviceId): array
    {
        $now = time();
        $exp = $now + config('hub.app_token.offline_grace_days') * 86400;
        if ($licenseExpiresAt) {
            $exp = min($exp, $licenseExpiresAt->getTimestamp());
        }

        $key = $this->key();
        $header = ['alg' => 'EdDSA', 'typ' => 'JWT', 'kid' => $key['kid']];
        $payload = array_filter([
            'iss' => self::issuer(),
            'sub' => (string) $user->id,
            'username' => $user->email,
            'name' => $user->name,
            'app' => $app,
            'dev' => $deviceId ?: null,
            'lic_exp' => $licenseExpiresAt?->toIso8601ZuluString('millisecond'),
            'iat' => $now,
            'exp' => $exp,
        ], fn ($value, $field) => $value !== null || $field === 'lic_exp', ARRAY_FILTER_USE_BOTH);

        $input = self::b64u(json_encode($header, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))
            .'.'.self::b64u(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        $signature = sodium_crypto_sign_detached($input, $this->secretKey());

        return ['token' => $input.'.'.self::b64u($signature), 'payload' => $payload];
    }

    /**
     * The payload if the signature and issuer are ours. "exp" is NOT checked:
     * the caller decides how old a token may be.
     *
     * @return array<string, mixed>|null
     */
    public function read(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        $header = json_decode((string) self::unb64u($parts[0]), true);
        if (! is_array($header) || ($header['alg'] ?? null) !== 'EdDSA') {
            return null;
        }

        $signature = self::unb64u($parts[2]);
        if ($signature === null || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return null;
        }

        if (! sodium_crypto_sign_verify_detached($signature, $parts[0].'.'.$parts[1], $this->publicKey())) {
            return null;
        }

        $payload = json_decode((string) self::unb64u($parts[1]), true);

        return is_array($payload) && in_array($payload['iss'] ?? null, self::issuers(), true) ? $payload : null;
    }

    /**
     * The address tokens are issued under: the one this request came in on,
     * if it is one of the hub's own approved addresses, else the main one.
     * The app checks "iss" against the server address it was built with, so
     * the same hub can answer an app built for an older address.
     */
    public static function issuer(): string
    {
        $origin = request()?->getSchemeAndHttpHost();

        return in_array($origin, self::issuers(), true) ? $origin : config('hub.app_token.issuer');
    }

    /** @return array<int, string> the main address and any extra approved ones */
    public static function issuers(): array
    {
        return array_values(array_unique(array_filter([config('hub.app_token.issuer'), ...config('hub.app_token.extra_issuers', [])])));
    }

    /** @return array{alg: string, kid: string, ed25519_raw_base64: string} */
    public function publicKeyInfo(): array
    {
        return ['alg' => 'EdDSA', 'kid' => $this->key()['kid'], 'ed25519_raw_base64' => base64_encode($this->publicKey())];
    }

    /**
     * Save a key. With a JWK from OneAuth's keys.json, existing app builds
     * keep working because they already embed its public key.
     *
     * @param  array{kid?: string, d: string, x?: string}|null  $jwk
     */
    public static function writeKey(string $path, ?array $jwk = null): string
    {
        if ($jwk === null) {
            $pair = sodium_crypto_sign_keypair();
            $seed = substr(sodium_crypto_sign_secretkey($pair), 0, 32);
            $jwk = ['kid' => bin2hex(random_bytes(8)), 'd' => self::b64u($seed)];
        }

        $seed = self::unb64u($jwk['d']);
        if ($seed === null || strlen($seed) !== 32) {
            throw new RuntimeException('The Ed25519 private key must be a 32-byte base64url seed ("d").');
        }

        $public = sodium_crypto_sign_publickey(sodium_crypto_sign_seed_keypair($seed));
        $key = ['kid' => $jwk['kid'] ?? bin2hex(random_bytes(8)), 'd' => $jwk['d'], 'x' => self::b64u($public)];

        if (isset($jwk['x']) && $jwk['x'] !== $key['x']) {
            throw new RuntimeException('The public key ("x") does not match the private key ("d").');
        }

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0700, true);
        }
        file_put_contents($path, json_encode($key, JSON_PRETTY_PRINT));

        return $key['kid'];
    }

    /** @return array{kid: string, d: string, x: string} */
    private function key(): array
    {
        if ($this->key === null) {
            $path = config('hub.app_token.key_path');
            if (! is_file($path)) {
                throw new RuntimeException('No app-token signing key. Run: php artisan hub:app-token-key');
            }
            $this->key = json_decode((string) file_get_contents($path), true);
        }

        return $this->key;
    }

    private function secretKey(): string
    {
        return sodium_crypto_sign_secretkey(sodium_crypto_sign_seed_keypair((string) self::unb64u($this->key()['d'])));
    }

    private function publicKey(): string
    {
        return (string) self::unb64u($this->key()['x']);
    }

    private static function b64u(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function unb64u(string $text): ?string
    {
        $decoded = base64_decode(strtr($text, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
