<?php

namespace App\Http\Controllers;

use App\Models\HrmEmployee;
use App\Models\HrmPerformanceReview;
use App\Services\HrmPerformanceDevelopmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class HrmPerformanceSelfServiceController
{
    public function index(Request $request)
    {
        Gate::authorize('ViewOwn:HrmPerformanceReview');
        $employee = HrmEmployee::query()->where('user_id', $request->user()->getKey())->firstOrFail();
        $reviews = HrmPerformanceReview::query()->with('items')->where('employee_id', $employee->getKey())->whereIn('status', ['approved', 'acknowledged'])->latest()->paginate(15);

        return view('hrm.performance.my-reviews', compact('reviews'));
    }

    public function acknowledge(Request $request, HrmPerformanceReview $review, HrmPerformanceDevelopmentService $service)
    {
        Gate::authorize('AcknowledgeOwn:HrmPerformanceReview');
        $data = $request->validate(['feedback' => ['nullable', 'string', 'max:2000']]);
        $service->acknowledge($review, $data['feedback'] ?? null);

        return redirect()->route('hrm.performance.my-reviews')->with('status', __('Performance review acknowledged.'));
    }
}
