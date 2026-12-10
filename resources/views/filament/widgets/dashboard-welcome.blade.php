<x-filament-widgets::widget>
    <section class="overflow-hidden rounded-2xl bg-gradient-to-r from-blue-950 via-blue-900 to-indigo-900 px-6 py-7 text-white shadow-sm sm:px-8">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-200">PSA Membership System</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">Membership dashboard</h1>
                <p class="mt-2 text-sm leading-6 text-blue-100/90">
                    A clear overview of membership, collections, recent payments, and CME activity.
                </p>
            </div>
            <div class="inline-flex w-fit items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-sm text-blue-50">
                <x-heroicon-o-calendar-days class="h-4 w-4" />
                {{ now()->format('F j, Y') }}
            </div>
        </div>
    </section>
</x-filament-widgets::widget>
