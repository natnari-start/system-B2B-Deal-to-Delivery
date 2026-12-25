<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DealPayment extends Model
{
    protected $fillable = ['deal_id', 'label', 'amount', 'due_on'];

    protected $attributes = ['paid' => 0, 'due_on' => null];

    protected $casts = ['amount' => 'integer', 'paid' => 'integer', 'due_on' => 'date'];

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(DealReceipt::class)->orderBy('paid_on')->orderBy('id');
    }

    public function state(): string
    {
        return $this->paid === 0 ? 'wait' : ($this->paid < $this->amount ? 'part' : 'full');
    }
}
