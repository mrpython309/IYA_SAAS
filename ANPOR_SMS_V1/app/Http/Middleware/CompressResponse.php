<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompressResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldCompress($request, $response)) {
            return $response;
        }

        $encoded = gzencode($response->getContent(), 5);
        if ($encoded === false) {
            return $response;
        }

        $response->setContent($encoded);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($encoded));
        $vary = trim((string) $response->headers->get('Vary'));
        $response->headers->set('Vary', $vary === '' ? 'Accept-Encoding' : $vary.', Accept-Encoding');

        return $response;
    }

    private function shouldCompress(Request $request, Response $response): bool
    {
        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return false;
        }

        if ($response->headers->has('Content-Encoding')) {
            return false;
        }

        $server = strtolower((string) $request->server('SERVER_SOFTWARE', ''));
        if (str_contains($server, 'apache') || str_contains($server, 'litespeed')) {
            return false;
        }

        if (! str_contains(strtolower((string) $request->header('Accept-Encoding', '')), 'gzip')) {
            return false;
        }

        $type = strtolower((string) $response->headers->get('Content-Type', ''));
        $compressible = str_contains($type, 'text/html')
            || str_contains($type, 'text/css')
            || str_contains($type, 'javascript')
            || str_contains($type, 'application/json')
            || str_contains($type, 'text/plain');

        if (! $compressible) {
            return false;
        }

        $content = $response->getContent();

        return is_string($content) && strlen($content) >= 1024;
    }
}
