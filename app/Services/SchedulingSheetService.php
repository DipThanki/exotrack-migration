<?php

namespace App\Services;

use App\Models\SchedulingSheet;
use App\Models\Request;
use Illuminate\Support\Facades\View;

class SchedulingSheetService
{
    /**
     * Generate HTML content for the scheduling sheet
     */
    public function generateHTML(SchedulingSheet $schedulingSheet): string
    {
        // Load the scheduling sheet with its requests and related data
        $schedulingSheet->load([
            'requests.entities',
            'requests.user',
            'requests.project',
            'preparedBy',
            'validatedBy'
        ]);

        // Prepare data for the HTML template
        $data = [
            'fo_number' => $schedulingSheet->fo_number,
            'prepared_by' => $schedulingSheet->preparedBy->name ?? 'DTMF Team',
            'submission_date' => $schedulingSheet->submission_date->format('F d, Y'),
            'processing_status' => $schedulingSheet->processing_status,
            'total_requests' => $schedulingSheet->total_requests,
            'current_date' => now()->format('d/m/Y'),
            'requests' => $this->formatRequestsData($schedulingSheet->requests),
            'totals' => [
                'dgi_total' => number_format($schedulingSheet->dgi_total, 0),
                'dgda_total' => number_format($schedulingSheet->dgda_total, 0),
                'dgrad_total' => number_format($schedulingSheet->dgrad_total, 0),
                'total_amount' => number_format($schedulingSheet->total_amount, 0),
            ]
        ];

        return $this->generateHTMLTemplate($data);
    }

    /**
     * Format requests data for the template
     */
    private function formatRequestsData($requests)
    {
        return $requests->map(function ($request) {
            // Calculate totals by authority for this request
            $dgiAmount = $request->entities->where('financial_authority', 'DGI')->sum('total');
            $dgdaAmount = $request->entities->where('financial_authority', 'DGDA')->sum('total');
            $dgradAmount = $request->entities->where('financial_authority', 'DGRAD')->sum('total');
            $totalAmount = $dgiAmount + $dgdaAmount + $dgradAmount;

            return [
                'file_no' => $request->request_unique_number ?? 'REQ-' . substr($request->id, 0, 8),
                'applicant_name' => $request->project->name ?? $request->user->name ?? 'N/A',
                'submission_date' => $request->created_at->format('F d, Y'),
                'dgi_amount' => $dgiAmount > 0 ? '₹ ' . number_format($dgiAmount, 0) : '-',
                'dgda_amount' => $dgdaAmount > 0 ? '₹ ' . number_format($dgdaAmount, 0) : '-',
                'dgrad_amount' => $dgradAmount > 0 ? '₹ ' . number_format($dgradAmount, 0) : '-',
                'total_amount' => '₹ ' . number_format($totalAmount, 0),
            ];
        });
    }

    /**
     * Generate the complete HTML template
     */
    private function generateHTMLTemplate($data): string
    {
        $requestRows = '';
        foreach ($data['requests'] as $request) {
            $requestRows .= "
                <tr>
                    <td>{$request['file_no']}</td>
                    <td>{$request['applicant_name']}</td>
                    <td>{$request['submission_date']}</td>
                    <td class=\"amount\">{$request['dgi_amount']}</td>
                    <td class=\"amount\">{$request['dgda_amount']}</td>
                    <td class=\"amount\">{$request['dgrad_amount']}</td>
                    <td class=\"amount\">{$request['total_amount']}</td>
                </tr>";
        }

        return "<!DOCTYPE html>
<html lang=\"en\">
<head>
    <meta charset=\"UTF-8\">
    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
    <title>Scheduling Sheet (FO) - Tax Coverage</title>
    <link href=\"https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap\" rel=\"stylesheet\">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #ffffff;
            color: #1f2937;
            line-height: 1.5;
        }

        .a4-container {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            background: white;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            padding: 20mm;
            position: relative;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #153b7c;
            padding-bottom: 20px;
        }

        .logo-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .logo {
            width: 60px;
            height: 60px;
            background: #153b7c;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 18px;
        }

        .document-info {
            text-align: right;
            font-size: 12px;
            color: #6b7280;
        }

        .title {
            font-size: 24px;
            font-weight: 700;
            color: #153b7c;
            margin-bottom: 8px;
            letter-spacing: -0.025em;
        }

        .subtitle {
            font-size: 14px;
            color: #6b7280;
            font-weight: 400;
        }

        .fo-number {
            background: #153b7c;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            display: inline-block;
            margin: 20px 0;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .info-section {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #153b7c;
        }

        .info-label {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 4px;
        }

        .info-value {
            font-size: 14px;
            font-weight: 500;
            color: #1f2937;
        }

        .requests-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .requests-table th {
            background: #153b7c;
            color: white;
            padding: 12px 8px;
            text-align: left;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .requests-table td {
            padding: 12px 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 13px;
        }

        .requests-table tr:hover {
            background: #f8fafc;
        }

        .amount {
            text-align: right;
            font-weight: 600;
            color: #153b7c;
        }

        .summary-section {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border: 2px solid #153b7c;
        }

        .summary-title {
            font-size: 16px;
            font-weight: 700;
            color: #153b7c;
            margin-bottom: 15px;
            text-align: center;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            margin-bottom: 15px;
        }

        .summary-item {
            text-align: center;
        }

        .summary-label {
            font-size: 11px;
            color: #6b7280;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .summary-value {
            font-size: 14px;
            font-weight: 700;
            color: #153b7c;
            margin-top: 4px;
        }

        .total-amount {
            text-align: center;
            padding: 15px;
            background: #153b7c;
            color: white;
            border-radius: 6px;
            margin-top: 15px;
        }

        .total-label {
            font-size: 12px;
            font-weight: 500;
            opacity: 0.9;
        }

        .total-value {
            font-size: 20px;
            font-weight: 700;
            margin-top: 4px;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .signature-section {
            text-align: center;
        }

        .signature-title {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 30px;
        }

        .signature-line {
            border-bottom: 2px solid #153b7c;
            margin: 20px 0 10px 0;
            height: 40px;
        }

        .signature-name {
            font-size: 12px;
            color: #6b7280;
            font-weight: 500;
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 48px;
            color: rgba(21, 59, 124, 0.05);
            font-weight: 700;
            z-index: 0;
            pointer-events: none;
        }

        @media print {
            body {
                background: white;
            }
            .a4-container {
                box-shadow: none;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class=\"a4-container\">
        <div class=\"watermark\">SCHEDULING SHEET</div>
        
        <div class=\"header\">
            <div class=\"logo-section\">
                <div class=\"logo\">TAX</div>
                <div class=\"document-info\">
                    <div>Generated: {$data['current_date']}</div>
                    <div>Page 1 of 1</div>
                </div>
            </div>
            <h1 class=\"title\">SCHEDULING SHEET (FO)</h1>
            <p class=\"subtitle\">Tax Coverage Authorization Document</p>
            <div class=\"fo-number\">{$data['fo_number']}</div>
        </div>

        <div class=\"info-grid\">
            <div class=\"info-section\">
                <div class=\"info-label\">Prepared By</div>
                <div class=\"info-value\">{$data['prepared_by']}</div>
                <div style=\"margin-top: 12px;\">
                    <div class=\"info-label\">Submission Date</div>
                    <div class=\"info-value\">{$data['submission_date']}</div>
                </div>
            </div>
            <div class=\"info-section\">
                <div class=\"info-label\">Processing Status</div>
                <div class=\"info-value\">{$data['processing_status']}</div>
                <div style=\"margin-top: 12px;\">
                    <div class=\"info-label\">Total Requests</div>
                    <div class=\"info-value\">{$data['total_requests']} Applications</div>
                </div>
            </div>
        </div>

        <table class=\"requests-table\">
            <thead>
                <tr>
                    <th>File No.</th>
                    <th>Applicant Name</th>
                    <th>Submission Date</th>
                    <th>DGI Amount</th>
                    <th>DGDA Amount</th>
                    <th>DGRAD Amount</th>
                    <th>Total Amount</th>
                </tr>
            </thead>
            <tbody>
                {$requestRows}
            </tbody>
        </table>

        <div class=\"summary-section\">
            <h3 class=\"summary-title\">Consolidated Exemptions Summary</h3>
            <div class=\"summary-grid\">
                <div class=\"summary-item\">
                    <div class=\"summary-label\">DGI Total</div>
                    <div class=\"summary-value\">₹ {$data['totals']['dgi_total']}</div>
                </div>
                <div class=\"summary-item\">
                    <div class=\"summary-label\">DGDA Total</div>
                    <div class=\"summary-value\">₹ {$data['totals']['dgda_total']}</div>
                </div>
                <div class=\"summary-item\">
                    <div class=\"summary-label\">DGRAD Total</div>
                    <div class=\"summary-value\">₹ {$data['totals']['dgrad_total']}</div>
                </div>
            </div>
            <div class=\"total-amount\">
                <div class=\"total-label\">TOTAL AMOUNT TO BE SCHEDULED</div>
                <div class=\"total-value\">₹ {$data['totals']['total_amount']}</div>
            </div>
        </div>

        <div class=\"footer\">
            <div class=\"signature-section\">
                <div class=\"signature-title\">Prepared By</div>
                <div class=\"signature-line\"></div>
                <div class=\"signature-name\">DTMF Delegate</div>
            </div>
            <div class=\"signature-section\">
                <div class=\"signature-title\">Reviewed By</div>
                <div class=\"signature-line\"></div>
                <div class=\"signature-name\">Tax Unit Coordinator</div>
            </div>
        </div>
    </div>
</body>
</html>";
    }
}
