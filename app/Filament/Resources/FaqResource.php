<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FaqResource\Pages;
use App\Models\Faq;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;
    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';
    protected static ?string $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_group_management');
    }
    protected static ?int $navigationSort = 3;
    
    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationLabel(): string
    {
        return __('admin.faqs'); 
    }

    // Model label (singular)
    public static function getModelLabel(): string
    {
        return 'FAQ';
    }

    // Plural model label
    public static function getPluralModelLabel(): string
    {
        return 'FAQs';
    }

    public static function canAccess(): bool
    {   
        if (! auth()->check()) {
            return false;
        }
        return auth()->user()->can('view_faq') || auth()->user()->can('manage_faq');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('FAQ')
                    ->tabs(function () {
                        $languages = \DB::table('languages')->get();
                        $tabs = [];
                        
                        // Find the English language entry to handle the automatic slug generation
                        $englishCode = 'en';
                        
                        foreach ($languages as $language) {
                            $isEnglish = ($language->code === $englishCode);
                            
                            $schema = [
                                Forms\Components\TextInput::make('title_' . $language->code)
                                    ->label('Title (' . $language->name . ')')
                                    ->required(),
                            ];
                            
                            // Add content editor
                            $schema[] = Forms\Components\RichEditor::make('faq_' . $language->code)
                                ->label('FAQ (' . $language->name . ')')
                                ->required();
                                
                            $tabs[] = Forms\Components\Tabs\Tab::make($language->name)
                                ->schema($schema);
                        }

                        return array_values($tabs);
                    })
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('Title (EN)')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime('M d, Y H:i')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->successNotification(
                        Notification::make()
                            ->success()
                            ->title('FAQ Deleted')
                            ->body('The FAQ has been successfully deleted.')
                    ),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->successNotification(
                        Notification::make()
                            ->success()
                            ->title('FAQs Deleted')
                            ->body('The selected FAQs have been successfully deleted.')
                    ),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFaqs::route('/'),
            'create' => Pages\CreateFaq::route('/create'),
            'edit' => Pages\EditFaq::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('lang', 'en')
            ->select('id', 'unique_id', 'lang', 'title', 'description', 'created_at', 'updated_at');
    }
    
    public static function getRecordRouteKeyName(): string
    {
        return 'unique_id';
    }
}
