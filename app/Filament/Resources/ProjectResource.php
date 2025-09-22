<?php

namespace App\Filament\Resources;

use App\Models\Project;
use Filament\Forms;
use Filament\Tables;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\ProjectResource\Pages;
use Filament\Forms\Form;
use Filament\Tables\Actions\ActionGroup;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Grid;
use Filament\Notifications\Notification;
use App\Services\NotificationService;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;
    protected static ?string $navigationIcon = 'heroicon-o-folder';
    protected static ?string $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_group_tax_exemption');
    }
    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('admin.project');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.projects');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(__('admin.name'))->searchable(),
                Tables\Columns\TextColumn::make('reference')->label(__('admin.reference'))->sortable(),
                Tables\Columns\TextColumn::make('currency')->label(__('admin.currency')),
                Tables\Columns\TextColumn::make('amount')->label(__('admin.amount'))->formatStateUsing(fn ($state) => number_format($state, 2)),
                Tables\Columns\TextColumn::make('begin_date')->label(__('admin.begin_date'))->date(),
                Tables\Columns\TextColumn::make('end_date')->label(__('admin.end_date'))->date(),
                Tables\Columns\TextColumn::make('status')->label(__('admin.status'))->badge(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                ActionGroup::make([
                    Tables\Actions\ViewAction::make()->color('info'),
                    // Tables\Actions\EditAction::make()->color('warning'),
                    Tables\Actions\DeleteAction::make()
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading(__('admin.delete_project'))
                        ->modalDescription(__('admin.delete_project_description'))
                        ->visible(function () {
                            $user = auth()->user();
                            return $user->hasRole('Super Admin') || $user->type === 'project_manager';
                        })
                        ->after(function ($record) {
                            NotificationService::sendProjectNotification(
                                'project_deleted',
                                'Project Deleted',
                                'The project "' . $record->name . '" has been deleted by ' . auth()->user()->name,
                                $record,
                                auth()->user()
                            );
                        })
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title('Project Deleted')
                                ->body('The project has been successfully deleted.')
                        ),
                ])
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->modalHeading(__('admin.delete_selected_projects'))
                    ->modalDescription(__('admin.delete_selected_projects_description'))
                    ->modalSubmitActionLabel(__('admin.delete_all'))
                    ->visible(function () {
                        $user = auth()->user();
                        return $user->hasRole('Super Admin') || $user->type === 'project_manager';
                    })
                    ->after(function ($records) {
                        foreach ($records as $record) {
                            NotificationService::sendProjectNotification(
                                'project_deleted',
                                'Project Deleted',
                                'The project "' . $record->name . '" has been deleted by ' . auth()->user()->name,
                                $record,
                                auth()->user()
                            );
                        }
                    })
                    ->successNotification(
                        Notification::make()
                            ->success()
                            ->title('Projects Deleted')
                            ->body('The selected projects have been successfully deleted.')
                    ),
            ]);
    }

    public static function form(Form $form): Form
    {
        return $form->schema(static::getWizardFormSchema());
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProjects::route('/'),
            'create' => Pages\CreateProject::route('/create'),
            'view' => Pages\ViewProject::route('/{record}'),
            'edit' => Pages\EditProject::route('/{record}/edit'),
        ];
    }

    public static function getWizardFormSchema(): array
    {
        return [
            Wizard::make([
                Step::make('Project Info')
                    ->description(__('admin.enter_basic_project_information'))
                    ->schema([
                        Section::make('Details')->schema([
                            Grid::make(2)->schema([
                                TextInput::make('name')->label(__('admin.project_name'))->required(),
                                TextInput::make('reference')->label(__('admin.reference'))->nullable(),
                            ]),

                            Grid::make(3)->schema([
                                TextInput::make('amount')->numeric()->prefix('DZD')->required(),
                                DatePicker::make('begin_date')->label(__('admin.begin_date'))->required(),
                                DatePicker::make('end_date')->label(__('admin.end_date'))->after('begin_date')->nullable(),
                            ]),

                            TextInput::make('currency')->default('DZD')->required(),

                            Textarea::make('description')->label(__('admin.description'))->nullable(),
                        ]),

                        Section::make('Addresses')->schema([
                            Repeater::make('addresses')
                                ->relationship()
                                ->schema([
                                    Grid::make(4)->schema([
                                        TextInput::make('country')->label(__('admin.country'))->required(),
                                        TextInput::make('providence')->label(__('admin.province'))->nullable(),
                                        TextInput::make('city')->label(__('admin.city'))->required(),
                                        TextInput::make('muncipality')->label(__('admin.municipality'))->nullable(),
                                    ]),
                                ])
                                ->defaultItems(1)
                                ->addActionLabel(__('admin.add_another_address'))
                                ->reorderableWithButtons()
                                ->collapsible()
                                ->itemLabel(fn (array $state): ?string => $state['city'] ?? null),
                        ]),
                    ]),

                Step::make('Contract Info')
                    ->description(__('admin.enter_contract_signing_details'))
                    ->schema([
                        Section::make('Contract Details')->schema([
                            Grid::make(2)->schema([
                                TextInput::make('signed_by')->label(__('admin.signed_by'))->nullable(),
                                TextInput::make('position')->label(__('admin.position'))->nullable(),
                            ]),

                            Grid::make(2)->schema([
                                TextInput::make('organization')->label(__('admin.organization'))->nullable(),
                                TextInput::make('place')->label(__('admin.place'))->nullable(),
                            ]),

                            DatePicker::make('date_of_signing')->label(__('admin.date_of_signing'))->nullable()->maxDate(now()),
                        ]),

                        Section::make(__('admin.contract_gallery'))->schema([
                            Repeater::make('galleries')
                                ->relationship()
                                ->schema([
                                    FileUpload::make('file')
                                        ->label(__('admin.file'))
                                        ->directory('projects/gallery')
                                        ->acceptedFileTypes([
                                            'application/pdf', 'image/jpeg', 'image/png',
                                        ])
                                        ->maxSize(10240),
                                ])
                                ->addActionLabel(__('admin.add_file'))
                                ->collapsible()
                                ->itemLabel(fn (array $state): ?string => $state['file'] ?? null),
                        ]),
                    ]),

                Step::make('Review')
                    ->description(__('admin.review_all_information_before_submission'))
                    ->schema([
                        Placeholder::make('review_notice')
                            ->content(__('admin.review_all_information_before_submission'))
                            ->helperText(__('admin.review_all_information_before_submission')),
                    ]),
            ])
            ->submitActionLabel(__('admin.create_project'))
            ->nextAction(fn (Wizard\Actions\NextAction $action) => $action->label(__('admin.next')))
            ->previousAction(fn (Wizard\Actions\PreviousAction $action) => $action->label(__('admin.back')))
            ->cancelAction(fn (Wizard\Actions\CancelAction $action) => $action->label(__('admin.cancel')))
            ->skippable()
            ->persistStepInQueryString()
        ];
    }
}
