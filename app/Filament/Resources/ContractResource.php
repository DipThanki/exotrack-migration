<?php

namespace App\Filament\Resources;

use App\Models\Project;
use App\Models\Contract;
use Filament\Forms;
use Filament\Tables;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\ContractResource\Pages;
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

class ContractResource extends Resource
{
    protected static ?string $model = Contract::class;
    protected static ?string $navigationIcon = 'heroicon-o-pencil';
    protected static ?string $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_group_tax_exemption');
    }
    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('admin.contract');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.contracts');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('project.name')->label(__('admin.project'))->searchable(),
                Tables\Columns\TextColumn::make('signed_by')->label(__('admin.signed_by'))->sortable(),
                Tables\Columns\TextColumn::make('position')->label(__('admin.position')),
                Tables\Columns\TextColumn::make('currency')->label(__('admin.currency')),
                Tables\Columns\TextColumn::make('amount')->label(__('admin.amount'))->formatStateUsing(fn ($state) => number_format($state, 2)),
                Tables\Columns\TextColumn::make('date_of_signing')->label(__('admin.date_of_signing'))->date(),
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
                        ->modalHeading(__('admin.delete_contract'))
                        ->modalDescription(__('admin.delete_contract_description'))
                        ->visible(function () {
                            $user = auth()->user();
                            return $user->hasRole('Super Admin') || ($user->type === 'user' && is_null($user->role));
                        })
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title('Contract Deleted')
                                ->body('The contract has been successfully deleted.')
                        ),
                ])
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->modalHeading(__('admin.delete_selected_contracts'))
                    ->modalDescription(__('admin.delete_selected_contracts_description'))
                    ->modalSubmitActionLabel(__('admin.delete_all'))
                    ->visible(function () {
                        $user = auth()->user();
                        return $user->hasRole('Super Admin') || ($user->type === 'user' && is_null($user->role));
                    })
                    ->successNotification(
                        Notification::make()
                            ->success()
                            ->title('Contracts Deleted')
                            ->body('The selected contracts have been successfully deleted.')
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
            'index' => Pages\ListContracts::route('/'),
            'create' => Pages\CreateContract::route('/create'),
            'view' => Pages\ViewContract::route('/{record}'),
            'edit' => Pages\EditContract::route('/{record}/edit'),
        ];
    }

    public static function getWizardFormSchema(): array
    {
        return [
            Wizard::make([
                Step::make('Contract Info')
                    ->description(__('admin.enter_basic_contract_information'))
                    ->schema([
                        Section::make('Details')->schema([
                            Grid::make(2)->schema([
                                TextInput::make('name')->label('Contract Name')->required(),
                                TextInput::make('reference')->label('Reference')->nullable(),
                            ]),

                            Grid::make(3)->schema([
                                TextInput::make('amount')->numeric()->prefix('DZD')->required(),
                                DatePicker::make('date_of_signing')->label('Date of Signing')->required(),
                                DatePicker::make('end_date')->label('End Date')->after('begin_date')->nullable(),
                            ]),

                            TextInput::make('currency')->default('DZD')->required(),

                            Textarea::make('description')->label('Description')->nullable(),
                        ]),

                        Section::make('Addresses')->schema([
                            Repeater::make('addresses')
                                ->relationship()
                                ->schema([
                                    Grid::make(4)->schema([
                                        TextInput::make('country')->required(),
                                        TextInput::make('providence')->label('Province')->nullable(),
                                        TextInput::make('city')->required(),
                                        TextInput::make('muncipality')->label('Municipality')->nullable(),
                                    ]),
                                ])
                                ->defaultItems(1)
                                ->addActionLabel('Add Another Address')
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

                        Section::make('Contract Gallery')->schema([
                            Repeater::make('galleries')
                                ->relationship()
                                ->schema([
                                    FileUpload::make('file')
                                        ->label('File')
                                        ->directory('projects/gallery')
                                        ->acceptedFileTypes([
                                            'application/pdf', 'image/jpeg', 'image/png',
                                        ])
                                        ->maxSize(10240),
                                ])
                                ->addActionLabel('Add File')
                                ->collapsible()
                                ->itemLabel(fn (array $state): ?string => $state['file'] ?? null),
                        ]),
                    ]),

                Step::make('Review')
                    ->description('Review all information before submission')
                    ->schema([
                        Placeholder::make('review_notice')
                            ->content('Please review the details before creating the contract.')
                            ->helperText('You can go back to earlier steps to make changes.'),
                    ]),
            ])
                ->submitActionLabel('Create Contract')
                ->nextAction(fn (Wizard\Actions\NextAction $action) => $action->label('Next'))
                ->previousAction(fn (Wizard\Actions\PreviousAction $action) => $action->label('Back'))
                ->cancelAction(fn (Wizard\Actions\CancelAction $action) => $action->label('Cancel'))
                ->skippable()
                ->persistStepInQueryString()
        ];
    }
}
