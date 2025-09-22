<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

class CalculationNotesService
{
    /**
     * Generate calculation notes PDF for a request
     * 
     * @param \App\Models\Request $request
     * @return string The filename of the generated PDF
     */
    public function generateCalculationNotes($request)
    {
        // Load required relationships
        $request->load(['user', 'project', 'contract', 'entities', 'files']);
        
        // Get approved entities only
        $approvedEntities = $request->entities->where('status', 'approved');
        
        // Calculate amounts by financial authority
        $amounts = $this->calculateAmountsByAuthority($approvedEntities);
        
        // Get invoice file names
        $invoiceFiles = $request->files->pluck('original_name')->implode(', ') ?: 'Aucun fichier joint';
        
        // Prepare data for the PDF template
        $data = [
            'request' => $request,
            'request_unique_number' => $request->request_unique_number ?? '#REQ' . substr($request->id, 0, 8),
            'applicant_name' => $request->user->name ?? 'N/A',
            'contract_id' => $request->contract->id ?? 'N/A',
            'contract_name' => $request->contract->name ?? 'N/A',
            'project_name' => $request->project->name ?? 'N/A',
            'finance_by' => $request->project->funded_by ?? 'N/A',
            'request_id' => '#REQ' . substr($request->id, 0, 8),
            'invoice_files' => $invoiceFiles,
            'dgda_amount' => $amounts['dgda_amount'],
            'dgrad_amount' => $amounts['dgrad_amount'],
            'dgi_amount' => $amounts['dgi_amount'],
            'total_amount' => $amounts['total_amount'],
            'currency' => $request->project->currency ?? 'USD',
            'entities' => $approvedEntities,
            'current_date' => Carbon::now()->format('d F Y'),
            'authorities' => $amounts['authorities']
        ];

        // Generate PDF from blade template
        $pdf = PDF::loadView('templates.calculation-notes-pdf', $data);
        
        // Set paper size and orientation
        $pdf->setPaper('A4', 'portrait');
        
        // Generate file name
        $filename = 'calculation_notes_' . ($request->request_unique_number ?? $request->id) . '.pdf';
        
        // Save PDF to storage
        $pdfContent = $pdf->output();
        
        // Determine which storage disk to use
        $storageDisk = $this->getStorageDisk();
        
        // Save to the appropriate disk
        Storage::disk($storageDisk)->put('calculation-notes/' . $filename, $pdfContent);
        
        // If using S3 as primary but want local backup as well
        if ($storageDisk === 's3') {
            try {
                Storage::disk('public')->put('calculation-notes/' . $filename, $pdfContent);
            } catch (\Exception $e) {
                \Log::warning('Failed to save calculation notes to local storage as backup: ' . $e->getMessage());
            }
        }

        return $filename;
    }

    /**
     * Calculate amounts by financial authority
     * 
     * @param \Illuminate\Database\Eloquent\Collection $entities
     * @return array
     */
    private function calculateAmountsByAuthority($entities)
    {
        $dgdaAmount = 0;
        $dgradAmount = 0;
        $dgiAmount = 0;
        
        // Track which authorities have amounts
        $authorities = [
            'DGDA' => false,
            'DGRAD' => false,
            'DGI' => false
        ];

        foreach ($entities as $entity) {
            $taxAmount = $entity->tax_amount ?? 0;
            
            switch ($entity->custom_duties) {
                case 'Droits de douane':
                    $dgdaAmount += $taxAmount;
                    $authorities['DGDA'] = true;
                    break;
                case 'Taxes DGRAD à l\'importation':
                    $dgradAmount += $taxAmount;
                    $authorities['DGRAD'] = true;
                    break;
                case 'TVA':
                case 'TVA à l\'importation':
                    $dgiAmount += $taxAmount;
                    $authorities['DGI'] = true;
                    break;
            }
        }
        
        $totalAmount = $dgdaAmount + $dgradAmount + $dgiAmount;

        return [
            'dgda_amount' => $dgdaAmount,
            'dgrad_amount' => $dgradAmount,
            'dgi_amount' => $dgiAmount,
            'total_amount' => $totalAmount,
            'authorities' => $authorities
        ];
    }

    /**
     * Determine which storage disk to use based on configuration
     * 
     * @return string
     */
    private function getStorageDisk()
    {
        // Check if S3 is properly configured
        if (!empty(config('filesystems.disks.s3.key')) && 
            !empty(config('filesystems.disks.s3.secret')) && 
            !empty(config('filesystems.disks.s3.bucket'))) {
            return 's3';
        }
        
        // Fall back to public disk if S3 is not configured
        return 'public';
    }

    /**
     * Create a document record for the generated PDF
     * 
     * @param \App\Models\Request $request
     * @param string $filename
     * @return \App\Models\Document
     */
    public function createDocumentRecord($request, $filename)
    {
        return \App\Models\Document::create([
            'request_id' => $request->id,
            'user_id' => auth()->id() ?? $request->user_id ?? null,
            'title' => 'Note de Calcul - ' . ($request->request_unique_number ?? 'REQ' . substr($request->id, 0, 8)),
            'description' => 'Document de note de calcul généré automatiquement lors du passage à l\'étape "Transmission des Notes de Calcul"',
            'file_path' => 'calculation-notes/' . $filename,
            'note' => 'Généré automatiquement lors de la transition d\'étape'
        ]);
    }
}
