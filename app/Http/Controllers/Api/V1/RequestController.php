<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\Address;
use App\Models\Contract;
use App\Models\Galleries;
use App\Models\Notification;
use App\Models\User;
use App\Models\Request as RequestModel;
use App\Models\RequestEntity;
use App\Models\RequestAddress;
use App\Models\RequestTrack;
use Illuminate\Validation\Rule;

class RequestController extends ResponseController
{
    public function create(Request $request) {
        // Support both old (address_id) and new (address_ids) format for backward compatibility
        if ($request->has('address_id') && !$request->has('address_ids')) {
            // Convert single address_id to address_ids array
            $addressId = $request->address_id;
            if (is_string($addressId) && strpos($addressId, ',') !== false) {
                // Handle comma-separated string (old format)
                $request->merge([
                    'address_ids' => array_filter(array_map('trim', explode(',', $addressId)))
                ]);
            } else {
                // Single address ID
                $request->merge(['address_ids' => [$addressId]]);
            }
        } elseif ($request->has('address_ids') && is_string($request->address_ids)) {
            // Handle address_ids sent as string (convert to array)
            $addressIds = $request->address_ids;
            if (strpos($addressIds, ',') !== false) {
                // Comma-separated string
                $request->merge([
                    'address_ids' => array_filter(array_map('trim', explode(',', $addressIds)))
                ]);
            } else {
                // Single address ID as string
                $request->merge(['address_ids' => [$addressIds]]);
            }
        }
        
        $this->directValidation([
            'request_id' => ['nullable', 'uuid', 'exists:requests,id'],
            'project_id' => ['required', 'uuid', Rule::exists('projects', 'id')],
            'contract_id' => ['required', 'uuid', Rule::exists('contracts', 'id')],
            'address_ids' => ['required', 'array', 'min:1'],
            'address_ids.*' => ['required', 'uuid', Rule::exists('addresses', 'id')],
            'request_letter' => ['required', 'string'],
            'request_entity' => ['required', 'string'],
            'document_ids' => ['nullable', 'string'],
        ]);

        $userId = $request->user()->id;
        $addressIds = $request->address_ids;
        
        // Get contract to check amount limits
        $contract = Contract::findOrFail($request->contract_id);
        
        // Calculate the total amount of this request's entities (without tax)
        $newEntities = json_decode($request->request_entity, true);
        $thisRequestTotal = array_sum(array_column($newEntities, 'total'));
        
        // Calculate existing requests total for this contract
        $existingRequestsTotal = RequestEntity::whereHas('request', function ($q) use ($request) {
            $q->where('contract_id', $request->contract_id);
        });
        
        // If updating existing request, exclude its entities from the calculation
        if ($request->filled('request_id')) {
            $existingRequestsTotal = $existingRequestsTotal->whereHas('request', function ($q) use ($request) {
                $q->where('contract_id', $request->contract_id)
                  ->where('id', '!=', $request->request_id);
            });
        }
        
        $existingRequestsTotal = $existingRequestsTotal->sum('total');
        $newTotalWithThisRequest = $existingRequestsTotal + $thisRequestTotal;
        
        // Validate that total requests amount doesn't exceed contract amount
        if ($newTotalWithThisRequest > $contract->amount) {
            $remainingAmount = $contract->amount - $existingRequestsTotal;
            return ResponseHelper::send(422, 'Request amount validation failed. The total amount of all requests (' . number_format($newTotalWithThisRequest, 2) . ') would exceed the contract amount (' . number_format($contract->amount, 2) . '). Maximum allowed for this request: ' . number_format($remainingAmount, 2));
        }

        if ($request->filled('request_id')) {
            // Update existing request
            $req = RequestModel::where('id', $request->request_id)
                ->where('user_id', $userId)
                ->firstOrFail();

            $req->update([
                'project_id' => $request->project_id,
                'contract_id' => $request->contract_id,
                'request_letter' => $request->request_letter,
                'tax_category' => $request->tax_category ?? null,
            ]);

            // Sync addresses in pivot table
            $req->addresses()->sync($addressIds);

            // Handle RequestEntities - only update if there are actual changes
            $existingEntities = $req->entities()->get();
            $newEntities = json_decode($request->request_entity, true);
            
            // Compare existing and new entities to detect changes
            $entitiesChanged = $this->detectEntityChanges($existingEntities, $newEntities);
            
            if ($entitiesChanged) {
                // Only delete and recreate if there are actual changes
                RequestEntity::where('request_id', $req->id)->delete();
            }
            
            // Handle Galleries - only update if document_ids changed
            if ($request->filled('document_ids')) {
                // $existingFileIds = Galleries::where('object_id', $req->id)
                //     ->where('object_type', 'request')
                //     ->pluck('id')
                //     ->toArray();
                    
                // $newFileIds = array_filter(explode(',', $request->document_ids));
                
                // // Only delete galleries if the file IDs have actually changed
                // sort($existingFileIds);
                // sort($newFileIds);
                // if ($existingFileIds !== $newFileIds) {
                //     //Galleries::where('object_id', $req->id)->where('object_type', 'request')->delete();
                // }
            }
        } else {
            // Create new request (keep address_id null or use first address for backward compatibility)
            $req = RequestModel::create([
                'user_id' => $userId,
                'project_id' => $request->project_id,
                'contract_id' => $request->contract_id,
                'address_id' => $addressIds[0] ?? null, // First address for backward compatibility
                'request_letter' => $request->request_letter,
                'tax_category' => $request->tax_category ?? null,
                'request_unique_number' => genUniqueStr('REQ', 10, 'requests', 'request_unique_number'),
                'current_status' => 'Secretariat Review',
            ]);

            // Attach addresses to pivot table
            if ($req) {
                $req->addresses()->attach($addressIds);
                
                // Create initial track record for applicant
                RequestTrack::create([
                    'request_id' => $req->id,
                    'user_id' => $userId,
                    'role' => 'Applicant',
                    'status' => 'Application Submission',
                    'remarks' => 'Demande soumise à l\'examen du Secrétariat',
                    'comment' => '',
                    'action_at' => $req->created_at,
                ]);

                // Immediately record entry into Secretariat Review to reflect current_status on creation
                RequestTrack::create([
                    'request_id' => $req->id,
                    'user_id' => $userId,
                    'role' => 'Applicant',
                    'status' => 'Secretariat Review',
                    'sub_status' => 'in_progress',
                    'remarks' => 'Request entered Secretariat Review after submission',
                    'comment' => '',
                    'action_at' => now(),
                ]);
                
                // Send notifications to admins
                $admins = User::where('type', 'admin')->pluck('id');

                foreach ($admins as $adminId) {
                    Notification::create([
                        'user_id'      => $adminId,
                        'from_user_id' => $userId,
                        'push_type'    => 2,
                        'title'        => 'Nouvelle demande créée',
                        'message'      => 'Une nouvelle demande a été ajoutée.',
                        'object_id'    => $req->id,
                        'object_type'  => 'request',
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                }
            }
        }

        // Only create/recreate entities if there are changes (for updates) or if it's a new request
        $shouldCreateEntities = !$request->filled('request_id') || (isset($entitiesChanged) && $entitiesChanged);
        
        if ($shouldCreateEntities) {
            foreach (json_decode($request->request_entity, true) as $entity) {
                // Validate custom_duties if provided
                if (isset($entity['custom_duties']) && !in_array($entity['custom_duties'], \App\Models\RequestEntity::getCustomDutiesOptions())) {
                    return ResponseHelper::send(422, 'Invalid custom duties value: ' . $entity['custom_duties']);
                }
                
                RequestEntity::create([
                    'request_id' => $req->id,
                    'label' => $entity['label'],
                    'quantity' => $entity['quantity'],
                    'unit_price' => $entity['unit_price'],
                    'unit' => $entity['unit'] ?? null,
                    'total' => $entity['total'],
                    'tax_rate' => $entity['tax_rate'],
                    'tax_amount' => $entity['tax_amount'],
                    'vat_included' => $entity['vat_included'],
                    'custom_duties' => $entity['custom_duties'] ?? null,
                ]);
            }
        }

        if ($request->filled('document_ids')) {
            $fileIds = array_filter(explode(',', $request->document_ids));

            Galleries::whereIn('id', $fileIds)->update([
                'object_id' => $req->id,
                'object_type' => 'request',
            ]);
        }

        // Notify Secretariats + Admin on new request (email + Filament) and Applicant via email
        try {
            $recipients = collect();
            foreach (['Secretariat', 'Admin', 'Super Admin'] as $roleName) {
                try { $recipients = $recipients->merge(\App\Models\User::role($roleName)->get()); } catch (\Exception $e) {}
            }
            $recipients = $recipients->unique('id');
            $subject = 'Nouvelle demande à examiner';
            $message = "Une nouvelle demande d'exonération fiscale a été soumise et nécessite votre examen.";
            if ($recipients->isNotEmpty()) {
                \App\Services\NotificationService::sendRequestNotification('new_request_received', $subject, $message, $req, $request->user(), $recipients->all());
                \App\Services\EmailNotificationService::broadcast($recipients, $req, $subject, $message);
            }
            if ($req->user) {
                \App\Services\EmailNotificationService::broadcast([$req->user], $req, 'Confirmation de réception de votre demande', "Votre demande d'exonération fiscale a été reçue et est en cours de traitement.");
            }
        } catch (\Exception $e) {
            \Log::error('Failed to notify on request creation', ['error' => $e->getMessage(), 'request_id' => $req->id]);
        }

        // Return success response. Include UUID only when a new request is created to avoid changing update responses.
        if (!$request->filled('request_id')) {
            return ResponseHelper::send(200, __('api.success'), ['id' => $req->id]);
        }
        // For updates, preserve previous behavior (empty 200 response)
        return response('', 200);
    }

    // Bust caches impacted by request write
    public function delete(Request $request)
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

    public function list(Request $request)
    {
        $userId = $request->user()->id;
        $limit = $request->limit ?? 10;
        $offset = $request->offset ?? 0;
        $search = $request->search ?? '';
        $startDate = $request->start_date ?? null;
        $endDate = $request->end_date ?? null;
        $stage = $request->stage ?? '';

        $this->directValidation([
            //'contract_id' => ['required', 'uuid', Rule::exists('contracts', 'id')],
        ]);

        $requests = RequestModel::with(['entities', 'address', 'contract:id,amount']); // Optimize: Load only required contract fields
        if (!empty($request->contract_id)) {
            $requests->where('contract_id', $request->contract_id);
        } else {
            $requests->where('user_id', $userId);
        } 

        if (!empty($search)) {
            $requests->where(function ($q) use ($search) {
                $q->where('request_unique_number', 'like', "%{$search}%")
                ->orWhere('id', 'like', "%{$search}%")
                ->orWhere('request_letter', 'like', "%{$search}%")
                ->orWhere('unique_id', 'like', "%{$search}%")
                ->orWhere('current_status', 'like', "%{$search}%");
            });
        }

        if (!empty($startDate)) {
            $requests->whereDate('created_at', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $requests->whereDate('created_at', '<=', $endDate);
        }
        
        // Apply stage filter
        if (!empty($stage)) {
            $requests->where('current_status', 'like', "%{$stage}%");
        }

        $totaldata = $requests->count();
        $requests = $requests
            ->orderByDesc('created_at')
            ->limit($limit)
            ->offset($offset)
            ->get();

        // Optimize: Use eager loaded contract data instead of new query
        foreach ($requests as $key => $request_info) {
            $requests[$key]['amount'] = $request_info->contract ? $request_info->contract->amount : 0;
            $requests[$key]['total_amount'] = $request_info->entities ? $request_info->entities->sum('total') : 0;
        }

        return ResponseHelper::send(200, __('api.success'), $requests, [
            'total' => $totaldata,
        ]);
    }

    public function view(Request $request)
    {
        $this->directValidation([
            'request_id' => ['required', 'uuid', Rule::exists('requests', 'id')],
        ]);

        $user = $request->user();

        $requestData = RequestModel::with([
            'address',
            'addresses', // Load addresses from pivot table
            'entities',
            'files',
            'tracks',
            'documents',
            'contract',
            'project', // Load project relationship
        ])
        ->where('id', $request->request_id)
        ->firstOrFail();

        return ResponseHelper::send(200, __('api.success'), $this->formatRequestData($requestData));
    }

    protected function formatRequestData($request)
    {
        // Compute last completed/approved stage from tracks
        $lastCompletedStage = null;
        if ($request->relationLoaded('tracks') && $request->tracks) {
            $lastCompletedTrack = $request->tracks
                ->filter(function ($t) {
                    $sub = strtolower((string) $t->sub_status);
                    return in_array($sub, ['completed', 'approve', 'approved']);
                })
                ->sortByDesc('created_at')
                ->first();
            $lastCompletedStage = $lastCompletedTrack ? $lastCompletedTrack->status : null;
        }

        return [
            'id' => $request->id,
            'unique_number' => $request->request_unique_number,
            'status' => $request->status,
            'sub_status' => $request->sub_status,
            'last_completed_stage' => $lastCompletedStage,
            'project_id' => $request->project_id,
            'project_name' => $request->project ? $request->project->name : null,
            'project_amount' => $request->project ? (float) $request->project->amount : null,
            'contract_id' => $request->contract_id,
            'contract_name' => $request->contract ? $request->contract->name : null,
            'contract_amount' => $request->contract ? (float) $request->contract->amount : null,
            'request_letter' => $request->request_letter,
            'tax_category' => $request->tax_category ?? null,
            'address' => optional($request->address)->only(['id', 'country', 'providence', 'city', 'municipality']),
            'addresses' => $request->addresses->map(function ($address) {
                return $address->only(['id', 'country', 'providence', 'city', 'municipality']);
            }),
            'address_ids' => $request->addresses->pluck('id'),
            'entities' => $request->entities->map(function ($entity) {
                return [
                    'label' => $entity->label,
                    'quantity' => $entity->quantity,
                    'unit_price' => (float) $entity->unit_price,
                    'unit' => $entity->unit ?? '',
                    'total' => (float) $entity->total,
                    'tax_rate' => (float) $entity->tax_rate,
                    'tax_amount' => (float) $entity->tax_amount,
                    'vat_included' => (float) $entity->vat_included,
                    'custom_duties' => $entity->custom_duties,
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
                    'comment' => $track->sub_status === 'request_info' ? $track->comment : '',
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
            'contract_currency' => $request->contract->currency,
            'total_quantity' => $totalQuantity,
            'total_amount' => $totalAmount,
            'total_tax' => $totalTax,
            'vat_included' => $vatIncluded,
        ];
    }

    /**
     * Detect if there are changes between existing and new entities
     * 
     * @param \Illuminate\Database\Eloquent\Collection $existingEntities
     * @param array $newEntities
     * @return bool
     */
    protected function detectEntityChanges($existingEntities, $newEntities)
    {
        // If count is different, there are changes
        if ($existingEntities->count() !== count($newEntities)) {
            return true;
        }

        // Convert existing entities to comparable format
        $existingData = $existingEntities->map(function ($entity) {
            return [
                'label' => $entity->label,
                'quantity' => (string) $entity->quantity,
                'unit_price' => (string) $entity->unit_price,
                'unit' => $entity->unit ?? '',
                'total' => (string) $entity->total,
                'tax_rate' => (string) $entity->tax_rate,
                'tax_amount' => (string) $entity->tax_amount,
                'vat_included' => (string) $entity->vat_included,
                'custom_duties' => $entity->custom_duties,
            ];
        })->sortBy('label')->values()->toArray();

        // Convert new entities to comparable format and sort by label
        $newData = collect($newEntities)->map(function ($entity) {
            return [
                'label' => $entity['label'],
                'quantity' => (string) $entity['quantity'],
                'unit_price' => (string) $entity['unit_price'],
                'unit' => $entity['unit'] ?? '',
                'total' => (string) $entity['total'],
                'tax_rate' => (string) $entity['tax_rate'],
                'tax_amount' => (string) $entity['tax_amount'],
                'vat_included' => (string) $entity['vat_included'],
                'custom_duties' => $entity['custom_duties'] ?? null,
            ];
        })->sortBy('label')->values()->toArray();

        // Compare the arrays
        return $existingData !== $newData;
    }
}
