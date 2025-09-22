<?php

namespace App\Filament\Resources;

use App\Models\Request;
use Filament\Forms;
use Filament\Tables;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\RequestResource\Pages;
use Filament\Tables\Actions\Action;
use App\Filament\Resources\RequestResource\Pages\RequestDetails;
use Filament\Tables\Actions\ActionGroup;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;

class RequestResource extends Resource
{
    protected static ?string $model = Request::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_group_tax_exemption');
    }
    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('admin.request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.requests');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $user = auth()->user();
                
                // Optimize queries by preloading relationships and calculating tax amounts
                $query->with(['contract:id,currency', 'project:id,name,currency', 'user:id,name'])
                      ->withSum('entities as calculated_tax_amount', DB::raw('COALESCE(tax_amount, 0)'));
                
                // Show ALL requests to ALL users - no filtering based on user role
                // Access control is now handled at the individual request action level
                return $query;
            })
            ->columns([
                Tables\Columns\TextColumn::make('request_unique_number')
                    ->label(__('admin.request_no'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('project.id')
                    ->label(__('admin.project_id'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('admin.applicant'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('project.name')
                    ->label(__('admin.project'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('contract.currency')
                    ->label(__('admin.currency'))
                    ->default('DZD')
                    ->sortable(),

                Tables\Columns\TextColumn::make('calculated_tax_amount')
                    ->label(__('admin.tax_amount'))
                    ->formatStateUsing(fn ($state) => number_format($state ?? 0, 2))
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('admin.created_date'))
                    ->date()
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('current_status')
                    ->label(__('admin.stage'))
                    ->formatStateUsing(function ($state) {
                        // Convert stage name to translation key
                        $translationKey = strtolower(str_replace([' ', '-'], '_', $state ?? ''));
                        $translated = __('admin.' . $translationKey);
                        // If translation doesn't exist, return the original state
                        return $translated !== 'admin.' . $translationKey ? $translated : $state;
                    })
                    ->colors([
                        'gray' => 'draft',
                        'warning' => 'DTMF Consolidates Summary',
                        'success' => 'DTMF Reviews Summary',
                        'danger' => 'rejected',
                        'primary' => 'DTMF Transmission',
                        'secondary' => 'Fiscal Advisor Review',
                        'info' => 'Chief of Staff Review',
                        'dark' => 'Minister Approval',
                        'light' => 'Final Approved',
                    ])
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('sub_status')
                    ->label(__('admin.status'))
                    ->formatStateUsing(function ($state) {
                        return match($state) {
                            'rejected' => __('admin.rejected'),
                            'in_progress' => __('admin.in_progress'),
                            'completed' => __('admin.completed'),
                            'request_info' => __('admin.hold'),
                            'approve' => __('admin.approved'),
                            'reject' => __('admin.rejected'),
                            'pending' => __('admin.pending'),
                            null => __('admin.pending'),
                            default => ucfirst(str_replace('_', ' ', $state))
                        };
                    })
                    ->colors([
                        'success' => fn ($state) => in_array($state, ['approve', 'completed']),
                        'danger' => fn ($state) => in_array($state, ['reject', 'rejected']),
                        'warning' => fn ($state) => in_array($state, ['request_info']),
                        'info' => fn ($state) => in_array($state, ['pending', 'in_progress']),
                        'gray' => fn ($state) => is_null($state),
                    ])
                    ->default(__('admin.pending'))
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                ActionGroup::make([
                    Action::make('view')
                        ->icon('heroicon-o-eye')
                        ->url(fn ($record) => RequestDetails::getUrl(['record' => $record->id])),
                    Tables\Actions\DeleteAction::make()
                        ->requiresConfirmation()
                        ->color('danger')
                        ->visible(function () {
                            $user = auth()->user();
                            return $user->hasRole('Super Admin') || ($user->type === 'user' && is_null($user->role));
                        })
                        ->successNotification(
                            Notification::make()
                                ->success()
                                ->title('Request Deleted')
                                ->body('The request has been successfully deleted.')
                        ),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Delete Selected Requests')
                    ->modalDescription('Are you sure you want to delete the selected requests?')
                    ->visible(function () {
                        $user = auth()->user();
                        return $user->hasRole('Super Admin') || ($user->type === 'user' && is_null($user->role));
                    })
                    ->successNotification(
                        Notification::make()
                            ->success()
                            ->title('Requests Deleted')
                            ->body('The selected requests have been successfully deleted.')
                    ),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRequests::route('/'),
            'request-details' => Pages\RequestDetails::route('/{record}/details'),
        ];
    }
}
