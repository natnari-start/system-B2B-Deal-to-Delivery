<?php

namespace App\Models;

use App\Models\Concerns\InWorkspace;
use Illuminate\Database\Eloquent\Model;

class Industry extends Model
{
    use InWorkspace;

    protected $table = 'industries';

    protected $fillable = ['workspace_id', 'name'];
}
