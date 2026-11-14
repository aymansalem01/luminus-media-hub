<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tool;
use App\Models\User;
use App\Support\AppToken;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Sign-in for apps that can't use the website login (the Film Simulation).
 * Matches OneAuth's /api/app/* contract exactly.
 */
class AppAuthController extends Controller
{
    private const MAX_FAILURES = 5;

    private const LOCK_SECONDS = 900;

    private const MAX_IP_FAILURES = 30;

    // A real bcrypt hash of a random throwaway value: checked for unknown
    // usernames so a reply takes the same time whether the account exists.
    private const DUMMY_HASH = '$2y$12$O083zmGVj4ypJGc3owtLKe13ew0csuqTj3TOX/af4AtoM4kWOBnoC';

    public function __construct(private AppToken $tokens) {}

    // POST /api/app/login  { username, password, app, device_id }
    public function login(Request $request): JsonResponse
    {
        $username = Str::lower(trim((string) $request->input('username', '')));
        $password = (string) $request->input('password', '');
        $app = (string) $request->input('app', '');
        $deviceId = (string) $request->input('device_id', '');

        $tool = Tool::findByCode($app);
        if (! $tool) {
            return $this->fail(400, 'Unknown app');
        }

        $throttleKey = 'app-login|'.$username.'|'.$request->ip();
        // Also cap one address trying many different usernames.
        $ipKey = 'app-login-ip|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_FAILURES) || RateLimiter::tooManyAttempts($ipKey, self::MAX_IP_FAILURES)) {
            return $this->fail(429, 'Too many failed attempts. Try again in a few minutes.');
        }

        $user = User::where('email', $username)->first();
        // Hash::check runs even for unknown users, so timing doesn't reveal accounts.
        $passwordOk = Hash::check($password, $user?->password ?? self::DUMMY_HASH);

        if (! $user || ! $passwordOk) {
            RateLimiter::hit($throttleKey, self::LOCK_SECONDS);
            RateLimiter::hit($ipKey, self::LOCK_SECONDS);

            return $this->fail(401, 'Incorrect username or password');
        }

        [$ok, $error, $licenseEnds] = $this->verdict($user, $tool);
        if (! $ok) {
            return $this->fail(403, $error);
        }

        RateLimiter::clear($throttleKey);

        return $this->sendToken($user, $tool, $licenseEnds, $deviceId);
    }

    // POST /api/app/check  Authorization: Bearer <token>  → fresh token, or 401/403
    public function check(Request $request): JsonResponse
    {
        $claims = $this->tokens->read((string) $request->bearerToken());
        $maxAge = config('hub.app_token.refresh_max_age_days') * 86400;

        if (! $claims || time() - (int) ($claims['iat'] ?? 0) > $maxAge) {
            return $this->fail(401, 'Session expired. Please sign in again.');
        }

        $user = User::find((int) $claims['sub']);
        $tool = Tool::findByCode((string) ($claims['app'] ?? ''));

        if (! $user || ! $tool) {
            return $this->fail(401, 'Session expired. Please sign in again.');
        }

        [$ok, $error, $licenseEnds] = $this->verdict($user, $tool);
        if (! $ok) {
            return $this->fail(403, $error);
        }

        return $this->sendToken($user, $tool, $licenseEnds, (string) ($request->input('device_id') ?: ($claims['dev'] ?? '')));
    }

    public function publicKey(): JsonResponse
    {
        return response()->json($this->tokens->publicKeyInfo());
    }

    /**
     * @return array{0: bool, 1: string, 2: CarbonInterface|null}
     */
    private function verdict(User $user, Tool $tool): array
    {
        if (! $user->is_active) {
            return [false, 'Account is inactive', null];
        }

        $ends = $user->toolAccessEndsAt($tool);
        if ($ends === false) {
            return [false, 'This account has no access to '.$tool->name_en, null];
        }

        return [true, '', $ends];
    }

    private function sendToken(User $user, Tool $tool, ?CarbonInterface $licenseEnds, string $deviceId): JsonResponse
    {
        ['token' => $token, 'payload' => $payload] = $this->tokens->issue($user, $tool->code, $licenseEnds, $deviceId);

        return response()->json([
            'ok' => true,
            'token' => $token,
            'expires_at' => gmdate('Y-m-d\TH:i:s.000\Z', $payload['exp']),
            'license_expires_at' => $payload['lic_exp'],
            'user' => ['username' => $user->email, 'name' => $user->name],
        ])->header('Cache-Control', 'no-store');
    }

    private function fail(int $status, string $error): JsonResponse
    {
        return response()->json(['ok' => false, 'error' => $error], $status)->header('Cache-Control', 'no-store');
    }
}
