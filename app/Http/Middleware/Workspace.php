<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Workspace
{
    public function handle(Request $request, Closure $next, string $role = 'any'): Response
    {
        $user = $request->user();
        if ($user->otp_secret && $request->session()->get('verified_user') !== $user->id) {
            return redirect('/challenge');
        }
        $staff = $user->staff;
        if ($staff && ! $staff->active) {
            return response()->view('inactive', [], 403);
        }
        if ($role === 'admin' && $staff && $request->routeIs('home')) {
            return redirect('/portal');
        }
        abort_if(($role === 'admin' && $staff) || ($role === 'staff' && ! $staff), 403);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
