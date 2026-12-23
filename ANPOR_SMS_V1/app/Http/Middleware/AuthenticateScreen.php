<?php

namespace App\Http\Middleware;

use App\Models\Screen;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateScreen
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (! $token) {
            return response()->json(['message' => 'Screen token is required.'], 401);
        }

        $screen = Screen::findByToken($token);
        if (! $screen) {
            return response()->json(['message' => 'Screen token is invalid.'], 401);
        }

        $routeScreen = $request->route('screen');
        if ($routeScreen instanceof Screen && $routeScreen->id !== $screen->id) {
            return response()->json(['message' => 'This token does not belong to the requested screen.'], 403);
        }

        $request->attributes->set('screen', $screen);

        $mayReport = \App\Support\PlayerPresence::mayReport($request, $screen);
        if (! $mayReport && ! $request->isMethod('get')) {
            return response()->json(['ok' => true]);
        }
        return $next($request);
    }
}
