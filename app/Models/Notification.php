<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

class Notification extends Model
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
        // Custom fields only - explicitly exclude Laravel notification fields
        'id',
        'user_id',
        'from_user_id',
        'title',
        'message',
        'push_type',
        'read',
        'object_id',
        'object_type',
        'extra',
    ];

    /**
     * Relationship with the user who receives the notification
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relationship with the user who sent the notification
     */
    public function fromUser()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /**
     * Scope for unread notifications
     */
    public function scopeUnread($query)
    {
        return $query->where('read', false);
    }

    /**
     * Scope for read notifications
     */
    public function scopeRead($query)
    {
        return $query->where('read', true);
    }
}
