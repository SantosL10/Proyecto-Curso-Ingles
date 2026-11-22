<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if (! $usuario || ! in_array($usuario->rol, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'No tienes permiso para hacer esto.'], 403);
            }

            return redirect('/front/');
        }

        return $next($request);
    }
}   