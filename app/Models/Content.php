<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

class Content extends Model
{
    use HasUuids;
    protected $keyType = 'string';
    public $incrementing = false;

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

    protected $table = "contents";
    protected $guarded = [];

    protected $fillable = [
        'unique_id',
        'lang',
        'title',
        'slug',
        'content',
    ];

    public function getRouteKeyName(): string
    {
        return 'unique_id';
    }
}
