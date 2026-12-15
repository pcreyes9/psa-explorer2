<div class="space-y-5">
    <header class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                Financial activity
            </h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Review annual dues, payments, CME activity, and archive history.
            </p>
        </div>
    </header>

    <nav
        aria-label="Financial record sections"
        class="-mx-1 overflow-x-auto rounded-xl border border-gray-200 bg-gray-50 p-1.5 dark:border-gray-700 dark:bg-gray-950"
    >
        <div class="flex min-w-max gap-1">
            <button
                type="button"
                aria-pressed="false"
                :aria-pressed="tab === 'summary'"
                @click="tab = 'summary'"
                :class="tab === 'summary'
                    ? 'bg-white text-primary-700 shadow-sm ring-1 ring-primary-200 dark:bg-gray-800 dark:text-primary-300 dark:ring-primary-400/30'
                    : 'text-gray-600 hover:bg-white hover:text-gray-950 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white'"
                class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 focus-visible:ring-offset-2"
            >
                <x-heroicon-m-banknotes class="h-4 w-4" />
                Dues summary
            </button>

            <button
                type="button"
                aria-pressed="false"
                :aria-pressed="tab === 'incomplete-payments'"
                @click="tab = 'incomplete-payments'"
                :class="tab === 'incomplete-payments'
                    ? 'bg-white text-primary-700 shadow-sm ring-1 ring-primary-200 dark:bg-gray-800 dark:text-primary-300 dark:ring-primary-400/30'
                    : 'text-gray-600 hover:bg-white hover:text-gray-950 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white'"
                class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 focus-visible:ring-offset-2"
            >
                <x-heroicon-m-exclamation-triangle class="h-4 w-4" />
                Incomplete payments
                <span class="rounded-md bg-gray-200 px-1.5 py-0.5 text-xs tabular-nums text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                    {{ count($incompletePayments) }}
                </span>
            </button>

            <button
                type="button"
                aria-pressed="false"
                :aria-pressed="tab === 'payments'"
                @click="tab = 'payments'"
                :class="tab === 'payments'
                    ? 'bg-white text-primary-700 shadow-sm ring-1 ring-primary-200 dark:bg-gray-800 dark:text-primary-300 dark:ring-primary-400/30'
                    : 'text-gray-600 hover:bg-white hover:text-gray-950 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white'"
                class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 focus-visible:ring-offset-2"
            >
                <x-heroicon-m-credit-card class="h-4 w-4" />
                Payment history
                <span class="rounded-md bg-gray-200 px-1.5 py-0.5 text-xs tabular-nums text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                    {{ $payments->count() }}
                </span>
            </button>

            <button
                type="button"
                aria-pressed="false"
                :aria-pressed="tab === 'cme-payments'"
                @click="tab = 'cme-payments'"
                :class="tab === 'cme-payments'
                    ? 'bg-white text-primary-700 shadow-sm ring-1 ring-primary-200 dark:bg-gray-800 dark:text-primary-300 dark:ring-primary-400/30'
                    : 'text-gray-600 hover:bg-white hover:text-gray-950 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white'"
                class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 focus-visible:ring-offset-2"
            >
                <x-heroicon-m-academic-cap class="h-4 w-4" />
                CME payments
                <span class="rounded-md bg-gray-200 px-1.5 py-0.5 text-xs tabular-nums text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                    {{ $cmePayments->count() }}
                </span>
            </button>

            <button
                type="button"
                aria-pressed="false"
                :aria-pressed="tab === 'archive'"
                @click="tab = 'archive'"
                :class="tab === 'archive'
                    ? 'bg-white text-primary-700 shadow-sm ring-1 ring-primary-200 dark:bg-gray-800 dark:text-primary-300 dark:ring-primary-400/30'
                    : 'text-gray-600 hover:bg-white hover:text-gray-950 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-white'"
                class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 focus-visible:ring-offset-2"
            >
                <x-heroicon-m-archive-box class="h-4 w-4" />
                Archive history
                <span class="rounded-md bg-gray-200 px-1.5 py-0.5 text-xs tabular-nums text-gray-700 dark:bg-gray-700 dark:text-gray-200">
                    {{ $archives->count() }}
                </span>
            </button>
        </div>
    </nav>

    <div class="space-y-5">
        <div x-show="tab === 'summary'" x-cloak class="space-y-5">
            @include('filament.members.financial.tabs.summary', [
                'record' => $record,
                'balances' => $balances,
                'membershipPayments' => $membershipPayments,
                'advancePayments' => $advancePayments,
            ])
        </div>

        <div x-show="tab === 'incomplete-payments'" x-cloak>
            @include('filament.members.financial.tabs.incomplete-payments', [
                'incompletePayments' => $incompletePayments,
            ])
        </div>

        <div x-show="tab === 'payments'" x-cloak>
            @include('filament.members.financial.tabs.payments', [
                'record' => $record,
                'payments' => $payments,
            ])
        </div>

        <div x-show="tab === 'cme-payments'" x-cloak>
            @include('filament.members.financial.tabs.cme-payments', [
                'record' => $record,
                'cmePayments' => $cmePayments,
            ])
        </div>

        <div x-show="tab === 'archive'" x-cloak>

            @include('filament.members.financial.tabs.archive', [
                'record' => $record,
                'archives' => $archives,
            ])
        </div>
    </div>
</div>
