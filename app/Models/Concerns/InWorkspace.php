<?php

namespace App\Models\Concerns;

use App\Models\Workspace;
use App\Services\WorkspaceContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** แถวที่เป็นของพื้นที่ทำงาน ใช้ Model::here() ทุกครั้งที่อ่านจากหน้าจอ */
trait InWorkspace
{
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function scopeHere(Builder $q): void
    {
        $q->where($this->qualifyColumn('workspace_id'), app(WorkspaceContext::class)->id());
    }
}
