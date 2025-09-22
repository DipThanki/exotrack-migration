<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

class RequestMinisterialApproval extends Model
{
    use HasUuids;

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (!$model->getKey()) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    public function getIncrementing(): bool
    {
        return false;
    }

    public function getKeyType(): string
    {
        return 'string';
    }

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'request_id',
        'scheduling_sheet_id',
        'reviewer_type',
        'reviewer_user_id',
        'status',
        'rejection_comment',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function request()
    {
        return $this->belongsTo(Request::class);
    }

    public function schedulingSheet()
    {
        return $this->belongsTo(SchedulingSheet::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_user_id');
    }

    // Get display name for reviewer type
    public function getReviewerTypeDisplayAttribute()
    {
        return match($this->reviewer_type) {
            'fiscal_advisor' => 'Fiscal Advisor Review',
            'chief_of_staff' => 'Chief of Staff Review',
            'minister_of_finance' => 'Minister of Finance Review',
            default => $this->reviewer_type
        };
    }

    // Get status color
    public function getStatusColorAttribute()
    {
        return match($this->status) {
            'pending' => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            default => 'gray'
        };
    }
}
