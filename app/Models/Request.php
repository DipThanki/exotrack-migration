<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class Request extends Model
{
    use HasUuids;

    protected static function boot(){
        parent::boot();
        static::creating(function ($model) {
            if (!$model->getKey()) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    public function getIncrementing(): bool{
        return false;
    }

    public function getKeyType(): string{
        return 'string';
    }

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'project_id',
        'contract_id',
        'address_id',
        'request_letter',
        'request_unique_number',
        'status',
        'current_status',
        'tax_category',
        'sub_status',
    ];

    public function user() {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function project() {
        return $this->belongsTo(Project::class, 'project_id', 'id');
    }

    public function address() {
        return $this->belongsTo(Address::class, 'address_id', 'id');
    }

    /**
     * Get all addresses associated with this request through pivot table
     */
    public function addresses() {
        return $this->belongsToMany(Address::class, 'request_addresses', 'request_id', 'address_id')
                    ->withTimestamps();
    }

    /**
     * Get request addresses pivot records
     */
    public function requestAddresses()
    {
        return $this->hasMany(RequestAddress::class, 'request_id', 'id');
    }

    /**
     * Get address IDs as array from pivot table
     */
    public function getAddressIdsAttribute()
    {
        return $this->addresses()->pluck('id')->toArray();
    }

    public function entities() {
        return $this->hasMany(RequestEntity::class, 'request_id', 'id')->Details();
    }

    public function files() {
        return $this->hasMany(Galleries::class, 'object_id', 'id')->where('object_type', 'request')->Details();
    }

    public function scopeDetails($query)
    {
        return $query->select(['id', 'user_id', 'project_id', 'contract_id', 'address_id', 'request_letter', 'request_unique_number', 'tax_category', 'status', 'current_status', 'created_at'])->withSum('entities as total_amount', \DB::raw('quantity * unit_price'))->with(['entities', 'files']);
    }

    // Accessor to get calculated total amount from entities
    public function getTotalAmountAttribute()
    {
        return $this->entities()->sum(\DB::raw('quantity * unit_price'));
    }

    public function scopeList($query)
    {
        return $query->select(['id', 'user_id', 'project_id', 'contract_id', 'address_id', 'request_letter', 'request_unique_number', 'tax_category', 'status', 'current_status', 'created_at']);
    }
    
    public function scopeWithCalculatedAmounts($query)
    {
        return $query->withSum('entities as total_amount', DB::raw('COALESCE(quantity, 0) * COALESCE(unit_price, 0)'));
    }
    
    public function scopeWithBasicRelations($query)
    {
        return $query->with(['project:id,name,currency', 'user:id,name', 'contract:id,currency']);
    }
    
    public function scopeOptimizedForListing($query)
    {
        return $query->withBasicRelations()->withCalculatedAmounts();
    }

    public function tracks(){
        return $this->hasMany(RequestTrack::class)->Details();
    }

    public function documents(){
        return $this->hasMany(Document::class);
    }

    public function contract(){
        return $this->belongsTo(Contract::class, 'contract_id', 'id');
    }

    public function schedulingSheets()
    {
        return $this->belongsToMany(SchedulingSheet::class, 'scheduling_sheet_requests')
                    ->withTimestamps();
    }

    public function ministerialApprovals()
    {
        return $this->hasMany(RequestMinisterialApproval::class);
    }
    // Get the current sub-status from the latest track record
    public function getCurrentSubStatus()
    {
        // Use eager loaded tracks if available to avoid extra query
        if ($this->relationLoaded('tracks') && $this->tracks->isNotEmpty()) {
            return $this->tracks->first()->sub_status;
        }
        
        // Fallback to database query if tracks not loaded
        $latestTrack = $this->tracks()->orderBy('created_at', 'desc')->first();
        return $latestTrack ? $latestTrack->sub_status : null;
    }

    // Get the color for the current stage based on sub-status
    public function getStageColor()
    {
        $subStatus = $this->getCurrentSubStatus();
        $colors = config('request-flow.status_colors');
        
        // Map sub-status to colors
        switch ($subStatus) {
            case 'reject':
                return $colors['reject'] ?? '#EF4444'; // Red
            case 'request_info':
                return $colors['waiting_info'] ?? '#3B82F6'; // Blue 
            case 'approve':
                return $colors['approve'] ?? '#10B981'; // Green
            default:
                return $colors['pending'] ?? '#F59E0B'; // Amber for pending/default
        }
    }
    
    // Optimized method for getting cached sub-status without extra queries
    public function getCachedSubStatus($cachedTrack = null)
    {
        if ($cachedTrack) {
            return $cachedTrack->sub_status;
        }
        
        // Use eager loaded tracks if available
        if ($this->relationLoaded('tracks') && $this->tracks->isNotEmpty()) {
            return $this->tracks->first()->sub_status;
        }
        
        return $this->sub_status ?? 'pending';
    }
    
    // Optimized method for getting cached stage color without extra queries
    public function getCachedStageColor($cachedTrack = null)
    {
        $subStatus = $this->getCachedSubStatus($cachedTrack);
        $colors = \App\Services\RequestFlowCache::getStatusColors();
        
        // Map sub-status to colors
        switch ($subStatus) {
            case 'reject':
                return $colors['reject'] ?? '#EF4444'; // Red
            case 'request_info':
                return $colors['waiting_info'] ?? '#3B82F6'; // Blue 
            case 'approve':
                return $colors['approve'] ?? '#10B981'; // Green
            default:
                return $colors['pending'] ?? '#F59E0B'; // Amber for pending/default
        }
    }

    // Check if the request is rejected at current stage
    public function isRejectedAtCurrentStage()
    {
        return $this->getCurrentSubStatus() === 'reject';
    }

    // Check if additional info is requested
    public function isInfoRequested()
    {
        return $this->getCurrentSubStatus() === 'request_info';
    }

    // Check if all entities in the request are disabled
    public function hasAllEntitiesDisabled()
    {
        $entities = $this->entities();
        $totalEntities = $entities->count();
        
        if ($totalEntities === 0) {
            return false; // No entities, can't be disabled
        }
        
        $disabledEntities = $entities->where('status', 'disabled')->count();
        
        return $disabledEntities === $totalEntities;
    }

    // Auto-reject request if all entities are disabled
    public function autoRejectIfAllEntitiesDisabled()
    {
        if ($this->hasAllEntitiesDisabled()) {
            $user = auth()->user();
            $previousStatus = $this->current_status;
            
            // Update request status to rejected with appropriate sub-status
            $this->update([
                'current_status' => $previousStatus, // Stay in the same stage
                'sub_status' => 'rejected'
            ]);
            
            // Create tracking record for the auto-rejection
            \App\Models\RequestTrack::create([
                'request_id' => $this->id,
                'user_id' => $user ? $user->id : null,
                'role' => $user ? ($user->getRoleNames()->first() ?? 'System') : 'System',
                'status' => $previousStatus,
                'sub_status' => 'rejected',
                'remarks' => 'Request auto-rejected: All entities have been disabled',
                'comment' => 'System automatically rejected the request because all entities in this request have been marked as disabled.',
                'action_at' => now(),
            ]);
            
            // Create database notification for the applicant
            try {
                if ($this->user) {
                    \App\Models\Notification::create([
                        'user_id' => $this->user->id,
                        'from_user_id' => $user ? $user->id : null,
                        'push_type' => 1,
                        'title' => 'Request Rejected - All Entities Disabled',
                        'message' => "Your request has been rejected because all entities have been marked as disabled",
                        'read' => false,
                        'object_id' => $this->id,
                        'object_type' => 'request',
                        'extra' => json_encode([
                            'previous_status' => $previousStatus,
                            'new_status' => $previousStatus,
                            'sub_status' => 'rejected',
                            'reason' => 'All entities disabled',
                            'request_title' => $this->title ?? 'Request #' . $this->id
                        ])
                    ]);
                }
            } catch (\Exception $e) {
                \Log::error('Failed to create auto-rejection notification: ' . $e->getMessage());
            }
            
            // Send email notification
            try {
                if ($this->user && $this->user->email) {
                    \Mail::to($this->user->email)
                        ->send(new \App\Mail\StageChangeNotification(
                            $this, 
                            $previousStatus, 
                            $previousStatus, 
                            'System automatically rejected the request because all entities have been marked as disabled.'
                        ));
                }
            } catch (\Exception $e) {
                \Log::error('Failed to send auto-rejection email: ' . $e->getMessage());
            }
            
            \Log::info('Request auto-rejected due to all entities being disabled', [
                'request_id' => $this->id,
                'stage' => $previousStatus,
                'user_id' => $user ? $user->id : null
            ]);
            
            return true; // Request was auto-rejected
        }
        
        return false; // Request was not auto-rejected
    }
}
