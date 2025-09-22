<?php

namespace App\Filament\Resources;

use App\Models\User;
use Filament\Forms;
use Filament\Tables;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Forms\Form;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\UserResource\Pages;
use Filament\Notifications\Notification;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_group_user_management');
    }
    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        if (! auth()->check()) {
            return false;
        }
        return auth()->user()->can('view_user') || auth()->user()->can('manage_user');
    }

    // Rename resource to "Applicants"
    public static function getModelLabel(): string
    {
        return __('admin.applicants');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.applicants');
    }

    // Only show users with type = 'user'
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('type', 'user')->whereNull('role');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('password')
                    ->password()
                    ->required()
                    ->maxLength(255),

                // Hidden input for setting 'type' to 'user'
                Forms\Components\Hidden::make('type')
                    ->default('user'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sr_no')->label(__('admin.sr_no'))->getStateUsing(
                    static function (\stdClass $rowLoop, \Filament\Tables\Contracts\HasTable $livewire): int {
                        $recordsPerPage = (int) ($livewire->getTableRecordsPerPage() ?? 10);
                        $currentPage = (int) ($livewire->getTablePage() ?? 1);
                        $iteration = (int) ($rowLoop->iteration ?? 1);
                        
                        return $iteration + ($recordsPerPage * ($currentPage - 1));
                    }
                )->sortable(false)->searchable(false),
                Tables\Columns\TextColumn::make('name')->sortable()->searchable()->label(__('admin.name')),
                Tables\Columns\TextColumn::make('email')->sortable()->searchable()->label(__('admin.email')),
                Tables\Columns\TextColumn::make('company_name')->sortable()->searchable()->label(__('admin.organization_name')),
                // Tables\Columns\TextColumn::make('roles.name')->sortable()->searchable()->label('Role'),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make()
                        ->icon('heroicon-m-eye')
                        ->color('info'),
                    Tables\Actions\EditAction::make()
                        ->icon('heroicon-m-pencil-square')
                        ->color('warning'),
                    Tables\Actions\DeleteAction::make()
                        ->icon('heroicon-m-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Delete Record')
                        ->modalDescription('Are you sure you want to delete this record? This action cannot be undone.')
                        ->modalSubmitActionLabel('Yes, Delete')
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title('User Deleted')
                                ->body('The user has been successfully deleted.')
                        ),
                    
                    // Custom actions (optional)
                    // Tables\Actions\Action::make('send_email')
                    //     ->label('Send Email')
                    //     ->icon('heroicon-m-envelope')
                    //     ->color('success')
                    //     ->action(function ($record) {
                    //         // Your custom email logic here
                    //         \Filament\Notifications\Notification::make()
                    //             ->title('Email sent successfully!')
                    //             ->success()
                    //             ->send();
                    //     })
                    //     ->requiresConfirmation()
                    //     ->modalHeading('Send Email')
                    //     ->modalDescription('Send a notification email to this user?'),
                ])
                ->label(__('admin.actions'))
                ->icon('heroicon-m-ellipsis-vertical')
                ->size('sm')
                ->color('gray')
                ->button(),
            ])
;
            // ->filters([
            //     Tables\Filters\SelectFilter::make('status')
            //         ->options([
            //             'active' => 'Active',
            //             'inactive' => 'Inactive',
            //         ])
            //         ->placeholder('All Statuses'),
                
            //     Tables\Filters\Filter::make('created_from')
            //         ->form([
            //             Forms\Components\DatePicker::make('created_from')
            //                 ->label('Created From'),
            //         ])
            //         ->query(function (Builder $query, array $data): Builder {
            //             return $query
            //                 ->when(
            //                     $data['created_from'],
            //                     fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
            //                 );
            //         }),
            // ])
            // ->headerActions([
            //     Tables\Actions\CreateAction::make()
            //         ->icon('heroicon-m-plus')
            //         ->label('Add New Record'),
            // ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            // 'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}