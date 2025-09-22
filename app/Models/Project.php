<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\Galleries;
use Illuminate\Support\Str;

class Project extends Model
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
        'user_id', 'name', 'funded_by', 'reference', 'currency', 'amount', 'begin_date', 'end_date', 'description', 'status'
    ];

    public function user() {
        return $this->belongsTo(User::class, 'user_id', 'id')->Details();
    }

    public function address() {
        return $this->hasMany(Address::class, 'project_id', 'id')->Details();
    }

    public function requests() {
        return $this->hasMany(Request::class, 'project_id', 'id')->Details();
    }

    public function contracts() {
        return $this->hasMany(Contract::class, 'project_id', 'id')->Details();
    }

    public function contract_file() {
        return $this->hasOne(Galleries::class, 'object_id', 'id')->where('object_type', 'project')->Details();
    }

    public function all_files() {
        return $this->hasMany(Galleries::class, 'object_id', 'id')->where('object_type', 'project')->Details();
    }

    public function scopeList($query)
    {
        return $query->select(['id', 'user_id', 'name', 'funded_by', 'reference', 'currency', 'amount', 'begin_date', 'end_date', 'description', 'status', 'created_at', 'deleted_at']);
    }

    public function scopeDetails($query)
    {
        return $query->select(['id', 'user_id', 'name', 'funded_by', 'reference', 'currency', 'amount', 'begin_date', 'end_date', 'description', 'status', 'created_at', 'updated_at', 'deleted_at'])->with('user');
    }
    // Computed flag indicating soft-deleted (archived)
    public function getIsArchivedAttribute(): bool
    {
        return !is_null($this->deleted_at);
    }
}
