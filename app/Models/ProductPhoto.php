<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProductPhoto extends Model
{
    protected $fillable = ['product_id', 'path', 'thumb', 'sort'];

    protected $attributes = ['sort' => 0];

    protected static function booted(): void
    {
        static::deleted(fn (self $p) => Storage::disk('public')->delete([$p->path, $p->thumb]));
    }
}
