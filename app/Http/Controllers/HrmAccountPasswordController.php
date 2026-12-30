<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\HrmAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HrmAccountPasswordController extends Controller
{
    private const STAFF_ROLES = [
        'HR_OFFICER',
        'PAYROLL_OFFICER',
        'ATTENDANCE_OFFICER',
        'DEPARTMENT_HEAD',
    ];

    public function edit(): View|RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->hasAnyRole(self::STAFF_ROLES), 403);

        if (! $user->must_change_password) {
            return redirect('/admin');
        }

        return view('hrm.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasAnyRole(self::STAFF_ROLES), 403);

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:12', 'confirmed', 'different:current_password'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('The current password is incorrect.'),
            ]);
        }

        $user->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();
        app(HrmAuditService::class)->record('employee.password_changed', $user, [], [
            'user_id' => $user->getKey(),
            'forced_change' => true,
        ]);

        return redirect('/admin')->with('status', __('Your password has been changed successfully.'));
    }
}
