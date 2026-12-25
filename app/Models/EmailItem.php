<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['email_id', 'kind', 'label', 'url', 'file_path', 'file_mime', 'size'];

    protected $attributes = ['url' => null, 'file_path' => null, 'file_mime' => null, 'size' => 0];
}
