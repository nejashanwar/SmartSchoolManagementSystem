<?php

namespace App\Http\Controllers;

use App\Models\SchoolSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class SchoolProfilePortalController extends Controller
{
    public function show(): View
    {
        $user = Auth::user();

        abort_unless(
            $user && $user->hasAnyRole([
                'super_admin',
                'ADMIN',
                'CASHIER',
                'TEACHER',
                'STUDENT',
                'PARENT',
            ]),
            403
        );

        $school = SchoolSetting::current();

        $canViewPrivate = $user->hasAnyRole(['super_admin', 'ADMIN']);

        $dashboardRoute = match (true) {
            $user->hasRole('TEACHER') => 'teacher.dashboard',
            $user->hasRole('STUDENT') => 'student.dashboard',
            $user->hasRole('PARENT') => 'parent.dashboard',
            default => 'filament.admin.pages.dashboard',
        };

        return view('school-profile.portal', compact(
            'school',
            'canViewPrivate',
            'dashboardRoute'
        ));
    }
}
