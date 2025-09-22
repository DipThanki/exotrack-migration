<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProjectManagersResource\Pages;
use App\Models\User;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\ActionGroup;
use Filament\Tables\Actions\DeleteBulkAction;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\BadgeColumn;
use Illuminate\Support\Arr;
use Illuminate\Database\Eloquent\Builder;
use App\Mail\WelcomeProjectManagerMail;
use Illuminate\Support\Facades\Mail;
use Filament\Notifications\Notification;
use App\Helpers\PasswordGenerator;

class ProjectManagersResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_group_user_management');
    }
    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        if (! auth()->check()) {
            return false;
        }
        return auth()->user()->can('view_user') || auth()->user()->can('manage_user');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.project_managers');
    }

    public static function getModelLabel(): string
    {
        return __('admin.project_managers');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.project_managers');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')->required()->label(__('admin.name'))->maxLength(255),
            TextInput::make('email')->email()->required()->label(__('admin.email'))->maxLength(255),
        ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return User::query()
            ->where('type', 'project_manager')->whereNull('role');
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
                TextColumn::make('name')->searchable()->label(__('admin.name'))->sortable(),
                TextColumn::make('email')->searchable()->label(__('admin.email'))->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([])
            ->headerActions([
                Action::make('create')
                    ->label(__('admin.create'))
                    ->icon('heroicon-o-plus')
                    ->modalHeading(__('admin.create_project_manager'))
                    ->form([
                        TextInput::make('name')->label(__('admin.name'))->required(),
                        TextInput::make('email')->label(__('admin.email'))->email()->required(),
                    ])
                    ->action(function (array $data): void {
                        $firstName = explode(' ', $data['name'])[0];
                        if(count(explode(' ', $data['name'])) > 1){
                            $lastName = explode(' ', $data['name'])[1];
                        }else{
                            $lastName = '';
                        }
                        // Generate a strong password that meets validation requirements
                        $temporaryPassword = PasswordGenerator::generate(12);
                        $user = User::create([
                            'first_name' => $firstName,
                            'last_name' => $lastName,
                            'name' => $data['name'],
                            'email' => $data['email'],
                            'password' => bcrypt($temporaryPassword),
                            // 'role' => '',
                            'type' => 'project_manager',
                        ]);

                        // Send welcome email
                        try {
                            Mail::to($user->email)->send(new WelcomeProjectManagerMail($user, $temporaryPassword));
                            
                            Notification::make()
                                ->title('Project Manager created successfully!')
                                ->body('Welcome email has been sent to ' . $user->email)
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Project Manager created but email failed')
                                ->body('User created successfully but welcome email could not be sent: ' . $e->getMessage())
                                ->warning()
                                ->send();
                        }
                    }),
            ])
            ->actions([
                ActionGroup::make([
                    ViewAction::make()
                        ->icon('heroicon-m-eye')
                        ->color('info'),

                    EditAction::make()
                        ->icon('heroicon-m-pencil-square')
                        ->color('warning')
                        ->modalHeading(__('admin.edit_project_manager'))
                        ->form([
                            TextInput::make('name')->required(),
                            TextInput::make('email')->email()->required(),
                        ])
                        ->mutateFormDataUsing(function (array $data, User $record): array {
                            return $data;
                        }),

                    DeleteAction::make()
                        ->icon('heroicon-m-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading(__('admin.delete_record'))
                        ->modalDescription(__('admin.delete_record_description'))
                        ->modalSubmitActionLabel('Yes, Delete'),
                ])
                ->label(__('admin.actions'))
                ->icon('heroicon-m-ellipsis-vertical')
                ->size('sm')
                ->color('gray')
                ->button(),
            ])
;
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProjectManagers::route('/'),
            // Removed create/edit routes to disable topbar buttons
        ];
    }
}
