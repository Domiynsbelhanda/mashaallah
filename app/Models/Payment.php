<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const METHODS = [
        'cash' => 'Espèces',
        'bank' => 'Virement bancaire',
        'mobile' => 'Mobile Money',
        'cheque' => 'Chèque',
        'other' => 'Autre',
    ];

    protected $fillable = ['invoice_id', 'user_id', 'amount', 'paid_at', 'method', 'reference', 'note'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (Payment $p) => $p->user_id ??= auth()->id());
        static::saved(fn (Payment $p) => $p->invoice?->refreshPaymentStatus());
        static::deleted(fn (Payment $p) => $p->invoice?->refreshPaymentStatus());
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
