<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PanelAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('panel_ok')) {
            // Si entro directo a una pantalla (ej. la de cocina), despues del login vuelve ahi
            if ($request->isMethod('GET') && in_array($request->route()?->getName(), ['kitchen', 'panel', 'sales', 'settings', 'products'], true)) {
                $request->session()->put('after_login', $request->getRequestUri());
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
