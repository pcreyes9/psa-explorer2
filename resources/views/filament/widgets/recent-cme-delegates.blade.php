<x-filament-widgets::widget>
    <div class="space-y-4">
        <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
            <div class="text-sm text-gray-500 dark:text-gray-400">Most Recent CME Program</div>
            <div class="mt-1 text-lg font-semibold text-gray-900 dark:text-white">
                {{ $programTitle }}
                @if ($programCode)
                    <span class="text-sm font-normal text-gray-500">({{ $programCode }})</span>
                @endif
            </div>
            @if ($latestRegistrationDate)
                <div class="mt-1 text-xs text-gray-400">Latest registration: {{ $latestRegistrationDate }}</div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Regular Members</div>
                        <div class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($counts['regular_members']) }}</div>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 dark:bg-blue-900/30">
                        <x-heroicon-o-user-group class="h-5 w-5 text-blue-600 dark:text-blue-400" />
                    </div>
                </div>
                <div class="mt-2 text-xs text-gray-400">RM</div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Trainee Members</div>
                        <div class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($counts['trainee_members']) }}</div>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 dark:bg-amber-900/30">
                        <x-heroicon-o-academic-cap class="h-5 w-5 text-amber-600 dark:text-amber-400" />
                    </div>
                </div>
                <div class="mt-2 text-xs text-gray-400">TM</div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Life Members</div>
                        <div class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($counts['life_members']) }}</div>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-green-50 dark:bg-green-900/30">
                        <x-heroicon-o-heart class="h-5 w-5 text-green-600 dark:text-green-400" />
                    </div>
                </div>
                <div class="mt-2 text-xs text-gray-400">LM</div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Non-Members</div>
                        <div class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($counts['non_members']) }}</div>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-50 dark:bg-purple-900/30">
                        <x-heroicon-o-users class="h-5 w-5 text-purple-600 dark:text-purple-400" />
                    </div>
                </div>
                <div class="mt-2 text-xs text-gray-400">NM</div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Other Members</div>
                        <div class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($counts['other_members']) }}</div>
                    </div>
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gray-100 dark:bg-gray-700">
                        <x-heroicon-o-user-group class="h-5 w-5 text-gray-600 dark:text-gray-300" />
                    </div>
                </div>
                <div class="mt-2 text-xs text-gray-400">All other PSA membership types</div>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-gray-50 p-5 dark:border-gray-700 dark:bg-gray-800">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-sm font-medium text-gray-600 dark:text-gray-300">Total Delegates</div>
                    <div class="mt-1 text-xs text-gray-400">Members + non-members registered in this CME program</div>
                </div>
                <div class="text-3xl font-bold text-gray-900 dark:text-white">{{ number_format($counts['total']) }}</div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
