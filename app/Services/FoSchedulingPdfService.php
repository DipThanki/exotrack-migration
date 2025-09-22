<?php

namespace App\Services;

use App\Models\SchedulingSheet;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class FoSchedulingPdfService
{
    /**
     * Generate PDF for FO Scheduling with amount summary
     */
    public function generateFoPdf(SchedulingSheet $schedulingSheet): string
    {
        try {
            // Load necessary relationships
            $schedulingSheet->load([
                'requests.user',
                'requests.project', 
                'requests.contract',
                'requests.entities',
                'preparedBy'
            ]);

            // Prepare data for the PDF template
            $data = $this->preparePdfData($schedulingSheet);

            // Generate the PDF using the Blade template
            $pdf = Pdf::loadView('templates.fo-scheduling-pdf', $data);
            
            // Set paper size and orientation
            $pdf->setPaper('A4', 'portrait');

            // Generate filename
            $filename = 'fo_scheduling_' . $schedulingSheet->fo_number . '_' . time() . '.pdf';
            
            // Save PDF to storage
            $pdfPath = 'Downloads/' . $filename;
            Storage::disk('public')->put($pdfPath, $pdf->output());

            // Log the generation
            \Log::info('FO Scheduling PDF generated successfully', [
                'fo_number' => $schedulingSheet->fo_number,
                'filename' => $filename,
                'requests_count' => $schedulingSheet->requests->count(),
                'user_id' => auth()->id()
            ]);

            return $filename;
            
        } catch (\Exception $e) {
            \Log::error('Failed to generate FO Scheduling PDF: ' . $e->getMessage(), [
                'fo_number' => $schedulingSheet->fo_number ?? 'unknown',
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            throw new \Exception('Failed to generate FO Scheduling PDF: ' . $e->getMessage());
        }
    }

    /**
     * Prepare data for the PDF template
     */
    private function preparePdfData(SchedulingSheet $schedulingSheet): array
    {
        $currentDate = now()->format('d/m/Y');
        
        // Get all requests with their details
        $requests = $schedulingSheet->requests;
        
        // Process each request to extract required data
        $processedRequests = [];
        $totalsByCurrency = [];
        
        foreach ($requests as $request) {
            $currency = $request->project->currency ?? 'CDF';
            
            // Initialize currency totals if not exists
            if (!isset($totalsByCurrency[$currency])) {
                $totalsByCurrency[$currency] = [
                    'tva' => 0,
                    'tva_importation' => 0,
                    'droits_douane' => 0,
                    'taxes_dgrad' => 0,
                    'total' => 0
                ];
            }
            
            // Process entities for this request
            $requestDetails = [
                'applicant_name' => $request->user->name ?? 'N/A',
                'request_id' => $request->request_unique_number ?? 'REQ-' . substr($request->id, 0, 8),
                'contract_name' => $request->contract->name ?? 'N/A',
                'project_name' => $request->project->name ?? 'N/A',
                'currency' => $currency,
                'entities' => []
            ];
            
            // Group entities by custom duties
            $entitiesGrouped = [
                'DGI' => [
                    'TVA' => 0,
                    'TVA à l\'importation' => 0
                ],
                'DGDA' => [
                    'Droits de douane' => 0
                ],
                'DGRAD' => [
                    'Taxes DGRAD à l\'importation' => 0
                ]
            ];
            
            foreach ($request->entities as $entity) {
                $taxAmount = $entity->tax_amount ?: 0;
                
                switch ($entity->custom_duties) {
                    case 'TVA':
                        $entitiesGrouped['DGI']['TVA'] += $taxAmount;
                        $totalsByCurrency[$currency]['tva'] += $taxAmount;
                        break;
                    case 'TVA à l\'importation':
                        $entitiesGrouped['DGI']['TVA à l\'importation'] += $taxAmount;
                        $totalsByCurrency[$currency]['tva_importation'] += $taxAmount;
                        break;
                    case 'Droits de douane':
                        $entitiesGrouped['DGDA']['Droits de douane'] += $taxAmount;
                        $totalsByCurrency[$currency]['droits_douane'] += $taxAmount;
                        break;
                    case 'Taxes DGRAD à l\'importation':
                        $entitiesGrouped['DGRAD']['Taxes DGRAD à l\'importation'] += $taxAmount;
                        $totalsByCurrency[$currency]['taxes_dgrad'] += $taxAmount;
                        break;
                }
                
                $totalsByCurrency[$currency]['total'] += $taxAmount;
            }
            
            // Add formatted entities to request details
            foreach ($entitiesGrouped as $authority => $duties) {
                foreach ($duties as $duty => $amount) {
                    if ($amount > 0) {
                        $requestDetails['entities'][] = [
                            'authority' => $authority,
                            'duty' => $duty,
                            'amount' => $amount
                        ];
                    }
                }
            }
            
            // Calculate request total
            $requestTotal = array_sum(array_column($requestDetails['entities'], 'amount'));
            $requestDetails['total'] = $requestTotal;
            
            $processedRequests[] = $requestDetails;
        }
        
        return [
            'fo_number' => $schedulingSheet->fo_number,
            'submission_date' => $schedulingSheet->submission_date->format('Y'),
            'current_date' => $currentDate,
            'prepared_by' => $schedulingSheet->preparedBy->name ?? 'DTMF Team',
            'requests' => $processedRequests,
            'totals_by_currency' => $totalsByCurrency,
            'total_requests' => $requests->count()
        ];
    }

    /**
     * Check if FO PDF exists
     */
    public function checkFoPdfExists(SchedulingSheet $schedulingSheet): ?string
    {
        $pattern = 'fo_scheduling_' . $schedulingSheet->fo_number . '_*.pdf';
        $files = Storage::disk('public')->files('Downloads');
        
        foreach ($files as $file) {
            $filename = basename($file);
            if (fnmatch($pattern, $filename)) {
                return $filename;
            }
        }
        
        return null;
    }
}
