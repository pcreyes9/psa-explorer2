<div x-data="{ tab: 'summary' }">
    @if ($showNewPayment)
        <div class="mb-4">
            <x-filament::button
                type="button"
                color="gray"
                icon="heroicon-m-arrow-left"
                wire:click="returnToFinancialRecords"
            >
                Back to financial records
            </x-filament::button>
        </div>

        @include('filament.payments.new-payment-modal', [
            'memberId' => $record->member_id_no,
        ])
    @else
        <header class="mb-6 border-b border-gray-200 pb-5 dark:border-gray-700">
            <div class="grid grid-cols-1 gap-x-8 gap-y-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)_auto] md:items-center">
                <div class="min-w-0">
                    <h2 class="text-xl font-semibold tracking-tight text-gray-950 dark:text-white sm:text-2xl">
                        {{ strtoupper(trim($record->mem_first_name . ' ' . $record->mem_middle_name . ' ' . $record->mem_last_name)) }}
                    </h2>
                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            PSA ID #{{ $record->member_id_no }}
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <x-filament::badge color="info">
                                {{ $record->membershipType?->Memtype ?? $record->psa_mem_type ?? '—' }}
                            </x-filament::badge>
                            <x-filament::badge color="gray">
                                {{ $record->chapter?->psa_chapter_desc ?? $record->psa_chapter_code ?? '—' }}
                            </x-filament::badge>
                        </div>
                    </div>
                </div>

                <dl class="grid min-w-0 grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div class="min-w-0">
                        <dt class="text-gray-500 dark:text-gray-400">Mobile Number</dt>
                        <dd class="mt-1 break-words font-medium text-gray-950 dark:text-white">
                            {{ $record->mem_mobile_no1 ?: '—' }}
                        </dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-gray-500 dark:text-gray-400">Email Address</dt>
                        <dd class="mt-1 break-all font-medium text-gray-950 dark:text-white">
                            {{ $record->mem_email_address ?: '—' }}
                        </dd>
                    </div>
                </dl>

                <div class="md:justify-self-end">
                    <x-filament::dropdown placement="bottom-end">
                        <x-slot name="trigger">
                            <x-filament::button
                                type="button"
                                color="gray"
                                icon="heroicon-m-ellipsis-horizontal"
                            >
                                Actions
                            </x-filament::button>
                        </x-slot>

                        <x-filament::dropdown.list>
                            <x-filament::dropdown.list.item
                                tag="a"
                                :href="\App\Filament\Pages\CertificateOfGoodStanding::getUrl([
                                    'member' => $record->member_id_no,
                                ])"
                                icon="heroicon-o-document-text"
                            >
                                Certificate of Good Standing
                            </x-filament::dropdown.list.item>

                            @can('payment_create')
                                <x-filament::dropdown.list.item
                                    tag="button"
                                    wire:click="openNewPayment"
                                    icon="heroicon-o-banknotes"
                                >
                                    New Payment
                                </x-filament::dropdown.list.item>
                            @endcan

                            @can('members_edit')
                                <x-filament::dropdown.list.item
                                    tag="a"
                                    :href="route('members.statement-of-account', [
                                        'member' => $record->member_id_no,
                                    ])"
                                    target="_blank"
                                    icon="heroicon-o-document-text"
                                >
                                    Statement of Account
                                </x-filament::dropdown.list.item>
                            @endcan
                        </x-filament::dropdown.list>
                    </x-filament::dropdown>
                </div>
            </div>
        </header>

        @include('filament.members.financial.index', [
            'record' => $record,
            'payments' => $payments,
            'membershipPayments' => $membershipPayments,
            'archives' => $archives,
            'balances' => $balances,
            'cmePayments' => $cmePayments,
            'incompletePayments' => $incompletePayments,
            'advancePayments' => $advancePayments,
        ])
    @endif
</div>
