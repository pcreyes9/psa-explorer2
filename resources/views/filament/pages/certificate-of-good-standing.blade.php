<x-filament-panels::page>
    @php
        $member = $this->member; // resolve once instead of on every access
        $muted = 'text-gray-500 dark:text-gray-400';

        $fullName = trim(implode(' ', array_filter([
            ($member->mem_last_name ?? '') ? $member->mem_last_name.',' : null,
            $member->mem_first_name,
            $member->mem_middle_name,
        ])));

        $initials = \Illuminate\Support\Str::upper(
            \Illuminate\Support\Str::substr($member->mem_first_name ?? '', 0, 1)
            .\Illuminate\Support\Str::substr($member->mem_last_name ?? '', 0, 1)
        );

        $purposes = [
            'PBA Written Exam',
            'PBA Oral Exam',
            'PhilHealth Purposes',
            'PhilHealth Renewal',
            'PhilHealth Accreditation Renewal',
            'Whatever purpose it may serve her best',
            'Whatever purpose it may serve him best',
        ];

        $details = [
            ['label' => 'Member ID',         'value' => $member->member_id_no],
            ['label' => 'Membership Type',   'value' => $member->membershipType?->Memtype ?? '-'],
            ['label' => 'Chapter',           'value' => $member->chapter?->psa_chapter_desc ?? '-', 'wide' => true],
        ];
    @endphp

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-5">

        {{-- Member information --}}
        <x-filament::section heading="Member Information" class="lg:col-span-2">
            <div class="flex items-center gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary-50 text-sm font-semibold text-primary-700 dark:bg-primary-500/10 dark:text-primary-300"
                    aria-hidden="true"
                >
                    {{ $initials ?: '?' }}
                </div>
                <div class="min-w-0">
                    <p class="truncate text-lg font-semibold tracking-tight text-gray-950 dark:text-white">
                        {{ $fullName ?: '-' }}
                    </p>
                    @if ($member->psa_mem_stat)
                        <x-filament::badge color="gray" size="sm" class="mt-1 inline-flex">
                            {{ $member->psa_mem_stat }}
                        </x-filament::badge>
                    @endif
                </div>
            </div>

            <dl class="mt-6 grid grid-cols-1 gap-x-6 gap-y-4 border-t border-gray-200 pt-6 dark:border-white/10 sm:grid-cols-2">
                @foreach ($details as $detail)
                    <div @class(['sm:col-span-2' => $detail['wide'] ?? false])>
                        <dt class="text-xs font-medium uppercase tracking-wide {{ $muted }}">{{ $detail['label'] }}</dt>
                        <dd class="mt-1 text-sm font-semibold text-gray-950 dark:text-white">{{ $detail['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-filament::section>

        {{-- Certificate details --}}
        <x-filament::section
            heading="Certificate Details"
            description="Choose what the certificate of good standing is for."
            class="lg:col-span-3"
        >
            <div class="space-y-5">
                <div>
                    <label for="purpose" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">
                        Purpose
                    </label>
                    <x-filament::input.wrapper :valid="! $errors->has('purpose')">
                        <x-filament::input.select id="purpose" wire:model.live="purpose">
                            <option value="">Select a purpose…</option>
                            @foreach ($purposes as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                            <option value="custom">Custom purpose…</option>
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                    @error('purpose')
                        <p class="mt-1.5 text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                    @enderror
                </div>

                @if ($purpose === 'custom')
                    <div
                        x-data="{ count: ($wire.customPurpose ?? '').length }"
                    >
                        <label for="customPurpose" class="mb-1.5 block text-sm font-medium text-gray-950 dark:text-white">
                            Custom purpose
                        </label>
                        <textarea
                            id="customPurpose"
                            wire:model="customPurpose"
                            x-on:input="count = $event.target.value.length"
                            rows="4"
                            maxlength="500"
                            placeholder="Enter the purpose of the certificate…"
                            class="block w-full rounded-lg border-none bg-white px-3 py-2 text-sm text-gray-950 shadow-sm ring-1 ring-gray-950/10 placeholder:text-gray-400 focus:ring-2 focus:ring-primary-600 dark:bg-white/5 dark:text-white dark:ring-white/20 dark:focus:ring-primary-500"
                        ></textarea>
                        <div class="mt-1.5 flex items-start justify-between gap-3">
                            <div>
                                @error('customPurpose')
                                    <p class="text-sm text-danger-600 dark:text-danger-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <p class="report-num shrink-0 text-xs {{ $muted }}" aria-live="polite">
                                <span x-text="count"></span> / 500
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <div class="mt-6 flex items-center gap-3 border-t border-gray-200 pt-6 dark:border-white/10">
                <x-filament::button
                    color="success"
                    icon="heroicon-m-document-check"
                    wire:click="generate"
                    wire:loading.attr="disabled"
                    wire:target="generate"
                >
                    <span wire:loading.remove wire:target="generate">Generate Certificate</span>
                    <span wire:loading wire:target="generate">Generating…</span>
                </x-filament::button>

                <div
                    wire:loading.flex.delay.shorter
                    wire:target="generate"
                    role="status"
                    aria-live="polite"
                    class="items-center gap-2 text-sm {{ $muted }}"
                >
                    <div
                        wire:loading.flex.delay.shorter
                        wire:target="generate"
                        style="display: none"
                        role="status"
                        aria-live="polite"
                        class="items-center gap-2 text-sm {{ $muted }}"
                    >
                        <x-filament::loading-indicator class="h-4 w-4" />
                        Preparing the document…
                    </div>
                </div>
            </div>
        </x-filament::section>

    </div>

    <style>
        .report-num { font-variant-numeric: tabular-nums; }
    </style>
</x-filament-panels::page>