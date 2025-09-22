<?php

namespace App\Filament\Resources\ContentResource\Pages;

use App\Filament\Resources\ContentResource;
use App\Models\Content;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;

class CreateContent extends CreateRecord
{
    protected static string $resource = ContentResource::class;
    
    protected function handleRecordCreation(array $data): Content
    {
        $uniqueId = Str::uuid()->toString();
        $languages = \DB::table('languages')->get();
        
        // Generate the slug from the English title
        $englishTitle = $data['title_en'] ?? '';
        $commonSlug = Str::slug($englishTitle);
        
        $firstRecord = null;
        
        foreach ($languages as $language) {
            $record = Content::create([
                'unique_id' => $uniqueId,
                'lang' => $language->code,
                'title' => $data['title_' . $language->code] ?? '',
                'slug' => $commonSlug, // Use the same slug for all languages
                'content' => $data['content_' . $language->code] ?? '',
            ]);
            
            if ($firstRecord === null) {
                $firstRecord = $record;
            }
        }
        
        return $firstRecord;
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Content Created Successfully')
            ->body('The content has been created and is available in all languages.');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
