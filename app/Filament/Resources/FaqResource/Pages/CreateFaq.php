<?php

namespace App\Filament\Resources\FaqResource\Pages;

use App\Filament\Resources\FaqResource;
use App\Models\Faq;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;

class CreateFaq extends CreateRecord
{
    protected static string $resource = FaqResource::class;
    
    protected function handleRecordCreation(array $data): Faq
    {
        $uniqueId = Str::uuid()->toString();
        $languages = \DB::table('languages')->get();
        
        $firstRecord = null;
        
        foreach ($languages as $language) {
            $record = Faq::create([
                'unique_id' => $uniqueId,
                'lang' => $language->code,
                'title' => $data['title_' . $language->code] ?? '',
                'description' => $data['faq_' . $language->code] ?? '',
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
            ->title('FAQ Created Successfully')
            ->body('The FAQ has been created and is available in all languages.');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
