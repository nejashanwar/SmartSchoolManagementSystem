<div class="hrm-module-panel space-y-5">
    <div class="hrm-module-heading flex flex-wrap items-center justify-between gap-3"><div><h3 class="text-base font-semibold">{{ __('Interviews') }}</h3><p class="text-sm text-gray-500">{{ __('Schedule interview panels, keep individual evaluations, and record a final recommendation.') }}</p></div>@can('Create:HrmInterview')<button wire:click="create" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Schedule interview') }}</button>@endcan</div>
    @if($formOpen)<form wire:submit="save" class="hrm-data-form grid gap-4 rounded-xl border p-5 md:grid-cols-2"><label class="grid gap-1 text-sm">{{ __('Applicant') }}<select wire:model="data.application_id" class="rounded-lg border-gray-300 dark:bg-gray-900"><option value="">{{ __('Select a shortlisted applicant') }}</option>@foreach($applications as $application)<option value="{{ $application->id }}">{{ $application->application_number }} · {{ $application->applicant_name }}</option>@endforeach</select>@error('data.application_id')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Interview start') }}<input type="datetime-local" wire:model="data.starts_at" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.starts_at')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Interview end') }}<input type="datetime-local" wire:model="data.ends_at" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.ends_at')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Location') }}<input wire:model="data.location" maxlength="180" class="rounded-lg border-gray-300 dark:bg-gray-900"></label><fieldset class="grid gap-2 md:col-span-2"><legend class="text-sm font-medium">{{ __('Interview panel') }}</legend><div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">@foreach($users as $user)<label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="data.panel_user_ids" value="{{ $user->id }}">{{ $user->name }} <span class="text-xs text-gray-500">{{ $user->email }}</span></label>@endforeach</div>@error('data.panel_user_ids')<span class="text-danger-600">{{ $message }}</span>@enderror</fieldset><div class="flex gap-2 md:col-span-2"><button class="rounded-lg bg-primary-600 px-4 py-2 text-white">{{ __('Save interview') }}</button><button type="button" wire:click="$set('formOpen', false)" class="rounded-lg border px-4 py-2">{{ __('Cancel') }}</button></div></form>@endif
    @if($evaluatingId)<form wire:submit="saveEvaluation" class="hrm-data-form hrm-evaluation-form grid gap-3 rounded-xl border border-primary-200 p-5 md:grid-cols-3"><label class="grid gap-1 text-sm">{{ __('Score (0–100)') }}<input type="number" min="0" max="100" wire:model="evaluation.score" class="rounded border-gray-300"></label><label class="grid gap-1 text-sm">{{ __('Recommendation') }}<select wire:model="evaluation.recommendation" class="rounded border-gray-300"><option value="shortlist">{{ __('Shortlist') }}</option><option value="reject">{{ __('Reject') }}</option><option value="reinterview">{{ __('Reinterview') }}</option></select></label><label class="grid gap-1 text-sm md:col-span-3">{{ __('Evaluation notes') }}<textarea wire:model="evaluation.notes" rows="3" class="rounded border-gray-300"></textarea>@error('evaluation.notes')<span class="text-danger-600">{{ $message }}</span>@enderror</label><button class="justify-self-start rounded bg-primary-600 px-4 py-2 text-sm text-white">{{ __('Save evaluation') }}</button></form>@endif
    @if($finalizingId)<form wire:submit="finalize" class="hrm-data-form hrm-finalization-form grid gap-3 rounded-xl border border-success-200 p-5 md:grid-cols-3"><label class="grid gap-1 text-sm">{{ __('Final recommendation') }}<select wire:model="finalRecommendation" class="rounded border-gray-300"><option value="shortlist">{{ __('Shortlist') }}</option><option value="reject">{{ __('Reject') }}</option><option value="reinterview">{{ __('Reinterview') }}</option></select></label><label class="grid gap-1 text-sm md:col-span-2">{{ __('Final notes') }}<textarea wire:model="finalNotes" rows="2" class="rounded border-gray-300"></textarea></label><button class="justify-self-start rounded bg-success-600 px-4 py-2 text-sm text-white">{{ __('Finalize interview') }}</button></form>@endif
    <section x-data="{ filtersOpen: true }" class="hrm-filter-section space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white px-5 py-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div><h4 class="text-sm font-bold text-gray-900 dark:text-white">{{ __('Interview Filters') }}</h4><p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Filter interview schedules, applicants and recommendations.') }}</p></div>
            <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()" aria-controls="hrm-interview-filters"
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                <span x-text="filtersOpen ? @js(__('Hide Filters')) : @js(__('Show Filters'))"></span>
                <svg class="h-4 w-4 transition-transform" :class="{ 'rotate-180': filtersOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd"/></svg>
            </button>
        </div>
        <div id="hrm-interview-filters" x-cloak x-show="filtersOpen" x-transition class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-3 dark:border-gray-700 dark:bg-gray-900">
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ __('Search interviews') }}
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Applicant, application number, vacancy or location') }}" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ __('Interview status') }}
                <select wire:model.live="statusFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All statuses') }}</option><option value="scheduled">{{ __('Scheduled') }}</option><option value="completed">{{ __('Completed') }}</option>
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ __('Final recommendation') }}
                <select wire:model.live="recommendationFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All recommendations') }}</option><option value="shortlist">{{ __('Shortlist') }}</option><option value="reject">{{ __('Reject') }}</option><option value="reinterview">{{ __('Reinterview') }}</option>
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ __('Interview date from') }}
                <input type="date" wire:model.live="dateFrom" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ __('Interview date to') }}
                <input type="date" wire:model.live="dateTo" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
            </label>
            <div class="flex items-end"><button type="button" wire:click="clearFilters" class="min-h-12 w-full rounded-xl border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">{{ __('Clear All Filters') }}</button></div>
        </div>
    </section>
    <div class="hrm-data-table overflow-x-auto rounded-2xl border"><table class="w-full min-w-[1050px] text-left text-sm"><thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900"><tr><th class="p-3">{{ __('Applicant') }}</th><th class="p-3">{{ __('Schedule') }}</th><th class="p-3">{{ __('Panel') }}</th><th class="p-3">{{ __('Evaluations') }}</th><th class="p-3">{{ __('Recommendation') }}</th><th class="p-3">{{ __('Actions') }}</th></tr></thead><tbody class="divide-y">@forelse($interviews as $interview)<tr><td class="p-3">{{ $interview->application->applicant_name }}<div class="text-xs text-gray-500">{{ $interview->application->vacancy->title }}</div></td><td class="p-3">{{ $interview->starts_at->format('Y-m-d H:i') }}<div class="text-xs text-gray-500">{{ $interview->location }}</div></td><td class="p-3">{{ $interview->panel->pluck('name')->join(', ') }}</td><td class="p-3">{{ $interview->evaluations_count }}@foreach($interview->evaluations as $evaluation)<div class="text-xs text-gray-500">{{ $evaluation->evaluator->name }}: {{ $evaluation->score ?? '—' }} · {{ __(str($evaluation->recommendation)->title()->toString()) }}</div>@endforeach</td><td class="p-3">
    <div>
        <span @class([
            'inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold ring-1 ring-inset',
            'bg-info-50 text-info-700 ring-info-600/20 dark:bg-info-400/10 dark:text-info-400' => $interview->status === 'scheduled',
            'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-400/10 dark:text-success-400' => $interview->status === 'completed',
        ])>
            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
            {{ __(str($interview->status)->title()->toString()) }}
        </span>
    </div>
    @if($interview->final_recommendation)
        <div class="mt-2">
            <span @class([
                'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                'bg-success-50 text-success-700 dark:bg-success-400/10 dark:text-success-400' => $interview->final_recommendation === 'shortlist',
                'bg-danger-50 text-danger-700 dark:bg-danger-400/10 dark:text-danger-400' => $interview->final_recommendation === 'reject',
                'bg-warning-50 text-warning-700 dark:bg-warning-400/10 dark:text-warning-400' => $interview->final_recommendation === 'reinterview',
            ])>
                {{ __(str($interview->final_recommendation)->title()->toString()) }}
            </span>
        </div>
    @endif
</td><td class="p-3"><div class="flex flex-wrap gap-2">@can('Update:HrmInterview')@if($interview->status === 'scheduled')<button wire:click="edit({{ $interview->id }})" class="text-primary-600">{{ __('Edit') }}</button>@endif @endcan @can('Evaluate:HrmInterview')@if($interview->status === 'scheduled')<button wire:click="beginEvaluation({{ $interview->id }})" class="text-primary-600">{{ __('Evaluate') }}</button>@endif @endcan @can('Finalize:HrmInterview')@if($interview->status === 'scheduled' && $interview->evaluations_count)<button wire:click="beginFinalization({{ $interview->id }})" class="text-success-600">{{ __('Finalize') }}</button>@endif @endcan</div></td></tr>@empty<tr><td colspan="6" class="p-6 text-center text-gray-500">{{ __('No interviews scheduled.') }}</td></tr>@endforelse</tbody></table></div>{{ $interviews->links() }}
</div>
