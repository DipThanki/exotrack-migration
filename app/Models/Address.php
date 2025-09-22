<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

class Address extends Model
{
    use SoftDeletes, HasUuids;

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

    protected $object_type = 'addresses';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'project_id', 'user_id', 'country', 'providence', 'city', 'municipality'
    ];

    public function project() {
        return $this->belongsTo(Project::class, 'project_id', 'id');
    }

    public function user() {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function scopeDetails($query)
    {
        return $query->select(['id', 'user_id', 'project_id', 'country', 'providence', 'city', 'municipality']);
    }
}
