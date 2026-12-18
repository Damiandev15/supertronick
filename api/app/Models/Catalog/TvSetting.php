<?php

namespace App\Models\Catalog;

use Illuminate\Database\Eloquent\Model;

class TvSetting extends Model
{
    protected $table = 'tv_settings';

    protected $fillable = [
        'interval_seconds',
        'title',
        'subtitle',
        'show_stock',
        'show_both_currencies',
        'whatsapp_number',
        'whatsapp_message',
        'brands',
        'faqs',
        'social_links',
        'banners',
        'benefits',
        'payment_methods',
        'about',
        'testimonials',
        'maps_embed_url',
        'combos',
        'gallery',
    ];

    protected $casts = [
        'interval_seconds' => 'integer',
        'show_stock' => 'boolean',
        'show_both_currencies' => 'boolean',
        'brands' => 'array',
        'faqs' => 'array',
        'social_links' => 'array',
        'banners' => 'array',
        'benefits' => 'array',
        'payment_methods' => 'array',
        'about' => 'array',
        'testimonials' => 'array',
        'combos' => 'array',
        'gallery' => 'array',
    ];

    public static function current(): self
    {
        $setting = self::first();
        if (!$setting) {
            $setting = self::create([
                'interval_seconds' => 10,
                'title' => 'Supertronick',
                'subtitle' => 'Elite Sound — Catálogo Destacado',
                'show_stock' => true,
                'show_both_currencies' => true,
            ]);
        }
        return $setting;
    }
}
