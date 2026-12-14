<div class="space-y-4">

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="w-full sm:max-w-xs">
            <label for="attendance-date" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">
                Attendance Date
            </label>
            <x-filament::input.wrapper>
                <x-filament::input
                    id="attendance-date"
                    type="date"
                    wire:model.live="attendanceDate"
                    aria-label="Filter attendance by date"
                />
            </x-filament::input.wrapper>
        </div>
        @if ($attendanceDate)
            <x-filament::button
                type="button"
                color="gray"
                outlined
                wire:click="clearDateFilter"
            >
                Clear Date Filter
            </x-filament::button>
        @endif
        <x-filament::button
            type="button"
            icon="heroicon-o-arrow-down-tray"
            wire:click="exportExcel"
        >
            Export Excel (All Dates)
        </x-filament::button>
    </div>

    <p class="text-sm text-gray-500 dark:text-gray-400">
        {{ $attendanceDate ? 'Summary and records are filtered to ' . \Illuminate\Support\Carbon::parse($attendanceDate)->format('M j, Y') . '.' : 'Showing all attendance dates for this program.' }}
    </p>


    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <div class="rounded-xl bg-white p-4 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <p class="text-sm text-gray-500 dark:text-gray-400">Attendance Records</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($summary['attendance_records']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <p class="text-sm text-gray-500 dark:text-gray-400">Unique Attendees</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($summary['unique_attendees']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <p class="text-sm text-gray-500 dark:text-gray-400">Attendance Days</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($summary['attendance_days']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <p class="text-sm text-gray-500 dark:text-gray-400">Check-outs Recorded</p>
            <p class="mt-1 text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($summary['recorded_time_outs']) }}</p>
        </div>
    </div>

    @if ($dailySummary->isNotEmpty())
        <div class="overflow-x-auto rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="w-full text-sm">
                <caption class="p-3 text-left font-semibold text-gray-950 dark:text-white">Daily Attendance Summary</caption>
                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    <tr>
                        <th scope="col" class="p-3 text-left">Date</th>
                        <th scope="col" class="p-3 text-right">Records</th>
                        <th scope="col" class="p-3 text-right">Unique Attendees</th>
                        <th scope="col" class="p-3 text-right">Check-outs</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($dailySummary as $day)
                        <tr wire:key="attendance-summary-{{ $day->date }}">
                            <th scope="row" class="p-3 text-left font-medium">
                                {{ \Illuminate\Support\Carbon::parse($day->date)->format('M j, Y') }}
                            </th>
                            <td class="p-3 text-right tabular-nums">{{ number_format($day->attendance_records) }}</td>
                            <td class="p-3 text-right tabular-nums">{{ number_format($day->unique_attendees) }}</td>
                            <td class="p-3 text-right tabular-nums">{{ number_format($day->recorded_time_outs) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <label class="w-full sm:max-w-sm">
            <span class="sr-only">Search attendance</span>
            <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                <x-filament::input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search member name or PSA ID"
                    aria-label="Search attendance by member name or PSA ID"
                />
            </x-filament::input.wrapper>
        </label>

        <p class="text-sm text-gray-500 dark:text-gray-400" aria-live="polite">
            {{ number_format($attendances->total()) }} matching {{ \Illuminate\Support\Str::plural('attendance record', $attendances->total()) }}
        </p>
    </div>

    @if ($attendances->isNotEmpty())
        <div class="overflow-x-auto rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    <tr>
                        <th scope="col" class="p-3 text-left">Date</th>
                        <th scope="col" class="p-3 text-left">PSA ID</th>
                        <th scope="col" class="p-3 text-left">Name</th>
                        <th scope="col" class="p-3 text-left">Member Type</th>
                        <th scope="col" class="p-3 text-left">Time In</th>
                        <th scope="col" class="p-3 text-left">Time Out</th>
                        <th scope="col" class="p-3 text-left">Source</th>
                        <th scope="col" class="p-3 text-left">Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($attendances as $attendance)
                        <tr wire:key="attendance-{{ $attendance->source_table }}-{{ $attendance->source_id }}">
                            <td class="whitespace-nowrap p-3">
                                {{ \Illuminate\Support\Carbon::parse($attendance->date)->format('M j, Y') }}
                            </td>
                            <td class="whitespace-nowrap p-3 font-mono">{{ $attendance->member_id_no }}</td>
                            <td class="p-3">
                                {{ trim($attendance->last_name . ', ' . $attendance->first_name . ' ' . ($attendance->middle_name ?? '')) }}
                            </td>
                            <td class="whitespace-nowrap p-3">{{ $attendance->mem_type ?: '—' }}</td>
                            <td class="whitespace-nowrap p-3">
                                {{ \Illuminate\Support\Carbon::parse($attendance->time_in)->format('g:i A') }}
                            </td>
                            <td class="whitespace-nowrap p-3">
                                {{ $attendance->time_out ? \Illuminate\Support\Carbon::parse($attendance->time_out)->format('g:i A') : '—' }}
                            </td>
                            <td class="whitespace-nowrap p-3">
                                {{ $attendance->source_table === 'cme_attendance' ? 'Primary' : 'Backup' }}
                            </td>
                            <td class="min-w-48 p-3">{{ $attendance->remarks ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $attendances->links() }}</div>
    @else
        <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500 dark:border-white/20 dark:text-gray-400">
            {{ $search !== '' ? 'No attendance records match your search.' : 'No attendance records found for this CME program.' }}
        </div>
    @endif
</div>
