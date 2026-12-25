<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlaybookSection extends Model
{
    protected $fillable = ['playbook_version_id', 'item', 'body', 'source_url', 'rev'];

    protected $attributes = ['source_url' => null, 'rev' => 1];

    protected $casts = ['rev' => 'integer'];
}
