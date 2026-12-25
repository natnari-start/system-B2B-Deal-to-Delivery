<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** ชื่อซ้ำกันได้ระหว่างบริษัทเจ้าของ ทุกที่ที่ให้เลือกต้องแสดงชื่อบริษัทกำกับ */
class Product extends Model
{
    use InWorkspace, SoftDeletes;

    protected $fillable = ['workspace_id', 'vendor_id', 'product_category_id', 'name', 'provider', 'price_text', 'detail', 'fit', 'note', 'is_active', 'on_web', 'web_pin', 'web_teaser', 'web_points'];

    protected $attributes = ['on_web' => false, 'web_pin' => false, 'web_teaser' => null, 'web_points' => null];

    protected $casts = ['is_active' => 'boolean', 'on_web' => 'boolean', 'web_pin' => 'boolean'];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ProductPhoto::class)->orderBy('sort')->orderBy('id');
    }

    public function leads(): BelongsToMany
    {
        return $this->belongsToMany(Lead::class, 'lead_product');
    }
}
