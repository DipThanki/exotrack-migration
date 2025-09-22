<?php

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\User;
use App\Models\Project;
use App\Models\Contract;
use App\Models\Request;
use App\Models\RequestEntity;
use App\Models\Address;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

echo "Creating test data...\n";

try {
    // Get or create test users
    $applicant1 = User::where('email', 'applicant1@example.com')->first();
    if (!$applicant1) {
        $applicant1 = User::create([
            'name' => 'Jean Dupont',
            'email' => 'applicant1@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    $applicant2 = User::where('email', 'applicant2@example.com')->first();
    if (!$applicant2) {
        $applicant2 = User::create([
            'name' => 'Marie Mbala',
            'email' => 'applicant2@example.com',
            'password' => Hash::make('password'),
        ]);
    }

    echo "Users created/found\n";

    // Clean up existing test data
    RequestEntity::whereHas('request', function($q) {
        $q->whereIn('request_unique_number', ['REQ2024001', 'REQ2024002', 'REQ2024003']);
    })->delete();
    
    Request::whereIn('request_unique_number', ['REQ2024001', 'REQ2024002', 'REQ2024003'])->delete();
    Contract::whereIn('reference', ['CTR-2024-001', 'CTR-2024-002'])->delete();
    Address::where('country', 'République Démocratique du Congo')->delete();
    Project::whereIn('reference', ['PRJ-2024-001', 'PRJ-2024-002'])->delete();

    echo "Cleaned up existing test data\n";

    // Create projects
    $project1 = Project::create([
        'id' => Str::uuid(),
        'user_id' => $applicant1->id,
        'name' => 'Projet de Développement Infrastructures',
        'funded_by' => 'Banque Mondiale',
        'reference' => 'PRJ-2024-001',
        'currency' => 'USD',
        'amount' => 50000.00,
        'begin_date' => '2024-01-01',
        'end_date' => '2025-12-31',
        'description' => 'Projet de développement des infrastructures rurales',
        'status' => 'active'
    ]);

    $project2 = Project::create([
        'id' => Str::uuid(),
        'user_id' => $applicant2->id,
        'name' => 'Programme Éducatif National',
        'funded_by' => 'Union Européenne',
        'reference' => 'PRJ-2024-002',
        'currency' => 'EUR',
        'amount' => 75000.00,
        'begin_date' => '2024-02-01',
        'end_date' => '2026-01-31',
        'description' => 'Programme de renforcement du système éducatif',
        'status' => 'active'
    ]);

    echo "Projects created\n";

    // Create contracts
    $contract1 = Contract::create([
        'id' => Str::uuid(),
        'user_id' => $applicant1->id,
        'project_id' => $project1->id,
        'name' => 'Contrat Infrastructure Rural',
        'reference' => 'CTR-2024-001',
        'signed_by' => 'Directeur Général ABC',
        'organization' => 'Société ABC',
        'position' => 'Directeur Général',
        'place' => 'Kinshasa',
        'currency' => 'USD',
        'amount' => 50000.00,
        'date_of_signing' => '2024-01-15',
        'status' => 'active'
    ]);

    $contract2 = Contract::create([
        'id' => Str::uuid(),
        'user_id' => $applicant2->id,
        'project_id' => $project2->id,
        'name' => 'Contrat Programme Éducatif',
        'reference' => 'CTR-2024-002',
        'signed_by' => 'Marie Mbala',
        'organization' => 'Entreprise XYZ',
        'position' => 'Directrice Exécutive',
        'place' => 'Kinshasa',
        'currency' => 'EUR',
        'amount' => 75000.00,
        'date_of_signing' => '2024-02-10',
        'status' => 'active'
    ]);

    echo "Contracts created\n";

    // Create addresses
    $address1 = Address::create([
        'id' => Str::uuid(),
        'user_id' => $applicant1->id,
        'project_id' => $project1->id,
        'country' => 'République Démocratique du Congo',
        'providence' => 'Kinshasa',
        'city' => 'Kinshasa',
        'municipality' => 'Gombe'
    ]);

    $address2 = Address::create([
        'id' => Str::uuid(),
        'user_id' => $applicant2->id,
        'project_id' => $project2->id,
        'country' => 'République Démocratique du Congo',
        'providence' => 'Kinshasa',
        'city' => 'Kinshasa',
        'municipality' => 'Kalamu'
    ]);

    echo "Addresses created\n";

    // Create requests
    $request1 = Request::create([
        'id' => Str::uuid(),
        'user_id' => $applicant1->id,
        'project_id' => $project1->id,
        'contract_id' => $contract1->id,
        'address_id' => $address1->id,
        'request_unique_number' => 'REQ2024001',
        'request_letter' => 'Demande d\'exonération fiscale pour l\'importation d\'équipements destinés au projet de développement des infrastructures rurales.',
        'current_status' => 'Financial Review',
        'status' => 'active',
        'tax_category' => 'equipment'
    ]);

    $request2 = Request::create([
        'id' => Str::uuid(),
        'user_id' => $applicant2->id,
        'project_id' => $project2->id,
        'contract_id' => $contract2->id,
        'address_id' => $address2->id,
        'request_unique_number' => 'REQ2024002',
        'request_letter' => 'Demande d\'exonération fiscale pour l\'importation de matériel éducatif et informatique dans le cadre du programme éducatif national.',
        'current_status' => 'Financial Review',
        'status' => 'active',
        'tax_category' => 'educational'
    ]);

    $request3 = Request::create([
        'id' => Str::uuid(),
        'user_id' => $applicant1->id,
        'project_id' => $project1->id,
        'contract_id' => $contract1->id,
        'address_id' => $address1->id,
        'request_unique_number' => 'REQ2024003',
        'request_letter' => 'Demande d\'exonération fiscale pour l\'importation de véhicules et équipements de construction.',
        'current_status' => 'Calculation Notes Transmission',
        'status' => 'active',
        'tax_category' => 'vehicles'
    ]);

    echo "Requests created\n";

    // Create entities for Request 1 (exactly like your example)
    RequestEntity::create([
        'id' => Str::uuid(),
        'request_id' => $request1->id,
        'label' => 'Chaise',
        'quantity' => 1,
        'unit_price' => 200.00,
        'total' => 200.00,
        'tax_rate' => 16.00,
        'tax_amount' => 32.00,
        'vat_included' => 232.00,
        'custom_duties' => 'TVA à l\'importation',
        'status' => 'approved'
    ]);

    RequestEntity::create([
        'id' => Str::uuid(),
        'request_id' => $request1->id,
        'label' => 'taxe article dgrad',
        'quantity' => 1,
        'unit_price' => 1000.00,
        'total' => 1000.00,
        'tax_rate' => 8.00,
        'tax_amount' => 80.00,
        'vat_included' => 1080.00,
        'custom_duties' => 'Taxes DGRAD à l\'importation',
        'status' => 'approved'
    ]);

    // Create entities for Request 2 (all three authorities)
    RequestEntity::create([
        'id' => Str::uuid(),
        'request_id' => $request2->id,
        'label' => 'Ordinateurs portables',
        'quantity' => 10,
        'unit_price' => 800.00,
        'total' => 8000.00,
        'tax_rate' => 16.00,
        'tax_amount' => 1280.00,
        'vat_included' => 9280.00,
        'custom_duties' => 'TVA',
        'status' => 'approved'
    ]);

    RequestEntity::create([
        'id' => Str::uuid(),
        'request_id' => $request2->id,
        'label' => 'Projecteurs multimédias',
        'quantity' => 5,
        'unit_price' => 600.00,
        'total' => 3000.00,
        'tax_rate' => 10.00,
        'tax_amount' => 300.00,
        'vat_included' => 3300.00,
        'custom_duties' => 'Droits de douane',
        'status' => 'approved'
    ]);

    RequestEntity::create([
        'id' => Str::uuid(),
        'request_id' => $request2->id,
        'label' => 'Tablettes éducatives',
        'quantity' => 20,
        'unit_price' => 150.00,
        'total' => 3000.00,
        'tax_rate' => 5.00,
        'tax_amount' => 150.00,
        'vat_included' => 3150.00,
        'custom_duties' => 'Taxes DGRAD à l\'importation',
        'status' => 'approved'
    ]);

    // Create entities for Request 3 (all authorities + large amounts)
    RequestEntity::create([
        'id' => Str::uuid(),
        'request_id' => $request3->id,
        'label' => 'Véhicule 4x4',
        'quantity' => 2,
        'unit_price' => 25000.00,
        'total' => 50000.00,
        'tax_rate' => 16.00,
        'tax_amount' => 8000.00,
        'vat_included' => 58000.00,
        'custom_duties' => 'TVA à l\'importation',
        'status' => 'approved'
    ]);

    RequestEntity::create([
        'id' => Str::uuid(),
        'request_id' => $request3->id,
        'label' => 'Tracteur agricole',
        'quantity' => 1,
        'unit_price' => 15000.00,
        'total' => 15000.00,
        'tax_rate' => 12.00,
        'tax_amount' => 1800.00,
        'vat_included' => 16800.00,
        'custom_duties' => 'Droits de douane',
        'status' => 'approved'
    ]);

    RequestEntity::create([
        'id' => Str::uuid(),
        'request_id' => $request3->id,
        'label' => 'Équipements de construction',
        'quantity' => 5,
        'unit_price' => 3000.00,
        'total' => 15000.00,
        'tax_rate' => 8.00,
        'tax_amount' => 1200.00,
        'vat_included' => 16200.00,
        'custom_duties' => 'Taxes DGRAD à l\'importation',
        'status' => 'approved'
    ]);

    // Add some non-approved entities to test filtering
    RequestEntity::create([
        'id' => Str::uuid(),
        'request_id' => $request1->id,
        'label' => 'Article rejeté',
        'quantity' => 1,
        'unit_price' => 500.00,
        'total' => 500.00,
        'tax_rate' => 16.00,
        'tax_amount' => 80.00,
        'vat_included' => 580.00,
        'custom_duties' => 'TVA',
        'status' => 'disabled'
    ]);

    echo "Entities created\n";

    echo "\n✅ SUCCESS: Test data created successfully!\n";
    echo "\nCreated 3 test requests:\n";
    echo "- REQ2024001: Financial Review stage (DGI + DGRAD authorities)\n";
    echo "  Jean Dupont - Chaise + taxe article dgrad (exactly like your example)\n";
    echo "- REQ2024002: Financial Review stage (All 3 authorities)\n";
    echo "  Marie Mbala - Computers + Projectors + Tablets\n";
    echo "- REQ2024003: Calculation Notes Transmission stage (All 3 authorities)\n";
    echo "  Jean Dupont - Vehicles + Tractor + Construction equipment\n\n";
    echo "You can now test the PDF generation:\n";
    echo "1. Login to your Filament panel\n";
    echo "2. Go to Requests > REQ2024001 (Financial Review)\n";
    echo "3. Transition from 'Financial Review' to 'Calculation Notes Transmission'\n";
    echo "4. The PDF should be generated automatically!\n\n";

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
