<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContentResource\Pages;
use App\Models\Content;
use Filament\Forms;
use Filament\Tables;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class ContentResource extends Resource
{
    protected static ?string $model = Content::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_group_management');
    }
    protected static ?int $navigationSort = 2;
    
    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationLabel(): string
    {
        return __('admin.contents'); 
    }

    // ✅ Translated singular model label
    public static function getModelLabel(): string
    {
        return __('admin.contents'); 
    }

    // ✅ Translated plural model label (used in headers, etc.)
    public static function getPluralModelLabel(): string
    {
        return __('admin.contents'); 
    }

    public static function canAccess(): bool
    {
        if (! auth()->check()) {
            return false;
        }
        return auth()->user()->can('view_content') || auth()->user()->can('manage_content');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Content')
                    ->tabs(function () {
                        $languages = \DB::table('languages')->get();
                        $tabs = [];
                        
                        // Find the English language entry to handle the automatic slug generation
                        $englishCode = 'en';
                        
                        foreach ($languages as $language) {
                            $isEnglish = ($language->code === $englishCode);
                            
                            $schema = [
                                Forms\Components\TextInput::make('title_' . $language->code)
                                    ->label(__('admin.title') . ' (' . $language->name . ')')
                                    ->required(),
                            ];
                            
                            // Only make the English title reactive for slug generation
                            if ($isEnglish) {
                                $schema[0] = $schema[0]->reactive()
                                    ->afterStateUpdated(function ($state, $set) {
                                        $commonSlug = Str::slug($state);
                                        
                                        // Get all language codes and update all slugs
                                        $languages = \DB::table('languages')->get();
                                        foreach ($languages as $lang) {
                                            $set('slug_' . $lang->code, $commonSlug);
                                        }
                                    });
                            }
                            
                            // Add slug field (readonly for all languages)
                            // $schema[] = Forms\Components\TextInput::make('slug_' . $language->code)
                            //     ->label('Slug (' . $language->name . ')')
                            //     ->helperText($isEnglish ? 'Automatically generated from English title' : 'Uses the same slug as English version')
                            //     ->disabled(!$isEnglish) // Only English slug can be modified if needed
                            //     ->required();
                                
                            // Add content editor
                            $schema[] = Forms\Components\RichEditor::make('content_' . $language->code)
                                ->label(__('admin.content') . ' (' . $language->name . ')')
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
                Tables\Columns\TextColumn::make('title')->label(__('admin.title') . ' (EN)')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('slug')->label(__('admin.slug') . ' (EN)')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime('M d, Y H:i')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContents::route('/'),
            'create' => Pages\CreateContent::route('/create'),
            'edit' => Pages\EditContent::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('lang', 'en')
            ->select('id', 'unique_id', 'lang', 'title', 'slug', 'content', 'created_at', 'updated_at');
    }
    
    public static function getRecordRouteKeyName(): string
    {
        return 'unique_id';
    }

    public static function mutateFormDataBeforeCreate(array $data): array
    {
        $data['slug'] = Str::slug($data['title']['en']);
        return $data;
    }

    public static function mutateFormDataBeforeSave(array $data): array
    {
        $data['slug'] = Str::slug($data['title']['en']);
        return $data;
    }
}