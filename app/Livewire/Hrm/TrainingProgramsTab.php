<?php

namespace App\Livewire\Hrm;

use App\Models\HrmTrainingProgram;
use App\Services\HrmPerformanceDevelopmentService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class TrainingProgramsTab extends Component
{
    public array $data = ['code' => '', 'title' => '', 'description' => '', 'provider' => '', 'trainer' => '', 'starts_on' => '', 'ends_on' => '', 'venue' => '', 'budget' => '0', 'currency' => 'ETB', 'objectives_text' => '', 'capacity' => null, 'status' => 'planned'];

    public ?int $programId = null;

    public function save(): void
    {
        $data = $this->validate(['data.code' => ['required', 'string', 'max:48', Rule::unique('hr_training_programs', 'code')->ignore($this->programId)], 'data.title' => ['required', 'string', 'max:180'], 'data.description' => ['nullable', 'string', 'max:4000'], 'data.provider' => ['nullable', 'string', 'max:180'], 'data.trainer' => ['nullable', 'string', 'max:180'], 'data.starts_on' => ['required', 'date'], 'data.ends_on' => ['required', 'date', 'after_or_equal:data.starts_on'], 'data.venue' => ['nullable', 'string', 'max:180'], 'data.budget' => ['required', 'numeric', 'min:0', 'decimal:0,2'], 'data.currency' => ['required', 'size:3'], 'data.objectives_text' => ['nullable', 'string', 'max:4000'], 'data.capacity' => ['nullable', 'integer', 'min:1'], 'data.status' => ['required', Rule::in(['planned', 'open', 'in_progress', 'completed', 'cancelled'])]])['data'];
        $data['objectives'] = collect(preg_split('/\r\n|\r|\n/', $data['objectives_text']))->map(fn ($line) => trim($line))->filter()->values()->all();
        unset($data['objectives_text']);
        app(HrmPerformanceDevelopmentService::class)->saveTrainingProgram($data, $this->programId ? HrmTrainingProgram::findOrFail($this->programId) : null);
        $this->programId = null;
        $this->dispatch('notify', message: __('Training program saved.'));
    }

    public function edit(int $id): void
    {
        $program = HrmTrainingProgram::findOrFail($id);
        $this->programId = $program->getKey();
        $this->data = [...$program->only(['code', 'title', 'description', 'provider', 'trainer', 'venue', 'budget', 'currency', 'capacity', 'status']),
            'starts_on' => $program->starts_on->toDateString(), 'ends_on' => $program->ends_on->toDateString(),
            'objectives_text' => implode("\n", $program->objectives ?? [])];
    }

    public function render()
    {
        return view('livewire.hrm.training-programs-tab', ['programs' => HrmTrainingProgram::query()->withCount('employeeTrainings')->latest('starts_on')->paginate(15)]);
    }
}
