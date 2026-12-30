<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHrmPasswordChanged
{
    private const STAFF_ROLES = [
        'HR_OFFICER',
        'PAYROLL_OFFICER',
        'ATTENDANCE_OFFICER',
        'DEPARTMENT_HEAD',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user instanceof User
            && $user->must_change_password
            && $user->hasAnyRole(self::STAFF_ROLES)
            && ! $request->routeIs('hrm.account.password.edit', 'hrm.account.password.update')
        ) {
            return redirect()->route('hrm.account.password.edit');
        }

        return $next($request);
    }
}
