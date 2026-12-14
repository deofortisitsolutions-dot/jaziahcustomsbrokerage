<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 403, 'Inactive or unauthorized account.');
        $allowed = ! $permissions;
        foreach ($permissions as $p) {
            if ($user->canPermission($p)) {
                $allowed = true;
                break;
            }
        }abort_unless($allowed, 403, 'You do not have permission to perform this action.');

        return $next($request);
    }
}
