<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

class RequestEntity extends Model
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

    protected $object_type = 'request_entities';

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'request_id',
        'label',
        'quantity',
        'unit_price',
        'unit',
        'total',
        'tax_rate',
        'tax_amount',
        'vat_included',
        'custom_duties',
        'status',
    ];

    /**
     * The attributes that should be cast to native types.
     */
    protected $casts = [
        'unit_price' => 'decimal:2',
        'total' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'vat_included' => 'decimal:2',
    ];

    /**
     * Available custom duties options
     */
    public static function getCustomDutiesOptions(): array
    {
        return [
            'TVA',
            'Droits de douane',
            'Taxes DGRAD à l\'importation',
            'TVA à l\'importation'
        ];
    }

    /**
     * Get the mapping between roles and their respective custom duties
     * 
     * @return array
     */
    public static function getRoleCustomDutiesMapping(): array
    {
        return [
            'DGDA' => [
                'Droits de douane', // Taxe Dgda à la Douane
            ],
            'DGRAD' => [
                'Taxes DGRAD à l\'importation', // Taxe Dgrad à la Douane
            ],
            'DGI' => [
                'TVA', // TVA
                'TVA à l\'importation', // TVA à l'importation (also managed by DGI)
            ],
        ];
    }

    /**
     * Get the responsible authority/role for a specific custom duty
     * 
     * @param string $customDuty
     * @return string|null
     */
    public static function getResponsibleRole(string $customDuty): ?string
    {
        $mapping = self::getRoleCustomDutiesMapping();
        
        foreach ($mapping as $role => $duties) {
            if (in_array($customDuty, $duties)) {
                return $role;
            }
        }
        
        return null;
    }

    /**
     * Get custom duties that a specific role is responsible for
     * 
     * @param string $role
     * @return array
     */
    public static function getCustomDutiesForRole(string $role): array
    {
        $mapping = self::getRoleCustomDutiesMapping();
        
        return $mapping[strtoupper($role)] ?? $mapping[$role] ?? [];
    }

    public function request() {
        return $this->belongsTo(Request::class, 'request_id', 'id');
    }

    public function scopeDetails($query)
    {
        return $query->select(['id', 'request_id', 'label', 'quantity', 'unit_price', 'unit', 'total', 'tax_rate', 'tax_amount', 'vat_included', 'custom_duties', 'status']);
    }
}
