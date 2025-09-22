<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\Address;
use App\Models\Galleries;
use App\Models\Notification;
use App\Models\User;
use App\Models\Request as RequestModel;
use App\Models\RequestEntity;
use Illuminate\Validation\Rule;

class ProjectController extends ResponseController
{
    public function list(Request $request)
    {
        $userId = $request->user()->id;
        $limit = $request->limit ?? 10;
        $offset = $request->offset ?? 0;
        $search = $request->search ?? '';
        $startDate = $request->start_date ?? '';
        $endDate = $request->end_date ?? '';
        $status = $request->status ?? '';

        // Calculate project stats based on current filter (archived vs non-archived)
        $statsQuery = null;
        if (!empty($status) && $status === 'archived') {
            // Calculate stats for archived projects only
            $statsQuery = Project::onlyTrashed()->where('user_id', $userId);
        } else {
            // Calculate stats for non-archived projects only (default)
            $statsQuery = Project::where('user_id', $userId);
        }
        
        $projectStats = $statsQuery
            ->selectRaw('
                COUNT(*) as total_project,
                COALESCE(SUM(CASE WHEN currency = "USD" THEN amount ELSE 0 END), 0) as total_usd_amount,
                COALESCE(SUM(CASE WHEN currency = "CDF" THEN amount ELSE 0 END), 0) as total_cdf_amount
            ')
            ->first();

        $totalProject = $projectStats->total_project;
        $totalProjectAmount = $projectStats->total_usd_amount;
        $totalProjectAmountCdf = $projectStats->total_cdf_amount;

        // Optimize: Single query for request amount calculation
        $totalRequestAmount = RequestModel::where('user_id', $userId)
            ->join('request_entities', 'requests.id', '=', 'request_entities.request_id')
            ->sum('request_entities.total');

        // Base query - by default exclude archived (soft-deleted) projects
        $query = Project::where('user_id', $userId);

        // Apply search filter
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                ->orWhere('reference', 'like', "%{$search}%")
                ->orWhere('funded_by', 'like', "%{$search}%");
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
                // Show only soft-deleted (archived) projects
                $query = Project::onlyTrashed()->where('user_id', $userId);
                // Re-apply search and date filters for archived projects
                if (!empty($search)) {
                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                        ->orWhere('reference', 'like', "%{$search}%")
                        ->orWhere('funded_by', 'like', "%{$search}%");
                    });
                }
                if (!empty($startDate)) {
                    $query->whereDate('created_at', '>=', $startDate);
                }
                if (!empty($endDate)) {
                    $query->whereDate('created_at', '<=', $endDate);
                }
            } else {
                // Filter by regular status (non-archived projects only)
                $query->where('status', $status);
            }
        }
        // If no status filter provided, show all non-archived projects by default
        $totaldata = $query->count();
        // Final result
        $data = $query
            ->orderByDesc('created_at')
            ->limit($limit)
            ->offset($offset)
            ->Details()
            ->get();

        return ResponseHelper::send(200, __('api.success'), $data, [
            'total_project' => $totalProject,
            'total_usd_amount_project' => round($totalProjectAmount, 2),
            'total_cdf_amount_project' => round($totalProjectAmountCdf, 2),
            'total_amount_request' => round($totalRequestAmount, 2),
            'total' => $totaldata,
        ]);
    }

    public function getListAll(Request $request)
    {
        $limit = $request->limit ?? 10;
        $offset = $request->offset ?? 0;
        $search = $request->search ?? '';
        $startDate = $request->start_date ?? '';
        $endDate = $request->end_date ?? '';
        $status = $request->status ?? '';

        // Base query - if no status specified, default to published projects
        if (!empty($status)) {
            if ($status === 'archived') {
                $query = Project::onlyTrashed();
            } else {
                $query = Project::where('status', $status);
            }
        } else {
            $query = Project::where('status', 'publish');
        }

        // Apply search filter
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                ->orWhere('reference', 'like', "%{$search}%")
                ->orWhere('funded_by', 'like', "%{$search}%");
            });
        }

        // Apply date filters
        if (!empty($startDate)) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query->whereDate('created_at', '<=', $endDate);
        }
        $totaldata = $query->count();
        // Final result
        $data = $query
            ->orderByDesc('created_at')
            ->limit($limit)
            ->offset($offset)
            ->Details()
            ->get();

        return ResponseHelper::send(200, __('api.success'), $data, [
            'total' => $totaldata,
        ]);
    }

    public function create(Request $request)
    {
        $this->directValidation([
            'name' => ['required', 'string', 'max:100'],
            'funded_by' => ['required', 'string'],
            'reference' => ['nullable', 'string', Rule::unique('projects', 'reference')->ignore($request->project_id)],
            'currency' => ['required', 'string'],
            'amount' => ['required', 'numeric'],
            'begin_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:begin_date'],
            'address' => ['required', 'json'],
            'document_ids' => ['nullable', 'string'],
        ]);
        $userId = $request->user()->id;
        $projectData = [
            'user_id' => $userId,
            'name' => $request->name,
            'funded_by' => $request->funded_by ?? null,
            'reference' => $request->reference ?? null,
            'currency' => $request->currency,
            'amount' => $request->amount,
            'begin_date' => $request->begin_date,
            'end_date' => $request->end_date,
            'description' => $request->description ?? null,
            'status' => $request->status ?? 'draft',
        ];

        if ($request->filled('project_id')) {
            $project = Project::findOrFail($request->project_id);
            $project->update($projectData);

            // Clean existing addresses and re-add
            Address::where('project_id', $project->id)->delete();
        } else {
            $project = Project::create($projectData);
        }

        foreach (json_decode($request->address, true) as $addr) {
            Address::create([
                'project_id' => $project->id,
                'user_id' => $userId,
                'country' => $addr['country'],
                'providence' => $addr['providence'],
                'city' => $addr['city'],
                'municipality' => $addr['municipality'],
            ]);
        }

        if ($request->filled('document_ids')) {
            $docIds = array_filter(explode(',', $request->document_ids));
            Galleries::whereIn('id', $docIds)->update(['object_id' => $project->id]);
        }

        if($project)
        {
            $admins = User::where('type', 'admin')->pluck('id');

            foreach ($admins as $adminId) {
                Notification::create([
                    'user_id'      => $adminId,
                    'from_user_id' => $userId,
                    'push_type'    => 1,
                    'title'        => 'Nouveau projet créé',
                    'message'      => 'Un nouveau projet a été ajouté.',
                    'object_id'    => $project->id,
                    'object_type'  => 'project',
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
            // Optimize: Get admin IDs only and use batch insert for notifications
            // $adminIds = User::where('type', 'admin')->pluck('id')->toArray();
            
            // if (!empty($adminIds)) {
            //     $notifications = [];
            //     $now = now();
                
            //     foreach ($adminIds as $adminId) {
            //         $notifications[] = [
            //             'user_id'      => $adminId,
            //             'from_user_id' => $userId,
            //             'push_type'    => 1,
            //             'title'        => 'New project Created',
            //             'message'      => 'A new project has been added.',
            //             'object_id'    => $project->id,
            //             'object_type'  => 'project',
            //             'created_at'   => $now,
            //             'updated_at'   => $now,
            //         ];
            //     }
                
            //     // Single batch insert instead of multiple individual inserts
            //     Notification::insert($notifications);
            // }
        }

        return ResponseHelper::send(200, __('api.success'), $project);
    }

    public function delete(Request $request)
    {
        $this->directValidation([
            'project_ids' => ['required', 'string'],
        ]);

        $userId = $request->user()->id;

        // Split and clean
        $ids = array_filter(array_map('trim', explode(',', $request->project_ids)));

        $projects = Project::whereIn('id', $ids)
            ->where('user_id', $userId)
            ->get();

        foreach ($projects as $project)
        {
            // Delete related addresses
            Address::where('project_id', $project->id)->delete();
            foreach ($project->contracts as $contract) {
                $contract->delete();
            }

            foreach ($project->requests as $request_info) {
                $request_info->delete();
            }

            // Delete related gallery files
            $galleries = Galleries::where('object_id', $project->id)
                ->where('object_type', 'project')
                ->get();

            foreach ($galleries as $gallery) {
                if (!empty($gallery->file)) {
                    un_link_file($gallery->file);
                }
                $gallery->delete();
            }

            // Delete the project
            $project->delete();
        }

        return ResponseHelper::send(200, __('api.success_project_deleted'));
    }

    public function view(Request $request)
    {
        $this->directValidation([
            'project_id' => ['required', 'uuid', Rule::exists('projects', 'id')],
        ]);

        $project = Project::with(['address', 'contracts', 'user', 'requests']) // include relations
            ->where('id', $request->project_id)
            ->Details()
            ->first();

        if (!$project) {
            return ResponseHelper::send(404, __('api.error_project_not_found'));
        }

        // Optional: Load related gallery files
        $project->documents = Galleries::where('object_id', $project->id)
            ->where('object_type', 'project')
            ->Details()
            ->get();

        $summary = [
            'project_amount' => $project->amount, // assuming column exists in `projects` table
            'contracts_total' => $project->contracts->sum('amount'),
            'requests_total' => $project->requests->sum('total_amount'),
        ];

        return ResponseHelper::send(200, __('api.success'), $project, ['summary' => $summary]);
    }

    public function viewProjectApplicate(Request $request)
    {
        $this->directValidation([
            'project_id' => ['required', 'uuid', Rule::exists('projects', 'id')],
        ]);

        $userId = $request->user()->id;

        $project = Project::with([
            'address',
            'user',
            'requests',
            'contracts' => fn ($query) => $query->where('user_id', $userId), // ✅ filter contracts for logged-in user
        ])
        ->where('id', $request->project_id)
        ->Details()
        ->first();

        if (!$project) {
            return ResponseHelper::send(404, __('api.error_project_not_found'));
        }

        // Optional: Load related gallery files
        $project->documents = Galleries::where('object_id', $project->id)
            ->where('object_type', 'project')
            ->Details()
            ->get();

        $summary = [
            'project_amount' => $project->amount, // assuming column exists in `projects` table
            'contracts_total' => $project->contracts->sum('amount'),
            'requests_total' => $project->requests->sum('total_amount'),
        ];

        return ResponseHelper::send(200, __('api.success'), $project, ['summary' => $summary]);
    }

    public function listAddress(Request $request)
    {
        $this->directValidation([
            'project_id' => ['required', 'uuid', Rule::exists('projects', 'id')],
        ]);

        $userId = $request->user()->id;
        $projectId = $request->project_id;
        $limit = $request->limit ?? 10;
        $offset = $request->offset ?? 0;
        $totaldata = Address::where('project_id', $projectId)->count();
        $data = Address::where('project_id', $projectId)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->offset($offset)
            ->Details()
            ->get();

        return ResponseHelper::send(200, __('api.success'), $data, [
            'total' => $totaldata,
        ]);
    }

    public function createRequest(Request $request) {
        $this->directValidation([
            'request_id' => ['nullable', 'uuid', 'exists:requests,id'],
            'project_id' => ['required', 'uuid', Rule::exists('projects', 'id')],
            'address_id' => ['required', 'uuid', Rule::exists('addresses', 'id')],
            'request_letter' => ['required', 'string'],
            'request_entity' => ['required', 'string'],
            'document_ids' => ['nullable', 'string'],
        ]);

        $userId = $request->user()->id;

        if ($request->filled('request_id')) {
            $req = RequestModel::where('id', $request->request_id)
                ->where('user_id', $userId)
                ->firstOrFail();

            $req->update([
                'project_id' => $request->project_id,
                'address_id' => $request->address_id,
                'request_letter' => $request->request_letter,
            ]);

            // Clean up old related data
            RequestEntity::where('request_id', $req->id)->delete();
            Galleries::where('object_id', $req->id)->where('object_type', 'request')->delete();
        } else {
            $req = RequestModel::create([
                'user_id' => $userId,
                'project_id' => $request->project_id,
                'address_id' => $request->address_id,
                'request_letter' => $request->request_letter,
                'request_unique_number' => genUniqueStr('REQ', 10, 'requests', 'request_unique_number'),
                'current_status' => 'Secretariat Verification',
            ]);
        }

        foreach (json_decode($request->request_entity, true) as $entity) {
            RequestEntity::create([
                'request_id' => $req->id,
                'label' => $entity['label'],
                'quantity' => $entity['quantity'],
                'unit_price' => $entity['unit_price'],
                'total' => $entity['total'],
                'tax_rate' => $entity['tax_rate'],
                'tax_amount' => $entity['tax_amount'],
                'vat_included' => $entity['vat_included'],
                'financial_authority' => $entity['financial_authority'],
            ]);
        }

        if ($request->filled('document_ids')) {
            $fileIds = array_filter(explode(',', $request->document_ids));

            Galleries::whereIn('id', $fileIds)->update([
                'object_id' => $req->id,
                'object_type' => 'request',
            ]);
        }
        return ResponseHelper::send(200, __('api.success'), $req);
    }

    public function deleteRequest(Request $request)
    {
        $this->directValidation([
            'request_ids' => ['required', 'string'],
        ]);

        $userId = $request->user()->id;
        $ids = array_filter(array_map('trim', explode(',', $request->request_ids)));

        $requests = RequestModel::whereIn('id', $ids)
            ->where('user_id', $userId)
            ->get();

        foreach ($requests as $req) {
            // Delete galleries
            $galleries = Galleries::where('object_id', $req->id)
                ->where('object_type', 'request')
                ->get();

            foreach ($galleries as $gallery) {
                if (!empty($gallery->file)) {
                    un_link_file($gallery->file);
                }
                $gallery->delete();
            }

            $req->delete();
        }

        return ResponseHelper::send(200, __('api.success_project_deleted'));
    }

    public function listRequest(Request $request)
    {
        $this->directValidation([
            'project_id' => ['required', 'uuid', Rule::exists('projects', 'id')],
        ]);

        $userId = $request->user()->id;

        $requests = RequestModel::with(['entities', 'address']) // Eager load related data
            ->where('project_id', $request->project_id)
            ->where('user_id', $userId) // Ensure the user owns the request
            ->orderByDesc('created_at')
            ->get();

        $totaldata = $requests->count();
        return ResponseHelper::send(200, __('api.success'), $requests, ['total' => $totaldata]);
    }

    public function viewRequest(Request $request)
    {
        $this->directValidation([
            'request_id' => ['required', 'uuid', Rule::exists('requests', 'id')],
        ]);

        $user = $request->user();

        $requestData = RequestModel::with([
            'address',
            'entities',
            'files',
            'tracks',
            'documents',
        ])
        ->where('id', $request->request_id)
        ->where('user_id', $user->id)
        ->firstOrFail();

        return ResponseHelper::send(200, __('api.success'), $this->formatRequestData($requestData));
    }

    protected function formatRequestData($request)
    {
        return [
            'id' => $request->id,
            'unique_number' => $request->request_unique_number,
            'status' => $request->status,
            'project_id' => $request->project_id,
            'request_letter' => $request->request_letter,
            'address' => optional($request->address)->only(['id', 'country', 'providence', 'city', 'municipality']),
            'entities' => $request->entities->map(function ($entity) {
                return [
                    'label' => $entity->label,
                    'quantity' => $entity->quantity,
                    'unit_price' => (float) $entity->unit_price,
                    'total' => (float) $entity->total,
                    'tax_rate' => (float) $entity->tax_rate,
                    'tax_amount' => (float) $entity->tax_amount,
                    'vat_included' => (float) $entity->vat_included,
                    'financial_authority' => $entity->financial_authority,
                    'status' => $entity->status,
                ];
            }),
            'amount_summary' => $this->calculateTotals($request),
            'tracks' => $request->tracks->map(function ($track) {
                return [
                    'role' => $track->role,
                    'status' => $track->status,
                    'remarks' => $track->remarks,
                    'created_at' => $track->created_at,
                ];
            }),
            'documents' => $request->documents->map(function ($document) {
                return [
                    'file_path' => $document->file_path,
                    'title' => $document->title,
                    'description' => $document->description,
                    'note' => $document->note,
                    'user' => $document->user,
                ];
            }),
            'files' => $request->files->map(function ($file) {
                return [
                    'id' => $file->id,
                    'object_id' => $file->object_id,
                    'object_type' => $file->object_type,
                    'file' => $file->file,
                    'original_name' => $file->original_name,
                    'extension' => $file->extension,
                    'size' => $file->size,
                    'type' => $file->type,
                    'order_by' => $file->order_by,
                ];
            }),
        ];
    }

    protected function calculateTotals($request)
    {
        $entities = $request->entities;

        $totalQuantity = $entities->sum('quantity');
        $totalAmount = $entities->sum('total');
        $totalTax = $entities->sum('tax_amount');
        $vatIncluded = $entities->sum('vat_included');

        return [
            'total_quantity' => $totalQuantity,
            'total_amount' => $totalAmount,
            'total_tax' => $totalTax,
            'vat_included' => $vatIncluded,
        ];
    }
}
