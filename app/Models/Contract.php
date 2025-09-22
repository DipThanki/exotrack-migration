<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\Galleries;
use Illuminate\Support\Str;

class Contract extends Model
{
    use SoftDeletes, HasUuids;

    // Expose an explicit archived flag in API responses
    protected $appends = ['is_archived'];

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
        'user_id', 'project_id', 'signed_by', 'position', 'currency', 'amount', 'organization', 'place', 'reference', 'name', 'date_of_signing', 'status'
    ];

    public function user() {
        return $this->belongsTo(User::class, 'user_id', 'id')->Details();
    }

    public function requestsData() {
        return $this->hasMany(Request::class, 'contract_id', 'id')->Details();
    }

    public function documents() {
        return $this->hasMany(Galleries::class, 'object_id', 'id')->where('object_type', 'contract')->Details();
    }

    public function all_files() {
        return $this->hasMany(Galleries::class, 'object_id', 'id')->where('object_type', 'contract')->Details();
    }

    public function scopeDetails($query)
    {
        return $query->select(['id', 'project_id', 'user_id', 'signed_by', 'position', 'currency', 'amount', 'organization', 'place', 'reference', 'name', 'date_of_signing', 'status', 'created_at', 'updated_at', 'deleted_at'])->withCount('requestsData');
    }

    public function project(){
        return $this->belongsTo(Project::class, 'project_id', 'id')->with('address');
    }

    public function addresses(){
        return $this->hasMany(Address::class, 'project_id', 'project_id');
    }

    // Computed flag indicating soft-deleted (archived)
    public function getIsArchivedAttribute(): bool
    {
        return !is_null($this->deleted_at);
    }
}
