<x-filament-panels::page>
    <div class="space-y-8">

        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div class="mb-5">
                <h2 class="text-lg font-bold text-gray-950 dark:text-white">
                    {{ $editingTimetableId ? 'Edit timetable draft' : 'Create weekly timetable' }}
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Select an academic year, semester and section, then add its weekly lessons.
                </p>
            </div>

            <form wire:submit="save" class="space-y-5">
                {{ $this->form }}

                <div class="flex flex-wrap justify-end gap-3">
                    @if ($editingTimetableId)
                        <x-filament::button
                            color="gray"
                            type="button"
                            wire:click="cancelEdit"
                        >
                            Cancel editing
                        </x-filament::button>
                    @endif

                    <x-filament::button type="submit">
                        {{ $editingTimetableId ? 'Update draft' : 'Save as draft' }}
                    </x-filament::button>
                </div>
            </form>
        </div>

        <div class="space-y-4">
            <div>
                <h2 class="text-lg font-bold text-gray-950 dark:text-white">
                    Saved timetables
                </h2>
                <p class="text-sm text-gray-500">
                    Manage drafts and published weekly schedules.
                </p>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                <table class="w-full min-w-[1150px] text-sm">
                    <thead class="bg-gray-50 text-left dark:bg-gray-800">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3">Academic year</th>
                            <th class="whitespace-nowrap px-4 py-3">Semester</th>
                            <th class="whitespace-nowrap px-4 py-3">Grade / Section</th>
                            <th class="whitespace-nowrap px-4 py-3">Lessons</th>
                            <th class="whitespace-nowrap px-4 py-3">Status</th>
                            <th class="whitespace-nowrap px-4 py-3">Published at</th>
                            <th class="whitespace-nowrap px-4 py-3">Actions</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($this->getTimetables() as $timetable)
                            <tr wire:key="timetable-{{ $timetable->id }}">
                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ $timetable->academicYear?->name }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ $timetable->term?->name }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ $timetable->section?->grade?->name }}
                                    -
                                    {{ $timetable->section?->name }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ $timetable->entries_count }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($timetable->isPublished())
                                        <x-filament::badge color="success">
                                            Published
                                        </x-filament::badge>
                                    @else
                                        <x-filament::badge color="gray">
                                            Draft
                                        </x-filament::badge>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ $timetable->published_at?->format('M d, Y H:i') ?? '—' }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        @if ($timetable->isPublished())
                                            @can('Publish:Timetable')
                                                <x-filament::button
                                                    size="xs"
                                                    color="warning"
                                                    wire:click="unpublish({{ $timetable->id }})"
                                                    wire:confirm="Unpublish this timetable? It will no longer appear in the portals."
                                                >
                                                    Unpublish
                                                </x-filament::button>
                                            @endcan
                                        @else
                                            @can('Update:Timetable')
                                                <x-filament::button
                                                    size="xs"
                                                    color="gray"
                                                    wire:click="edit({{ $timetable->id }})"
                                                >
                                                    Edit
                                                </x-filament::button>
                                            @endcan

                                            @can('Publish:Timetable')
                                                <x-filament::button
                                                    size="xs"
                                                    color="success"
                                                    wire:click="publish({{ $timetable->id }})"
                                                    wire:confirm="Publish this timetable? It will become visible in the relevant portals."
                                                >
                                                    Publish
                                                </x-filament::button>
                                            @endcan

                                            @can('Delete:Timetable')
                                                <x-filament::button
                                                    size="xs"
                                                    color="danger"
                                                    wire:click="delete({{ $timetable->id }})"
                                                    wire:confirm="Permanently delete this draft timetable?"
                                                >
                                                    Delete
                                                </x-filament::button>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-6 text-center text-gray-500">
                                    No timetables have been created yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
