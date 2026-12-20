<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, $permission = null)
    {
        $user = session('user');

        if (!$user) {
            return redirect()->route('login');
        }

        if ($permission && empty($user['permissions'][$permission])) {
            abort(403, 'Access Denied: You do not have permission.');
        }

        return $next($request);
    }
}
