<?php

namespace App\Filament\Resources\ContentResource\Pages;

use App\Filament\Resources\ContentResource;
use App\Models\Content;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;

class EditContent extends EditRecord
{
    protected static string $resource = ContentResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $uniqueId = $this->record->unique_id;

        $allLanguageVersions = Content::where('unique_id', $uniqueId)->get();

        foreach ($allLanguageVersions as $languageVersion) {
            $langCode = $languageVersion->lang;

            $data['title_' . $langCode] = $languageVersion->title;
            $data['content_' . $langCode] = $languageVersion->content;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $uniqueId = $this->record->unique_id;
        $languages = \DB::table('languages')->get();

        // Generate slug from English title
        $englishTitle = $data['title_en'] ?? '';
        $commonSlug = Str::slug($englishTitle);

        foreach ($languages as $language) {
            Content::updateOrCreate(
                [
                    'unique_id' => $uniqueId,
                    'lang' => $language->code,
                ],
                [
                    'title' => $data['title_' . $language->code] ?? '',
                    'slug' => $commonSlug, // Shared slug for all languages
                    'content' => $data['content_' . $language->code] ?? '',
                ]
            );
        }

        // Prevent Filament from saving anything else
        return [];
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Content Updated Successfully')
            ->body('The content has been updated across all languages.');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
