<?php

namespace Tests\Support;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CI-2027: Rechnet das Ablaufdatum von Cookies auf die Systemuhr des Browsers zurück.
 * Ohne diese Korrektur verwirft der Browser Sitzungscookies der Testuhr als abgelaufen.
 */
final class E2ECookieClockMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $offset = TestClock::offsetSeconds();

        foreach ($response->headers->getCookies() as $cookie) {
            $expires = $cookie->getExpiresTime();

            if ($expires > now()->getTimestamp()) {
                $response->headers->setCookie($cookie->withExpires($expires - $offset));
            }
        }

        return $response;
    }
}
