<div class="w-full lg:ps-64">
    <div class="p-4 sm:p-6 lg:pt-1.5 space-y-4 sm:space-y-6">
        {{-- Breadcrumb --}}
        <ol class="flex items-center whitespace-nowrap">
            <li class="inline-flex items-center">
                <a class="flex items-center text-sm text-gray-500 hover:text-blue-600 focus:outline-none focus:text-blue-600 dark:text-neutral-500 dark:hover:text-blue-500 dark:focus:text-blue-500"
                    href="{{ route('dashboard') }}">
                    Home
                </a>
                <svg class="shrink-0 mx-2 size-4 text-gray-400 dark:text-neutral-600" xmlns="http://www.w3.org/2000/svg"
                    width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m9 18 6-6-6-6"></path>
                </svg>
            </li>
            <li class="inline-flex items-center">
                <a class="flex items-center text-sm text-gray-500 hover:text-blue-600 focus:outline-none focus:text-blue-600 dark:text-neutral-500 dark:hover:text-blue-500 dark:focus:text-blue-500"
                    href="#">
                    Report
                </a>
                <svg class="shrink-0 mx-2 size-4 text-gray-400 dark:text-neutral-600" xmlns="http://www.w3.org/2000/svg"
                    width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m9 18 6-6-6-6"></path>
                </svg>
            </li>
            <li class="inline-flex items-center text-sm font-semibold text-gray-800 truncate dark:text-neutral-200"
                aria-current="page">
                Employee TAT
            </li>
        </ol>
        {{-- End of Breadcrumb --}}

        {{-- Filters --}}
        <div class="max-w-full px-2 sm:px-6 lg:px-2 mx-auto">
            <div
                class="bg-white border border-gray-200 rounded-xl shadow-sm p-4 dark:bg-neutral-900 dark:border-neutral-700">
                <div class="flex flex-wrap gap-2 items-center">
                    <div class="w-full md:w-[420px]">
                        <label for="officeFilter" class="sr-only">Unit/Office</label>
                        <select wire:model="officeFilter" name="officeFilter"
                            class="bg-neutral-50 border border-gray-200 text-gray-600 text-sm shadow-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-neutral-800 dark:border-neutral-600 dark:placeholder-neutral-400 dark:text-neutral-200 dark:[color-scheme:dark] dark:focus:ring-blue-500 dark:focus:border-blue-500">
                            <option value="">All Units/Offices</option>
                            @foreach ($offices as $officeOption)
                                <option value="{{ $officeOption['id'] }}">
                                    {{ $officeOption['officeName'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-[130px]">
                        <label for="startDate" class="sr-only">Start Date</label>
                        <input type="date" wire:model="startDate" name="startDate"
                            class="bg-neutral-50 border border-gray-200 text-gray-600 text-sm shadow-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-neutral-800 dark:border-neutral-600 dark:placeholder-neutral-400 dark:text-neutral-200 dark:[color-scheme:dark] dark:focus:ring-blue-500 dark:focus:border-blue-500"
                            placeholder="Select date">
                    </div>
                    <div class="min-w-[130px]">
                        <label for="endDate" class="sr-only">End Date</label>
                        <input type="date" wire:model="endDate" name="endDate"
                            class="bg-neutral-50 border border-gray-200 text-gray-600 text-sm shadow-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-neutral-800 dark:border-neutral-600 dark:placeholder-neutral-400 dark:text-neutral-200 dark:[color-scheme:dark] dark:focus:ring-blue-500 dark:focus:border-blue-500"
                            placeholder="Select date">
                    </div>
                    <div>
                        <button type="button" wire:click="applyFilters"
                            class="py-2.5 px-4 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-transparent bg-blue-600 text-white hover:bg-blue-700 focus:outline-none focus:bg-blue-700 disabled:opacity-50 disabled:pointer-events-none">
                            <svg class="shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24"
                                height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
                            </svg>
                            <span wire:loading.remove wire:target="applyFilters">Filter</span>
                            <span wire:loading wire:target="applyFilters">Loading...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        {{-- End of Filters --}}

        {{-- Overall Stat Cards --}}
        <div class="max-w-full px-2 sm:px-6 lg:px-2 mx-auto">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">
                <div class="flex flex-col bg-white border shadow-sm rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
                    <div class="p-4 md:p-5">
                        <p class="text-xs uppercase tracking-wide text-gray-500">Documents Handled</p>
                        <h3 class="mt-1 text-xl sm:text-2xl font-medium text-gray-800 dark:text-neutral-200 tabular-nums">
                            {{ number_format($totals['documents']) }}
                        </h3>
                    </div>
                </div>
                <div class="flex flex-col bg-white border shadow-sm rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
                    <div class="p-4 md:p-5">
                        <p class="text-xs uppercase tracking-wide text-sky-500">Average</p>
                        <h3 class="mt-1 text-xl sm:text-2xl font-medium text-sky-600 dark:text-sky-400 tabular-nums">
                            {{ $this->formatMinutes($totals['average']) }}
                        </h3>
                    </div>
                </div>
                <div class="flex flex-col bg-white border shadow-sm rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
                    <div class="p-4 md:p-5">
                        <p class="text-xs uppercase tracking-wide text-emerald-500">Fastest</p>
                        <h3 class="mt-1 text-xl sm:text-2xl font-medium text-emerald-600 dark:text-emerald-400 tabular-nums">
                            {{ $this->formatMinutes($totals['fastest']) }}
                        </h3>
                    </div>
                </div>
                <div class="flex flex-col bg-white border shadow-sm rounded-xl dark:bg-neutral-900 dark:border-neutral-800">
                    <div class="p-4 md:p-5">
                        <p class="text-xs uppercase tracking-wide text-rose-500">Slowest</p>
                        <h3 class="mt-1 text-xl sm:text-2xl font-medium text-rose-600 dark:text-rose-400 tabular-nums">
                            {{ $this->formatMinutes($totals['slowest']) }}
                        </h3>
                    </div>
                </div>
            </div>
        </div>
        {{-- End of Overall Stat Cards --}}

        {{-- Employee TAT Table --}}
        <div class="max-w-full px-2 sm:px-6 lg:px-2 mx-auto">
            <div class="flex flex-col">
                <div class="-m-1.5 overflow-x-auto">
                    <div class="p-1.5 min-w-full inline-block align-middle">
                        <div
                            class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden dark:bg-neutral-900 dark:border-neutral-700">
                            {{-- Header --}}
                            <div
                                class="px-6 py-4 grid gap-3 md:flex md:justify-between md:items-center border-gray-200 dark:border-neutral-700">
                                <div>
                                    <h2 class="text-xl font-bold text-emerald-700 dark:text-neutral-200">
                                        Processing Time Per Employee
                                    </h2>
                                    <p class="text-sm text-gray-500 dark:text-neutral-400">
                                        From receiving (or being endorsed) a document until endorsing, forwarding or
                                        closing it.
                                    </p>
                                </div>
                            </div>
                            {{-- End of Header --}}

                            <table class="min-w-full divide-y divide-gray-200 dark:divide-neutral-700"
                                wire:loading.class="opacity-50"
                                wire:target="applyFilters,sortBy,gotoPage,nextPage,previousPage">
                                <thead class="bg-gray-50 dark:bg-neutral-800">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-start">
                                            <span class="text-xs font-semibold uppercase text-gray-800 dark:text-neutral-200">
                                                Employee
                                            </span>
                                        </th>
                                        <th scope="col" class="px-6 py-3 text-start">
                                            <span class="text-xs font-semibold uppercase text-gray-800 dark:text-neutral-200">
                                                Office
                                            </span>
                                        </th>
                                        @foreach ([
                                            'documents' => ['Handled', 'text-gray-500 hover:text-gray-700'],
                                            'avg' => ['Average', 'text-sky-500 hover:text-sky-600'],
                                            'min' => ['Fastest', 'text-emerald-500 hover:text-emerald-600'],
                                            'max' => ['Slowest', 'text-rose-500 hover:text-rose-600'],
                                            'sum' => ['Total Time', 'text-gray-500 hover:text-gray-700'],
                                        ] as $column => [$label, $classes])
                                            <th scope="col" class="px-6 py-3 text-center">
                                                <button type="button" wire:click="sortBy('{{ $column }}')"
                                                    class="inline-flex items-center gap-x-1 text-xs font-semibold uppercase {{ $classes }}">
                                                    {{ $label }}
                                                    @if ($sortColumn === $column)
                                                        <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                                                    @else
                                                        <span class="text-gray-300 dark:text-neutral-600">↕</span>
                                                    @endif
                                                </button>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-gray-200 dark:divide-neutral-700">
                                    @forelse ($rows as $employee)
                                        <tr wire:key="employee-{{ $employee['id'] }}"
                                            class="bg-white hover:bg-gray-50 dark:bg-neutral-900 dark:hover:bg-neutral-800">
                                            <td class="size-px whitespace-nowrap">
                                                <div class="px-6 py-4 font-semibold text-emerald-900 dark:text-neutral-200">
                                                    {{ $employee['name'] }}
                                                </div>
                                            </td>
                                            <td class="size-px whitespace-nowrap">
                                                <div class="px-6 py-4 text-sm text-gray-600 dark:text-neutral-400">
                                                    {{ $employee['office'] ?: '—' }}
                                                </div>
                                            </td>
                                            <td class="size-px whitespace-nowrap text-center">
                                                <div class="px-6 py-4 text-gray-800 dark:text-neutral-200 tabular-nums">
                                                    {{ number_format($employee['documents']) }}
                                                </div>
                                            </td>
                                            <td class="size-px whitespace-nowrap text-center">
                                                <div class="px-6 py-4 font-semibold text-sky-600 dark:text-sky-400 tabular-nums">
                                                    {{ $this->formatMinutes($employee['avg']) }}
                                                </div>
                                            </td>
                                            <td class="size-px whitespace-nowrap text-center">
                                                <div class="px-6 py-4 text-emerald-600 dark:text-emerald-400 tabular-nums">
                                                    {{ $this->formatMinutes($employee['min']) }}
                                                </div>
                                            </td>
                                            <td class="size-px whitespace-nowrap text-center">
                                                <div class="px-6 py-4 text-rose-600 dark:text-rose-400 tabular-nums">
                                                    {{ $this->formatMinutes($employee['max']) }}
                                                </div>
                                            </td>
                                            <td class="size-px whitespace-nowrap text-center">
                                                <div class="px-6 py-4 text-gray-800 dark:text-neutral-200 tabular-nums">
                                                    {{ $this->formatMinutes($employee['sum']) }}
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td class="text-center py-5 font-bold text-lg text-gray-800 dark:text-neutral-200"
                                                colspan="7">
                                                No records found!
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>

                            {{-- Pagination --}}
                            @if ($rows->hasPages())
                                <div class="px-6 py-4 border-t border-gray-200 dark:border-neutral-700">
                                    {{ $rows->links('livewire.partials.pagination') }}
                                </div>
                            @endif
                            {{-- End of Pagination --}}

                            <div
                                class="px-6 py-3 border-t border-gray-200 text-xs text-gray-500 dark:border-neutral-700 dark:text-neutral-400">
                                Working hours: Mon–Fri 8:00 AM–5:00 PM (9 hours a day, lunch included); holidays are not excluded. Covers
                                documents created within the selected dates.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- End of Employee TAT Table --}}
    </div>
</div>
