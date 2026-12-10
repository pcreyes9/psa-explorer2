<x-filament-panels::page>
    @php
        $card = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10';
        $muted = 'text-gray-500 dark:text-gray-400';

        $breakdownRows = collect($breakdown ?? []);
        $grandTotal = (float) ($summary['total_amount'] ?? 0);
        $breakdownCount = $breakdownRows->sum('payment_count');

        // Quick ranges (computed server-side so they follow the app's timezone)
        $today = now();
        $presets = [
            ['label' => 'Today',      'from' => $today->toDateString(),                             'to' => $today->toDateString()],
            ['label' => 'This month', 'from' => $today->copy()->startOfMonth()->toDateString(),     'to' => $today->toDateString()],
            ['label' => 'Last month', 'from' => $today->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'to' => $today->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            ['label' => 'This year',  'from' => $today->copy()->startOfYear()->toDateString(),      'to' => $today->toDateString()],
        ];

        $stats = [
            ['label' => 'Payments',          'value' => number_format($summary['payment_count'] ?? 0),            'hint' => 'In the selected period'],
            ['label' => 'Total Collected',   'value' => '₱'.number_format($summary['total_amount'] ?? 0, 2),      'hint' => 'All payment methods', 'emphasis' => true],
            ['label' => 'Average Payment',   'value' => '₱'.number_format($summary['average_amount'] ?? 0, 2),    'hint' => 'Per payment'],
        ];
    @endphp

    <style>
        .report-num { font-variant-numeric: tabular-nums; }
    </style>

    {{-- Date range --}}
    <form wire:submit="generateReport">
        <x-filament::section compact>
            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3 md:items-end">
                    <div>
                        <label for="fromDate" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">From</label>
                        <x-filament::input.wrapper :valid="! $errors->has('fromDate')">
                            <x-filament::input id="fromDate" type="date" wire:model="fromDate" />
                        </x-filament::input.wrapper>
                        @error('fromDate')
                            <p class="mt-1.5 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="toDate" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">To</label>
                        <x-filament::input.wrapper :valid="! $errors->has('toDate')">
                            <x-filament::input id="toDate" type="date" wire:model="toDate" />
                        </x-filament::input.wrapper>
                        @error('toDate')
                            <p class="mt-1.5 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center gap-3">
                        <x-filament::button
                            type="submit"
                            icon="heroicon-m-arrow-path"
                            wire:loading.attr="disabled"
                            wire:target="generateReport"
                        >
                            <span wire:loading.remove wire:target="generateReport">Generate Report</span>
                            <span wire:loading wire:target="generateReport">Generating…</span>
                        </x-filament::button>

                        <div
                            wire:loading.flex.delay.shorter
                            wire:target="generateReport,applyQuickRange"
                            style="display: none"
                            role="status"
                            aria-live="polite"
                            class="items-center gap-2 text-sm {{ $muted }}"
                        >
                            <x-filament::loading-indicator class="h-4 w-4" />
                        </div>
                    </div>
                </div>

                {{-- Quick ranges: fill the dates in the browser, then run the report --}}
                <div class="flex flex-wrap items-center gap-2 border-t border-gray-200 pt-4 dark:border-white/10">
                    <span class="text-xs font-medium uppercase tracking-wide {{ $muted }}">Quick range</span>
                    @foreach ($presets as $preset)
                        <x-filament::button
                            type="button"
                            size="xs"
                            color="gray"
                            outlined
                            wire:key="preset-{{ $loop->index }}"
                            wire:loading.attr="disabled"
                            wire:target="applyQuickRange"
                            x-on:click="$wire.applyQuickRange($el.dataset.fromDate, $el.dataset.toDate)"
                            data-from-date="{{ $preset['from'] }}"
                            data-to-date="{{ $preset['to'] }}"
                        >
                            {{ $preset['label'] }}
                        </x-filament::button>
                    @endforeach
                </div>
            </div>
        </x-filament::section>
    </form>

    {{-- Summary --}}
    <div
        class="grid grid-cols-1 gap-3 transition-opacity md:grid-cols-3"
        wire:loading.class="opacity-60"
        wire:target="generateReport,applyQuickRange"
    >
        @foreach ($stats as $stat)
            <div
                @class([
                    $card,
                    'ring-2 ring-primary-600/30 dark:ring-primary-400/30' => $stat['emphasis'] ?? false,
                ])
                wire:key="stat-{{ $loop->index }}"
            >
                <p class="text-sm font-medium {{ $muted }}">{{ $stat['label'] }}</p>
                <p class="report-num mt-2 text-2xl font-semibold tracking-tight text-gray-950 dark:text-white">
                    {{ $stat['value'] }}
                </p>
                <p class="mt-1 text-xs {{ $muted }}">{{ $stat['hint'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Breakdown --}}
    <x-filament::section
        heading="Collection by Payment Method"
        wire:loading.class="opacity-60"
        wire:target="generateReport,applyQuickRange"
    >
        @if ($breakdownRows->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-xs uppercase tracking-wide {{ $muted }}">
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th scope="col" class="p-3 text-left">Payment Method</th>
                            <th scope="col" class="hidden w-1/4 p-3 sm:table-cell"><span class="sr-only">Share of total</span></th>
                            <th scope="col" class="p-3 text-right">Share</th>
                            <th scope="col" class="p-3 text-right">Payments</th>
                            <th scope="col" class="p-3 text-right">Collected</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($breakdownRows as $row)
                            @php $share = $grandTotal > 0 ? ($row['total_amount'] / $grandTotal) * 100 : 0; @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-white/5" wire:key="method-{{ $loop->index }}">
                                <th scope="row" class="p-3 text-left font-medium text-gray-950 dark:text-white">
                                    {{ $row['payment_type'] }}
                                </th>
                                <td class="hidden p-3 sm:table-cell" aria-hidden="true">
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                        <div class="h-full rounded-full" style="width: {{ round($share, 1) }}%; background: #6366f1"></div>
                                    </div>
                                </td>
                                <td class="report-num p-3 text-right {{ $muted }}">{{ number_format($share, 1) }}%</td>
                                <td class="report-num p-3 text-right">{{ number_format($row['payment_count']) }}</td>
                                <td class="report-num p-3 text-right font-medium text-gray-950 dark:text-white">
                                    ₱{{ number_format($row['total_amount'], 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-gray-200 bg-gray-50 font-semibold dark:border-white/10 dark:bg-white/5">
                        <tr class="text-gray-950 dark:text-white">
                            <th scope="row" class="p-3 text-left">Total</th>
                            <td class="hidden sm:table-cell"></td>
                            <td class="report-num p-3 text-right">{{ $grandTotal > 0 ? '100.0%' : '—' }}</td>
                            <td class="report-num p-3 text-right">{{ number_format($breakdownCount) }}</td>
                            <td class="report-num p-3 text-right">₱{{ number_format($grandTotal, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <div class="flex flex-col items-center rounded-xl border border-dashed border-gray-300 p-10 text-center dark:border-white/20">
                <x-filament::icon icon="heroicon-o-banknotes" class="h-8 w-8 text-gray-400" />
                <p class="mt-3 font-medium text-gray-950 dark:text-white">No payments found</p>
                <p class="mt-1 text-sm {{ $muted }}">Try a different date range.</p>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>