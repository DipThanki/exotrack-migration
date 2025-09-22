<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;
    use HasRoles;
    use HasApiTokens;
    use SoftDeletes;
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

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = [];
    
    // Explicitly allow role to be mass assignable
    protected $fillable = [
        'name', 'email', 'password', 'role', 'type', 'first_name', 'last_name', 
        'country_code', 'mobile', 'company_name', 'profile_image', 'status'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            //'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getRoleAttribute($value): ?string
    {
        // Return the role from database column if it exists, otherwise get from Spatie roles
        return $value ?? $this->roles()->pluck('name')->first();
    }

    public function createCustomToken($name = 'API Token', $length = 60)
    {
        // Generate a random token string
        $token = bin2hex(random_bytes($length / 2));

        // Store the token in the database (this is optional, depending on your needs)
        $this->tokens()->create([
            'name' => $name,
            'token' => hash('sha256', $token),
            'abilities' => json_encode(['*']),
        ]);

        return $token; // Return the plain token
    }

    public function getProfileImageAttribute($val)
    {
        return checkFileExist($val, 'default.user');
    }

    public function scopeDetails($query)
    {
        return $query->select(['id', 'first_name', 'last_name', 'name', 'email', 'country_code', 'mobile', 'company_name', 'profile_image', 'status']);
    }

    public function tracks(){
        return $this->hasMany(RequestTrack::class);
    }
    
    public function projects(){
        return $this->hasMany(Project::class, 'user_id', 'id');
    }
    
    public function contracts(){
        return $this->hasMany(Contract::class, 'user_id', 'id');
    }
    
    public function requests(){
        return $this->hasManyThrough(Request::class, Project::class, 'user_id', 'project_id', 'id', 'id');
    }
}
