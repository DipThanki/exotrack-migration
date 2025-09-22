<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

class CertificateService
{
    public function generateCertificate($request)
    {
        // Calculate totals from entities
        $totalAmount = $request->entities->sum('total') ?? 0;
        $vatIncluded = $request->entities->sum('vat_included') ?? 0;
        $taxAmount = $request->entities->sum('tax_amount') ?? 0;
        
        // Format date
        $commencementDate = $request->project->begin_date ? 
            Carbon::parse($request->project->begin_date)->format('F j, Y') : 'N/A';
        
        // Get authority type from first entity or default
        $authorityType = $request->entities->first()->financial_authority ?? 'General';
        
        // Prepare data for the certificate template
        $data = [
            'project_name' => $request->project->name ?? 'N/A',
            'project_reference' => $request->project->reference ?? 'N/A',
            'project_amount' => number_format($request->project->amount ?? 0, 2),
            'commencement_date' => $commencementDate,
            'project_id' => '#' . $request->project->id,
            'applicant_name' => $request->user->name ?? 'N/A',
            'organization' => $request->user->organization ?? 'N/A',
            'country' => $request->user->country ?? 'N/A',
            'province' => $request->user->province ?? 'N/A',
            'city' => $request->user->city ?? 'N/A',
            'municipality' => $request->user->municipality ?? 'N/A',
            'contract_id' => '#' . ($request->contract_id ?? $request->id),
            'request_id' => 'REQ' . $request->id,
            'request_letter' => $request->request_letter ?? 'req-' . $request->id,
            'entity_count' => $request->entities->count(),
            'authority_type' => $authorityType,
            'total_amount' => number_format($totalAmount, 2),
            'vat_included' => number_format($vatIncluded, 2),
            'tax_amount' => number_format($taxAmount, 2),
            'request' => $request,
            'entities' => $request->entities,
            'current_date' => Carbon::now()->format('F j, Y')
        ];

        // Map data required by the new certificate template
        $labels = $request->entities->pluck('label')->filter()->values()->all();
        $currency = $request->project->currency ?? 'CDF';
        $amounts = [
            'DGI' => $this->formatAmountByDuty($request, 'DGI', $currency),
            'DGDA' => $this->formatAmountByDuty($request, 'DGDA', $currency),
            'DGRAD' => $this->formatAmountByDuty($request, 'DGRAD', $currency),
        ];

        $viewData = [
            'certificate_number' => 'REQ' . $request->id . date('Y'),
            'project_reference' => $request->project->reference ?? 'N/A',
            'contract_reference' => $request->contract->reference ?? ($request->contract->name ?? 'N/A'),
            'tax_category' => optional($request->entities->first())->custom_duties ?? 'N/A',
            'labels' => $labels,
            'total_tax_amount' => number_format($taxAmount, 2) . ' ' . $currency,
            'applicant_name' => $request->user->name ?? 'N/A',
            'amounts' => $amounts,
            'current_date' => Carbon::now()->format('d/m/Y'),
        ];

        // Generate PDF from the new blade template
        $pdf = PDF::loadView('templates.certificate-new', $viewData);
        $pdf->setPaper('A4', 'portrait');

        // Generate file name
        $filename = 'certificate_' . $request->id . '.pdf';

        // Save PDF to storage
        $pdfContent = $pdf->output();
        Storage::disk('public')->put('Downloads/' . $filename, $pdfContent);

        return $filename;
    }

    private function formatAmountByDuty($request, string $authority, string $currency): string
    {
        try {
            $sum = 0;
            foreach ($request->entities as $entity) {
                $duty = $entity->custom_duties;
                $amount = $entity->tax_amount ?: 0;
                if ($authority === 'DGI' && in_array($duty, ['TVA', "TVA à l'importation"])) {
                    $sum += $amount;
                }
                if ($authority === 'DGDA' && $duty === 'Droits de douane') {
                    $sum += $amount;
                }
                if ($authority === 'DGRAD' && $duty === "Taxes DGRAD à l'importation") {
                    $sum += $amount;
                }
            }
            return number_format($sum, 2) . ' ' . $currency;
        } catch (\Throwable $e) {
            return '—';
        }
    }
}

