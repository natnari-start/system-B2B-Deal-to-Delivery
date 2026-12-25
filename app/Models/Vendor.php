<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** บริษัทเจ้าของแคตตาล็อก คนละเรื่องกับบริษัทลูกค้า (Lead) */
class Vendor extends Model
{
    use InWorkspace;

    protected $fillable = ['workspace_id', 'name', 'about', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
