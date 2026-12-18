<?php

namespace App\Models\Config;

use Illuminate\Database\Eloquent\Model;

class CurrencySetting extends Model
{
    protected $table = 'currency_settings';

    protected $fillable = [
        'base_currency',
        'secondary_currency',
        'bcv_rate',
        'manual_rate',
        'auto_bcv',
        'last_synced_at',
        'updated_by',
    ];

    protected $casts = [
        'bcv_rate' => 'float',
        'manual_rate' => 'float',
        'auto_bcv' => 'boolean',
        'last_synced_at' => 'datetime',
    ];

    public static function current(): self
    {
        $setting = self::first();
        if (!$setting) {
            $setting = self::create([
                'base_currency' => 'USD',
                'secondary_currency' => 'VES',
                'bcv_rate' => 1,
                'auto_bcv' => true,
            ]);
        }
        return $setting;
    }

    public function effectiveRate(): float
    {
        if (!$this->auto_bcv && $this->manual_rate && $this->manual_rate > 0) {
            return (float) $this->manual_rate;
        }
        return (float) ($this->bcv_rate > 0 ? $this->bcv_rate : 1);
    }
}
