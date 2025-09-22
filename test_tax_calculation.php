<?php

require_once __DIR__ . '/bootstrap/app.php';

$app = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$app->bootstrap();

echo "Testing database query with accented characters...\n";

// Test direct database query
$entities = \App\Models\RequestEntity::where('tax_amount', '>', 0)
    ->where('custom_duties', 'LIKE', '%à l%')
    ->take(5)
    ->get(['id', 'custom_duties', 'tax_amount']);

echo "Found " . $entities->count() . " entities with 'à l' pattern\n";

foreach ($entities as $entity) {
    echo "ID: " . $entity->id . " | Custom Duties: " . $entity->custom_duties . " | Tax Amount: " . $entity->tax_amount . "\n";
}

echo "\n--- Testing Collection Filtering ---\n";

// Test collection filtering behavior
$testEntities = collect([
    (object)['custom_duties' => 'TVA à l\'importation', 'tax_amount' => 1000],
    (object)['custom_duties' => 'Taxes DGRAD à l\'importation', 'tax_amount' => 2000],
    (object)['custom_duties' => 'TVA', 'tax_amount' => 500]
]);

echo "Original collection count: " . $testEntities->count() . "\n";

// Test exact match
$tvaImport = $testEntities->where('custom_duties', 'TVA à l\'importation');
echo "TVA à l'importation matches: " . $tvaImport->count() . "\n";
if ($tvaImport->count() > 0) {
    echo "Sum: " . $tvaImport->sum('tax_amount') . "\n";
}

$dgradTaxes = $testEntities->where('custom_duties', 'Taxes DGRAD à l\'importation');
echo "Taxes DGRAD à l'importation matches: " . $dgradTaxes->count() . "\n";
if ($dgradTaxes->count() > 0) {
    echo "Sum: " . $dgradTaxes->sum('tax_amount') . "\n";
}

// Test database values against real FO
echo "\n--- Real FO Test ---\n";

$fo = \App\Models\FoScheduling::with(['requests.entities'])->first();
if ($fo) {
    echo "Testing FO: " . $fo->fo_number . "\n";
    
    foreach ($fo->requests as $request) {
        $approvedEntities = $request->entities->where('status', 'approved');
        
        if ($approvedEntities->count() > 0) {
            echo "\nRequest " . $request->request_unique_number . " has " . $approvedEntities->count() . " approved entities:\n";
            
            foreach ($approvedEntities as $entity) {
                echo "- Custom Duties: '" . $entity->custom_duties . "' | Tax Amount: " . $entity->tax_amount . "\n";
            }
            
            // Test the actual filtering logic
            $tvaAmount = $approvedEntities->where('custom_duties', 'TVA')->sum(fn($entity) => $entity->tax_amount ?: 0);
            $tvaImportationAmount = $approvedEntities->where('custom_duties', 'TVA à l\'importation')->sum(fn($entity) => $entity->tax_amount ?: 0);
            $dgradAmount = $approvedEntities->where('custom_duties', 'Taxes DGRAD à l\'importation')->sum(fn($entity) => $entity->tax_amount ?: 0);
            
            echo "Calculated TVA: " . $tvaAmount . "\n";
            echo "Calculated TVA à l'importation: " . $tvaImportationAmount . "\n";
            echo "Calculated Taxes DGRAD à l'importation: " . $dgradAmount . "\n";
            
            break; // Just test the first request with entities
        }
    }
} else {
    echo "No FO found in database\n";
}
