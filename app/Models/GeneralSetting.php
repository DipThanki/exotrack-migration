<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

class GeneralSetting extends Model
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

    protected $guarded = [];

    // Mutator for file type to return asset URL
    public function getValueAttribute($val)
    {
        return ($this->type == "file" && $val) ? $val : $val;
    }

    public static function defineConstants()
    {
        // $settings = self::where('status', 'active')->get(['unique_name', 'value', 'type']);
        // foreach ($settings as $setting) {
        //     if (!defined($setting->unique_name)) {
        //         define($setting->unique_name, $setting->type === 'file' ? asset($setting->value) : $setting->value);
        //     }
        // }
        try {
            if (app()->runningInConsole() || !\Schema::hasTable('general_settings')) {
                return;
            }

            $settings = self::where('status', 'active')->get(['unique_name', 'value', 'type']);

            foreach ($settings as $setting) {
                if (!defined($setting->unique_name)) {
                    define(
                        $setting->unique_name,
                        $setting->type === 'file' ? $setting->value : $setting->value
                    );
                }
            }
        } catch (\Throwable $e) {
            // Optional: log error or silently ignore during early boot
            // \Log::warning('Failed to define constants: ' . $e->getMessage());
        }
    }
}

