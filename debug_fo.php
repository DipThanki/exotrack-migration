<?php

require_once __DIR__ . '/bootstrap/app.php';

$app = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$app->bootstrap();

echo "Debugging FO-2025-000002 data...\n\n";

$fo = \App\Models\SchedulingSheet::where('fo_number', 'FO-2025-000002')
    ->with(['requests.entities', 'requests.project'])
    ->first();

if (!$fo) {
    echo "FO-2025-000002 not found.\n";
    exit;
}

echo "FO: " . $fo->fo_number . "\n";
echo "Total Requests: " . $fo->requests->count() . "\n\n";

$allTotals = [
    'tva' => 0,
    'tva_importation' => 0,
    'droits_douane' => 0,
    'taxes_dgrad' => 0
];

foreach ($fo->requests as $request) {
    echo "Request: " . $request->request_unique_number . "\n";
    echo "Currency: " . ($request->project->currency ?? 'DZD') . "\n";
    
    $approvedEntities = $request->entities->where('status', 'approved');
    echo "Approved entities: " . $approvedEntities->count() . "\n";
    
    $requestTotals = [
        'tva' => 0,
        'tva_importation' => 0,
        'droits_douane' => 0,
        'taxes_dgrad' => 0
    ];
    
    foreach ($approvedEntities as $entity) {
        echo "  - '" . $entity->custom_duties . "': " . number_format($entity->tax_amount, 2) . "\n";
        
        // Test exact matching
        switch ($entity->custom_duties) {
            case 'TVA':
                $requestTotals['tva'] += $entity->tax_amount;
                break;
            case 'TVA à l\'importation':
                $requestTotals['tva_importation'] += $entity->tax_amount;
                break;
            case 'Droits de douane':
                $requestTotals['droits_douane'] += $entity->tax_amount;
                break;
            case 'Taxes DGRAD à l\'importation':
                $requestTotals['taxes_dgrad'] += $entity->tax_amount;
                break;
            default:
                echo "    *** UNMATCHED: '" . $entity->custom_duties . "' ***\n";
        }
    }
    
    echo "Request totals:\n";
    echo "  TVA: " . number_format($requestTotals['tva'], 2) . "\n";
    echo "  TVA à l'importation: " . number_format($requestTotals['tva_importation'], 2) . "\n";
    echo "  Droits de douane: " . number_format($requestTotals['droits_douane'], 2) . "\n";
    echo "  Taxes DGRAD: " . number_format($requestTotals['taxes_dgrad'], 2) . "\n";
    echo "\n";
    
    // Add to grand totals
    foreach ($requestTotals as $key => $value) {
        $allTotals[$key] += $value;
    }
}

echo "=== GRAND TOTALS ===\n";
echo "TVA: " . number_format($allTotals['tva'], 2) . "\n";
echo "TVA à l'importation: " . number_format($allTotals['tva_importation'], 2) . "\n";
echo "Droits de douane: " . number_format($allTotals['droits_douane'], 2) . "\n";
echo "Taxes DGRAD: " . number_format($allTotals['taxes_dgrad'], 2) . "\n";

echo "\n=== Authority Totals ===\n";
echo "DGI (TVA + TVA Import): " . number_format($allTotals['tva'] + $allTotals['tva_importation'], 2) . "\n";
echo "DGDA (Droits de douane): " . number_format($allTotals['droits_douane'], 2) . "\n";
echo "DGRAD (Taxes DGRAD): " . number_format($allTotals['taxes_dgrad'], 2) . "\n";
echo "Total: " . number_format($allTotals['tva'] + $allTotals['tva_importation'] + $allTotals['droits_douane'] + $allTotals['taxes_dgrad'], 2) . "\n";
