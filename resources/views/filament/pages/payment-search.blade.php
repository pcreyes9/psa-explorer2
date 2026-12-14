<x-filament-panels::page>
    @php
        $muted = 'text-gray-500 dark:text-gray-400';

        $searchOptions = [
            'payment_ref_no' => ['label' => 'Reference No.', 'icon' => 'heroicon-m-hashtag'],
            'or_no'          => ['label' => 'OR Number',     'icon' => 'heroicon-m-receipt-percent'],
            'member_id_no'   => ['label' => 'PSA ID Number', 'icon' => 'heroicon-m-identification'],
            'last_name'      => ['label' => 'Last Name',     'icon' => 'heroicon-m-user'],
        ];
    @endphp

    {{-- Search --}}
    <x-filament::section>
        <x-slot name="heading">Payment Search</x-slot>
        <x-slot name="description">Pick a search criterion, then enter a value.</x-slot>

        <div class="space-y-4">
            <x-filament::tabs label="Search by">
                @foreach ($searchOptions as $key => $option)
                    <x-filament::tabs.item
                        :active="$searchBy === $key"
                        :icon="$option['icon']"
                        wire:click="selectSearchBy('{{ $key }}')"
                        wire:key="search-by-{{ $key }}"
                    >
                        {{ $option['label'] }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                <div class="w-full sm:flex-1">
                    <x-filament::input.wrapper
                        prefix-icon="heroicon-m-magnifying-glass"
                        :valid="! $errors->has('searchValue')"
                    >
                        <x-filament::input
                            wire:model="searchValue"
                            wire:keydown.enter="search"
                            placeholder="{{ $this->searchPlaceholder }}"
                            aria-label="Search value"
                        />
                    </x-filament::input.wrapper>

                    @error('searchValue')
                        <p class="mt-1.5 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center gap-3">
                    <x-filament::button
                        type="button"
                        icon="heroicon-m-magnifying-glass"
                        wire:click="search"
                        wire:loading.attr="disabled"
                        wire:target="search"
                    >
                        Search
                    </x-filament::button>

                    <x-filament::button
                        type="button"
                        color="gray"
                        outlined
                        icon="heroicon-m-arrow-path"
                        wire:click="resetSearch"
                    >
                        Reset
                    </x-filament::button>

                    <div
                        wire:loading.flex.delay.shorter
                        wire:target="search"
                        style="display: none"
                        role="status"
                        aria-live="polite"
                        class="items-center"
                    >
                        <x-filament::loading-indicator class="h-5 w-5" />
                    </div>
                </div>
            </div>
        </div>
    </x-filament::section>

    @if ($searched)
        @php
            $results = $this->searchResults;
            $paymentsForModal = $results->values()->all();
            $resultTotal = $results instanceof \Illuminate\Pagination\LengthAwarePaginator
                ? $results->total()
                : $results->count();
        @endphp

        <div
            x-data="{
                open: false,
                payment: null,
                payments: @js($paymentsForModal),
                memberProfileUrlTemplate: @js(\App\Filament\Resources\Members\MemberResource::getUrl('view', ['record' => '__MEMBER_ID__'])),

                get memberProfileUrl() {
                    const memberId = this.payment?.member_id_no;
                    return memberId
                        ? this.memberProfileUrlTemplate.replace('__MEMBER_ID__', encodeURIComponent(memberId))
                        : '';
                },


                show(index) {
                    this.payment = this.payments[index];
                    this.open = true;
                },
                formatAmount(amount) {
                    return Number(amount ?? 0).toLocaleString('en-PH', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                },
                formatDate(date) {
                    if (!date) return '—';
                    const parsed = new Date(date);
                    return Number.isNaN(parsed.getTime())
                        ? date
                        : parsed.toLocaleDateString('en-PH', {
                            year: 'numeric',
                            month: 'short',
                            day: '2-digit'
                        });
                },
                paymentDiscountPercent(payment) {
                    const rawDiscount = payment?.payment_discount;
                    if (rawDiscount === null || rawDiscount === undefined || rawDiscount === '') return null;
                    const value = Number(String(rawDiscount).replace('%', ''));
                    if (!Number.isFinite(value)) return null;
                    return value > 0 && value <= 1 ? value * 100 : value;
                },
                formatPaymentDiscount(payment) {
                    const percent = this.paymentDiscountPercent(payment);
                    return percent === null ? (payment?.payment_discount ?? '—') : `${percent.toFixed(2)}%`;
                },
                hasTwentyPercentDiscount(payment) {
                    const percent = this.paymentDiscountPercent(payment);
                    if (percent !== null) return Math.abs(percent - 20) < 0.005;

                    const grossAmount = Number(payment?.payment_gross_amt ?? 0);
                    const discountedAmount = Number(payment?.payment_discounted_amt || payment?.payment_total_amt || 0);

                    return grossAmount > 0
                        && Math.round((grossAmount - discountedAmount) * 100) === Math.round(grossAmount * 20);
                },

                get memberFields() {
                    const p = this.payment;
                    const m = p?.member;
                    const name = m ? [m.mem_last_name, m.mem_first_name].filter(Boolean).join(', ') : '';
                    return [
                        { label: 'Name', value: name || p?.payment_name || '—', wide: true, profileLink: true },
                        { label: 'PSA ID', value: p?.member_id_no || '—', profileLink: true },
                        { label: 'Membership Type', value: m?.psa_mem_type || '—' },
                        { label: 'Chapter', value: m?.chapter?.psa_chapter_desc || m?.psa_chapter_code || '—', wide: true },
                    ];
                },
                get paymentFields() {
                    const p = this.payment;
                    return [
                        { label: 'Payment Date', value: this.formatDate(p?.payment_date) },
                        { label: 'OR Number', value: p?.or_no || '—' },
                        { label: 'Payment Type', value: p?.payment_type || '—' },
                        { label: 'Processed By', value: p?.userid || '—' },
                        { label: 'Payment Discount', value: this.formatPaymentDiscount(p) },
                        { label: '20% Discount', value: this.hasTwentyPercentDiscount(p) ? 'Yes' : 'No' },
                    ];
                },
                get items() {
                    return this.payment?.payment_items ?? [];
                }
            }"
            x-effect="document.body.classList.toggle('overflow-hidden', open)"
            @keydown.escape.window="open = false"
        >
            {{-- Results --}}
            <x-filament::section>
                <x-slot name="heading">Search Results</x-slot>
                <x-slot name="description">
                    {{ number_format($resultTotal) }} {{ \Illuminate\Support\Str::plural('payment', $resultTotal) }} found. Select a row to see its details.
                </x-slot>

                @if ($results->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="text-xs uppercase tracking-wide {{ $muted }}">
                                <tr class="border-b border-gray-200 dark:border-white/10">
                                    <th scope="col" class="p-3 text-left">Date</th>
                                    <th scope="col" class="p-3 text-left">Reference No.</th>
                                    <th scope="col" class="p-3 text-left">OR No.</th>
                                    <th scope="col" class="p-3 text-left">PSA ID No.</th>
                                    <th scope="col" class="p-3 text-left">Member Name</th>
                                    <th scope="col" class="p-3 text-right">Amount</th>
                                    <th scope="col" class="p-3 text-left">Payment Type</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                @foreach ($results as $index => $payment)
                                    <tr
                                        wire:key="payment-{{ $payment->payment_ref_no }}-{{ $index }}"
                                        class="cursor-pointer transition-colors hover:bg-gray-50 focus-visible:bg-gray-50 focus-visible:outline-none dark:hover:bg-white/5 dark:focus-visible:bg-white/5"
                                        tabindex="0"
                                        role="button"
                                        aria-label="View details for payment {{ $payment->payment_ref_no }}"
                                        @click="show({{ $loop->index }})"
                                        @keydown.enter="show({{ $loop->index }})"
                                    >
                                        <td class="p-3 whitespace-nowrap {{ $muted }}">{{ $payment->payment_date?->format('M d, Y') ?? '—' }}</td>
                                        <td class="p-3 font-medium text-gray-950 dark:text-white">{{ $payment->payment_ref_no }}</td>
                                        <td class="p-3">{{ $payment->or_no ?: '—' }}</td>
                                        <td class="p-3">{{ $payment->member_id_no }}</td>
                                        <td class="p-3">{{ $payment->payment_name ?: '—' }}</td>
                                        <td class="p-3 text-right font-medium tabular-nums text-gray-950 dark:text-white">
                                            ₱{{ number_format((float) $payment->payment_total_amt, 2) }}
                                        </td>
                                        <td class="p-3">
                                            @if ($payment->payment_type)
                                                <x-filament::badge color="gray" size="sm" class="inline-flex">
                                                    {{ $payment->payment_type }}
                                                </x-filament::badge>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($results->hasPages())
                        <div class="mt-4">{{ $results->links() }}</div>
                    @endif
                @else
                    <div class="flex flex-col items-center rounded-xl border border-dashed border-gray-300 p-10 text-center dark:border-white/20">
                        <x-filament::icon icon="heroicon-o-document-magnifying-glass" class="h-8 w-8 text-gray-400" />
                        <p class="mt-3 font-medium text-gray-950 dark:text-white">No payments found</p>
                        <p class="mt-1 text-sm {{ $muted }}">Check the value, or try a different search criterion.</p>
                    </div>
                @endif
            </x-filament::section>

            {{-- Details modal --}}
            <div
                x-show="open"
                x-cloak
                x-transition.opacity
                @click.self="open = false"
                class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/50 p-4 backdrop-blur-sm"
            >
                <div
                    x-show="open"
                    x-transition.scale.95
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="payment-modal-title"
                    class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
                >
                    {{-- Header --}}
                    <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-6 py-5 dark:border-white/10">
                        <div class="min-w-0">
                            <h2 id="payment-modal-title" class="text-lg font-semibold tracking-tight text-gray-950 dark:text-white">
                                Payment Details
                            </h2>
                            <p class="mt-1 truncate text-sm {{ $muted }}">
                                Reference
                                <span class="font-medium text-gray-700 dark:text-gray-200" x-text="payment?.payment_ref_no || '—'"></span>
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="open = false"
                            class="rounded-lg p-1.5 text-gray-500 transition hover:bg-gray-100 hover:text-gray-950 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-white"
                            aria-label="Close payment details"
                        >
                            <x-filament::icon icon="heroicon-m-x-mark" class="h-5 w-5" />
                        </button>
                    </div>

                    {{-- Body --}}
                    <div class="flex-1 space-y-6 overflow-y-auto p-5 sm:p-6">
                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            <section class="rounded-xl p-5 ring-1 ring-gray-950/5 dark:ring-white/10">
                                <h3 class="mb-4 text-xs font-semibold uppercase tracking-wide {{ $muted }}">Member</h3>
                                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <template x-for="field in memberFields" :key="field.label">
                                        <div :class="field.wide ? 'sm:col-span-2' : ''">
                                            <dt class="text-xs font-medium {{ $muted }}" x-text="field.label"></dt>
                                            <dd class="mt-1 text-sm font-semibold text-gray-950 dark:text-white">
                                                <template x-if="field.profileLink && payment?.member_id_no">
                                                    <a
                                                        :href="memberProfileUrl"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="hover:underline"
                                                        x-text="field.value"
                                                    ></a>
                                                </template>
                                                <template x-if="!field.profileLink || !payment?.member_id_no">
                                                    <span x-text="field.value"></span>
                                                </template>
                                            </dd>
                                        </div>
                                    </template>
                                </dl>
                            </section>

                            <section class="rounded-xl p-5 ring-1 ring-gray-950/5 dark:ring-white/10">
                                <h3 class="mb-4 text-xs font-semibold uppercase tracking-wide {{ $muted }}">Payment</h3>
                                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <template x-for="field in paymentFields" :key="field.label">
                                        <div>
                                            <dt class="text-xs font-medium {{ $muted }}" x-text="field.label"></dt>
                                            <dd class="mt-1 text-sm font-semibold text-gray-950 dark:text-white" x-text="field.value"></dd>
                                        </div>
                                    </template>
                                </dl>
                            </section>
                        </div>

                        <section>
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="text-base font-semibold text-gray-950 dark:text-white">Payment Breakdown</h3>
                                <span class="text-sm {{ $muted }}" x-text="`${items.length} ${items.length === 1 ? 'item' : 'items'}`"></span>
                            </div>

                            <div class="max-h-80 overflow-auto rounded-xl ring-1 ring-gray-950/5 dark:ring-white/10">
                                <table class="w-full min-w-[600px] text-sm">
                                    <thead class="sticky top-0 z-10 bg-gray-50 text-xs uppercase tracking-wide {{ $muted }} dark:bg-gray-800">
                                        <tr>
                                            <th scope="col" class="p-3 text-left">Description</th>
                                            <th scope="col" class="p-3 text-center">Fiscal Year</th>
                                            <th scope="col" class="p-3 text-left">Transaction Code</th>
                                            <th scope="col" class="p-3 text-right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                                        <template x-for="(item, i) in items" :key="i">
                                            <tr class="transition-colors hover:bg-gray-50 dark:hover:bg-white/5">
                                                <td class="p-3 text-gray-950 dark:text-white" x-text="item.transaction_type_item?.item_details || item.item_code || '—'"></td>
                                                <td class="p-3 text-center {{ $muted }}" x-text="item.transaction_type_item?.fiscal_year || item.fiscal_year || '—'"></td>
                                                <td class="p-3 {{ $muted }}" x-text="item.tran_code || '—'"></td>
                                                <td class="p-3 text-right font-medium tabular-nums text-gray-950 dark:text-white" x-text="'₱' + formatAmount(item.amount_due)"></td>
                                            </tr>
                                        </template>
                                        <tr x-show="!items.length">
                                            <td colspan="4" class="p-8 text-center {{ $muted }}">No payment items found.</td>
                                        </tr>
                                    </tbody>
                                    <tfoot class="sticky bottom-0 bg-gray-50 dark:bg-gray-800">
                                        <tr class="border-t-2 border-gray-200 font-semibold dark:border-white/10">
                                            <td colspan="3" class="p-3 text-right text-gray-700 dark:text-gray-200">Total</td>
                                            <td class="p-3 text-right tabular-nums text-gray-950 dark:text-white" x-text="'₱' + formatAmount(payment?.payment_total_amt)"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </section>

                        <section class="rounded-xl p-5 ring-1 ring-gray-950/5 dark:ring-white/10">
                            <h3 class="text-xs font-semibold uppercase tracking-wide {{ $muted }}">Remarks</h3>
                            <p class="mt-2 whitespace-pre-wrap text-sm text-gray-700 dark:text-gray-300" x-text="payment?.remarks || 'None'"></p>
                        </section>
                    </div>

                    {{-- Footer --}}
                    <div class="flex justify-end border-t border-gray-200 px-6 py-4 dark:border-white/10">
                        <x-filament::button type="button" color="gray" @click="open = false">
                            Close
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="flex flex-col items-center rounded-xl border border-dashed border-gray-300 p-10 text-center dark:border-white/20">
            <x-filament::icon icon="heroicon-o-magnifying-glass" class="h-8 w-8 text-gray-400" />
            <p class="mt-3 font-medium text-gray-950 dark:text-white">Search for a payment</p>
            <p class="mt-1 text-sm {{ $muted }}">Results will appear here.</p>
        </div>
    @endif
</x-filament-panels::page>