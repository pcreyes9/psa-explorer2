<x-filament-panels::page>
    <x-slot name="description">
        Review membership counts and financial standing by chapter and membership type.
    </x-slot>

    @php
        $card = 'rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10';
        $muted = 'text-gray-500 dark:text-gray-400';
        $target = 'generateReport,selectChapter';

        $selectedChapterRecord = $selectedChapter
            ? collect($chapters)->firstWhere('code', $selectedChapter)
            : null;

        // Member-type cards: [label, summary key prefix, accent color]
        $memberCards = [
            ['label' => 'Regular (RM)', 'prefix' => 'regular', 'color' => '#6366f1'],
            ['label' => 'Trainee (TM)', 'prefix' => 'trainee', 'color' => '#f59e0b'],
            ['label' => 'Life (LM)',    'prefix' => 'life',    'color' => '#0ea5e9'],
        ];

        if ($selectedChapter) {
            $totalMembers = (int) ($summary['total_members'] ?? 0);
            $pct = fn ($n) => $totalMembers > 0 ? round(($n / $totalMembers) * 100, 1) : 0;

            $typeRows = collect($summary['membership_types'] ?? []);
            $typeColumns = ['active', 'inactive', 'deceased', 'good_standing', 'delinquent'];
            $typeTotals = collect($typeColumns)->mapWithKeys(fn ($c) => [$c => $typeRows->sum($c)]);
        }
    @endphp

    <style>
        .report-num { font-variant-numeric: tabular-nums; }
    </style>

    {{-- Report date --}}
    <form wire:submit="generateReport">
        <x-filament::section compact>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="w-full sm:max-w-xs">
                    <label for="asOfDate" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">
                        Report Date
                    </label>
                    <x-filament::input.wrapper :valid="! $errors->has('asOfDate')">
                        <x-filament::input
                            id="asOfDate"
                            type="date"
                            wire:model="asOfDate"
                            max="{{ now()->toDateString() }}"
                        />
                    </x-filament::input.wrapper>
                    @error('asOfDate')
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
                        <x-filament::loading-indicator class="h-4 w-4" />
                        Loading chapter data…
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

    {{-- Chapter picker (filtering happens in the browser, no server round trip) --}}
    <x-filament::section
        heading="Select a Chapter"
        description="Choose a chapter to load its membership summary."
    >
        @if ($chapters)
            <div x-data="{ search: '' }" class="space-y-4">
                @if (count($chapters) > 8)
                    <div class="sm:max-w-xs">
                        <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                            <x-filament::input
                                type="search"
                                x-model="search"
                                placeholder="Filter chapters…"
                                aria-label="Filter chapters"
                            />
                        </x-filament::input.wrapper>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($chapters as $chapter)
                        @php $isSelected = $selectedChapter === $chapter['code']; @endphp
                        <div
                            wire:key="chapter-{{ $chapter['code'] }}"
                            x-show="@js(\Illuminate\Support\Str::lower($chapter['name'].' '.$chapter['code'])).includes(search.toLowerCase().trim())"
                        >
                            <x-filament::button
                                :color="$isSelected ? 'primary' : 'gray'"
                                :outlined="! $isSelected"
                                class="w-full justify-start"
                                x-on:click="$wire.selectChapter($el.dataset.chapterCode)"
                                data-chapter-code="{{ $chapter['code'] }}"
                                wire:loading.attr="disabled"
                                wire:target="selectChapter"
                                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                            >
                                <span class="truncate">{{ $chapter['name'] }}</span>
                            </x-filament::button>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="flex flex-col items-center rounded-xl border border-dashed border-gray-300 p-8 text-center dark:border-white/20">
                <x-filament::icon icon="heroicon-o-building-office-2" class="h-8 w-8 text-gray-400" />
                <p class="mt-3 font-medium text-gray-950 dark:text-white">No chapters available</p>
                <p class="mt-1 text-sm {{ $muted }}">Chapter choices will appear here when available.</p>
            </div>
        @endif
    </x-filament::section>

    {{-- Chapter summary --}}
    <x-filament::section
        heading="Chapter Summary"
        wire:loading.class="opacity-60"
        wire:target="{{ $target }}"
    >
        @if ($selectedChapter)
            <div class="space-y-8">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight text-gray-950 dark:text-white">
                            {{ $selectedChapterRecord['name'] ?? $selectedChapter }}
                        </h2>
                        <p class="mt-1 text-sm {{ $muted }}">Chapter code: {{ $selectedChapter }}</p>
                    </div>
                    <x-filament::badge color="primary">Dues ledger · FY 2020–2027</x-filament::badge>
                </div>

                {{-- Members --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="{{ $card }}">
                        <p class="text-sm font-medium {{ $muted }}">Total Members</p>
                        <p class="report-num mt-2 text-2xl font-semibold text-gray-950 dark:text-white">
                            {{ number_format($summary['total_members']) }}
                        </p>
                        <p class="report-num mt-1 text-xs {{ $muted }}">
                            {{ number_format($summary['total_active']) }} active · {{ number_format($summary['total_inactive']) }} inactive
                        </p>
                    </div>

                    @foreach ($memberCards as $mc)
                        @php
                            $count = $summary[$mc['prefix'].'_members'] ?? 0;
                            $active = $summary[$mc['prefix'].'_active'] ?? 0;
                            $inactive = $summary[$mc['prefix'].'_inactive'] ?? 0;
                        @endphp
                        <div class="{{ $card }}" wire:key="member-card-{{ $mc['prefix'] }}">
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $mc['color'] }}"></span>
                                <p class="text-sm font-medium {{ $muted }}">{{ $mc['label'] }}</p>
                            </div>
                            <p class="report-num mt-2 text-2xl font-semibold text-gray-950 dark:text-white">
                                {{ number_format($count) }}
                            </p>
                            <p class="report-num mt-1 text-xs {{ $muted }}">
                                {{ number_format($active) }} active · {{ number_format($inactive) }} inactive
                            </p>
                        </div>
                    @endforeach
                </div>

                {{-- Financial standing --}}
                <div class="space-y-3">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="rounded-xl bg-success-50 p-4 ring-1 ring-success-600/20 dark:bg-success-950/30 dark:ring-success-400/20">
                            <p class="text-sm font-medium text-success-700 dark:text-success-300">Good Standing</p>
                            <p class="report-num mt-2 text-2xl font-semibold text-success-700 dark:text-success-300">
                                {{ number_format($summary['good_standing'] ?? 0) }}
                            </p>
                            <p class="mt-1 text-xs text-success-700/80 dark:text-success-300/80">
                                {{ $pct($summary['good_standing'] ?? 0) }}% · Financial ledger balance ≤ $0
                            </p>
                        </div>
                        <div class="rounded-xl bg-danger-50 p-4 ring-1 ring-danger-600/20 dark:bg-danger-950/30 dark:ring-danger-400/20">
                            <p class="text-sm font-medium text-danger-700 dark:text-danger-300">Delinquent</p>
                            <p class="report-num mt-2 text-2xl font-semibold text-danger-700 dark:text-danger-300">
                                {{ number_format($summary['delinquent'] ?? 0) }}
                            </p>
                            <p class="mt-1 text-xs text-danger-700/80 dark:text-danger-300/80">
                                {{ $pct($summary['delinquent'] ?? 0) }}% · Financial ledger balance &gt; $0
                            </p>
                        </div>
                    </div>

                    @if ($totalMembers > 0)
                        <div
                            class="flex h-3 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10"
                            role="img"
                            aria-label="Good standing versus delinquent members"
                        >
                            <div style="width: {{ $pct($summary['good_standing'] ?? 0) }}%; background: #16a34a" title="Good standing"></div>
                            <div style="width: {{ $pct($summary['delinquent'] ?? 0) }}%; background: #dc2626" title="Delinquent"></div>
                        </div>
                    @endif
                </div>

                {{-- Status by membership type --}}
                <div>
                    <div class="mb-3">
                        <h3 class="text-base font-semibold text-gray-950 dark:text-white">Member Status by Membership Type</h3>
                        <p class="mt-1 text-sm {{ $muted }}">
                            Financial standing follows the member profile dues ledger for fiscal years 2020–2027.
                        </p>
                    </div>

                    @if ($typeRows->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[760px] text-sm">
                                <thead class="text-xs uppercase tracking-wide {{ $muted }}">
                                    <tr class="border-b border-gray-200 dark:border-white/10">
                                        <th scope="col" class="sticky left-0 bg-white p-3 text-left dark:bg-gray-900">Membership Type</th>
                                        <th scope="col" class="p-3 text-right">Active</th>
                                        <th scope="col" class="p-3 text-right">Inactive</th>
                                        <th scope="col" class="p-3 text-right">Deceased</th>
                                        <th scope="col" class="p-3 text-right">Good Standing</th>
                                        <th scope="col" class="p-3 text-right">Delinquent</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                    @foreach ($typeRows as $membershipType)
                                        <tr class="group hover:bg-gray-50 dark:hover:bg-white/5" wire:key="type-{{ $membershipType['code'] }}">
                                            <th scope="row" class="sticky left-0 bg-white p-3 text-left font-medium text-gray-950 group-hover:bg-gray-50 dark:bg-gray-900 dark:text-white dark:group-hover:bg-gray-800">
                                                {{ $membershipType['name'] }}
                                                <span class="ml-1 text-xs font-normal {{ $muted }}">({{ $membershipType['code'] }})</span>
                                            </th>
                                            @foreach ($typeColumns as $col)
                                                <td @class([
                                                    'report-num p-3 text-right',
                                                    'font-medium text-success-700 dark:text-success-400' => $col === 'good_standing',
                                                    'font-medium text-danger-700 dark:text-danger-400' => $col === 'delinquent',
                                                ])>
                                                    {{ number_format($membershipType[$col]) }}
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="border-t-2 border-gray-200 bg-gray-50 font-semibold dark:border-white/10 dark:bg-white/5">
                                    <tr class="text-gray-950 dark:text-white">
                                        <th scope="row" class="sticky left-0 bg-gray-50 p-3 text-left dark:bg-gray-800">Total</th>
                                        @foreach ($typeColumns as $col)
                                            <td @class([
                                                'report-num p-3 text-right',
                                                'text-success-700 dark:text-success-400' => $col === 'good_standing',
                                                'text-danger-700 dark:text-danger-400' => $col === 'delinquent',
                                            ])>
                                                {{ number_format($typeTotals[$col]) }}
                                            </td>
                                        @endforeach
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <p class="mt-3 text-xs {{ $muted }}">
                            Good-standing and delinquent totals are financial classifications and may include inactive or deceased members.
                        </p>
                    @else
                        <div class="flex flex-col items-center rounded-xl border border-dashed border-gray-300 p-8 text-center dark:border-white/20">
                            <x-filament::icon icon="heroicon-o-inbox" class="h-8 w-8 text-gray-400" />
                            <p class="mt-3 font-medium text-gray-950 dark:text-white">No membership data to display</p>
                            <p class="mt-1 text-sm {{ $muted }}">No members were found for this chapter.</p>
                        </div>
                    @endif
                </div>
            </div>
        @else
            <div class="flex flex-col items-center rounded-xl border border-dashed border-gray-300 p-10 text-center dark:border-white/20">
                <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400">
                    <x-filament::icon icon="heroicon-o-chart-bar" class="h-6 w-6" />
                </div>
                <h3 class="mt-3 font-semibold text-gray-950 dark:text-white">Choose a chapter to begin</h3>
                <p class="mt-1 text-sm {{ $muted }}">
                    Select one of the chapters above to view its member and financial-standing totals.
                </p>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>