<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        \Log::info('CheckRole middleware called', [
            'user_id' => auth()->id(),
            'user_role' => auth()->user()->role,
            'required_roles' => $roles,
            'route' => $request->route()->getName(),
            'uri' => $request->getRequestUri()
        ]);

        if (!auth()->check()) {
            \Log::warning('User not authenticated');
            return redirect('login');
        }

        if (!in_array(auth()->user()->role, $roles)) {
            \Log::warning('User does not have required role', [
                'user_role' => auth()->user()->role,
                'required_roles' => $roles
            ]);
            return redirect()->back()->with('error', 'You do not have permission to access this page.');
        }

        \Log::info('User has required role, proceeding');
        return $next($request);
    }
} 