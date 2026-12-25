<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use Illuminate\Database\Eloquent\Model;

class ProductCategory extends Model
{
    use InWorkspace;

    public function products(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Product::class);
    }

    protected $table = 'product_categories';

    protected $fillable = ['workspace_id', 'name'];
}
