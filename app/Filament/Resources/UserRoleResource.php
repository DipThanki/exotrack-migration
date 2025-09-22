<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserRoleResource\Pages;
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
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Arr;
use Spatie\Permission\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use App\Mail\WelcomeValidatorMail;
use Illuminate\Support\Facades\Mail;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;
use App\Helpers\PasswordGenerator;
use App\Filament\Resources\UserRoleResource\Widgets;

class UserRoleResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_group_user_management');
    }
    protected static ?int $navigationSort = 3;

    public static function canAccess(): bool
    {
        if (! auth()->check()) {
            return false;
        }
        return auth()->user()->can('view_user') || auth()->user()->can('manage_user');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.validators');
    }

    public static function getModelLabel(): string
    {
        return __('admin.validators');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.validators');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')->required()->label(__('admin.name'))->maxLength(255),
            TextInput::make('email')->email()->required()->label(__('admin.email'))->maxLength(255),
            Select::make('role')
                ->label(__('admin.role'))
                ->options(Role::pluck('name', 'name'))
                ->required()
                ->native(false)
                ->searchable(),
        ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('type', 'user')->whereNotNull('role');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sr_no')->label(__('admin.sr_no'))->getStateUsing(
                    static function (\stdClass $rowLoop, \Filament\Tables\Contracts\HasTable $livewire): int {
                        $recordsPerPage = $livewire->getTableRecordsPerPage();
                        $currentPage = $livewire->getTablePage();
                        
                        // Handle "All" selection where recordsPerPage might be a string or null
                        if ($recordsPerPage === 'all' || $recordsPerPage === null || !is_numeric($recordsPerPage)) {
                            return $rowLoop->iteration;
                        }
                        
                        return $rowLoop->iteration + (intval($recordsPerPage) * (intval($currentPage) - 1));
                    }
                )->sortable(false)->searchable(false),
                TextColumn::make('name')->searchable()->label(__('admin.name'))->sortable(),
                TextColumn::make('email')->searchable()->label(__('admin.email'))->sortable(),
                BadgeColumn::make('roles.name')
                    ->label(__('admin.role'))
                    ->colors([
                        'Super Admin' => 'bg-red-500',
                        'Secretariat' => 'bg-blue-500',
                        'Coordinator' => 'bg-amber-500',
                        'Financial Authorities' => 'bg-green-500',
                        'DTMF Assistant' => 'bg-gray-500',
                        'DTMF Officers' => 'bg-sky-500',
                        'DTMF Delegate' => 'bg-purple-500',
                        'Fiscal Advisor' => 'bg-emerald-500',
                        'Chief of Staff' => 'bg-blue-600',
                        'Minister of Finance' => 'bg-pink-500',
                        'CSPP' => 'bg-teal-500',
                    ])
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->filters([
                SelectFilter::make('role')
                    ->label(__('admin.role'))
                    ->options([
                        'Super Admin' => 'Super Admin',
                        'Secretariat' => 'Secretariat',
                        'Coordinator' => 'Coordinator',
                        // 'Financial Authorities' => 'Financial Authorities',
                        'DTMF Assistant' => 'DTMF Assistant',
                        'DTMF Officers' => 'DTMF Officers',
                        // 'DTMF Delegate' => 'DTMF Delegate',
                        'Fiscal Advisor' => 'Fiscal Advisor',
                        'Chief of Staff' => 'Chief of Staff',
                        'Minister of Finance' => 'Minister of Finance',
                        'CSPP' => 'CSPP',
                        'Applicant' => 'Applicant',
                        'DGDA Agency' => 'DGDA Agency',
                        'DGI Agency' => 'DGI Agency',
                        'DGRAD Agency' => 'DGRAD Agency',
                        'DTMF Delegation' => 'DTMF Delegation',
                        'DTMF Director' => 'DTMF Director',
                    ])
                    ->attribute('role')
                    ->searchable()
                    ->multiple(),
            ])
            ->headerActions([
                Action::make('create')
                    ->label(__('admin.create'))
                    ->icon('heroicon-o-plus')
                    ->modalHeading(__('admin.create_validator'))
                    ->form([
                        TextInput::make('name')->label(__('admin.name'))->required(),
                        TextInput::make('email')->label(__('admin.email'))->email()->required(),
                        Select::make('role')
                            ->label(__('admin.role'))
                            ->options(Role::pluck('name', 'name'))
                            ->required()
                            ->native(false)
                            ->searchable(),
                    ])
                    ->action(function (array $data): void {
                        // Generate a strong password that meets validation requirements
                        $temporaryPassword = PasswordGenerator::generate(12);
                        $user = User::create([
                            'name' => $data['name'],
                            'email' => $data['email'],
                            'password' => bcrypt($temporaryPassword),
                            'role' => $data['role'], // Save role directly in users table
                        ]);

                        $user->syncRoles([$data['role']]);

                        // Send welcome email
                        try {
                            Mail::to($user->email)->send(new WelcomeValidatorMail($user, $temporaryPassword));
                            
                            Notification::make()
                                ->title('Validator created successfully!')
                                ->body('Welcome email has been sent to ' . $user->email)
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Validator created but email failed')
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
                        ->modalHeading('Edit Applicant')
                        ->form([
                            TextInput::make('name')->required(),
                            TextInput::make('email')->email()->required(),
                            Select::make('role')
                                ->label('Role')
                                ->options(Role::pluck('name', 'name'))
                                ->required()
                                ->native(false)
                                ->searchable(),
                        ])
                        ->mutateFormDataUsing(function (array $data, User $record): array {
                            // Update role in users table
                            $record->update(['role' => $data['role']]);
                            // Sync roles with Spatie package
                            $record->syncRoles([$data['role']]);
                            return $data;
                        }),

                    DeleteAction::make()
                        ->icon('heroicon-m-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Delete Record')
                        ->modalDescription('Are you sure you want to delete this record? This action cannot be undone.')
                        ->modalSubmitActionLabel('Yes, Delete')
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title('User Role Deleted')
                                ->body('The user role has been successfully deleted.')
                        ),
                ])
                ->label(__('admin.actions'))
                ->icon('heroicon-m-ellipsis-vertical')
                ->size('sm')
                ->color('gray')
                ->button(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUserRoles::route('/'),
            // Removed create/edit routes to disable topbar buttons
        ];
    }

    public static function getWidgets(): array
    {
        return [
            Widgets\UserStatsWidget::class,
        ];
    }
}
