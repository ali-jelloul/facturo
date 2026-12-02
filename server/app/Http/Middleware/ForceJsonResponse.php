<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * L'API est JSON uniquement : on force l'en-tête Accept sur toutes les
 * requêtes /api/* pour que Laravel rende toujours du JSON (erreurs 401/422
 * comprises), même si le client n'envoie pas d'en-tête Accept.
 */
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        // Uniquement pour l'API : les routes web restent inchangées.
        if ($request->is('api/*')) {
            $request->headers->set('Accept', 'application/json');
        }

        return $next($request);
    }
}
