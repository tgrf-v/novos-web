<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'image',
        'images',
        'min_qty',
        'production_days',
        'is_active',
        'theme_color',
        'kerah',
        'bahan',
        'jenis_potongan',
        'lengan_jahitan',
        'product_attributes',
    ];

    protected function casts(): array
    {
        return [
            'price'              => 'decimal:2',
            'is_active'          => 'boolean',
            'product_attributes' => 'array',
            'images'             => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function getImageAttribute($value)
    {
        if ($value) {
            return $value;
        }
        $images = $this->images;
        if (is_array($images) && !empty($images)) {
            return $images[0];
        }
        return null;
    }

    public function getImageUrlAttribute(): ?string
    {
        $img = $this->image;
        if (!$img) {
            return null;
        }
        if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://') || str_starts_with($img, 'data:')) {
            return $img;
        }
        $clean = ltrim($img, '/');
        if (str_starts_with($clean, 'storage/')) {
            $clean = substr($clean, 8);
        }
        return asset('storage/' . $clean);
    }
}
