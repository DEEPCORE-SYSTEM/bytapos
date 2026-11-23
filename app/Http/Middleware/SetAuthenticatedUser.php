<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetAuthenticatedUser
{
    /**
     * Maneja la solicitud entrante.
     *
     * Asigna el objeto User autenticado a la propiedad pública $user del controlador.
     * Esto permite usar $this->user en lugar de auth()->user() dentro de los controladores.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // El middleware 'auth' ya debe haber garantizado que el usuario existe.
        /** @var User $user */
        $user = Auth::user();

        // 1. Obtener la instancia del controlador que manejará esta solicitud.
        if ($controller = $request->route()?->getController()) {

            // 2. Verificar si el controlador tiene una propiedad llamada '$user'.
            if (property_exists($controller, 'user')) {

                // 3. Inyectar el objeto User autenticado en esa propiedad.
                $controller->user = $user;
            }
        }

        return $next($request);
    }
}
