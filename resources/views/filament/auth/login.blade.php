<x-filament-panels::page.simple>
    <div
        x-data
        x-on:keydown.window="if ($event.key === 'F12') { $event.preventDefault(); $wire.set('showDatabaseSettings', ! $wire.get('showDatabaseSettings')) }"
    >
        {{ $this->content }}

        <div
            x-cloak
            x-show="$wire.showDatabaseSettings"
            x-on:click.self="$wire.set('showDatabaseSettings', false)"
            x-on:keydown.escape.window="$wire.set('showDatabaseSettings', false)"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-gray-950/50 p-4"
        >
            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="database-settings-title"
                x-on:click.stop
                class="w-full max-w-2xl rounded-xl bg-white p-6 shadow-xl dark:bg-gray-900"
            >
                <h2 id="database-settings-title" class="text-lg font-semibold text-gray-950 dark:text-white">
                    Database configuration
                </h2>

                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    Saving updates the local .env file; no database records are changed.
                </p>

                <form wire:submit="saveDatabaseSettings" class="mt-4 space-y-4">
                    {{ $this->databaseSettingsForm }}

                    <div class="flex justify-end gap-3">
                        <x-filament::button
                            type="button"
                            color="gray"
                            x-on:click="$wire.set('showDatabaseSettings', false)"
                        >
                            Cancel
                        </x-filament::button>
                        <x-filament::button type="submit">
                            Save
                        </x-filament::button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-filament-panels::page.simple>
