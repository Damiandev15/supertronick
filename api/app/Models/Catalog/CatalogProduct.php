<?php

namespace App\Models\Catalog;

use Illuminate\Database\Eloquent\Model;

class CatalogProduct extends Model
{
    protected $table = 'catalog_products';

    protected $fillable = [
        'product_id',
        'name',
        'category',
        'brand',
        'model',
        'badge',
        'description',
        'specs',
        'image',
        'stock',
        'price',
        'old_price',
        'currency',
        'show_on_landing',
        'show_on_tv',
        'tv_order',
        'state',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'specs' => 'array',
        'stock' => 'integer',
        'price' => 'float',
        'old_price' => 'float',
        'show_on_landing' => 'boolean',
        'show_on_tv' => 'boolean',
        'tv_order' => 'integer',
        'state' => 'integer',
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image) {
            return null;
        }
        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }
        return url('storage/' . ltrim($this->image, '/'));
    }
}
