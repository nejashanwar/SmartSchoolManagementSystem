<?php

namespace App\Http\Controllers;


use App\Models\AuditEvent;
use App\Models\Exam;
use App\Models\Result;
use App\Models\User;
use App\Models\Timetable;
use App\Services\BuildStudentReportCard;
use App\Services\StudentAttendanceReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
class StudentPortalController extends Controller
{
    public function login(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->hasRole('STUDENT')) {
            return redirect()->route(Auth::user()->must_change_password ? 'student.password.edit' : 'student.dashboard');
        }

        return view('student.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $credentials = [
            'username' => strtoupper(trim($data['username'])),
            'password' => $data['password'],
            'is_active' => true,
        ];

        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['username' => 'The login details were not recognized.'])->onlyInput('username');
        }

        $user = Auth::user();

        if (! $user instanceof User || ! $user->hasRole('STUDENT') || ! $user->student()->exists()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['username' => 'The login details were not recognized.'])->onlyInput('username');
        }

        $request->session()->regenerate();

        return redirect()->route($user->must_change_password ? 'student.password.edit' : 'student.dashboard');
    }

    public function dashboard(StudentAttendanceReport $attendanceReport): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($user->hasRole('STUDENT') && $user->student()->exists(), 403);

        if ($user->must_change_password) {
            return redirect()->route('student.password.edit');
        }

        $student = $user->student()->with([
    'user',
    'grade',
    'academicYear',
    'section',
    'application',
])->firstOrFail();

        // Use the student's latest completed academic enrollment, not stale student.section_id.
        $currentEnrollment = $student->academicEnrollments()
            ->where('status', 'completed')
            ->with(['academicYear', 'grade', 'section'])
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->first();

        $publishedTimetables = collect();

        if ($currentEnrollment && $currentEnrollment->section_id) {
            $publishedTimetables = Timetable::query()
                ->with([
                    'academicYear',
                    'term',
                    'section.grade',
                    'entries' => fn ($query) => $query
                        ->with([
                            'teacherAssignment.subject',
                            'teacherAssignment.teacherProfile.user',
                        ])
                        ->orderBy('weekday')
                        ->orderBy('starts_at'),
                ])
                ->where('status', Timetable::STATUS_PUBLISHED)
                ->where('academic_year_id', $currentEnrollment->academic_year_id)
                ->where('section_id', $currentEnrollment->section_id)
                ->orderBy('term_id')
                ->get();
        }

        $subjectAssignments = $student->section
            ? $student->section->teacherAssignments()
                ->with(['subject', 'teacherProfile.user'])
                ->orderBy('subject_id')
                ->get()
            : collect();
        $attendanceSummary = $student->attendanceRecords()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $exams = $student->section_id
            ? Exam::query()->with(['term', 'subjects.subject'])->where('section_id', $student->section_id)
                ->where('status', '!=', 'draft')->orderBy('exam_date')->get()
            : collect();
        $results = $student->results()->where('status', 'published')->with(['exam.examType', 'exam.term'])->orderByDesc('published_at')->get();
        $monthlyAttendance = $attendanceReport->for($student);

        return view('student.dashboard', compact(
            'student',
            'subjectAssignments',
            'attendanceSummary',
            'exams',
            'results',
            'monthlyAttendance',
            'currentEnrollment',
            'publishedTimetables'
        ));
    }

    public function attendance(Request $request, StudentAttendanceReport $attendanceReport): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->hasRole('STUDENT'), 403);
        if ($user->must_change_password) {
            return redirect()->route('student.password.edit');
        }
        $student = $user->student()->firstOrFail();
        $report = $attendanceReport->for($student, $request->query('month'));

        return view('student.attendance-report', compact('student', 'report'));
    }

    public function reportCard(Result $result, BuildStudentReportCard $reportCard): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->hasRole('STUDENT'), 403);
        if ($user->must_change_password) {
            return redirect()->route('student.password.edit');
        }
        $student = $user->student()->firstOrFail();
        abort_unless($result->student_id === $student->id && $result->status === 'published', 404);
        $card = $reportCard->build($result);

        return view('student.report-card', compact('result', 'card'));
    }

    public function editPassword(): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($user->hasRole('STUDENT') && $user->student()->exists(), 403);

        if (! $user->must_change_password) {
            return redirect()->route('student.dashboard');
        }

        return view('student.change-password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($user->hasRole('STUDENT') && $user->student()->exists(), 403);

        $data = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'string', 'min:12', 'confirmed', 'different:current_password'],
        ]);

        $user->update([
            'password' => $data['password'],
            'must_change_password' => false,
        ]);

        AuditEvent::record('student.password_changed', $user, [
            'student_id' => $user->student()->value('id'),
        ]);

        $request->session()->regenerate();

        return redirect()->route('student.dashboard')->with('status', 'Password updated.');
    }
public function updateProfile(Request $request): RedirectResponse
{
    /** @var User $user */
    $user = Auth::user();

    abort_unless($user->hasRole('STUDENT') && $user->student()->exists(), 403);

    $data = $request->validate([
        'email' => [
            'nullable',
            'email',
            'max:255',
            'unique:users,email,' . $user->id,
        ],
    ]);

    $user->update([
        'email' => $data['email'] ?: null,
    ]);

    AuditEvent::record('student.profile_updated', $user, [
        'student_id' => $user->student()->value('id'),
    ]);

    return back()->with('status', 'Profile updated successfully.');
}

public function updatePhoto(Request $request): RedirectResponse
{
    /** @var User $user */
    $user = Auth::user();

    abort_unless($user->hasRole('STUDENT') && $user->student()->exists(), 403);

    $data = $request->validate([
        'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
    ]);

    $student = $user->student()->firstOrFail();

    $newPhotoPath = $request->file('photo')->store('student-profiles', 'public');

    if ($student->photo_path) {
        Storage::disk('public')->delete($student->photo_path);
    }

    $student->update([
        'photo_path' => $newPhotoPath,
    ]);

    AuditEvent::record('student.profile_photo_updated', $user, [
        'student_id' => $student->id,
    ]);

    return back()->with('status', 'Profile photo updated successfully.');
}

public function deletePhoto(Request $request): RedirectResponse
{
    /** @var User $user */
    $user = Auth::user();

    abort_unless($user->hasRole('STUDENT') && $user->student()->exists(), 403);

    $student = $user->student()->firstOrFail();

    if ($student->photo_path) {
        Storage::disk('public')->delete($student->photo_path);

        $student->update([
            'photo_path' => null,
        ]);

        AuditEvent::record('student.profile_photo_deleted', $user, [
            'student_id' => $student->id,
        ]);
    }

    return back()->with('status', 'Profile photo removed.');
}

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('student.login');
    }
}
