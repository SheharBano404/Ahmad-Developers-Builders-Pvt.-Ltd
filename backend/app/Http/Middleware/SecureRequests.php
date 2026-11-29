<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecureRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction() && ! $request->isSecure()) {
            $host = parse_url(config('app.url'), PHP_URL_HOST);
            abort_unless(is_string($host) && $host !== '', 503);
            $port = parse_url(config('app.url'), PHP_URL_PORT);
            $origin = 'https://'.$host.(($port && $port !== 443 && $port !== 80) ? ':'.$port : '');

            return redirect()->away($origin.$request->getRequestUri(), 308);
        }

        $response = $next($request);
        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        if (app()->isProduction() && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        $admin = $request->is('admin', 'admin/*', 'livewire*');
        if ($admin || $request->is('api/enquiries')) {
            $headers->set('Cache-Control', 'private, no-store');
        }

        $contentType = $headers->get('Content-Type', '');
        if (str_starts_with($contentType, 'text/html')) {
            $headers->set('Content-Security-Policy', $this->policy($response, $admin));
        }

        return $response;
    }

    private function policy(Response $response, bool $admin): string
    {
        $scripts = "'self'";
        if ($admin) {
            // Filament uses inline bootstrap scripts and evaluates Alpine component expressions.
            $scripts .= " 'unsafe-inline' 'unsafe-eval'";
        } elseif (is_string($response->getContent()) && $response->headers->has('X-ADB-Website')) {
            $response->headers->remove('X-ADB-Website');
            preg_match_all('~<script\s*>(.*?)</script>~is', $response->getContent(), $matches);
            foreach ($matches[1] as $script) {
                // Browsers normalize CRLF while parsing HTML.
                $hash = base64_encode(hash('sha256', str_replace(["\r\n", "\r"], "\n", $script), true));
                $scripts .= " 'sha256-".$hash."'";
            }
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src ".$scripts,
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' https://fonts.gstatic.com",
            "img-src 'self' data: blob: https://i.ytimg.com",
            "media-src 'self' blob: https:",
            "connect-src 'self' https://open.er-api.com",
            'frame-src '.($admin ? "'none'" : 'https://www.youtube-nocookie.com https://player.vimeo.com'),
            "object-src 'none'",
            "base-uri 'none'",
            "frame-ancestors 'none'",
            "form-action 'self'",
        ]);
    }
}
