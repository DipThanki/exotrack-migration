<?php

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LanguageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Language::create([
            'id' => Str::uuid(),
            'name' => 'English',
            'code' => 'en',
        ]);
        
        Language::create([
            'id' => Str::uuid(),
            'name' => 'French',
            'code' => 'fr',
        ]);
    }
}
