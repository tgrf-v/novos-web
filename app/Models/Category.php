<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Category extends Model
{
    protected $fillable = [
        'parent_id',
        'name',
        'icon',
        'description',
        'attributes_schema',
        'form_config',
        'base_price',
    ];

    protected function casts(): array
    {
        return [
            'attributes_schema' => 'array',
            'form_config' => 'array',
            'base_price' => 'decimal:2',
        ];
    }

    public function getFormConfigAttribute($value)
    {
        $defaults = [
            'show_team_name' => true,
            'show_nama_artikel' => true,
            'show_detail_sponsor' => true,
        ];

        if (!$value) {
            return $defaults;
        }

        $arr = is_string($value) ? json_decode($value, true) : $value;
        if (is_array($arr)) {
            foreach ($arr as $key => $val) {
                $arr[$key] = filter_var($val, FILTER_VALIDATE_BOOLEAN);
            }
        }
        return array_merge($defaults, is_array($arr) ? $arr : []);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('name');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * ID atribut opsional (bukan required) di semua kategori.
     * Dipakai untuk menampilkan nilai atribut opsional di kolom keterangan daftar_pemain.
     */
    public static function optionalAttributeIds(): array
    {
        $ids = [];
        foreach (self::all() as $cat) {
            foreach ($cat->getEffectiveAttributesSchema() as $attr) {
                $id = $attr['id'] ?? null;
                if ($id && empty($attr['required'])) {
                    $ids[$id] = $id;
                }
            }
        }
        return $ids;
    }

    /**
     * Nama atribut opsional (bukan required) di semua kategori dengan ID-nya sebagai kunci.
     * Dipakai untuk menampilkan nama atribut opsional di kolom keterangan daftar_pemain.
     */
    public static function optionalAttributeNames(): array
    {
        $names = [];
        foreach (self::all() as $cat) {
            foreach ($cat->getEffectiveAttributesSchema() as $attr) {
                $id = $attr['id'] ?? null;
                $name = $attr['name'] ?? null;
                if ($id && $name && empty($attr['required'])) {
                    $names[$id] = $name;
                }
            }
        }
        return $names;
    }

    /**
     * Dapatkan schema atribut efektif (gabungan atribut induk + atribut kategori ini)
     */
    public function getEffectiveAttributesSchema(): array
    {
        $mySchema = $this->attributes_schema ?? [];
        if (!is_array($mySchema)) {
            $mySchema = json_decode($mySchema, true) ?? [];
        }

        if ($this->parent) {
            $parentSchema = $this->parent->attributes_schema ?? [];
            if (!is_array($parentSchema)) {
                $parentSchema = json_decode($parentSchema, true) ?? [];
            }
            $parentFiltered = array_filter($parentSchema, function ($attr) {
                return !isset($attr['apply_to_catalog']) || $attr['apply_to_catalog'] === true;
            });
            $mySchema = array_merge(array_values($parentFiltered), $mySchema);
        }

        return $mySchema;
    }
}
