<x-filament-panels::page>
    <x-slot name="description">
        Membership status summary and monthly reclassification activity, following the October 2026 reference report.
    </x-slot>

    @php
        $reportMonthStart = \Illuminate\Support\Carbon::createFromFormat('Y-m', $reportMonth)->startOfMonth();
        $reclassificationStart = $reportMonthStart;
        $reclassificationEnd = $reportMonthStart->copy()->addMonth()->subDay();
        $paymentCutoff = $reportMonthStart->copy()->addMonth();
    @endphp

    <form wire:submit="generateReport" class="mb-6">
        <x-filament::section>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="w-full sm:max-w-xs">
                    <label for="reportMonth" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Report Month
                    </label>
                    <input
                        id="reportMonth"
                        type="month"
                        wire:model.change="reportMonth"
                        aria-describedby="report-month-help"
                        wire:loading.attr="disabled"
                        wire:target="reportMonth,generateReport"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800"
                    >
                    <p id="report-month-help" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        The report refreshes when you choose a month.
                    </p>
                    @error('reportMonth')
                        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                <x-filament::button
                    type="submit"
                    icon="heroicon-m-arrow-path"
                    wire:loading.attr="disabled"
                    wire:target="reportMonth,generateReport"
                >
                    <span wire:loading.remove wire:target="reportMonth,generateReport">Refresh Report</span>
                    <span wire:loading wire:target="reportMonth,generateReport">Refreshing...</span>
                </x-filament::button>
            </div>

            <div
                wire:loading.flex
                wire:target="reportMonth,generateReport"
                role="status"
                aria-live="polite"
                class="mt-4 items-center gap-2 text-sm text-gray-500 dark:text-gray-400"
            >
                <x-filament::loading-indicator class="h-4 w-4" />
                Updating report for the selected month…
            </div>
        </x-filament::section>
    </form>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                {{ $reportMonthStart->format('F Y') }}
            </h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Status transitions use member_classification.class_date and are evaluated at the selected month end. If a month has no transition, the last recorded status carries forward; members with no status history need a starting baseline.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 dark:bg-primary-500/10 dark:text-primary-300">
                Secretary's Report
            </span>
            <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                FY {{ $qualifiedFiscalYear }}
            </span>
        </div>
    </div>

    <div wire:loading.class="opacity-60" wire:target="reportMonth,generateReport" aria-live="polite" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Members</p>
            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($statusTotals['total'] ?? 0) }}</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Included status categories</p>
        </div>
        <div class="rounded-xl border border-danger-200 bg-danger-50 p-4 dark:border-danger-900 dark:bg-danger-950/30">
            <p class="text-sm font-medium text-danger-700 dark:text-danger-300">Active · Delinquent</p>
            <p class="mt-2 text-2xl font-bold text-danger-700 dark:text-danger-300">{{ number_format($statusTotals['active_delinquent'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-success-200 bg-success-50 p-4 dark:border-success-900 dark:bg-success-950/30">
            <p class="text-sm font-medium text-success-700 dark:text-success-300">Active · In Good Standing</p>
            <p class="mt-2 text-2xl font-bold text-success-700 dark:text-success-300">{{ number_format($statusTotals['active_good_standing'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Retired</p>
            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($statusTotals['retired'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Deceased</p>
            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($statusTotals['deceased'] ?? 0) }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Inactive</p>
            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($statusTotals['inactive'] ?? 0) }}</p>
        </div>
    </div>

    <x-filament::section class="mt-6" heading="Membership Status by Membership Type" wire:loading.class="opacity-60" wire:target="reportMonth,generateReport">
        {{-- <x-slot name="description">
            Status transitions are selected by class_date relative to the report month. TORETD maps to retired, TODECE to deceased, INTOAC to active, and ACTOIN to inactive.
            Good standing uses only MEMF payments in FY {{ $qualifiedFiscalYear - 1 }}–{{ $qualifiedFiscalYear }} (Oct 1–Sep 30); prior fiscal years are excluded. Qualification requires at least ₱4,300 before {{ $paymentCutoff->format('M d, Y') }}.
            TMTORM records dated within {{ $reportMonthStart->format('F Y') }} count as RM; active members who do not qualify are delinquent.
        </x-slot> --}}

        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
            <table class="w-full min-w-[900px] text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    <tr>
                        <th scope="col" rowspan="2" class="p-3 text-left align-bottom">Membership Type</th>
                        <th scope="colgroup" colspan="2" class="p-3 text-center">Active</th>
                        <th scope="colgroup" colspan="3" class="p-3 text-center">Non-active</th>
                        <th scope="col" rowspan="2" class="p-3 text-right align-bottom">Total</th>
                    </tr>
                    <tr class="border-t border-gray-200 dark:border-gray-700">
                        <th scope="col" class="p-3 text-right">Delinquent</th>
                        <th scope="col" class="p-3 text-right">Good Standing</th>
                        <th scope="col" class="p-3 text-right">Retired</th>
                        <th scope="col" class="p-3 text-right">Inactive</th>
                        <th scope="col" class="p-3 text-right">Deceased</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach ($membershipStatus as $row)
                        <tr class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/60">
                            <th scope="row" class="p-3 text-left font-medium text-gray-900 dark:text-white">
                                {{ $row['name'] }}
                                <span class="ml-1 text-xs font-normal text-gray-500">({{ $row['code'] }})</span>
                            </th>
                            <td class="p-3 text-right tabular-nums">{{ number_format($row['active_delinquent']) }}</td>
                            <td class="p-3 text-right text-success-700 dark:text-success-300">
                                <div class="font-medium tabular-nums">{{ number_format($row['active_good_standing']) }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">DBF: {{ number_format($row['active_good_standing_dbf']) }} / Non-DBF: {{ number_format($row['active_good_standing_non_dbf']) }}</div>
                            </td>
                            <td class="p-3 text-right tabular-nums">{{ number_format($row['retired']) }}</td>
                            <td class="p-3 text-right tabular-nums">{{ number_format($row['inactive']) }}</td>
                            <td class="p-3 text-right tabular-nums">{{ number_format($row['deceased']) }}</td>
                            <td class="p-3 text-right font-semibold tabular-nums">{{ number_format($row['total']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t-2 border-gray-200 bg-gray-50 font-semibold dark:border-gray-700 dark:bg-gray-800">
                    <tr>
                        <th scope="row" class="p-3 text-left">Subtotal</th>
                        <td class="p-3 text-right tabular-nums">{{ number_format($statusTotals['active_delinquent'] ?? 0) }}</td>
                        <td class="p-3 text-right text-success-700 dark:text-success-300">
                            <div class="font-medium tabular-nums">{{ number_format($statusTotals['active_good_standing'] ?? 0) }}</div>
                            <div class="text-xs font-normal text-gray-500 dark:text-gray-400">DBF: {{ number_format($statusTotals['active_good_standing_dbf'] ?? 0) }} / Non-DBF: {{ number_format($statusTotals['active_good_standing_non_dbf'] ?? 0) }}</div>
                        </td>
                        <td class="p-3 text-right tabular-nums">{{ number_format($statusTotals['retired'] ?? 0) }}</td>
                        <td class="p-3 text-right tabular-nums">{{ number_format($statusTotals['inactive'] ?? 0) }}</td>
                        <td class="p-3 text-right tabular-nums">{{ number_format($statusTotals['deceased'] ?? 0) }}</td>
                        <td class="p-3 text-right tabular-nums">{{ number_format($statusTotals['total'] ?? 0) }}</td>
                    </tr>
                    <tr class="border-t border-gray-200 text-xs font-medium text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        <th scope="row" class="p-3 text-left">Percentage</th>
                        <td class="p-3 text-right tabular-nums">{{ number_format($statusPercentages['active_delinquent'] ?? 0, 2) }}%</td>
                        <td class="p-3 text-right tabular-nums">{{ number_format($statusPercentages['active_good_standing'] ?? 0, 2) }}%</td>
                        <td class="p-3 text-right tabular-nums">{{ number_format($statusPercentages['retired'] ?? 0, 2) }}%</td>
                        <td class="p-3 text-right tabular-nums">{{ number_format($statusPercentages['inactive'] ?? 0, 2) }}%</td>
                        <td class="p-3 text-right tabular-nums">{{ number_format($statusPercentages['deceased'] ?? 0, 2) }}%</td>
                        <td class="p-3 text-right tabular-nums">{{ number_format($statusPercentages['total'] ?? 0, 2) }}%</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-filament::section>

    <x-filament::section class="mt-6" heading="Reclassification Activity" wire:loading.class="opacity-60" wire:target="reportMonth,generateReport">
        <x-slot name="description">
            Counts are grouped by the class_code values in member_classification for
            {{ $reclassificationStart->format('F Y') }}.
        </x-slot>

        @if ($reclassification)
            <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                        <tr>
                            <th scope="col" class="p-3 text-left">Classification</th>
                            <th scope="col" class="p-3 text-right">Count</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($reclassification as $item)
                            <tr class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/60">
                                <th scope="row" class="p-3 text-left font-medium text-gray-900 dark:text-white">
                                    <span>{{ $item['class_label'] ?? $item['class_code'] }}</span>
                                    @if ($item['class_label'])
                                        <span class="ml-2 inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                            {{ $item['class_code'] }}
                                        </span>
                                    @endif
                                </th>
                                <td class="p-3 text-right tabular-nums">{{ number_format($item['total_count']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-gray-200 bg-gray-50 font-semibold dark:border-gray-700 dark:bg-gray-800">
                        <tr>
                            <th scope="row" class="p-3 text-left">Total Reclassifications</th>
                            <td class="p-3 text-right tabular-nums">{{ number_format($reclassificationTotal) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center dark:border-gray-700">
                <p class="font-medium text-gray-900 dark:text-white">No reclassification activity</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    No member_classification rows were found for {{ $reclassificationStart->format('F Y') }}.
                </p>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
