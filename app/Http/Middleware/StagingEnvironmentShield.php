<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StagingEnvironmentShield
{
    /**
     * Determine whether the application is running in a staging environment
     * either by APP_ENV=staging or by a staging.* hostname.
     */
    public static function isStaging(?Request $request = null): bool
    {
        if (app()->environment('staging')) {
            return true;
        }

        $req = $request ?? (app()->bound('request') ? request() : null);
        if ($req) {
            $host = strtolower((string) $req->getHost());
            if (str_starts_with($host, 'staging.')) {
                return true;
            }
        }

        $appUrlHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        return str_starts_with($appUrlHost, 'staging.');
    }

    /**
     * Add strict noindex/nofollow headers on staging so Google Scholar and
     * search engines never index duplicate staging articles or PDFs.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (self::isStaging($request)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        return $response;
    }
}
