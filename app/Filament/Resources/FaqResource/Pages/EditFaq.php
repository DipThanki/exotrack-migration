<?php

namespace App\Filament\Resources\FaqResource\Pages;

use App\Filament\Resources\FaqResource;
use App\Models\Faq;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Str;

class EditFaq extends EditRecord
{
    protected static string $resource = FaqResource::class;
    
    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Get the unique ID from the current record
        $uniqueId = $this->record->unique_id;
        
        // Fetch all language versions for this faq
        $allLanguageVersions = Faq::where('unique_id', $uniqueId)->get();
        
        // For each language version, add its data to the form
        foreach ($allLanguageVersions as $languageVersion) {
            $langCode = $languageVersion->lang;
            
            // Set the form data for this language
            $data['title_' . $langCode] = $languageVersion->title;
            $data['faq_' . $langCode] = $languageVersion->description;
        }
        
        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // We'll update all language records for this unique_id
        $uniqueId = $this->record->unique_id;
        
        $languages = \DB::table('languages')->get();
        
        foreach ($languages as $language) {
            Faq::updateOrCreate(
                [
                    'unique_id' => $uniqueId,
                    'lang' => $language->code,
                ],
                [
                    'title' => $data['title_' . $language->code] ?? '',
                    'description' => $data['faq_' . $language->code] ?? '',
                ]
            );
        }
        
        // Return empty array so the default save doesn't run again
        return [];
    }
}
