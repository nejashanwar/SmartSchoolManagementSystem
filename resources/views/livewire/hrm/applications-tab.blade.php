<div class="hrm-module-panel space-y-5">
    <div class="hrm-module-heading flex flex-wrap items-center justify-between gap-3"><div><h3 class="text-base font-semibold">{{ __('Applications') }}</h3><p class="text-sm text-gray-500">{{ __('Track applicants, protect their documents, and use the controlled selection workflow.') }}</p></div>@can('Create:HrmApplication')<button wire:click="create" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Register application') }}</button>@endcan</div>
    @if($temporaryCredentials)<div class="rounded-xl border border-warning-300 bg-warning-50 p-4 text-sm dark:bg-warning-950"><div class="font-semibold">{{ __('One-time staff login credentials') }}</div><div>{{ __('Username') }}: {{ $temporaryCredentials['username'] }} · {{ __('Email') }}: {{ $temporaryCredentials['email'] }} · {{ __('Temporary password') }}: <code>{{ $temporaryCredentials['password'] }}</code></div><button wire:click="dismissCredentials" class="mt-2 text-primary-700">{{ __('Dismiss') }}</button></div>@endif
    @if($formOpen)<form wire:submit="save" class="hrm-data-form grid gap-4 rounded-xl border p-5 md:grid-cols-2"><label class="grid gap-1 text-sm">{{ __('Vacancy') }}<select wire:model="data.vacancy_id" class="rounded-lg border-gray-300 dark:bg-gray-900"><option value="">{{ __('Select an open vacancy') }}</option>@foreach($vacancies as $vacancy)<option value="{{ $vacancy->id }}">{{ $vacancy->vacancy_number }} · {{ $vacancy->title }}</option>@endforeach</select>@error('data.vacancy_id')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Applicant name') }}<input wire:model="data.applicant_name" maxlength="240" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.applicant_name')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Phone') }}<input wire:model="data.phone" class="rounded-lg border-gray-300 dark:bg-gray-900"></label><label class="grid gap-1 text-sm">{{ __('Email') }}<input type="email" wire:model="data.email" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.email')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Qualification') }}<textarea wire:model="data.qualification" rows="3" class="rounded-lg border-gray-300 dark:bg-gray-900"></textarea></label><label class="grid gap-1 text-sm">{{ __('Experience years') }}<input type="number" min="0" max="80" step="1" wire:model="data.experience_years" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.experience_years')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Experience details') }}<textarea wire:model="data.experience_details" rows="3" class="rounded-lg border-gray-300 dark:bg-gray-900"></textarea></label><label class="grid gap-1 text-sm">{{ __('Application date') }}<input type="date" wire:model="data.application_date" class="rounded-lg border-gray-300 dark:bg-gray-900"></label><label class="grid gap-1 text-sm md:col-span-2">{{ __('Notes') }}<textarea wire:model="data.notes" rows="2" class="rounded-lg border-gray-300 dark:bg-gray-900"></textarea></label><div class="flex gap-2 md:col-span-2"><button class="rounded-lg bg-primary-600 px-4 py-2 text-white">{{ __('Save draft') }}</button><button type="button" wire:click="$set('formOpen', false)" class="rounded-lg border px-4 py-2">{{ __('Cancel') }}</button></div></form>@endif
    @if($documentApplicationId)<form wire:submit="uploadDocument" class="grid gap-3 rounded-xl border border-primary-200 p-4 md:grid-cols-4"><label class="grid gap-1 text-xs">{{ __('Document title') }}<input wire:model="documentTitle" class="rounded border-gray-300"></label><label class="grid gap-1 text-xs">{{ __('Document type') }}<select wire:model="documentType" class="rounded border-gray-300"><option value="cv">CV</option><option value="identity">{{ __('Identity') }}</option><option value="education_certificate">{{ __('Education certificate') }}</option><option value="experience_letter">{{ __('Experience letter') }}</option><option value="other">{{ __('Other') }}</option></select></label><label class="grid gap-1 text-xs">{{ __('File (PDF, image or Word; max 10 MB)') }}<input type="file" wire:model="documentFile" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="text-xs"></label><div class="flex items-end gap-2"><button class="rounded bg-primary-600 px-3 py-2 text-xs text-white">{{ __('Upload') }}</button><button type="button" wire:click="$set('documentApplicationId', null)" class="rounded border px-3 py-2 text-xs">{{ __('Cancel') }}</button></div>@error('documentFile')<span class="text-danger-600">{{ $message }}</span>@enderror</form>@endif
    <section x-data="{ filtersOpen: true }" class="hrm-filter-section space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white px-5 py-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div>
                <h4 class="text-sm font-bold text-gray-900 dark:text-white">{{ __('Application Filters') }}</h4>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Search and narrow applications by vacancy, status and application date.') }}</p>
            </div>
            <button type="button"
                    @click="filtersOpen = !filtersOpen"
                    :aria-expanded="filtersOpen.toString()"
                    aria-controls="hrm-application-filters"
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                <span x-text="filtersOpen ? @js(__('Hide Filters')) : @js(__('Show Filters'))"></span>
                <svg class="h-4 w-4 transition-transform" :class="{ 'rotate-180': filtersOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd"/>
                </svg>
            </button>
        </div>

        <div id="hrm-application-filters"
             x-cloak
             x-show="filtersOpen"
             x-transition
             class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-3 dark:border-gray-700 dark:bg-gray-900">

            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Search applications') }}
                <input type="search"
                       wire:model.live.debounce.300ms="search"
                       placeholder="{{ __('Applicant name or application number') }}"
                       class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
            </label>

            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Vacancy') }}
                <select wire:model.live="vacancyFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All vacancies') }}</option>
                    @foreach($filterVacancies as $filterVacancy)
                        <option value="{{ $filterVacancy->id }}">{{ $filterVacancy->vacancy_number }} · {{ $filterVacancy->title }}</option>
                    @endforeach
                </select>
            </label>

            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Application status') }}
                <select wire:model.live="statusFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach(['draft','submitted','under_review','shortlisted','interview','selected','rejected'] as $status)
                        <option value="{{ $status }}">{{ __(str($status)->replace('_',' ')->title()->toString()) }}</option>
                    @endforeach
                </select>
            </label>

            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Application date from') }}
                <input type="date" wire:model.live="applicationDateFrom"
                       class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
            </label>

            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                {{ __('Application date to') }}
                <input type="date" wire:model.live="applicationDateTo"
                       class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
            </label>

            <div class="flex items-end">
                <button type="button" wire:click="clearFilters"
                        class="inline-flex min-h-12 w-full items-center justify-center rounded-xl border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                    {{ __('Clear All Filters') }}
                </button>
            </div>
        </div>
    </section>
    <div class="hrm-data-table overflow-x-auto rounded-2xl border"><table class="w-full min-w-[1150px] text-left text-sm"><thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900"><tr><th class="p-3">{{ __('Applicant') }}</th><th class="p-3">{{ __('Vacancy') }}</th><th class="p-3">{{ __('Qualification / experience') }}</th><th class="p-3">{{ __('Documents') }}</th><th class="p-3">{{ __('Status') }}</th><th class="p-3">{{ __('Actions') }}</th></tr></thead><tbody class="divide-y">
        @forelse($applications as $application)<tr><td class="p-3"><div class="font-medium">{{ $application->applicant_name }}</div><div class="text-xs text-gray-500">{{ $application->application_number }} · {{ $application->phone }} · {{ $application->email }}</div></td><td class="p-3">{{ $application->vacancy->title }}</td><td class="p-3">{{ $application->qualification }}<div class="text-xs text-gray-500">{{ $application->experience_years }} {{ __('years') }}</div></td><td class="p-3"><div>{{ $application->documents_count }}</div>@foreach($application->documents as $document)<a class="mr-2 text-primary-600 underline" href="{{ route('admin.hrm.application-documents.download', $document) }}">{{ $document->title }}</a>@endforeach</td><td class="p-3">
                <span @class([
                    'inline-flex items-center rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset',
                    'bg-gray-100 text-gray-700 ring-gray-300 dark:bg-gray-700 dark:text-gray-200 dark:ring-gray-600' => $application->status === 'draft',
                    'bg-info-50 text-info-700 ring-info-600/20 dark:bg-info-400/10 dark:text-info-400' => in_array($application->status, ['submitted', 'under_review']),
                    'bg-warning-50 text-warning-700 ring-warning-600/20 dark:bg-warning-400/10 dark:text-warning-400' => in_array($application->status, ['shortlisted', 'interview']),
                    'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-400/10 dark:text-success-400' => $application->status === 'selected',
                    'bg-danger-50 text-danger-700 ring-danger-600/20 dark:bg-danger-400/10 dark:text-danger-400' => $application->status === 'rejected',
                ])>
                    <span class="mr-1.5 h-1.5 w-1.5 rounded-full bg-current"></span>
                    {{ __(str($application->status)->replace('_', ' ')->title()->toString()) }}
                </span>
                @if($application->hiredEmployee)
                    <div class="mt-2 text-xs font-semibold text-success-700 dark:text-success-400">
                        {{ __('Employee') }}: {{ $application->hiredEmployee->employee_number }}
                    </div>
                @endif
            <td class="p-3">
                <div class="flex flex-wrap gap-2">
                    @if($application->status === 'draft')
                        @can('Update:HrmApplication')
                            <button wire:click="edit({{ $application->id }})" class="text-primary-600">{{ __('Edit') }}</button>
                        @endcan
                        @can('Transition:HrmApplication')
                            <button wire:click="changeStatus({{ $application->id }}, 'submitted')" class="text-primary-600">{{ __('Submit') }}</button>
                        @endcan
                    @elseif($application->status === 'submitted')
                        @can('Transition:HrmApplication')
                            <button wire:click="changeStatus({{ $application->id }}, 'under_review')" class="text-primary-600">{{ __('Review') }}</button>
                            <button wire:click="changeStatus({{ $application->id }}, 'rejected')" class="text-danger-600">{{ __('Reject') }}</button>
                        @endcan
                    @elseif($application->status === 'under_review')
                        @can('Transition:HrmApplication')
                            <button wire:click="changeStatus({{ $application->id }}, 'shortlisted')" class="text-primary-600">{{ __('Shortlist') }}</button>
                            <button wire:click="changeStatus({{ $application->id }}, 'rejected')" class="text-danger-600">{{ __('Reject') }}</button>
                        @endcan
                    @elseif($application->status === 'shortlisted')
                        <span class="text-xs text-gray-500">{{ __('Schedule interview in Interviews tab') }}</span>
                        @can('Transition:HrmApplication')
                            <button wire:click="changeStatus({{ $application->id }}, 'rejected')" class="text-danger-600">{{ __('Reject') }}</button>
                        @endcan
                    @elseif($application->status === 'interview')
                        @can('Select:HrmApplication')
                            <button wire:click="changeStatus({{ $application->id }}, 'selected')" class="text-success-600">{{ __('Select / hire') }}</button>
                        @endcan
                        @can('Transition:HrmApplication')
                            <button wire:click="changeStatus({{ $application->id }}, 'rejected')" class="text-danger-600">{{ __('Reject') }}</button>
                        @endcan
                    @endif

                    @can('Upload:HrmApplicationDocument')
                        <button wire:click="beginDocumentUpload({{ $application->id }})" class="text-primary-600">{{ __('Add document') }}</button>
                    @endcan
                </div>
            </td>
        @empty<tr><td colspan="6" class="p-6 text-center text-gray-500">{{ __('No applications found.') }}</td></tr>@endforelse
    </tbody></table></div>{{ $applications->links() }}
</div>
