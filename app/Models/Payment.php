<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public $timestamps = false;

    protected $fillable = ['expense_id', 'method', 'reference', 'paid_at', 'recorded_by', 'evidence_path'];

    protected function casts(): array
    {
        return ['method' => PaymentMethod::class, 'paid_at' => 'date', 'evidence_path' => 'array'];
    }

    public function evidence(): array
    {
        return $this->evidence_path ?? [];
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
