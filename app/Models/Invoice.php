<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPE_INVOICE = 'invoice';
    public const TYPE_PROFORMA = 'proforma';

    public const INVOICE_STATUSES = [
        'draft' => 'Brouillon',
        'issued' => 'Émise',
        'cancelled' => 'Annulée',
    ];

    public const PROFORMA_STATUSES = [
        'draft' => 'Brouillon',
        'sent' => 'Envoyée',
        'accepted' => 'Acceptée',
        'rejected' => 'Refusée',
        'converted' => 'Convertie en facture',
    ];

    public const PAYMENT_STATUSES = [
        'unpaid' => 'Non payée',
        'partial' => 'Partiellement payée',
        'paid' => 'Payée',
    ];

    public const CURRENCIES = [
        'USD' => 'USD – Dollar américain',
        'CDF' => 'CDF – Franc congolais',
    ];

    protected $fillable = [
        'type', 'is_advance', 'number', 'order_number', 'company_id', 'department_id', 'proforma_id', 'user_id', 'issue_date', 'due_date', 'status', 'payment_status',
        'currency', 'object', 'subtotal', 'discount', 'tax_rate', 'tax_amount', 'total', 'amount_paid',
        'notes', 'terms', 'dgi_number', 'dgi_file', 'dgi_attached_at', 'issued_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'is_advance' => 'boolean',
            'issue_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'dgi_attached_at' => 'datetime',
            'issued_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice) {
            $invoice->type ??= self::TYPE_INVOICE;
            $invoice->number = $invoice->number ?: static::nextNumber($invoice->type);
            $invoice->user_id ??= auth()->id();
        });

        static::saving(function (Invoice $invoice) {
            foreach (['subtotal', 'discount', 'tax_rate', 'tax_amount', 'total', 'amount_paid'] as $field) {
                $invoice->{$field} ??= 0;
            }
        });
    }

    /* ---------- Relations ---------- */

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

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('paid_at');
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class)->latest();
    }

    public function proforma(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'proforma_id');
    }

    public function convertedInvoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'proforma_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /* ---------- Scopes ---------- */

    public function scopeInvoices(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_INVOICE);
    }

    public function scopeProformas(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_PROFORMA);
    }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->invoices()->where('status', 'issued')->where('payment_status', '!=', 'paid');
    }

    /* ---------- Helpers ---------- */

    public static function nextNumber(string $type): string
    {
        $prefix = ($type === self::TYPE_PROFORMA ? 'PRO' : 'FAC').'-'.now()->format('Y').'-';

        $last = static::withTrashed()->where('number', 'like', $prefix.'%')->orderByDesc('number')->value('number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function isProforma(): bool
    {
        return $this->type === self::TYPE_PROFORMA;
    }

    public function isEditable(): bool
    {
        return $this->isProforma()
            ? ! in_array($this->status, ['converted'])
            : $this->status === 'draft';
    }

    public function getBalanceAttribute(): float
    {
        return round((float) $this->total - (float) $this->amount_paid, 2);
    }

    public function getIsOverdueAttribute(): bool
    {
        return ! $this->isProforma() && $this->status === 'issued' && $this->payment_status !== 'paid'
            && $this->due_date && $this->due_date->isPast();
    }

    public function getDocumentLabelAttribute(): string
    {
        return $this->isProforma() ? 'Facture proforma' : ($this->is_advance ? 'Facture d\'avance' : 'Facture');
    }

    /* ---------- Destinataire : département s'il est renseigné, sinon l'entreprise ---------- */

    public function getRecipientNameAttribute(): ?string
    {
        return $this->department?->contact_name ?: $this->company?->contact_name;
    }

    public function getRecipientPositionAttribute(): ?string
    {
        return $this->department?->contact_name ? $this->department->contact_position : $this->company?->contact_position;
    }

    public function getRecipientEmailAttribute(): ?string
    {
        return $this->department?->email ?: $this->company?->recipient_email;
    }

    public function getRecipientCcAttribute(): ?string
    {
        if ($this->department?->cc_emails) {
            return $this->department->cc_emails;
        }
        $contact = $this->company?->contact_email;

        return $contact && $contact !== $this->recipient_email ? $contact : null;
    }

    public function getRecipientPhoneAttribute(): ?string
    {
        return $this->department?->phone ?: $this->company?->phone;
    }

    public function getRecipientAddressAttribute(): ?string
    {
        return $this->department?->address ?: $this->company?->full_address;
    }

    public function getStatusLabelAttribute(): string
    {
        $statuses = $this->isProforma() ? self::PROFORMA_STATUSES : self::INVOICE_STATUSES;

        return $statuses[$this->status] ?? $this->status;
    }

    public function money(float|string|null $amount): string
    {
        return number_format((float) $amount, 2, ',', ' ').' '.$this->currency;
    }

    /** Recompute totals from items. */
    public function recalculate(): static
    {
        $this->loadMissing('items');

        foreach ($this->items as $item) {
            $lineTotal = round((float) $item->quantity * (float) $item->unit_price, 2);
            if ((float) $item->total !== $lineTotal) {
                $item->forceFill(['total' => $lineTotal])->saveQuietly();
            }
        }

        $subtotal = round($this->items->sum(fn ($i) => (float) $i->quantity * (float) $i->unit_price), 2);
        $base = max(0, $subtotal - (float) $this->discount);
        $tax = round($base * (float) $this->tax_rate / 100, 2);

        $this->forceFill([
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'total' => round($base + $tax, 2),
        ])->saveQuietly();

        $this->refreshPaymentStatus();

        return $this;
    }

    public function refreshPaymentStatus(): void
    {
        $paid = round((float) $this->payments()->sum('amount'), 2);
        $status = match (true) {
            $paid <= 0 => 'unpaid',
            $paid + 0.009 >= (float) $this->total && (float) $this->total > 0 => 'paid',
            default => 'partial',
        };

        $this->forceFill(['amount_paid' => $paid, 'payment_status' => $status])->saveQuietly();
    }

    /** Validate a draft invoice: lock it and deduct the stock. */
    public function issue(): void
    {
        if ($this->isProforma() || $this->status !== 'draft') {
            throw new RuntimeException('Seule une facture en brouillon peut être validée.');
        }

        DB::transaction(function () {
            $this->load('items.product');

            if ($this->items->isEmpty()) {
                throw new RuntimeException('La facture ne contient aucune ligne.');
            }

            // Check all quantities first (grouped by product) so nothing is half-deducted.
            $this->items->whereNotNull('product_id')->groupBy('product_id')->each(function ($items) {
                $product = $items->first()->product;
                $needed = $items->sum(fn ($i) => (float) $i->quantity);
                if ($product && $needed > (float) $product->quantity) {
                    throw new RuntimeException("Stock insuffisant pour « {$product->name} » : disponible {$product->quantity} {$product->unit}, requis {$needed}.");
                }
            });

            foreach ($this->items as $item) {
                $item->product?->moveStock('out', (float) $item->quantity, 'Facture '.$this->number, $this);
            }

            $this->recalculate();
            $this->forceFill(['status' => 'issued', 'issued_at' => now()])->save();
        });
    }

    /** Cancel an invoice; stock is put back if it had been deducted. */
    public function cancel(): void
    {
        DB::transaction(function () {
            if (! $this->isProforma() && $this->status === 'issued') {
                $this->load('items.product');
                foreach ($this->items as $item) {
                    $item->product?->moveStock('in', (float) $item->quantity, 'Annulation facture '.$this->number, $this);
                }
            }

            $this->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();
        });
    }

    /** Create a draft invoice from this proforma. */
    public function convertToInvoice(): Invoice
    {
        if (! $this->isProforma()) {
            throw new RuntimeException('Seule une proforma peut être convertie.');
        }
        if ($this->convertedInvoice) {
            return $this->convertedInvoice;
        }

        return DB::transaction(function () {
            $invoice = static::create([
                'type' => self::TYPE_INVOICE,
                'company_id' => $this->company_id,
                'department_id' => $this->department_id,
                'order_number' => $this->order_number,
                'proforma_id' => $this->id,
                'issue_date' => now(),
                'due_date' => now()->addDays((int) ($this->department?->payment_terms_days ?? $this->company?->payment_terms_days ?: Setting::get('invoice_due_days', 30))),
                'status' => 'draft',
                'currency' => $this->currency,
                'object' => $this->object,
                'discount' => $this->discount,
                'tax_rate' => $this->tax_rate,
                'notes' => $this->notes,
                'terms' => Setting::get('invoice_terms'),
            ]);

            foreach ($this->items as $item) {
                $invoice->items()->create($item->only(['product_id', 'description', 'unit', 'quantity', 'unit_price', 'total', 'sort']));
            }

            $invoice->recalculate();
            $this->forceFill(['status' => 'converted'])->save();

            return $invoice;
        });
    }
}
