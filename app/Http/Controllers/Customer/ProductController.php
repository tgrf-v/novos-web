<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with('category')
            ->where('is_active', true)
            ->latest()
            ->get()
            ->map(function ($p) {
                $images = $p->images ?? [];
                if (empty($images)) {
                    $legacy = [];
                    if ($p->image) $legacy[] = $p->image;
                    if ($p->image_belakang) $legacy[] = $p->image_belakang;
                    $images = $legacy;
                }

                $images   = array_values(array_filter(array_map([$this, 'formatImageUrl'], $images)));
                $imgFront = $images[0] ?? null;
                $imgBack  = $images[1] ?? null;

                return [
                    'id'             => $p->id,
                    'name'           => $p->name,
                    'category'       => $p->category?->name ?? 'Katalog',
                    'price'          => $p->price ? (int) $p->price : null,
                    'badge'          => null,
                    'image'          => $imgFront,
                    'image_belakang' => $imgBack,
                    'images'         => $images,
                    'kerah'          => $p->kerah,
                    'bahan'          => $p->bahan,
                    'jenis_potongan' => $p->jenis_potongan,
                    'lengan_jahitan' => $p->lengan_jahitan,
                ];
            });

        $categories = Category::whereNotIn('name', ['Jersey', 'Bawahan', 'Jaket'])
            ->orderBy('name')
            ->get()
            ->map(fn($c) => [
                'slug' => Str::slug($c->name),
                'name' => $c->name,
            ]);

        return view('customer.katalog', compact('products', 'categories'));
    }

    public function show(Product $product)
    {
        abort_if(!$product->is_active, 404);

        $product->load('category');

        $images = $product->images ?? [];
        if (empty($images)) {
            $legacy = [];
            if ($product->image) $legacy[] = $product->image;
            if ($product->image_belakang) $legacy[] = $product->image_belakang;
            $images = $legacy;
        }

        $productImages    = array_values(array_filter(array_map([$this, 'formatImageUrl'], $images)));
        $imageUrl         = $productImages[0] ?? null;
        $imageBelakangUrl = $productImages[1] ?? null;

        $wishlisted = auth()->check()
            ? \App\Models\Wishlist::where('product_id', $product->id)->where('user_id', auth()->id())->exists()
            : false;

        $avgRating   = round((float) (\App\Models\ProductRating::where('product_id', $product->id)->avg('rating') ?? 0), 1);
        $ratingCount = \App\Models\ProductRating::where('product_id', $product->id)->count();
        $userRating  = auth()->check()
            ? (int) (\App\Models\ProductRating::where('product_id', $product->id)->where('user_id', auth()->id())->value('rating') ?? 0)
            : 0;

        $reviews = \App\Models\ProductRating::with('user:id,name')
            ->where('product_id', $product->id)
            ->latest()
            ->take(20)
            ->get()
            ->map(fn($r) => [
                'user'    => $r->user?->name ?? 'Anonim',
                'rating'  => (int) $r->rating,
                'comment' => $r->comment ?? '',
                'date'    => $r->created_at->diffForHumans(),
            ]);

        $minQty = $product->min_qty ?? 1;

        $referensiUkuranMap = [
            'REGULER'         => '/images/referensi-ukuran/REGCUT-NVS-2026.png',
            'SLIMFIT CEWE'    => '/images/referensi-ukuran/WMNSLMCUT-NVS-2026.png',
            'OVERSIZE'        => '/images/referensi-ukuran/OVRCUT-NVS-2026.png',
            'TUNIK'           => '/images/referensi-ukuran/TUNIKCUT-NVS-2026.png',
            'SLIM FIT UNISEX' => '/images/referensi-ukuran/UNISEXSLMCUT-NVS-2026.png',
            'BOXY CUT'        => '/images/referensi-ukuran/BOXYCUT-NVS-2026.png',
            'KIDS'            => '/images/referensi-ukuran/KIDSCUT-NVS-2026.png',
        ];

        $attributesSchema = [];
        if ($product->category) {
            $cat = $product->category;
            $mySchema = $cat->attributes_schema ? (is_string($cat->attributes_schema) ? json_decode($cat->attributes_schema, true) : $cat->attributes_schema) : [];
            
            if ($cat->parent) {
                $parentSchema = $cat->parent->attributes_schema ? (is_string($cat->parent->attributes_schema) ? json_decode($cat->parent->attributes_schema, true) : $cat->parent->attributes_schema) : [];
                $parentFiltered = array_filter($parentSchema, function($attr) {
                    return !isset($attr['apply_to_catalog']) || $attr['apply_to_catalog'] === true;
                });
                $mySchema = array_merge(array_values($parentFiltered), $mySchema);
            }

            if (is_array($mySchema)) {
                foreach ($mySchema as $attr) {
                    $attributesSchema[$attr['id']] = $attr;
                }
            }
        }

        // Cari "potongan" di product_attributes jika ada
        $jenisPotongan = $product->jenis_potongan;
        if (is_array($product->product_attributes)) {
            foreach ($product->product_attributes as $attrId => $attrValue) {
                if (isset($attributesSchema[$attrId]) && strtolower($attributesSchema[$attrId]['name']) === 'jenis potongan') {
                    $jenisPotongan = $attrValue;
                    break;
                }
            }
        }

        $referensiUkuranUrl = isset($referensiUkuranMap[$jenisPotongan])
            ? asset($referensiUkuranMap[$jenisPotongan])
            : asset('/images/referensi-ukuran/REGCUT-NVS-2026.png');

        $fullStars  = (int) floor($avgRating);
        $halfStar   = ($avgRating - $fullStars) >= 0.5;
        $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);

        return view('customer.produk-detail', compact(
            'product', 'imageUrl', 'imageBelakangUrl', 'productImages',
            'minQty', 'wishlisted', 'avgRating', 'ratingCount', 'userRating', 'reviews',
            'fullStars', 'halfStar', 'emptyStars', 'referensiUkuranUrl', 'attributesSchema'
        ));
    }

    private function formatImageUrl(?string $img): ?string
    {
        if (empty($img)) {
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
