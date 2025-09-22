<div class="relative">
    <select
        wire:model="locale"
        wire:change="switchLanguage($event.target.value)"
        class="block w-full rounded-md border-gray-800 bg-black text-white shadow-sm focus:border-primary-500 focus:ring focus:ring-primary-500 focus:ring-opacity-50 text-sm"
    >
        <option value="en">🇬🇧 EN</option>
        <option value="fr">🇫🇷 FR</option>
    </select>
</div>
