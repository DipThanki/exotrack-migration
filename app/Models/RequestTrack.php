<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestTrack extends Model
{
    protected $fillable = [
        'request_id',
        'user_id',
        'role',
        'status',
        'sub_status',
        'remarks',
        'comment',
        'action_at',
    ];

    public function request() {
        return $this->belongsTo(Request::class);
    }

    public function scopeDetails($query) {
        return $query->select(['id', 'request_id', 'user_id', 'role', 'status', 'sub_status', 'remarks', 'comment', 'action_at', 'created_at']);
    }
}
