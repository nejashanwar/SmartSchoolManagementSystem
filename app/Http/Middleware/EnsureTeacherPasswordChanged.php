<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTeacherPasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user instanceof User
            && $user->hasRole('TEACHER')
            && $user->must_change_password
            && ! $request->routeIs('teacher.password.edit', 'teacher.profile.password.update', 'teacher.logout')
        ) {
            return redirect()->route('teacher.password.edit');
        }

        return $next($request);
    }
}
