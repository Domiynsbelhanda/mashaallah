<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Relevé « Factures non payées » envoyé à un client (snapshot des factures au moment de l'édition). */
class Statement extends Model
{
    protected $fillable = [
        'number', 'company_id', 'department_id', 'user_id', 'statement_date', 'currency', 'lines',
        'total_invoices', 'total_advances', 'total', 'intro', 'closing', 'signatory',
    ];

    protected function casts(): array
    {
        return [
            'statement_date' => 'date',
            'lines' => 'array',
            'total_invoices' => 'decimal:2',
            'total_advances' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Statement $s) {
            $s->number = $s->number ?: static::nextNumber();
            $s->user_id ??= auth()->id();
        });
    }

    public static function nextNumber(): int
    {
        return max((int) static::max('number'), (int) Setting::get('statement_last_number', 0)) + 1;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(CompanyDepartment::class, 'department_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class)->latest();
    }

    public function getLabelAttribute(): string
    {
        return 'Factures non payées N°'.str_pad((string) $this->number, 3, '0', STR_PAD_LEFT);
    }

    public function money(float|string|null $amount): string
    {
        return number_format((float) $amount, 2, ',', ' ').' '.$this->currency;
    }

    /** Build the lines of the outstanding invoices of a company (optionally one department). */
    public static function buildLines(Company $company, ?int $departmentId, string $currency, ?array $invoiceIds = null): array
    {
        return Invoice::query()->outstanding()
            ->where('company_id', $company->id)
            ->where('currency', $currency)
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
            ->when($invoiceIds !== null, fn ($query) => $query->whereIn('id', $invoiceIds))
            ->orderBy('issue_date')->orderBy('number')
            ->get()
            ->map(fn (Invoice $i) => [
                'invoice_id' => $i->id,
                'number' => $i->number,
                'dgi_number' => $i->dgi_number,
                'date' => $i->issue_date?->toDateString(),
                'is_advance' => (bool) $i->is_advance,
                'order_number' => $i->order_number,
                'total' => (float) $i->total,
                'paid' => (float) $i->amount_paid,
                'amount' => $i->balance,
                'payment_status' => $i->payment_status,
            ])->values()->all();
    }

    public function fillTotalsFromLines(): static
    {
        $lines = collect($this->lines);
        $this->total_advances = round($lines->where('is_advance', true)->sum('amount'), 2);
        $this->total_invoices = round($lines->where('is_advance', false)->sum('amount'), 2);
        $this->total = round($this->total_invoices + $this->total_advances, 2);

        return $this;
    }
}
