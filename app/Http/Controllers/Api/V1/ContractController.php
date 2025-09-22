<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\Contract;
use App\Models\Address;
use App\Models\Galleries;
use App\Models\Notification;
use App\Models\User;
use App\Models\Request as RequestModel;
use App\Models\RequestEntity;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class ContractController extends ResponseController
{
    public function create(Request $request)
    {
        $this->directValidation([
            'project_id' => ['required', 'uuid', Rule::exists('projects', 'id')],
            'signed_by' => ['required', 'string'],
            'currency' => ['required', 'string'],
            'amount' => ['required', 'numeric'],
            'position' => ['required', 'string'],
            'organization' => ['required', 'string'],
            'place' => ['required', 'string'],
            'date_of_signing' => ['required', 'date'],
            'document_ids' => ['nullable', 'string'],
        ]);
        $userId = $request->user()->id;
        
        // Get the project to check amount limits
        $project = Project::findOrFail($request->project_id);
        
        // Calculate existing contracts total for this project
        $existingContractsTotal = Contract::where('project_id', $request->project_id);
        
        // If updating existing contract, exclude it from the calculation
        if ($request->filled('contract_id')) {
            $existingContractsTotal = $existingContractsTotal->where('id', '!=', $request->contract_id);
        }
        
        $existingContractsTotal = $existingContractsTotal->sum('amount');
        $newTotalWithThisContract = $existingContractsTotal + $request->amount;
        
        // Validate that total contracts amount doesn't exceed project amount
        if ($newTotalWithThisContract > $project->amount) {
            $remainingAmount = $project->amount - $existingContractsTotal;
            return ResponseHelper::send(422, 'Contract amount validation failed. The total amount of all contracts (' . number_format($newTotalWithThisContract, 2) . ') would exceed the project amount (' . number_format($project->amount, 2) . '). Maximum allowed for this contract: ' . number_format($remainingAmount, 2));
        }
        
        $contractData = [
            'user_id' => $userId,
            'project_id' => $request->project_id,
            'signed_by' => $request->signed_by,
            'currency' => $request->currency,
            'amount' => $request->amount,
            'position' => $request->position,
            'organization' => $request->organization,
            'place' => $request->place,
            'reference' => $request->reference ?? null,
            'name' => $request->name ?? null,
            'date_of_signing' => $request->date_of_signing,
            'status' => $request->status ?? 'draft',
        ];

        if ($request->filled('contract_id')) {
            $contract = Contract::findOrFail($request->contract_id);
            $contract->update($contractData);
        } else {
            $contract = Contract::create($contractData);

            if($contract)
            {
                $admins = User::where('type', 'admin')->pluck('id');

                $notifications = [];

                foreach ($admins as $adminId) {
                    Notification::create([
                        'user_id'      => $adminId,
                        'from_user_id' => $userId,
                        'push_type'    => 3,
                        'title'        => 'Nouveau contrat créé',
                        'message'      => 'Un nouveau contrat a été ajouté.',
                        'object_id'    => $contract->id,
                        'object_type'  => 'contract',
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                }
            }
        }

        if ($request->filled('document_ids')) {
            $docIds = array_filter(explode(',', $request->document_ids));
            Galleries::whereIn('id', $docIds)->update(['object_id' => $contract->id]);
        }

        return ResponseHelper::send(200, __('api.success'), $contract);
    }

    public function delete(Request $request)
    {
        $this->directValidation([
            'contract_ids' => ['required', 'string'],
        ]);

        $userId = $request->user()->id;

        // Split and clean
        $ids = array_filter(array_map('trim', explode(',', $request->contract_ids)));

        $contracts = Contract::whereIn('id', $ids)
            ->where('user_id', $userId)
            ->get();

        foreach ($contracts as $contract)
        {
            // Delete related gallery files
            $galleries = Galleries::where('object_id', $contract->id)
                ->where('object_type', 'contract')
                ->get();

            foreach ($galleries as $gallery) {
                if (!empty($gallery->file)) {
                    un_link_file($gallery->file);
                }
                $gallery->delete();
            }

            // Delete the contract
            $contract->delete();
        }

        return ResponseHelper::send(200, __('api.success_project_deleted'));
    }

    public function view(Request $request)
    {
        $this->directValidation([
            'contract_id' => ['required', 'uuid', Rule::exists('contracts', 'id')],
        ]);
        // $RequestModel = RequestModel::where('contract_id', $request->contract_id)->get();
        // dd($RequestModel);
        // Fetch contract with all necessary relationships
        $contract = Contract::with([
            'user', 
            'requestsData',
            'documents'
        ])
        ->where('id', $request->contract_id)
        ->Details()
        ->first();

        if (!$contract) {
            return ResponseHelper::send(404, __('api.error_contract_not_found'));
        }
        
        // Optimize: Single query instead of loop to calculate total entities
        $requestIds = $contract->requestsData->pluck('id')->toArray();
        $entities = 0;
        if (!empty($requestIds)) {
            $entities = RequestEntity::whereIn('request_id', $requestIds)->sum('total');
        }
        // Calculate summary data
        $summary = [
            'requests_total' => $entities,
            'total_requests' => $contract->requestsData->count(),
            'approved_requests' => $contract->requestsData->where('status', 'approved')->count(),
            'rejected_requests' => $contract->requestsData->where('status', 'rejected')->count(),
            'pending_requests' => $contract->requestsData->where('status', 'pending')->count(),
        ];

        return ResponseHelper::send(200, __('api.success'), $contract, ['summary' => $summary]);
    }

    public function list(Request $request){
        $userId = $request->user()->id;
        $limit = $request->limit ?? 10;
        $offset = $request->offset ?? 0;
        $search = $request->search ?? '';
        $startDate = $request->start_date ?? '';
        $endDate = $request->end_date ?? '';
        $status = $request->status ?? '';

        // Base query - by default exclude archived (soft-deleted) contracts
        $query = Contract::with(['user', 'requestsData','project']) // include relations
            ->where('user_id', $userId);

        // Apply search filter
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('signed_by', 'like', "%{$search}%")
                ->orWhere('organization', 'like', "%{$search}%")
                ->orWhere('position', 'like', "%{$search}%")
                ->orWhereHas('project', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                });
            });
        }

        // Apply date filters
        if (!empty($startDate)) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        // Apply status filter
        if (!empty($status)) {
            if ($status === 'archived') {
                // Show only soft-deleted (archived) contracts
                $query = Contract::onlyTrashed()->with(['user', 'requestsData','project'])->where('user_id', $userId);
                // Re-apply search and date filters for archived contracts
                if (!empty($search)) {
                    $query->where(function ($q) use ($search) {
                        $q->where('signed_by', 'like', "%{$search}%")
                        ->orWhere('organization', 'like', "%{$search}%")
                        ->orWhere('position', 'like', "%{$search}%")
                        ->orWhereHas('project', function ($q) use ($search) {
                            $q->where('name', 'like', "%{$search}%");
                        });
                    });
                }
                if (!empty($startDate)) {
                    $query->whereDate('created_at', '>=', $startDate);
                }
                if (!empty($endDate)) {
                    $query->whereDate('created_at', '<=', $endDate);
                }
            } else {
                // Filter by regular status (non-archived contracts only)
                $query->where('status', $status);
            }
        }
        // If no status filter provided, show all non-archived contracts by default
        $totaldata = $query->count();
        // Final result - Optimize: Eager load project to avoid N+1 queries
        $contracts = $query
            ->with('project:id,name') // Only load id and name fields from project
            ->orderByDesc('created_at')
            ->limit($limit)
            ->offset($offset)
            ->Details()
            ->get();
            
        // Add project_name to each contract (maintaining exact response format)
        foreach ($contracts as $key => $contract) {
            $contracts[$key]['project_name'] = $contract->project ? $contract->project->name : null;
        }

        return ResponseHelper::send(200, __('api.success'), $contracts, ['total' => $totaldata]);
    }
}
