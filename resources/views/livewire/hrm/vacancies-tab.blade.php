<div class="hrm-module-panel space-y-5">
    <div class="hrm-module-heading flex flex-wrap items-center justify-between gap-3"><div><h3 class="text-base font-semibold">{{ __('Vacancies') }}</h3><p class="text-sm text-gray-500">{{ __('Create, review and approve open positions before applications are accepted.') }}</p></div>
        @can('Create:HrmVacancy')<button type="button" wire:click="create" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Create vacancy') }}</button>@endcan</div>
    @if($formOpen)
        <form wire:submit="save" class="hrm-data-form grid gap-4 rounded-xl border p-5 md:grid-cols-2">
            <label class="grid gap-1 text-sm">{{ __('Vacancy title') }}<input wire:model="data.title" maxlength="160" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.title')<span class="text-danger-600">{{ $message }}</span>@enderror</label>
            <label class="grid gap-1 text-sm">{{ __('Department') }}<select wire:model.live="data.department_id" class="rounded-lg border-gray-300 dark:bg-gray-900"><option value="">{{ __('Select a department') }}</option>@foreach($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}</option>@endforeach</select>@error('data.department_id')<span class="text-danger-600">{{ $message }}</span>@enderror</label>
            <label class="grid gap-1 text-sm">{{ __('Position') }}<select wire:model="data.position_id" class="rounded-lg border-gray-300 dark:bg-gray-900"><option value="">{{ __('Select a position') }}</option>@foreach($positions as $position)<option value="{{ $position->id }}">{{ $position->title }}</option>@endforeach</select>@error('data.position_id')<span class="text-danger-600">{{ $message }}</span>@enderror</label>
            <label class="grid gap-1 text-sm">{{ __('Number of employees required') }}<input type="number" min="1" wire:model="data.employees_required" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.employees_required')<span class="text-danger-600">{{ $message }}</span>@enderror</label>
            <label class="grid gap-1 text-sm">{{ __('Employment type') }}<select wire:model="data.employment_type" class="rounded-lg border-gray-300 dark:bg-gray-900">@foreach(['permanent','fixed_term','temporary','probation','part_time','other'] as $type)<option value="{{ $type }}">{{ __(str($type)->replace('_',' ')->title()->toString()) }}</option>@endforeach</select>@error('data.employment_type')<span class="text-danger-600">{{ $message }}</span>@enderror</label>
            <label class="grid gap-1 text-sm">{{ __('Application opening date') }}<input type="date" wire:model="data.opens_on" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.opens_on')<span class="text-danger-600">{{ $message }}</span>@enderror</label>
            <label class="grid gap-1 text-sm">{{ __('Application closing date') }}<input type="date" wire:model="data.closes_on" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.closes_on')<span class="text-danger-600">{{ $message }}</span>@enderror</label>
            <label class="grid gap-1 text-sm md:col-span-2">{{ __('Job description') }}<textarea wire:model="data.job_description" rows="4" class="rounded-lg border-gray-300 dark:bg-gray-900"></textarea>@error('data.job_description')<span class="text-danger-600">{{ $message }}</span>@enderror</label>
            <label class="grid gap-1 text-sm">{{ __('Qualification requirements') }}<textarea wire:model="data.qualification_requirements" rows="3" class="rounded-lg border-gray-300 dark:bg-gray-900"></textarea>@error('data.qualification_requirements')<span class="text-danger-600">{{ $message }}</span>@enderror</label>
            <label class="grid gap-1 text-sm">{{ __('Experience requirements') }}<textarea wire:model="data.experience_requirements" rows="3" class="rounded-lg border-gray-300 dark:bg-gray-900"></textarea>@error('data.experience_requirements')<span class="text-danger-600">{{ $message }}</span>@enderror</label>
            <div class="flex gap-2 md:col-span-2"><button class="rounded-lg bg-primary-600 px-4 py-2 text-sm text-white">{{ __('Save draft') }}</button><button type="button" wire:click="cancel" class="rounded-lg border px-4 py-2 text-sm">{{ __('Cancel') }}</button></div>
        </form>
    @endif
    <section x-data="{ filtersOpen: true }" class="hrm-filter-section space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white px-5 py-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div>
                <h4 class="text-sm font-bold text-gray-900 dark:text-white">{{ __('Vacancy Filters') }}</h4>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Find vacancies by title, status, department, position or employment type.') }}</p>
            </div>
            <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()" aria-controls="hrm-vacancy-filters"
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                <span x-text="filtersOpen ? @js(__('Hide Filters')) : @js(__('Show Filters'))"></span>
                <svg class="h-4 w-4 transition-transform" :class="{ 'rotate-180': filtersOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd"/></svg>
            </button>
        </div>
        <div id="hrm-vacancy-filters" x-cloak x-show="filtersOpen" x-transition
             class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-3 dark:border-gray-700 dark:bg-gray-900">
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Search vacancies') }}
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Vacancy number or title') }}"
                       class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Status') }}
                <select wire:model.live="statusFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach(['draft','approved','open','closed','rejected'] as $status)
                        <option value="{{ $status }}">{{ __(str($status)->title()->toString()) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Department') }}
                <select wire:model.live="departmentFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All departments') }}</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Position') }}
                <select wire:model.live="positionFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All positions') }}</option>
                    @foreach($filterPositions as $position)
                        <option value="{{ $position->id }}">{{ $position->title }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Employment type') }}
                <select wire:model.live="employmentTypeFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All employment types') }}</option>
                    @foreach(['permanent','fixed_term','temporary','probation','part_time','other'] as $type)
                        <option value="{{ $type }}">{{ __(str($type)->replace('_',' ')->title()->toString()) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end">
                <button type="button" wire:click="clearFilters" class="min-h-12 w-full rounded-xl border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                    {{ __('Clear All Filters') }}
                </button>
            </div>
        </div>
    </section>
    <div class="hrm-data-table overflow-x-auto rounded-2xl border"><table class="w-full min-w-[950px] text-left text-sm"><thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900"><tr><th class="p-3">{{ __('Vacancy') }}</th><th class="p-3">{{ __('Department / position') }}</th><th class="p-3">{{ __('Applications') }}</th><th class="p-3">{{ __('Dates') }}</th><th class="p-3">{{ __('Status') }}</th><th class="p-3"></th></tr></thead><tbody class="divide-y">
        @forelse($vacancies as $vacancy)<tr><td class="p-3"><div class="font-medium">{{ $vacancy->title }}</div><div class="text-xs text-gray-500">{{ $vacancy->vacancy_number }} · {{ __('Required') }}: {{ $vacancy->employees_required }}</div></td><td class="p-3">{{ $vacancy->department->name }}<div class="text-xs text-gray-500">{{ $vacancy->position->title }}</div></td><td class="p-3">{{ $vacancy->applications_count }}</td><td class="p-3">{{ $vacancy->opens_on->format('Y-m-d') }} – {{ $vacancy->closes_on->format('Y-m-d') }}</td><td class="p-3">
                <span @class([
                    'inline-flex items-center rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset',
                    'bg-gray-100 text-gray-700 ring-gray-300 dark:bg-gray-700 dark:text-gray-200 dark:ring-gray-600' => $vacancy->status === 'draft',
                    'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-400/10 dark:text-success-400' => $vacancy->status === 'approved' || $vacancy->status === 'open',
                    'bg-danger-50 text-danger-700 ring-danger-600/20 dark:bg-danger-400/10 dark:text-danger-400' => $vacancy->status === 'rejected',
                    'bg-warning-50 text-warning-700 ring-warning-600/20 dark:bg-warning-400/10 dark:text-warning-400' => $vacancy->status === 'closed',
                ])>
                    <span class="mr-1.5 h-1.5 w-1.5 rounded-full bg-current"></span>
                    {{ __(str($vacancy->status)->title()->toString()) }}
                </span>
            </td><td class="p-3 text-right space-x-2">@if(in_array($vacancy->status,['draft','rejected']))@can('Update:HrmVacancy')<button wire:click="edit({{ $vacancy->id }})" class="text-primary-600">{{ __('Edit') }}</button>@endcan @can('Approve:HrmVacancy')<button wire:click="approve({{ $vacancy->id }})" class="text-success-600">{{ __('Approve') }}</button>@endcan @endif</td></tr>
        @empty<tr><td colspan="6" class="p-6 text-center text-gray-500">{{ __('No vacancies found.') }}</td></tr>@endforelse
    </tbody></table></div>{{ $vacancies->links() }}
</div>
