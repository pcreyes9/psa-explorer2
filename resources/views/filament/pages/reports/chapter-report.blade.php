<x-filament-panels::page>
    <x-slot name="description">
        Review membership counts and financial standing by chapter and membership type.
    </x-slot>

    <form wire:submit="generateReport" class="mb-6">
        <x-filament::section>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="w-full sm:max-w-xs">
                    <label for="asOfDate" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Report Date
                    </label>
                    <input
                        id="asOfDate"
                        type="date"
                        wire:model="asOfDate"
                        max="{{ now()->toDateString() }}"
                        class="w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800"
                    >
                    @error('asOfDate')
                        <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                <x-filament::button
                    type="submit"
                    icon="heroicon-m-arrow-path"
                    wire:loading.attr="disabled"
                >
                    <span wire:loading.remove wire:target="generateReport">Refresh Report</span>
                    <span wire:loading wire:target="generateReport">Refreshing...</span>
                </x-filament::button>
            </div>
        </x-filament::section>
    </form>

    <x-filament::section heading="Select a Chapter" description="Choose a chapter to load its current membership summary.">
        @if ($chapters)
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($chapters as $chapter)
                    <x-filament::button
                        color="{{ $selectedChapter === $chapter['code'] ? 'primary' : 'gray' }}"
                        class="w-full justify-start"
                        wire:click="selectChapter('{{ $chapter['code'] }}')"
                        wire:loading.attr="disabled"
                        wire:target="selectChapter"
                        aria-pressed="{{ $selectedChapter === $chapter['code'] ? 'true' : 'false' }}"
                    >
                        <span class="truncate">{{ $chapter['name'] }}</span>
                    </x-filament::button>
                @endforeach
            </div>
        @else
            <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center dark:border-gray-700">
                <p class="font-medium text-gray-900 dark:text-white">No chapters available</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Chapter choices will appear here when available.</p>
            </div>
        @endif

        <div wire:loading wire:target="selectChapter" class="mt-4 flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
            <x-filament::loading-indicator class="h-4 w-4" />
            Loading chapter summary...
        </div>
    </x-filament::section>

    <x-filament::section class="mt-6" heading="Chapter Summary">
        @if ($selectedChapter)
            @php
                $selectedChapterRecord = collect($chapters)->firstWhere('code', $selectedChapter);
            @endphp

            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ $selectedChapterRecord['name'] ?? $selectedChapter }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Chapter code: {{ $selectedChapter }}
                    </p>
                </div>
                <span class="inline-flex items-center rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 dark:bg-primary-500/10 dark:text-primary-300">
                    Dues ledger · FY 2020–2027
                </span>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Members</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['total_members']) }}</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ number_format($summary['total_active']) }} active · {{ number_format($summary['total_inactive']) }} inactive
                    </p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Regular (RM)</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['regular_members']) }}</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ number_format($summary['regular_active']) }} active · {{ number_format($summary['regular_inactive']) }} inactive
                    </p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Trainee (TM)</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['trainee_members']) }}</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ number_format($summary['trainee_active']) }} active · {{ number_format($summary['trainee_inactive']) }} inactive
                    </p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Life (LM)</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['life_members']) }}</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        {{ number_format($summary['life_active']) }} active · {{ number_format($summary['life_inactive']) }} inactive
                    </p>
                </div>
                <div class="rounded-xl border border-success-200 bg-success-50 p-4 dark:border-success-900 dark:bg-success-950/30">
                    <p class="text-sm font-medium text-success-700 dark:text-success-300">Good Standing</p>
                    <p class="mt-2 text-2xl font-bold text-success-700 dark:text-success-300">{{ number_format($summary['good_standing'] ?? 0) }}</p>
                    <p class="mt-1 text-xs text-success-700/80 dark:text-success-300/80">Financial ledger balance ≤ $0</p>
                </div>
                <div class="rounded-xl border border-danger-200 bg-danger-50 p-4 dark:border-danger-900 dark:bg-danger-950/30">
                    <p class="text-sm font-medium text-danger-700 dark:text-danger-300">Delinquent</p>
                    <p class="mt-2 text-2xl font-bold text-danger-700 dark:text-danger-300">{{ number_format($summary['delinquent'] ?? 0) }}</p>
                    <p class="mt-1 text-xs text-danger-700/80 dark:text-danger-300/80">Financial ledger balance &gt; $0</p>
                </div>
            </div>

            <div class="mt-8">
                <div class="mb-3">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">Member Status by Membership Type</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Financial standing follows the member profile dues ledger for fiscal years 2020–2027.
                    </p>
                </div>

                @if ($summary['membership_types'])
                    @php($membershipTypeTotals = collect($summary['membership_types']))
                    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                        <table class="w-full min-w-[760px] text-sm">
                            <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                <tr>
                                    <th scope="col" class="p-3 text-left">Membership Type</th>
                                    <th scope="col" class="p-3 text-right">Active</th>
                                    <th scope="col" class="p-3 text-right">Inactive</th>
                                    <th scope="col" class="p-3 text-right">Deceased</th>
                                    <th scope="col" class="p-3 text-right">Good Standing</th>
                                    <th scope="col" class="p-3 text-right">Delinquent</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($summary['membership_types'] as $membershipType)
                                    <tr class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/60">
                                        <th scope="row" class="p-3 text-left font-medium text-gray-900 dark:text-white">
                                            {{ $membershipType['name'] }}
                                            <span class="ml-1 text-xs font-normal text-gray-500">({{ $membershipType['code'] }})</span>
                                        </th>
                                        <td class="p-3 text-right tabular-nums">{{ number_format($membershipType['active']) }}</td>
                                        <td class="p-3 text-right tabular-nums">{{ number_format($membershipType['inactive']) }}</td>
                                        <td class="p-3 text-right tabular-nums">{{ number_format($membershipType['deceased']) }}</td>
                                        <td class="p-3 text-right font-medium text-success-700 tabular-nums dark:text-success-300">{{ number_format($membershipType['good_standing']) }}</td>
                                        <td class="p-3 text-right font-medium text-danger-700 tabular-nums dark:text-danger-300">{{ number_format($membershipType['delinquent']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-gray-200 bg-gray-50 font-semibold dark:border-gray-700 dark:bg-gray-800">
                                <tr>
                                    <th scope="row" class="p-3 text-left text-gray-900 dark:text-white">Total</th>
                                    <td class="p-3 text-right tabular-nums">{{ number_format($membershipTypeTotals->sum('active')) }}</td>
                                    <td class="p-3 text-right tabular-nums">{{ number_format($membershipTypeTotals->sum('inactive')) }}</td>
                                    <td class="p-3 text-right tabular-nums">{{ number_format($membershipTypeTotals->sum('deceased')) }}</td>
                                    <td class="p-3 text-right text-success-700 tabular-nums dark:text-success-300">{{ number_format($membershipTypeTotals->sum('good_standing')) }}</td>
                                    <td class="p-3 text-right text-danger-700 tabular-nums dark:text-danger-300">{{ number_format($membershipTypeTotals->sum('delinquent')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                        Good-standing and delinquent totals are financial classifications and may include inactive or deceased members.
                    </p>
                @else
                    <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center dark:border-gray-700">
                        <p class="font-medium text-gray-900 dark:text-white">No membership data to display</p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">No members were found for this chapter.</p>
                    </div>
                @endif
            </div>
        @else
            <div class="rounded-xl border border-dashed border-gray-300 p-10 text-center dark:border-gray-700">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    <x-heroicon-o-chart-bar class="h-6 w-6" />
                </div>
                <h3 class="mt-3 font-semibold text-gray-900 dark:text-white">Choose a chapter to begin</h3>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Select one of the chapters above to view its member and financial-standing totals.
                </p>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
