<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    public const UNITS = [
        'pièce' => 'Pièce',
        'carton' => 'Carton',
        'paquet' => 'Paquet',
        'sac' => 'Sac',
        'kg' => 'Kilogramme',
        'tonne' => 'Tonne',
        'm' => 'Mètre',
        'm²' => 'Mètre carré',
        'm³' => 'Mètre cube',
        'litre' => 'Litre',
        'rouleau' => 'Rouleau',
        'barre' => 'Barre',
        'paire' => 'Paire',
        'lot' => 'Lot',
    ];

    protected $fillable = [
        'category_id', 'name', 'reference', 'brand', 'description', 'unit', 'image',
        'quantity', 'alert_quantity', 'purchase_price', 'min_price', 'max_price', 'location', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'alert_quantity' => 'decimal:2',
            'purchase_price' => 'decimal:2',
            'min_price' => 'decimal:2',
            'max_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('quantity', '<=', 'alert_quantity');
    }

    public function isLowStock(): bool
    {
        return (float) $this->quantity <= (float) $this->alert_quantity;
    }

    public function getPriceRangeAttribute(): string
    {
        return number_format((float) $this->min_price, 2, ',', ' ').' – '.number_format((float) $this->max_price, 2, ',', ' ');
    }

    public function isPriceInRange(float $price): bool
    {
        return $price >= (float) $this->min_price && ($this->max_price <= 0 || $price <= (float) $this->max_price);
    }

    /**
     * Records a stock movement and updates the product quantity atomically.
     * $type: in (entrée), out (sortie), adjustment (inventaire : $quantity = nouvelle quantité).
     */
    public function moveStock(string $type, float $quantity, ?string $reason = null, ?Invoice $invoice = null, ?string $note = null, ?float $unitCost = null): StockMovement
    {
        return DB::transaction(function () use ($type, $quantity, $reason, $invoice, $note, $unitCost) {
            $product = static::query()->lockForUpdate()->findOrFail($this->id);
            $before = (float) $product->quantity;

            $after = match ($type) {
                'in' => $before + $quantity,
                'out' => $before - $quantity,
                'adjustment' => $quantity,
            };

            if ($after < 0) {
                throw new RuntimeException("Stock insuffisant pour « {$product->name} » : disponible {$before} {$product->unit}, demandé {$quantity}.");
            }

            $product->forceFill(['quantity' => $after])->save();
            $this->quantity = $after;

            return $product->movements()->create([
                'type' => $type,
                'quantity' => $type === 'adjustment' ? $after - $before : $quantity,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'unit_cost' => $unitCost,
                'reason' => $reason,
                'note' => $note,
                'invoice_id' => $invoice?->id,
                'user_id' => auth()->id(),
            ]);
        });
    }
}
