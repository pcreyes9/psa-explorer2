<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Payment Search</x-slot>
        <x-slot name="description">Search payments by selecting one search criterion below.</x-slot>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div>
                <label class="mb-3 block text-sm font-medium">Search By</label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex cursor-pointer items-center gap-2">
                        <input type="radio" wire:model.live="searchBy" value="payment_ref_no">
                        <span>Reference Number</span>
                    </label>
                    <label class="flex cursor-pointer items-center gap-2">
                        <input type="radio" wire:model.live="searchBy" value="or_no">
                        <span>OR Number</span>
                    </label>
                    <label class="flex cursor-pointer items-center gap-2">
                        <input type="radio" wire:model.live="searchBy" value="member_id_no">
                        <span>PSA ID Number</span>
                    </label>
                    <label class="flex cursor-pointer items-center gap-2">
                        <input type="radio" wire:model.live="searchBy" value="last_name">
                        <span>Last Name</span>
                    </label>
                </div>
            </div>

            <div>
                <x-filament::input.wrapper>
                    <x-filament::input
                        wire:model="searchValue"
                        wire:keydown.enter="search"
                        placeholder="{{ $this->searchPlaceholder }}"
                    />
                </x-filament::input.wrapper>

                @error('searchValue')
                    <p class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                @enderror

                <div class="mt-5 flex justify-end gap-3">
                    <x-filament::button
                        icon="heroicon-m-magnifying-glass"
                        wire:click="search"
                        wire:loading.attr="disabled"
                        wire:target="search"
                    >
                        Search
                    </x-filament::button>
                    <x-filament::button
                        color="gray"
                        icon="heroicon-m-arrow-path"
                        wire:click="resetSearch"
                    >
                        Reset
                    </x-filament::button>
                </div>
            </div>
        </div>
    </x-filament::section>

    @if ($searched)
        @php
            $results = $this->searchResults;
            $paymentsForModal = $results->values()->all();
        @endphp

        <div
            x-data="{
                open: false,
                payment: null,
                payments: @js($paymentsForModal),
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
                }
            }"
            @keydown.escape.window="open = false"
        >
            <x-filament::section>
                <x-slot name="heading">Search Results</x-slot>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="p-3 text-left">Date</th>
                                <th class="p-3 text-left">Reference No.</th>
                                <th class="p-3 text-left">OR No.</th>
                                <th class="p-3 text-left">PSA ID No.</th>
                                <th class="p-3 text-left">Member Name</th>
                                <th class="p-3 text-right">Amount</th>
                                <th class="p-3 text-left">Payment Type</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($results as $index => $payment)
                                <tr
                                    class="cursor-pointer transition-colors hover:bg-primary-50 dark:hover:bg-gray-800"
                                    @click="payment = payments[{{ $index }}]; open = true"
                                    title="Click to view payment details"
                                >
                                    <td class="p-3">{{ $payment->payment_date?->format('M d, Y') ?? '—' }}</td>
                                    <td class="p-3">{{ $payment->payment_ref_no }}</td>
                                    <td class="p-3">{{ $payment->or_no ?: '—' }}</td>
                                    <td class="p-3">{{ $payment->member_id_no }}</td>
                                    <td class="p-3">{{ $payment->payment_name ?: '—' }}</td>
                                    <td class="p-3 text-right font-medium">₱{{ number_format((float) $payment->payment_total_amt, 2) }}</td>
                                    <td class="p-3">{{ $payment->payment_type ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-8 text-center text-gray-500">No payments found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($results->hasPages())
                    <div class="mt-4">{{ $results->links() }}</div>
                @endif
            </x-filament::section>

            <div
                x-show="open"
                x-cloak
                x-transition.opacity
                @click.self="open = false"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            >
                <div
                    x-transition.scale
                    class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-900"
                >
                    <div class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-6 py-5 dark:border-gray-700 dark:bg-gray-800">
                        <div>
                            <h2 class="text-xl font-bold text-gray-900 dark:text-white">Payment Details</h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Reference <span class="font-medium text-gray-700 dark:text-gray-200" x-text="payment?.payment_ref_no || '—'"></span>
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="open = false"
                            class="rounded-lg p-2 text-gray-500 transition hover:bg-gray-200 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white"
                            aria-label="Close payment details"
                        >×</button>
                    </div>

                    <div class="flex-1 space-y-6 overflow-y-auto p-5 sm:p-6">
                        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                            <section class="rounded-xl border border-gray-200 p-5 dark:border-gray-700">
                                <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Member</h3>
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <div class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Name</div>
                                        <div
                                            class="mt-1 font-semibold text-gray-900 dark:text-white"
                                            x-text="payment?.member ? [payment.member.mem_last_name, payment.member.mem_first_name].filter(Boolean).join(', ') || '—' : payment?.payment_name || '—'"
                                        ></div>
                                    </div>
                                    <div>
                                        <div class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Membership Type</div>
                                        <div class="mt-1 font-semibold text-gray-900 dark:text-white" x-text="payment?.member?.psa_mem_type || '—'"></div>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <div class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">PSA ID</div>
                                        <div class="mt-1 font-semibold text-gray-900 dark:text-white" x-text="payment?.member_id_no || '—'"></div>
                                    </div>
                                    <div>
                                        <div class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Chapter</div>
                                        <div
                                            class="mt-1 font-semibold text-gray-900 dark:text-white"
                                            x-text="payment?.member?.chapter?.psa_chapter_desc || payment?.member?.psa_chapter_code || '—'"
                                        ></div>
                                    </div>
                                </div>
                            </section>

                            <section class="rounded-xl border border-gray-200 p-5 dark:border-gray-700">
                                <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Payment</h3>
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <div class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Payment Date</div>
                                        <div class="mt-1 font-semibold text-gray-900 dark:text-white" x-text="formatDate(payment?.payment_date)"></div>
                                    </div>
                                    <div>
                                        <div class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">OR Number</div>
                                        <div class="mt-1 font-semibold text-gray-900 dark:text-white" x-text="payment?.or_no || '—'"></div>
                                    </div>
                                    <div>
                                        <div class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Payment Type</div>
                                        <div class="mt-1 font-semibold text-gray-900 dark:text-white" x-text="payment?.payment_type || '—'"></div>
                                    </div>
                                    <div>
                                        <div class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Processed By</div>
                                        <div class="mt-1 font-semibold text-gray-900 dark:text-white" x-text="payment?.userid || '—'"></div>
                                    </div>
                                    <div>
                                        <div class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Payment Discount</div>
                                        <div class="mt-1 font-semibold text-gray-900 dark:text-white" x-text="formatPaymentDiscount(payment)"></div>
                                    </div>
                                    <div>
                                        <div class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">20% Discount</div>
                                        <div class="mt-1 font-semibold text-gray-900 dark:text-white" x-text="hasTwentyPercentDiscount(payment) ? 'Yes' : 'No'"></div>
                                    </div>
                                </div>
                            </section>
                        </div>

                        <section>
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="text-base font-semibold text-gray-900 dark:text-white">Payment Breakdown</h3>
                                <span class="text-sm text-gray-500 dark:text-gray-400" x-text="`${(payment?.payment_items ?? []).length} items`"></span>
                            </div>
                            <div class="max-h-80 overflow-auto rounded-xl border border-gray-200 dark:border-gray-700">
                                <table class="w-full min-w-[600px] text-sm">
                                    <thead class="sticky top-0 z-10 bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                        <tr>
                                            <th class="p-3 text-left">Description</th>
                                            <th class="p-3 text-center">Fiscal Year</th>
                                            <th class="p-3 text-left">Transaction Code</th>
                                            <th class="p-3 text-right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                        <template x-for="item in (payment?.payment_items ?? [])" :key="item.item_code + '-' + item.fiscal_year + '-' + item.tran_code">
                                            <tr class="transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/60">
                                                <td class="p-3 text-gray-900 dark:text-white" x-text="item.transaction_type_item?.item_details || item.item_code || '—'"></td>
                                                <td class="p-3 text-center text-gray-600 dark:text-gray-300" x-text="item.transaction_type_item?.fiscal_year || item.fiscal_year || '—'"></td>
                                                <td class="p-3 text-gray-600 dark:text-gray-300" x-text="item.tran_code || '—'"></td>
                                                <td class="p-3 text-right font-medium text-gray-900 dark:text-white" x-text="'₱' + formatAmount(item.amount_due)"></td>
                                            </tr>
                                        </template>
                                        <tr x-show="!(payment?.payment_items ?? []).length">
                                            <td colspan="4" class="p-8 text-center text-gray-500 dark:text-gray-400">No payment items found.</td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr class="border-t border-gray-200 bg-gray-50 font-bold dark:border-gray-700 dark:bg-gray-800">
                                            <td colspan="3" class="p-3 text-right text-gray-700 dark:text-gray-200">TOTAL</td>
                                            <td class="p-3 text-right text-gray-900 dark:text-white" x-text="'₱' + formatAmount(payment?.payment_total_amt)"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </section>

                        <section class="rounded-xl border border-gray-200 p-5 dark:border-gray-700">
                            <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Remarks</h3>
                            <p class="mt-2 whitespace-pre-wrap text-sm text-gray-700 dark:text-gray-300" x-text="payment?.remarks || 'None'"></p>
                        </section>
                    </div>

                    <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-800">
                        <button type="button" @click="open = false" class="rounded-lg bg-gray-800 px-5 py-2 text-sm font-medium text-white transition hover:bg-gray-700 dark:bg-gray-700 dark:hover:bg-gray-600">Close</button>
                    </div>

                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
