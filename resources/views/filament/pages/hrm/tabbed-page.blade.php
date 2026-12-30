<x-filament-panels::page>
    <div @class([
        'hrm-workspace space-y-6',
        'hrm-recruitment-workspace' => $this instanceof \App\Filament\Pages\Hrm\RecruitmentAndContracts,
    ])>

        <header class="hrm-workspace-header relative overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="relative z-10 flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                <div class="flex items-start gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-primary-600 text-white shadow-lg shadow-primary-600/20">
                        <x-heroicon-o-user-group class="h-7 w-7" />
                    </div>

                    <div>
                        <div class="mb-1 flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-[0.16em] text-primary-600 dark:text-primary-400">
                                {{ __('Human Resource Management') }}
                            </span>
                            <span class="rounded-full bg-success-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-success-700 dark:bg-success-400/10 dark:text-success-400">
                                {{ __('Workspace') }}
                            </span>
                        </div>

                        <h2 class="text-2xl font-bold tracking-tight text-gray-950 dark:text-white">
                            {{ $this->pageTitle() }}
                        </h2>

                        <p class="mt-1 max-w-2xl text-sm leading-6 text-gray-500 dark:text-gray-400">
                            {{ __('Manage your workforce and HR operations in one organized workspace.') }}
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-100 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300">
                        <x-heroicon-o-squares-2x2 class="h-5 w-5" />
                    </div>
                    <div>
                        <div class="text-xs font-medium text-gray-500 dark:text-gray-400">
                            {{ __('Available sections') }}
                        </div>
                        <div class="text-lg font-bold text-gray-900 dark:text-white">
                            {{ count($this->visibleTabs()) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="pointer-events-none absolute -right-12 -top-20 h-56 w-56 rounded-full bg-primary-500/5 blur-3xl"></div>
        </header>

        {{-- Tab navigation --}}
        <nav class="hrm-workspace-navigation rounded-2xl border border-gray-200 bg-white p-2 shadow-sm dark:border-gray-700 dark:bg-gray-900"
             role="tablist"
             aria-label="{{ $this->pageTitle() }}">

            <div class="flex gap-2 overflow-x-auto pb-1">
                @foreach ($this->visibleTabs() as $key => $tab)
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}"
                        wire:click="setActiveTab('{{ $key }}')"
                        @class([
                            'hrm-workspace-tab group relative flex min-w-max items-center gap-3 rounded-xl border px-4 py-3 text-left transition-all duration-200',
                            'is-active border-primary-600 bg-primary-600 text-white shadow-md shadow-primary-600/20' => $activeTab === $key,
                            'border-transparent bg-transparent text-gray-600 hover:border-gray-200 hover:bg-gray-50 dark:text-gray-300 dark:hover:border-gray-700 dark:hover:bg-gray-800' => $activeTab !== $key,
                        ])
                    >
                        <span @class([
                            'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition',
                            'bg-white/15 text-white' => $activeTab === $key,
                            'bg-gray-100 text-gray-500 group-hover:bg-primary-50 group-hover:text-primary-700 dark:bg-gray-800 dark:text-gray-400 dark:group-hover:bg-primary-400/10 dark:group-hover:text-primary-300' => $activeTab !== $key,
                        ])>
                            @switch($key)
                                @case('vacancies')
                                    <x-heroicon-o-briefcase class="h-5 w-5" />
                                    @break
                                @case('applications')
                                    <x-heroicon-o-user-group class="h-5 w-5" />
                                    @break
                                @case('interviews')
                                    <x-heroicon-o-calendar-days class="h-5 w-5" />
                                    @break
                                @case('employment-contracts')
                                    <x-heroicon-o-document-text class="h-5 w-5" />
                                    @break
                                @case('contract-renewals')
                                    <x-heroicon-o-arrow-path class="h-5 w-5" />
                                    @break
                                @default
                                    <x-heroicon-o-squares-2x2 class="h-5 w-5" />
                            @endswitch
                        </span>

                        <span class="min-w-0">
                            <span class="block text-sm font-bold">
                                {{ $tab['label'] }}
                            </span>
                            <span @class([
                                'mt-0.5 block max-w-[190px] truncate text-xs',
                                'text-white/75' => $activeTab === $key,
                                'text-gray-400 dark:text-gray-500' => $activeTab !== $key,
                            ])>
                                {{ $tab['description'] }}
                            </span>
                        </span>

                        @if ($activeTab === $key)
                            <span class="ml-1 h-2 w-2 shrink-0 rounded-full bg-white"></span>
                        @endif
                    </button>
                @endforeach
            </div>
        </nav>

        {{-- Active tab content --}}
        @php($tab = $this->activeTabContent())

        <section role="tabpanel" class="hrm-workspace-content min-w-0">
            @if ($component = $this->activeTabComponent())
                @livewire($component, [], key('hrm-tab-'.$activeTab))
            @else
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
                    <h3 class="text-lg font-bold text-gray-950 dark:text-white">
                        {{ $tab['label'] }}
                    </h3>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                        {{ $tab['description'] }}
                    </p>
                    <div class="mt-5 rounded-xl border border-dashed border-gray-300 bg-gray-50 p-5 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-400">
                        {{ __('This tab is registered in the HRM foundation. Its workflow and records will be added in the matching implementation phase.') }}
                    </div>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
