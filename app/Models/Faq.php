<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

class Faq extends Model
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
    
    protected $table = "faqs";
    protected $guarded = [];

    protected $fillable = [
        'unique_id',
        'lang',
        'title',
        'description',
    ];

    public function getRouteKeyName(): string
    {
        return 'unique_id';
    }

    public function scopeDetails($query)
    {
        return $query->select(['id', 'unique_id', 'lang', 'title', 'description', 'status']);
    }
}
