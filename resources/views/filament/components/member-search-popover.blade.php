<div
    id="member-search-popover"
    class="fixed z-[100] hidden w-[36rem] max-w-[calc(100vw-1rem)] rounded-xl border border-gray-200 bg-white p-3 shadow-xl dark:border-gray-700 dark:bg-gray-900"
    role="dialog"
    aria-label="Search members"
>
    <form method="GET" action="{{ \App\Filament\Pages\MemberSearch::getUrl() }}">
        <input
            type="search"
            name="search"
            value="{{ request()->query('search', '') }}"
            placeholder="Member ID, first name, or last name"
            aria-label="Member search"
            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-950 outline-none focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
        >
    </form>
</div>
