<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the Simulation's web build (another origin) call /api/app/*.
 * Only origins listed in HUB_APP_WEB_ORIGINS are allowed.
 */
class AppApiCors
{
    public function handle(Request $request, Closure $next): Response
    {
        $origin = $request->headers->get('Origin');
        $allowed = $origin !== null && in_array($origin, config('hub.app_token.web_origins'), true);

        if ($request->isMethod('OPTIONS')) {
            return $this->withCors(response('', $allowed ? 204 : 403), $allowed ? $origin : null);
        }

        return $this->withCors($next($request), $allowed ? $origin : null);
    }

    private function withCors(Response $response, ?string $origin): Response
    {
        if ($origin !== null) {
            $response->headers->add([
                'Access-Control-Allow-Origin' => $origin,
                'Access-Control-Allow-Methods' => 'POST, GET, OPTIONS',
                'Access-Control-Allow-Headers' => 'Content-Type, Authorization',
                'Access-Control-Max-Age' => '600',
                'Cross-Origin-Resource-Policy' => 'cross-origin',
                'Vary' => 'Origin',
            ]);
        }

        return $response;
    }
}
