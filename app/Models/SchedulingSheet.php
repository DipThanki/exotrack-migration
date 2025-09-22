<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class SchedulingSheet extends Model
{
    use HasFactory, HasUuids;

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
        'fo_number',
        'prepared_by_user_id',
        'submission_date',
        'processing_status',
        'ministerial_sub_status',
        'request_approvals',
        'total_requests',
        'dgi_total',
        'dgda_total',
        'dgrad_total',
        'total_amount',
        'html_content',
        'pdf_path',
        'is_finalized',
        'notes',
        'notes_added_by_user_id',
        'notes_added_at',
        'validated_by_user_id',
        'validated_by_signature',
        'validated_by_signature_date'
    ];

    protected $casts = [
        'submission_date' => 'datetime',
        'dgi_total' => 'decimal:2',
        'dgda_total' => 'decimal:2',
        'dgrad_total' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'is_finalized' => 'boolean',
    ];

    public function preparedBy()
    {
        return $this->belongsTo(User::class, 'prepared_by_user_id');
    }
    
    public function notesAddedBy()
    {
        return $this->belongsTo(User::class, 'notes_added_by_user_id');
    }
    
    public function validatedBy()
    {
        return $this->belongsTo(User::class, 'validated_by_user_id');
    }

    public function requests()
    {
        return $this->belongsToMany(Request::class, 'scheduling_sheet_requests')
                    ->withTimestamps();
    }

    public function ministerialApprovals()
    {
        return $this->hasMany(RequestMinisterialApproval::class);
    }

    public function generateFONumber()
    {
        $year = now()->year;
        $count = self::whereYear('created_at', $year)->count() + 1;
        return "FO-{$year}-" . str_pad($count, 6, '0', STR_PAD_LEFT);
    }

    public function calculateTotals()
    {
        $requests = $this->requests()->with('entities')->get();
        
        $dgiTotal = 0;
        $dgdaTotal = 0;
        $dgradTotal = 0;

        foreach ($requests as $request) {
            foreach ($request->entities as $entity) {
                // Use tax_amount instead of total amount for custom duties calculation
                $entityTaxAmount = $entity->tax_amount ?: 0;
                
                // Determine which authority to add to based on custom_duties field
                switch ($entity->custom_duties) {
                    case 'TVA':
                    case 'TVA à l\'importation':
                        $dgiTotal += $entityTaxAmount;
                        break;
                    case 'Droits de douane':
                        $dgdaTotal += $entityTaxAmount;
                        break;
                    case 'Taxes DGRAD à l\'importation':
                        $dgradTotal += $entityTaxAmount;
                        break;
                    default:
                        // Fallback to old method for backwards compatibility
                        if ($entity->financial_authority) {
                            switch ($entity->financial_authority) {
                                case 'DGI':
                                    $dgiTotal += $entityTaxAmount ?: ($entity->quantity * $entity->unit_price);
                                    break;
                                case 'DGDA':
                                    $dgdaTotal += $entityTaxAmount ?: ($entity->quantity * $entity->unit_price);
                                    break;
                                case 'DGRAD':
                                    $dgradTotal += $entityTaxAmount ?: ($entity->quantity * $entity->unit_price);
                                    break;
                            }
                        }
                        break;
                }
            }
        }

        $this->update([
            'dgi_total' => $dgiTotal,
            'dgda_total' => $dgdaTotal,
            'dgrad_total' => $dgradTotal,
            'total_amount' => $dgiTotal + $dgdaTotal + $dgradTotal,
            'total_requests' => $requests->count()
        ]);

        return $this;
    }

    public function getPdfUrl()
    {
        $upload_disk = config('constants.upload_type', 's3');

        if (empty($this->pdf_path)) {
            // Handle the case for local environment when $pdf_path is null
            if (app()->environment('local')) {
                return 'No PDF available in local environment';
            }
            return null;
        }

        if ($upload_disk === 's3') {
            return Storage::disk('s3')->url($this->pdf_path);
        } else {
            return asset('storage/' . $this->pdf_path);
        }
    }

    /**
     * Calculate the total amount for CDF currency requests
     */
    public function getCdfAmountAttribute()
    {
        if (!$this->relationLoaded('requests')) {
            $this->load('requests.entities', 'requests.project');
        }

        $cdfAmount = 0;
        
        foreach ($this->requests as $request) {
            if ($request->project && $request->project->currency === 'CDF') {
                foreach ($request->entities as $entity) {
                    if ($entity->status === 'approved') {
                        $cdfAmount += $entity->tax_amount ?: 0;
                    }
                }
            }
        }

        return $cdfAmount;
    }

    /**
     * Calculate the total amount for USD currency requests
     */
    public function getUsdAmountAttribute()
    {
        if (!$this->relationLoaded('requests')) {
            $this->load('requests.entities', 'requests.project');
        }

        $usdAmount = 0;
        
        foreach ($this->requests as $request) {
            if ($request->project && $request->project->currency === 'USD') {
                foreach ($request->entities as $entity) {
                    if ($entity->status === 'approved') {
                        $usdAmount += $entity->tax_amount ?: 0;
                    }
                }
            }
        }

        return $usdAmount;
    }

}
