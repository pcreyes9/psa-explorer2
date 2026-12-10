<x-filament-widgets::widget>
    <section class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-br from-blue-950 via-blue-900 to-indigo-950 px-6 py-7 text-white shadow-lg shadow-blue-950/10 ring-1 ring-white/10 sm:px-8 sm:py-8">
        <div aria-hidden="true" class="pointer-events-none absolute -right-16 -top-28 h-72 w-72 rounded-full bg-cyan-300/10 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-36 right-1/3 h-64 w-64 rounded-full bg-indigo-300/10 blur-3xl"></div>

        <div class="relative flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-200">PSA Membership System</p>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">Membership dashboard</h1>
                <p class="mt-2 text-sm leading-6 text-blue-100/90">
                    Membership, collections, recent payments, and CME activity at a glance.
                </p>
            </div>

            <div class="inline-flex w-fit items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2.5 text-sm font-medium text-blue-50 shadow-sm backdrop-blur">
                <x-heroicon-o-calendar-days class="h-4 w-4 text-blue-200" />
                <time datetime="{{ now()->toDateString() }}">{{ now()->format('F j, Y') }}</time>
            </div>
        </div>
    </section>
</x-filament-widgets::widget>
