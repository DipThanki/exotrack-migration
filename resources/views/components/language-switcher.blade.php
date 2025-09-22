<form method="POST" action="{{ route('admin.change-language') }}" class="inline-block">
    @csrf
    <select
        name="locale"
        onchange="this.form.submit()"
        class="h-8 px-3 rounded-md border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-sm font-medium text-gray-800 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary-500 transition" style="padding-right: 30px; padding-top: 5px;"
    >
        <option value="en" {{ app()->getLocale() === 'en' ? 'selected' : '' }}>EN</option>
        <option value="fr" {{ app()->getLocale() === 'fr' ? 'selected' : '' }}>FR</option>
    </select>
</form>

