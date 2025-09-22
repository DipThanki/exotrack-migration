<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class ProjectDemoSeeder extends Seeder
{
    public function run()
    {
        $now = Carbon::now();

        // Create 5 users
        $userIds = [];
        for ($i = 1; $i <= 5; $i++) {
            $userId = Str::uuid()->toString();
            DB::table('users')->insert([
                'id' => $userId,
                'name' => "User $i",
                'email' => "user$i@example.com",
                'password' => bcrypt('password'),
                'type' => 'user',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $userIds[] = $userId;
        }

        foreach ($userIds as $userId) {
            for ($j = 1; $j <= 2; $j++) {
                $projectId = Str::uuid()->toString();

                DB::table('projects')->insert([
                    'id' => $projectId,
                    'user_id' => $userId,
                    'unique_id' => strtoupper(Str::random(10)),
                    'name' => "Project $j for User $userId",
                    'reference' => 'REF-' . strtoupper(Str::random(6)),
                    'currency' => 'DZD',
                    'amount' => rand(100000, 1000000),
                    'begin_date' => $now,
                    'end_date' => $now->copy()->addMonths(rand(3, 12)),
                    'description' => 'Sample project description',
                    'funded_by' => 'Local Authority',
                    'status' => 'draft',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                // Create contract
                $contractId = Str::uuid()->toString();
                DB::table('contracts')->insert([
                    'id' => $contractId,
                    'project_id' => $projectId,
                    'user_id' => $userId,
                    'unique_id' => strtoupper(Str::random(10)),
                    'signed_by' => 'John Doe',
                    'position' => 'Project Manager',
                    'currency' => 'DZD',
                    'amount' => rand(100000, 500000),
                    'organization' => 'NGO Org',
                    'place' => 'Algiers',
                    'date_of_signing' => $now->copy()->subDays(rand(1, 10)),
                    'status' => 'pending',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                // Create address
                $addressId = Str::uuid()->toString();
                DB::table('addresses')->insert([
                    'id' => $addressId,
                    'project_id' => $projectId,
                    'user_id' => $userId,
                    'country' => 'Algeria',
                    'providence' => 'Central',
                    'city' => 'City ' . rand(1, 5),
                    'municipality' => 'Municipality ' . rand(1, 3),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                // Create gallery
                DB::table('galleries')->insert([
                    'id' => Str::uuid()->toString(),
                    'user_id' => $userId,
                    'object_id' => $projectId,
                    'object_type' => 'project',
                    'file' => 'file_' . rand(100, 999) . '.jpg',
                    'original_name' => 'original.jpg',
                    'extension' => 'jpg',
                    'size' => rand(100000, 500000),
                    'type' => 'image',
                    'order_by' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                // Create request with diverse test scenarios
                $requestId = Str::uuid()->toString();
                
                // Define different stage/sub-status combinations for testing
                $testScenarios = [
                    ['current_status' => 'Application Submission', 'sub_status' => 'in_progress'],
                    ['current_status' => 'Secretariat Review', 'sub_status' => 'request_info'],
                    ['current_status' => 'Coordinator Review', 'sub_status' => 'in_progress'],
                    ['current_status' => 'Financial Review', 'sub_status' => 'rejected'],
                    ['current_status' => 'FO Preparation', 'sub_status' => 'completed'],
                    ['current_status' => 'Transmission to Secretariat', 'sub_status' => 'in_progress'],
                    ['current_status' => 'Coordinator Final Validation', 'sub_status' => 'request_info'],
                    ['current_status' => 'Ministerial Review', 'sub_status' => 'rejected'],
                    ['current_status' => 'Title Generation', 'sub_status' => 'completed'],
                ];
                
                // Pick a random scenario or use a pattern
                $scenarioIndex = ($i - 1) * 2 + ($j - 1); // Creates a pattern based on user and project
                $scenario = $testScenarios[$scenarioIndex % count($testScenarios)];
                
                DB::table('requests')->insert([
                    'id' => $requestId,
                    'user_id' => $userId,
                    'project_id' => $projectId,
                    'contract_id' => $contractId,
                    'address_id' => $addressId,
                    'unique_id' => strtoupper(Str::random(10)),
                    'request_letter' => 'Test funding request for flow validation - ' . $scenario['current_status'],
                    'request_unique_number' => 'REQ-' . strtoupper(Str::random(6)),
                    'status' => 'draft',
                    'current_status' => $scenario['current_status'],
                    'sub_status' => $scenario['sub_status'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                // Create request entities
                for ($k = 1; $k <= 2; $k++) {
                    $unitPrice = rand(1000, 5000);
                    $quantity = rand(10, 50);
                    $total = $unitPrice * $quantity;
                    $taxRate = 19;
                    $taxAmount = ($total * $taxRate) / 100;
                    $vatIncluded = $total + $taxAmount;

                    DB::table('request_entities')->insert([
                        'id' => Str::uuid()->toString(),
                        'request_id' => $requestId,
                        'label' => "Item $k",
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'total' => $total,
                        'tax_rate' => $taxRate,
                        'tax_amount' => $taxAmount,
                        'vat_included' => $vatIncluded,
                        'financial_authority' => 'Finance Dept',
                        'status' => 'pending',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                // Create request track with sub_status
                DB::table('request_tracks')->insert([
                    'request_id' => $requestId,
                    'user_id' => $userId,
                    'role' => 'initiator',
                    'status' => $scenario['current_status'],
                    'sub_status' => $scenario['sub_status'],
                    'remarks' => 'Test request at stage: ' . $scenario['current_status'] . ' with sub-status: ' . $scenario['sub_status'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
