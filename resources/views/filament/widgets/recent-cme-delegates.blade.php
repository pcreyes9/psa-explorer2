<x-filament-widgets::widget>
    <section class="h-full rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 sm:p-6">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-primary-600 dark:text-primary-400">Continuing Medical Education</p>
                <h2 class="mt-1 truncate text-lg font-semibold tracking-tight text-gray-950 dark:text-white">Latest program</h2>
                <p class="mt-1 truncate text-sm text-gray-600 dark:text-gray-300">
                    {{ $programTitle }}
                    @if ($programCode)
                        <span class="text-gray-400">· {{ $programCode }}</span>
                    @endif
                </p>
                @if ($latestRegistrationDate)
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Latest registration {{ $latestRegistrationDate }}</p>
                @endif
            </div>
            <div class="shrink-0 rounded-xl bg-primary-50 px-3 py-2 text-right dark:bg-primary-400/10">
                <p class="text-xs font-medium text-primary-700 dark:text-primary-300">Delegates</p>
                <p class="mt-0.5 text-2xl font-semibold tabular-nums text-primary-800 dark:text-primary-200">
                    {{ number_format($counts['total']) }}
                </p>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-3">
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800">
                <p class="text-xs text-gray-500 dark:text-gray-400">Regular members</p>
                <p class="mt-1 text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($counts['regular_members']) }}</p>
            </div>
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800">
                <p class="text-xs text-gray-500 dark:text-gray-400">Trainees</p>
                <p class="mt-1 text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($counts['trainee_members']) }}</p>
            </div>
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800">
                <p class="text-xs text-gray-500 dark:text-gray-400">Life members</p>
                <p class="mt-1 text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($counts['life_members']) }}</p>
            </div>
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800">
                <p class="text-xs text-gray-500 dark:text-gray-400">Non-members</p>
                <p class="mt-1 text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($counts['non_members']) }}</p>
            </div>
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800">
                <p class="text-xs text-gray-500 dark:text-gray-400">Other members</p>
                <p class="mt-1 text-lg font-semibold tabular-nums text-gray-950 dark:text-white">{{ number_format($counts['other_members']) }}</p>
            </div>
        </div>
    </section>
</x-filament-widgets::widget>
