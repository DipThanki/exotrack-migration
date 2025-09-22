<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

class Galleries extends Model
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

    protected $table = 'galleries';

    protected $fillable = ['user_id', 'object_id', 'object_type', 'file', 'original_name', 'extension', 'size', 'type', 'order_by'];

    protected $keyType = 'string';
    public $incrementing = false;

    public function object() {
        return $this->belongsTo($object_type::class, 'object_id');
    }

    // public function getFileAttribute($val)
    // {
    //     return checkFileExist($val, 'default.user');
    // }

    public function getFileAttribute($val)
    {
        $default = config('constants.default.user');

        if (!$val) {
            return $default;
        }

        $cloudfront = config('filesystems.s3.cloudfront_url'); // or env('AWS_CLOUDFRONT_URL')
        return checkFileExist($cloudfront . '/' . ltrim($val, '/'));
    }


    public function scopeDetails($query)
    {
        return $query->select(['id', 'user_id', 'object_id', 'object_type', 'file', 'original_name', 'extension', 'size', 'type', 'order_by']);
    }
}
