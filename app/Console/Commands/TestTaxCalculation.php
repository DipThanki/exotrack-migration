<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RequestEntity;
use App\Models\SchedulingSheet;

class TestTaxCalculation extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:tax-calculation';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test tax amount calculations';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing database query with accented characters...');

        // Test direct database query
        $entities = RequestEntity::where('tax_amount', '>', 0)
            ->where('custom_duties', 'LIKE', '%à l%')
            ->take(5)
            ->get(['id', 'custom_duties', 'tax_amount']);

        $this->info("Found " . $entities->count() . " entities with 'à l' pattern");

        foreach ($entities as $entity) {
            $this->line("ID: " . $entity->id . " | Custom Duties: " . $entity->custom_duties . " | Tax Amount: " . $entity->tax_amount);
        }

        $this->info('\n--- Testing Collection Filtering ---');

        // Test collection filtering behavior
        $testEntities = collect([
            (object)['custom_duties' => 'TVA à l\'importation', 'tax_amount' => 1000],
            (object)['custom_duties' => 'Taxes DGRAD à l\'importation', 'tax_amount' => 2000],
            (object)['custom_duties' => 'TVA', 'tax_amount' => 500]
        ]);

        $this->line("Original collection count: " . $testEntities->count());

        // Test exact match
        $tvaImport = $testEntities->where('custom_duties', 'TVA à l\'importation');
        $this->line("TVA à l'importation matches: " . $tvaImport->count());
        if ($tvaImport->count() > 0) {
            $this->line("Sum: " . $tvaImport->sum('tax_amount'));
        }

        $dgradTaxes = $testEntities->where('custom_duties', 'Taxes DGRAD à l\'importation');
        $this->line("Taxes DGRAD à l'importation matches: " . $dgradTaxes->count());
        if ($dgradTaxes->count() > 0) {
            $this->line("Sum: " . $dgradTaxes->sum('tax_amount'));
        }

        // Test database values against real FO
        $this->info('\n--- Testing FO-2025-000002 specifically ---');

        $fo = SchedulingSheet::where('fo_number', 'FO-2025-000002')
            ->with(['requests.entities', 'requests.project'])
            ->first();
            
        if ($fo) {
            $this->line("Testing FO: " . $fo->fo_number);
            $this->line("Total Requests: " . $fo->requests->count());
            
            $allTotals = [
                'tva' => 0,
                'tva_importation' => 0,
                'droits_douane' => 0,
                'taxes_dgrad' => 0
            ];
            
            foreach ($fo->requests as $request) {
                $this->line("\nRequest: " . $request->request_unique_number);
                $this->line("Currency: " . ($request->project->currency ?? 'DZD'));
                
                $approvedEntities = $request->entities->where('status', 'approved');
                $this->line("Approved entities: " . $approvedEntities->count());
                
                $requestTotals = [
                    'tva' => 0,
                    'tva_importation' => 0,
                    'droits_douane' => 0,
                    'taxes_dgrad' => 0
                ];
                
                foreach ($approvedEntities as $entity) {
                    $this->line("  - '" . $entity->custom_duties . "': " . number_format($entity->tax_amount, 2));
                    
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
                            $this->error("    *** UNMATCHED: '" . $entity->custom_duties . "' ***");
                    }
                }
                
                $this->line("Request totals:");
                $this->line("  TVA: " . number_format($requestTotals['tva'], 2));
                $this->line("  TVA à l'importation: " . number_format($requestTotals['tva_importation'], 2));
                $this->line("  Droits de douane: " . number_format($requestTotals['droits_douane'], 2));
                $this->line("  Taxes DGRAD: " . number_format($requestTotals['taxes_dgrad'], 2));
                
                // Add to grand totals
                foreach ($requestTotals as $key => $value) {
                    $allTotals[$key] += $value;
                }
            }
            
            $this->info('\n=== GRAND TOTALS ===');
            $this->line("TVA: " . number_format($allTotals['tva'], 2));
            $this->line("TVA à l'importation: " . number_format($allTotals['tva_importation'], 2));
            $this->line("Droits de douane: " . number_format($allTotals['droits_douane'], 2));
            $this->line("Taxes DGRAD: " . number_format($allTotals['taxes_dgrad'], 2));
            
            $this->info('\n=== Authority Totals ===');
            $this->line("DGI (TVA + TVA Import): " . number_format($allTotals['tva'] + $allTotals['tva_importation'], 2));
            $this->line("DGDA (Droits de douane): " . number_format($allTotals['droits_douane'], 2));
            $this->line("DGRAD (Taxes DGRAD): " . number_format($allTotals['taxes_dgrad'], 2));
            $this->line("Total: " . number_format($allTotals['tva'] + $allTotals['tva_importation'] + $allTotals['droits_douane'] + $allTotals['taxes_dgrad'], 2));
            
            // Show ALL entities for debugging
            $this->info('\n=== ALL ENTITIES (including non-approved) ===');
            foreach ($fo->requests as $request) {
                foreach ($request->entities as $entity) {
                    $this->line("  - Status: {$entity->status} | Custom Duties: '{$entity->custom_duties}' | Tax Amount: {$entity->tax_amount}");
                }
            }
        } else {
            $this->line("FO-2025-000002 not found in database");
        }
        
        return 0;
    }
}
