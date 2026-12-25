<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    use InWorkspace;

    protected $table = 'tags';

    protected $fillable = ['workspace_id', 'name'];
}
