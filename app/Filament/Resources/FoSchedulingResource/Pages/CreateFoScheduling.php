<?php

namespace App\Filament\Resources\FoSchedulingResource\Pages;

use App\Filament\Resources\FoSchedulingResource;
use App\Models\SchedulingSheet;
use App\Models\Request;
use Filament\Resources\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Actions\BulkActionGroup;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Redirect;
use Filament\Notifications\Notification;
use App\Services\FoSchedulingPdfService;

class CreateFoScheduling extends Page implements HasTable
{
    use InteractsWithTable;
    protected static string $resource = FoSchedulingResource::class;
    protected static string $view = 'filament.resources.fo-scheduling-resource.pages.create-fo-scheduling';
    
    public function getTitle(): string
    {
        return __('admin.create_fo_scheduling');
    }
    
    public function getBreadcrumbs(): array
    {
        return [
            '/admin/fo-schedulings' => __('admin.fo_scheduling'),
            '' => __('admin.create'),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Request::query()
                    ->where('current_status', 'FO Preparation')
                    ->whereDoesntHave('schedulingSheets')
                    ->with([
                        'user:id,name',
                        'project:id,name,currency',
'entities:id,request_id,quantity,unit_price,total,tax_amount,custom_duties,status'
                    ])
            )
            ->columns([
                Tables\Columns\TextColumn::make('request_unique_number')
                    ->label('Request Number')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono')
                    ->weight('semibold'),
                
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Applicant')
                    ->searchable()
                    ->sortable()
                    ->default('N/A'),
                
                Tables\Columns\TextColumn::make('project.name')
                    ->label('Project')
                    ->searchable()
                    ->sortable()
                    ->limit(30)
                    ->tooltip(function ($record) {
                        return $record->project->name ?? 'N/A';
                    })
                    ->default('N/A'),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date')
                    ->date('M d, Y')
                    ->sortable(),
                
                // Show separate tax columns for USD and CDF
                Tables\Columns\TextColumn::make('usd_tax')
                    ->label(__('admin.usd_tax'))
                    ->getStateUsing(function ($record) {
                        $approved = $record->entities?->where('status', 'approved') ?? collect();
                        $taxAmount = $approved->sum(fn ($entity) => (float) ($entity->tax_amount ?? 0));
                        $isUsd = strtoupper($record->project->currency ?? '') === 'USD';
                        $value = $isUsd ? $taxAmount : 0;
                        return 'USD ' . number_format($value, 2);
                    })
                    ->alignRight()
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->color('success')
                    ->toggleable(false),
                
                Tables\Columns\TextColumn::make('cdf_tax')
                    ->label(__('admin.cdf_tax'))
                    ->getStateUsing(function ($record) {
                        $approved = $record->entities?->where('status', 'approved') ?? collect();
                        $taxAmount = $approved->sum(fn ($entity) => (float) ($entity->tax_amount ?? 0));
                        $isCdf = strtoupper($record->project->currency ?? '') === 'CDF';
                        $value = $isCdf ? $taxAmount : 0;
                        return 'CDF ' . number_format($value, 2);
                    })
                    ->alignRight()
                    ->fontFamily('mono')
                    ->weight('bold')
                    ->color('success')
                    ->toggleable(false),
                
                Tables\Columns\TextColumn::make('current_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'FO Preparation' => 'info',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('created_from')
                            ->label('Created From'),
                        \Filament\Forms\Components\DatePicker::make('created_until')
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
                
                Tables\Filters\Filter::make('amount_range')
                    ->form([
                        \Filament\Forms\Components\TextInput::make('amount_from')
                            ->label('Amount From')
                            ->numeric()
                            ->placeholder('Enter minimum amount'),
                        \Filament\Forms\Components\TextInput::make('amount_to')
                            ->label('Amount To')
                            ->numeric()
                            ->placeholder('Enter maximum amount'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['amount_from'],
                                fn (Builder $query, $amount): Builder => $query->whereHas('entities', function ($q) use ($amount) {
                                    $q->havingRaw('SUM(COALESCE(total, quantity * unit_price)) >= ?', [$amount]);
                                }),
                            )
                            ->when(
                                $data['amount_to'],
                                fn (Builder $query, $amount): Builder => $query->whereHas('entities', function ($q) use ($amount) {
                                    $q->havingRaw('SUM(COALESCE(total, quantity * unit_price)) <= ?', [$amount]);
                                }),
                            );
                    }),
            ])
            ->headerActions([
                Tables\Actions\Action::make('cancel')
                    ->label('Cancel')
                    ->color('gray')
                    ->url(FoSchedulingResource::getUrl('index'))
                    ->icon('heroicon-o-x-mark'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('createFoScheduling')
                        ->label('Create FO Scheduling')
                        ->icon('heroicon-o-document-plus')
                        ->color('primary')
                        ->requiresConfirmation()
                        ->modalHeading('Create FO Scheduling')
                        ->modalDescription('Are you sure you want to create an FO scheduling with the selected requests?')
                        ->modalSubmitActionLabel('Create FO')
                        ->action(function (Collection $records) {
                            \Log::info('Bulk action triggered with ' . $records->count() . ' records');
                            \Log::info('Record IDs: ' . $records->pluck('id')->implode(', '));
                            
                            try {
                                $result = $this->createFoScheduling($records);
                                \Log::info('Bulk action completed successfully');
                                return $result;
                            } catch (\Exception $e) {
                                \Log::error('Bulk action failed: ' . $e->getMessage());
                                \Log::error('Stack trace: ' . $e->getTraceAsString());
                                
                                Notification::make()
                                    ->title('Error creating FO Scheduling')
                                    ->body('Error: ' . $e->getMessage())
                                    ->danger()
                                    ->send();
                                    
                                return null;
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ])
            ->emptyStateHeading('No requests available')
            ->emptyStateDescription('There are no requests with "FO Preparation" status available for scheduling.')
            ->emptyStateIcon('heroicon-o-document-text')
            ->striped()
            ->defaultSort('created_at', 'desc');
    }
    
    protected function createFoScheduling(Collection $selectedRequests)
    {
        \Log::info('createFoScheduling method called');
        \Log::info('Selected requests count: ' . $selectedRequests->count());
        \Log::info('Auth user ID: ' . auth()->id());
        
        try {
            // Validate that we have at least one request selected
            if ($selectedRequests->isEmpty()) {
                \Log::warning('No requests selected for FO creation');
                Notification::make()
                    ->title('No requests selected')
                    ->body('Please select at least one request to create an FO schedule.')
                    ->danger()
                    ->send();
                return;
            }
            
            // Generate FO number
            $year = now()->year;
            $count = SchedulingSheet::whereYear('created_at', $year)->count() + 1;
            $foNumber = "FO-{$year}-" . str_pad($count, 6, '0', STR_PAD_LEFT);
            \Log::info('Generated FO number: ' . $foNumber);
            
            // Create the scheduling sheet
            \Log::info('Creating scheduling sheet with data:', [
                'fo_number' => $foNumber,
                'prepared_by_user_id' => auth()->id(),
                'submission_date' => now()->toDateTimeString(),
                'processing_status' => 'Sent to Secretariat',
            ]);
            
            $schedulingSheet = SchedulingSheet::create([
                'fo_number' => $foNumber,
                'prepared_by_user_id' => auth()->id(),
                'submission_date' => now(),
                'processing_status' => 'Sent to Secretariat',
            ]);
            
            \Log::info('Scheduling sheet created with ID: ' . $schedulingSheet->id);
            
            // Attach the selected requests
            $requestIds = $selectedRequests->pluck('id')->toArray();
            \Log::info('Attaching request IDs: ' . implode(', ', $requestIds));
            $schedulingSheet->requests()->attach($requestIds);
            \Log::info('Requests attached successfully');
            
            // Update all attached requests status to "Transmission to Secretariat"
            Request::whereIn('id', $requestIds)->update([
                'current_status' => 'Transmission to Secretariat'
            ]);
            
            // Calculate totals based on attached requests
            $schedulingSheet->calculateTotals();
            
            // Generate PDF automatically
            try {
                $foSchedulingPdfService = new FoSchedulingPdfService();
                $filename = $foSchedulingPdfService->generateFoPdf($schedulingSheet);
                
                \Log::info('FO Scheduling PDF generated automatically on creation', [
                    'fo_number' => $foNumber,
                    'filename' => $filename,
                    'user_id' => auth()->id()
                ]);
                
                Notification::make()
                    ->title('FO Scheduling created successfully!')
                    ->body("FO {$foNumber} has been created with {$selectedRequests->count()} requests. PDF has been generated automatically.")
                    ->success()
                    ->send();
            } catch (\Exception $e) {
                \Log::error('Failed to generate PDF during FO creation: ' . $e->getMessage(), [
                    'fo_number' => $foNumber,
                    'user_id' => auth()->id(),
                    'trace' => $e->getTraceAsString()
                ]);
                
                // Still show success for FO creation even if PDF generation fails
                Notification::make()
                    ->title('FO Scheduling created successfully!')
                    ->body("FO {$foNumber} has been created with {$selectedRequests->count()} requests. PDF generation failed but can be generated manually.")
                    ->success()
                    ->send();
            }
                
            return Redirect::to(FoSchedulingResource::getUrl('index'));
            
        } catch (\Exception $e) {
            Notification::make()
                ->title('Error creating FO Scheduling')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
