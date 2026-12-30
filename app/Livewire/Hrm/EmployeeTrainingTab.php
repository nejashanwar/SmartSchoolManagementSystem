<?php

namespace App\Livewire\Hrm;

use App\Models\HrmEmployee;
use App\Models\HrmEmployeeTraining;
use App\Models\HrmTrainingProgram;
use App\Services\HrmPerformanceDevelopmentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class EmployeeTrainingTab extends Component
{
    use WithFileUploads;

    public array $data = ['employee_id' => '', 'training_program_id' => ''];

    public array $updates = [];

    public $certificateUpload = null;

    public function register(): void
    {
        $data = $this->validate(['data.employee_id' => ['required', 'exists:hr_employees,id'], 'data.training_program_id' => ['required', 'exists:hr_training_programs,id']])['data'];
        app(HrmPerformanceDevelopmentService::class)->registerEmployee((int) $data['training_program_id'], (int) $data['employee_id']);
        $this->dispatch('notify', message: __('Employee registered for training.'));
    }

    public function save(int $id): void
    {
        $training = HrmEmployeeTraining::findOrFail($id);
        $input = $this->updates[$id] ?? [];
        $data = validator([
            'attended' => $input['attended'] ?? $training->attended,
            'completion_status' => $input['completion_status'] ?? $training->completion_status,
            'assessment_result' => $input['assessment_result'] ?? $training->assessment_result,
            'feedback' => $input['feedback'] ?? $training->feedback,
        ], ['attended' => ['required', 'boolean'], 'completion_status' => ['required', Rule::in(['registered', 'attended', 'completed', 'failed', 'cancelled'])], 'assessment_result' => ['nullable', 'numeric', 'min:0', 'max:100'], 'feedback' => ['nullable', 'string', 'max:2000']])->validate();
        app(HrmPerformanceDevelopmentService::class)->updateEmployeeTraining($training, $data);
        $this->dispatch('notify', message: __('Employee training record updated.'));
    }

    public function uploadCertificate(int $id): void
    {
        $this->validate(['certificateUpload' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192']]);
        $training = HrmEmployeeTraining::findOrFail($id);
        Gate::authorize('Upload:HrmEmployeeTrainingCertificate');
        Gate::authorize('Update:HrmEmployeeTraining');
        $path = $this->certificateUpload->store('hrm/training-certificates/'.$training->getKey(), 'local');
        $previousPath = $training->certificate_path;
        app(HrmPerformanceDevelopmentService::class)->updateEmployeeTraining($training, [
            'attended' => $training->attended, 'completion_status' => $training->completion_status,
            'assessment_result' => $training->assessment_result, 'feedback' => $training->feedback,
            'certificate_path' => $path, 'certificate_name' => $this->certificateUpload->getClientOriginalName(),
        ]);
        if ($previousPath) {
            Storage::disk('local')->delete($previousPath);
        }
        $this->certificateUpload = null;
        $this->dispatch('notify', message: __('Training certificate uploaded.'));
    }

    public function render()
    {
        return view('livewire.hrm.employee-training-tab', [
            'records' => HrmEmployeeTraining::query()->with(['employee.department', 'trainingProgram'])->latest()->paginate(20),
            'programs' => HrmTrainingProgram::query()->where('status', 'open')->whereDate('starts_on', '>=', today())->orderBy('starts_on')->get(),
            'employees' => HrmEmployee::query()->whereIn('employment_status', ['active', 'on_leave'])->orderBy('first_name')->get(),
        ]);
    }
}
