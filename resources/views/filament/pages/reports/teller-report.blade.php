<x-filament-panels::page>
    @php
        $muted = 'text-gray-500 dark:text-gray-400';
        $isOverrideReport = $detailType === 'override';
        $detailsTotal = collect($details)->sum('payment_total_amt');
    @endphp

    <style>
        .report-num { font-variant-numeric: tabular-nums; }
    </style>

    <form wire:submit="generateReport">
        <x-filament::section compact>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-[minmax(13rem,1fr)_auto_minmax(13rem,1fr)_auto] md:items-end">
                <div>
                    <label for="username" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">Username</label>
                    <x-filament::input.wrapper :valid="! $errors->has('username')">
                        <x-filament::input id="username" type="text" wire:model="username" maxlength="20" />
                    </x-filament::input.wrapper>
                    @error('username')
                        <p class="mt-1.5 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                    @enderror
                </div>

                <label class="inline-flex items-center gap-2 pb-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                    <input type="checkbox" wire:model="allUsers" class="rounded border-gray-300 text-primary-600 shadow-sm focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800">
                    All
                </label>

                <div>
                    <label for="transactionDate" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">Transaction Date</label>
                    <x-filament::input.wrapper :valid="! $errors->has('transactionDate')">
                        <x-filament::input id="transactionDate" type="date" wire:model="transactionDate" max="{{ now()->toDateString() }}" />
                    </x-filament::input.wrapper>
                    @error('transactionDate')
                        <p class="mt-1.5 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                    @enderror
                </div>

                <x-filament::button
                    type="submit"
                    icon="heroicon-m-play"
                    wire:loading.attr="disabled"
                    wire:target="generateReport"
                >
                    <span wire:loading.remove wire:target="generateReport">Generate</span>
                    <span wire:loading wire:target="generateReport">Generating…</span>
                </x-filament::button>
            </div>
            <p class="mt-3 text-xs {{ $muted }}">Choose All to include every teller; otherwise, the report filters by username.</p>
        </x-filament::section>
    </form>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2" wire:loading.class="opacity-60" wire:target="generateReport">
        <x-filament::section>
            <x-slot name="heading">
                <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-success-500"></span>Successful Transactions</span>
            </x-slot>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-[1fr_1.5fr_auto] sm:items-end">
                <div class="rounded-xl bg-success-50 p-4 ring-1 ring-success-600/15 dark:bg-success-950/25 dark:ring-success-400/15">
                    <p class="text-sm font-medium text-success-700 dark:text-success-300">No. of Transactions</p>
                    <p class="report-num mt-2 text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($successfulSummary['transaction_count']) }}</p>
                </div>
                <div class="rounded-xl bg-success-50 p-4 ring-1 ring-success-600/15 dark:bg-success-950/25 dark:ring-success-400/15">
                    <p class="text-sm font-medium text-success-700 dark:text-success-300">Total Amount</p>
                    <p class="report-num mt-2 text-2xl font-semibold text-gray-950 dark:text-white">₱{{ number_format($successfulSummary['total_amount'], 2) }}</p>
                </div>
                <x-filament::button type="button" color="gray" outlined wire:click="viewSuccessfulReport" wire:loading.attr="disabled" wire:target="viewSuccessfulReport">
                    View Report
                </x-filament::button>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">
                <span class="inline-flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-warning-500"></span>Override Transactions</span>
            </x-slot>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-[1fr_1.5fr_auto] sm:items-end">
                <div class="rounded-xl bg-warning-50 p-4 ring-1 ring-warning-600/15 dark:bg-warning-950/25 dark:ring-warning-400/15">
                    <p class="text-sm font-medium text-warning-700 dark:text-warning-300">No. of Transactions</p>
                    <p class="report-num mt-2 text-2xl font-semibold text-gray-950 dark:text-white">{{ number_format($overrideSummary['transaction_count']) }}</p>
                </div>
                <div class="rounded-xl bg-warning-50 p-4 ring-1 ring-warning-600/15 dark:bg-warning-950/25 dark:ring-warning-400/15">
                    <p class="text-sm font-medium text-warning-700 dark:text-warning-300">Total Amount</p>
                    <p class="report-num mt-2 text-2xl font-semibold text-gray-950 dark:text-white">₱{{ number_format($overrideSummary['total_amount'], 2) }}</p>
                </div>
                <x-filament::button type="button" color="gray" outlined wire:click="viewOverrideReport" wire:loading.attr="disabled" wire:target="viewOverrideReport">
                    View Report
                </x-filament::button>
            </div>
        </x-filament::section>
    </div>

    @if ($detailType !== '')
        <x-filament::section
            heading="{{ $isOverrideReport ? 'Override Transaction Details' : 'Successful Transaction Details' }}"
            wire:loading.class="opacity-60"
            wire:target="viewSuccessfulReport,viewOverrideReport"
        >
            <x-slot name="description">
                {{ $allUsers ? 'All tellers' : 'Teller: '.$username }} · {{ \Illuminate\Support\Carbon::parse($transactionDate)->format('M d, Y') }}
            </x-slot>

            <div class="mb-4 flex items-center justify-between gap-3">
                <p class="text-sm {{ $muted }}">{{ number_format(count($details)) }} transactions · ₱{{ number_format($detailsTotal, 2) }}</p>
                <x-filament::button type="button" color="gray" outlined size="sm" wire:click="closeDetails">Close Report</x-filament::button>
            </div>

            @if ($details)
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
                    <table class="w-full min-w-[850px] text-sm">
                        <thead class="bg-gray-50 text-xs uppercase tracking-wide {{ $muted }} dark:bg-white/5">
                            <tr>
                                <th scope="col" class="p-3 text-left">Reference</th>
                                <th scope="col" class="p-3 text-left">OR No.</th>
                                <th scope="col" class="p-3 text-left">Member / Payer</th>
                                <th scope="col" class="p-3 text-left">Payment Method</th>
                                <th scope="col" class="p-3 text-left">Teller</th>
                                @if ($isOverrideReport)
                                    <th scope="col" class="p-3 text-left">Overridden By</th>
                                @endif
                                <th scope="col" class="p-3 text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @foreach ($details as $row)
                                <tr class="hover:bg-gray-50 dark:hover:bg-white/5" wire:key="teller-detail-{{ $row['payment_ref_no'] }}">
                                    <td class="p-3 font-medium text-primary-700 dark:text-primary-300">{{ $row['payment_ref_no'] }}</td>
                                    <td class="p-3">{{ $row['or_no'] ?: '—' }}</td>
                                    <td class="p-3">{{ $row['payment_name'] ?: '—' }}</td>
                                    <td class="p-3">{{ $row['payment_type'] ?: '—' }}</td>
                                    <td class="p-3">{{ $row['userid'] ?: '—' }}</td>
                                    @if ($isOverrideReport)
                                        <td class="p-3">{{ $row['overideby'] ?: '—' }}</td>
                                    @endif
                                    <td class="report-num p-3 text-right font-medium">₱{{ number_format($row['payment_total_amt'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="rounded-xl border border-dashed border-gray-300 p-8 text-center text-sm {{ $muted }} dark:border-white/20">
                    No transactions found for these filters.
                </div>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
