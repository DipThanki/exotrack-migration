<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FoSchedulingResource\Pages;
use App\Models\SchedulingSheet;
use App\Models\Request;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\Select;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FoSchedulingResource extends Resource
{
    protected static ?string $model = SchedulingSheet::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = null;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation_group_tax_exemption');
    }
    protected static ?string $navigationLabel = 'FO Scheduling';
    protected static ?string $modelLabel = 'FO Scheduling';
    protected static ?string $pluralModelLabel = 'FO Scheduling';
    
    public static function getModelLabel(): string
    {
        return __('admin.fo_scheduling');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.fo_scheduling');
    }
    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return auth()->user()->hasRole(['Super Admin', 'DTMF Delegation', 'Secretariat', 'Coordinator']);
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()->hasRole(['Super Admin', 'DTMF Delegation', 'Secretariat', 'Coordinator']);
    }

    public static function canCreate(): bool
    {
        return auth()->user()->hasRole(['Super Admin', 'DTMF Delegation']);
    }

    public static function canEdit(Model $record): bool
    {
        // Only Admin and Secretariat can edit FOs after they're sent to Secretariat
        return auth()->user()->hasRole(['Super Admin', 'Secretariat']);
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()->hasRole(['Super Admin']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Hidden fields for default values
                Forms\Components\Hidden::make('fo_number')
                    ->default(function () {
                        $year = now()->year;
                        $count = SchedulingSheet::whereYear('created_at', $year)->count() + 1;
                        return "FO-{$year}-" . str_pad($count, 6, '0', STR_PAD_LEFT);
                    }),
                
                Forms\Components\Hidden::make('prepared_by_user_id')
                    ->default(auth()->id()),
                
                Forms\Components\Hidden::make('submission_date')
                    ->default(now()),
                
                Forms\Components\Hidden::make('processing_status')
                    ->default('Sent to Secretariat'),

                // Form is not needed as we use table interface in CreateFoScheduling page
                Forms\Components\Placeholder::make('info')
                    ->label('')
                    ->content('This form is not used for creating FO Scheduling. Please use the table interface in the Create page.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                // Preload relationships to avoid N+1 queries
                $query->with([
                    'requests:id,project_id',
                    'requests.project:id,currency',
                    'requests.entities:id,request_id,tax_amount,status'
                ]);
            })
            ->columns([
                TextColumn::make('fo_number')
                    ->label(__('admin.fo_number'))
                    ->searchable()
                    ->sortable(),
                
                TextColumn::make('total_requests')
                    ->label(__('admin.total_requests'))
                    ->sortable(),
                
                TextColumn::make('created_at')
                    ->label(__('admin.created_date'))
                    ->dateTime()
                    ->sortable(),
                
                TextColumn::make('cdf_amount')
                    ->label(__('admin.cdf_amount'))
                    ->formatStateUsing(function ($record) {
                        $amount = $record->cdf_amount ?? 0;
                        return $amount > 0 ? 'CDF ' . number_format($amount, 2) : '-';
                    })
                    ->sortable(false),
                
                TextColumn::make('usd_amount')
                    ->label(__('admin.usd_amount'))
                    ->formatStateUsing(function ($record) {
                        $amount = $record->usd_amount ?? 0;
                        return $amount > 0 ? 'USD ' . number_format($amount, 2) : '-';
                    })
                    ->sortable(false),
                
                TextColumn::make('processing_status')
                    ->label('Main Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Sent to Secretariat' => 'warning',
                        'Under Review' => 'info',
                        'Coordinator Final Validation' => 'purple',
                        'Ministerial Review' => 'indigo',
                        'Approved' => 'success',
                        'Completed' => 'primary',
                        default => 'gray',
                    }),
                
                TextColumn::make('ministerial_sub_status')
                    ->label('Sub Status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Fiscal Advisor Review' => 'warning',
                        'Chief of Staff Review' => 'info',
                        'Minister of Finance Review' => 'purple',
                        default => 'gray',
                    })
                    ->placeholder('N/A'),
            ])
            ->filters([
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->label('Created From'),
                        Forms\Components\DatePicker::make('created_until')
                            ->label('Created Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
                
                Tables\Filters\Filter::make('total_amount')
                    ->form([
                        Forms\Components\TextInput::make('amount_from')
                            ->label('Amount From')
                            ->numeric()
                            ->placeholder('Enter minimum amount'),
                        Forms\Components\TextInput::make('amount_to')
                            ->label('Amount To')
                            ->numeric()
                            ->placeholder('Enter maximum amount'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['amount_from'],
                                fn (Builder $query, $amount): Builder => $query->where('total_amount', '>=', $amount),
                            )
                            ->when(
                                $data['amount_to'],
                                fn (Builder $query, $amount): Builder => $query->where('total_amount', '<=', $amount),
                            );
                    }),
                
                Tables\Filters\SelectFilter::make('processing_status')
                    ->label('Status')
                    ->options([
                        'Sent to Secretariat' => 'Sent to Secretariat',
                        'Under Review' => 'Under Review',
                        'Coordinator Final Validation' => 'Coordinator Final Validation',
                        'Ministerial Review' => 'Ministerial Review',
                        'Approved' => 'Approved',
                        'Completed' => 'Completed',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('View')
                    ->icon('heroicon-o-eye'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFoSchedulings::route('/'),
            'create' => Pages\CreateFoScheduling::route('/create'),
            'edit' => Pages\EditFoScheduling::route('/{record}/edit'),
            'view' => Pages\ViewFoScheduling::route('/{record}'),
        ];
    }
}
