<x-filament-panels::page>
    <x-slot name="description">
        Membership status summary and monthly reclassification activity, following the October 2026 reference report.
    </x-slot>

    @php
        $monthStart = \Illuminate\Support\Carbon::createFromFormat('Y-m', $reportMonth)->startOfMonth();
        $target = 'reportMonth,generateReport';

        // Column order matches the reference report. Colors are plain hex so they
        // work in light/dark mode without depending on Tailwind's compiled classes.
        $statuses = [
            'active_delinquent'    => ['label' => 'Delinquent',    'group' => 'Active',     'color' => '#dc2626'],
            'active_good_standing' => ['label' => 'Good Standing', 'group' => 'Active',     'color' => '#16a34a'],
            'retired'              => ['label' => 'Retired',       'group' => 'Non-active', 'color' => '#6366f1'],
            'inactive'             => ['label' => 'Inactive',      'group' => 'Non-active', 'color' => '#f59e0b'],
            'deceased'             => ['label' => 'Deceased',      'group' => 'Non-active', 'color' => '#6b7280'],
        ];

        $card = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10';
        $muted = 'text-gray-500 dark:text-gray-400';

        $reclassRows = collect($reclassification ?? []);
        $reclassMax = max(1, (int) $reclassRows->max('total_count'));
    @endphp

    <style>
        .report-num { font-variant-numeric: tabular-nums; }
    </style>

    {{-- Controls --}}
    <form wire:submit="generateReport">
        <x-filament::section compact>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                <div class="w-full sm:max-w-xs">
                    <label for="reportMonth" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">
                        Report Month
                    </label>
                    <x-filament::input.wrapper :valid="! $errors->has('reportMonth')">
                        <x-filament::input
                            id="reportMonth"
                            type="month"
                            wire:model.change="reportMonth"
                            aria-describedby="report-month-help"
                        />
                    </x-filament::input.wrapper>
                    @error('reportMonth')
                        <p class="mt-1 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-3">
                    <div
                        wire:loading.flex.delay.shorter
                        wire:target="{{ $target }}"
                        role="status"
                        aria-live="polite"
                        class="items-center gap-2 text-sm {{ $muted }}"
                    >
                        {{-- <x-filament::loading-indicator class="h-4 w-4" />
                        Updating… --}}
                    </div>

                    <x-filament::button
                        type="submit"
                        color="gray"
                        outlined
                        icon="heroicon-m-arrow-path"
                        wire:loading.attr="disabled"
                        wire:target="{{ $target }}"
                    >
                        Refresh
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>
    </form>

    {{-- Report header --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="max-w-3xl">
            <h2 class="text-xl font-semibold tracking-tight text-gray-950 dark:text-white">
                {{ $monthStart->format('F Y') }}
            </h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-filament::badge color="primary">Secretary's Report</x-filament::badge>
            <x-filament::badge color="gray">FY {{ $qualifiedFiscalYear }}</x-filament::badge>
        </div>
    </div>

    {{-- Summary cards + distribution bar --}}
    <div
        class="space-y-3 transition-opacity"
        wire:loading.class="opacity-60"
        wire:target="{{ $target }}"
    >
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-6">
            <div class="{{ $card }}">
                <p class="text-sm font-medium {{ $muted }}">Total Members</p>
                <p class="report-num mt-2 text-2xl font-semibold text-gray-950 dark:text-white">
                    {{ number_format($statusTotals['total'] ?? 0) }}
                </p>
                <p class="mt-1 text-xs {{ $muted }}">All included statuses</p>
            </div>

            @foreach ($statuses as $key => $status)
                <div class="{{ $card }}" wire:key="stat-{{ $key }}">
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $status['color'] }}"></span>
                        <p class="truncate text-sm font-medium {{ $muted }}">{{ $status['group'] }} · {{ $status['label'] }}</p>
                    </div>
                    <p class="report-num mt-2 text-2xl font-semibold text-gray-950 dark:text-white">
                        {{ number_format($statusTotals[$key] ?? 0) }}
                    </p>
                    <p class="report-num mt-1 text-xs {{ $muted }}">
                        {{ number_format($statusPercentages[$key] ?? 0, 1) }}% of total
                    </p>
                </div>
            @endforeach
        </div>

        @if (($statusTotals['total'] ?? 0) > 0)
            <div
                class="flex h-3 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10"
                role="img"
                aria-label="Distribution of members by status"
            >
                @foreach ($statuses as $key => $status)
                    @if (($statusPercentages[$key] ?? 0) > 0)
                        <div
                            style="width: {{ $statusPercentages[$key] }}%; background: {{ $status['color'] }}"
                            title="{{ $status['label'] }}: {{ number_format($statusPercentages[$key], 2) }}%"
                        ></div>
                    @endif
                @endforeach
            </div>
        @endif
    </div>

    {{-- Membership status by type --}}
    <x-filament::section
        heading="Membership Status by Membership Type"
        wire:loading.class="opacity-60"
        wire:target="{{ $target }}"
    >
        <div class="-mx-2 overflow-x-auto sm:mx-0">
            <table class="w-full min-w-[900px] text-sm">
                <thead class="text-xs uppercase tracking-wide {{ $muted }}">
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <th scope="col" rowspan="2" class="sticky left-0 bg-white p-3 text-left align-bottom dark:bg-gray-900">
                            Membership Type
                        </th>
                        <th scope="colgroup" colspan="2" class="p-3 text-center">Active</th>
                        <th scope="colgroup" colspan="3" class="p-3 text-center">Non-active</th>
                        <th scope="col" rowspan="2" class="p-3 text-right align-bottom">Total</th>
                    </tr>
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        @foreach ($statuses as $status)
                            <th scope="col" class="p-3 text-right">{{ $status['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($membershipStatus as $row)
                        <tr class="group hover:bg-gray-50 dark:hover:bg-white/5" wire:key="type-{{ $row['code'] }}">
                            <th scope="row" class="sticky left-0 bg-white p-3 text-left font-medium text-gray-950 group-hover:bg-gray-50 dark:bg-gray-900 dark:text-white dark:group-hover:bg-gray-800">
                                {{ $row['name'] }}
                                <span class="ml-1 text-xs font-normal {{ $muted }}">({{ $row['code'] }})</span>
                            </th>

                            @foreach ($statuses as $key => $status)
                                <td class="report-num p-3 text-right">
                                    @if ($key === 'active_good_standing')
                                        <div class="font-medium text-success-700 dark:text-success-400">
                                            {{ number_format($row[$key]) }}
                                        </div>
                                        <div class="text-xs {{ $muted }}">
                                            DBF {{ number_format($row['active_good_standing_dbf']) }}
                                            · Non-DBF {{ number_format($row['active_good_standing_non_dbf']) }}
                                        </div>
                                    @else
                                        {{ number_format($row[$key]) }}
                                    @endif
                                </td>
                            @endforeach

                            <td class="report-num p-3 text-right font-semibold text-gray-950 dark:text-white">
                                {{ number_format($row['total']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>

                <tfoot class="border-t-2 border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-white/5">
                    <tr class="font-semibold text-gray-950 dark:text-white">
                        <th scope="row" class="sticky left-0 bg-gray-50 p-3 text-left dark:bg-gray-800">Subtotal</th>
                        @foreach ($statuses as $key => $status)
                            <td class="report-num p-3 text-right">
                                @if ($key === 'active_good_standing')
                                    <div class="text-success-700 dark:text-success-400">
                                        {{ number_format($statusTotals[$key] ?? 0) }}
                                    </div>
                                    <div class="text-xs font-normal {{ $muted }}">
                                        DBF {{ number_format($statusTotals['active_good_standing_dbf'] ?? 0) }}
                                        · Non-DBF {{ number_format($statusTotals['active_good_standing_non_dbf'] ?? 0) }}
                                    </div>
                                @else
                                    {{ number_format($statusTotals[$key] ?? 0) }}
                                @endif
                            </td>
                        @endforeach
                        <td class="report-num p-3 text-right">{{ number_format($statusTotals['total'] ?? 0) }}</td>
                    </tr>
                    <tr class="text-xs font-medium {{ $muted }}">
                        <th scope="row" class="sticky left-0 bg-gray-50 p-3 text-left dark:bg-gray-800">Percentage</th>
                        @foreach ($statuses as $key => $status)
                            <td class="report-num p-3 text-right">{{ number_format($statusPercentages[$key] ?? 0, 2) }}%</td>
                        @endforeach
                        <td class="report-num p-3 text-right">{{ number_format($statusPercentages['total'] ?? 0, 2) }}%</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-filament::section>

    {{-- Reclassification activity --}}
    <x-filament::section
        heading="Reclassification Activity"
        wire:loading.class="opacity-60"
        wire:target="{{ $target }}"
    >
        <x-slot name="description">
            Counts are grouped by the class_code values in member_classification for {{ $monthStart->format('F Y') }}.
            New members are counted using <code class="text-xs">member.datejoin</code> during {{ $monthStart->format('F Y') }}.
        </x-slot>

        @if ($reclassRows->isNotEmpty() || $newMembersCount > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-xs uppercase tracking-wide {{ $muted }}">
                        <tr class="border-b border-gray-200 dark:border-white/10">
                            <th scope="col" class="p-3 text-left">Classification</th>
                            <th scope="col" class="hidden w-1/3 p-3 sm:table-cell"><span class="sr-only">Share</span></th>
                            <th scope="col" class="p-3 text-right">Count</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($reclassRows as $item)
                            <tr
                                class="cursor-pointer hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500 dark:hover:bg-white/5"
                                wire:key="reclass-{{ $item['class_code'] }}"
                                wire:click="showReclassificationMembers('{{ $item['class_code'] }}')"
                                wire:keydown.enter="showReclassificationMembers('{{ $item['class_code'] }}')"
                                role="button"
                                tabindex="0"
                                aria-label="View members classified as {{ $item['class_label'] ?? $item['class_code'] }}"
                            >
                                <th scope="row" class="p-3 text-left font-medium text-gray-950 dark:text-white">
                                    <span>{{ $item['class_label'] ?? $item['class_code'] }}</span>
                                    @if (! empty($item['class_label']))
                                        <x-filament::badge color="gray" size="sm" class="ml-2 inline-flex">
                                            {{ $item['class_code'] }}
                                        </x-filament::badge>
                                    @endif
                                </th>
                                <td class="hidden p-3 sm:table-cell" aria-hidden="true">
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                        <div
                                            class="h-full rounded-full"
                                            style="width: {{ round($item['total_count'] / $reclassMax * 100) }}%; background: #6366f1"
                                        ></div>
                                    </div>
                                </td>
                                <td class="report-num p-3 text-right font-medium">{{ number_format($item['total_count']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-gray-200 bg-gray-50 font-semibold dark:border-white/10 dark:bg-white/5">
                        <tr class="text-gray-950 dark:text-white">
                            <th scope="row" class="p-3 text-left">Total Reclassifications</th>
                            <td class="hidden sm:table-cell"></td>
                            <td class="report-num p-3 text-right">{{ number_format($reclassificationTotal) }}</td>
                        </tr>
                        <tr
                            class="cursor-pointer border-t border-gray-200 text-primary-700 hover:bg-primary-50 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500 dark:border-white/10 dark:text-primary-300 dark:hover:bg-white/5"
                            wire:click="showNewMembers"
                            wire:keydown.enter="showNewMembers"
                            role="button"
                            tabindex="0"
                            aria-label="View new members"
                        >
                            <th scope="row" class="p-3 text-left">New Members (datejoin)</th>
                            <td class="hidden sm:table-cell"></td>
                            <td class="report-num p-3 text-right">{{ number_format($newMembersCount) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <div class="flex flex-col items-center rounded-xl border border-dashed border-gray-300 p-10 text-center dark:border-white/20">
                <x-filament::icon icon="heroicon-o-inbox" class="h-8 w-8 text-gray-400" />
                <p class="mt-3 font-medium text-gray-950 dark:text-white">No reclassification activity</p>
                <p class="mt-1 text-sm {{ $muted }}">
                    No member_classification rows were found for {{ $monthStart->format('F Y') }}.
                </p>
            </div>
        @endif
    </x-filament::section>
    @if ($showReclassificationModal)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/60 p-4"
            wire:click.self="closeReclassificationModal"
            wire:keydown.escape.window="closeReclassificationModal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="reclassification-modal-title"
        >
            <div class="w-full max-w-3xl rounded-xl bg-white p-6 shadow-xl dark:bg-gray-900">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="reclassification-modal-title" class="text-lg font-semibold text-gray-950 dark:text-white">
                            {{ $selectedReclassificationLabel }}
                        </h2>
                        <p class="mt-1 text-sm {{ $muted }}">
                            {{ $selectedReclassification ? 'Members reclassified in' : 'Members who joined in' }} {{ $monthStart->format('F Y') }}
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeReclassificationModal"
                        class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 dark:hover:bg-white/10"
                        aria-label="Close modal"
                    >
                        <x-filament::icon icon="heroicon-o-x-mark" class="h-5 w-5" />
                    </button>
                </div>

                <div class="mt-5 max-h-[60vh] overflow-y-auto">
                    @if (count($reclassificationMembers))
                        <table class="w-full text-sm">
                            <thead class="sticky top-0 bg-gray-50 text-left text-xs uppercase tracking-wide dark:bg-gray-800">
                                <tr>
                                    <th scope="col" class="p-3">Member ID</th>
                                    <th scope="col" class="p-3">Member Name</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                @foreach ($reclassificationMembers as $member)
                                    <tr wire:key="reclass-member-{{ $member['member_id_no'] }}">
                                        @php
                                            $memberProfileUrl = \App\Filament\Resources\Members\MemberResource::getUrl('view', [
                                                'record' => $member['member_id_no'],
                                            ]);
                                        @endphp
                                        <td class="p-3 font-mono">
                                            <a href="{{ $memberProfileUrl }}" target="_blank" rel="noopener noreferrer" class="hover:underline">
                                                {{ $member['member_id_no'] }}
                                            </a>
                                        </td>
                                        <td class="p-3">
                                            <a href="{{ $memberProfileUrl }}" target="_blank" rel="noopener noreferrer" class="hover:underline">
                                                {{ $member['name'] }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="rounded-lg bg-gray-50 p-4 text-sm {{ $muted }} dark:bg-white/5">
                            No members were found for this selection.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    @endif


</x-filament-panels::page>