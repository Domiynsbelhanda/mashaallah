<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    public const LEGAL_FORMS = [
        'SARL' => 'SARL',
        'SARLU' => 'SARLU',
        'SA' => 'SA',
        'SAS' => 'SAS',
        'SNC' => 'SNC',
        'ETS' => 'Établissements (ETS)',
        'ASBL' => 'ASBL',
        'ONG' => 'ONG',
        'Public' => 'Organisme public',
        'Particulier' => 'Particulier',
        'Autre' => 'Autre',
    ];

    protected $fillable = [
        'name', 'logo', 'legal_form', 'sector', 'rccm', 'id_nat', 'tax_number', 'vat_number',
        'address', 'city', 'province', 'country', 'phone', 'phone_secondary', 'email', 'website',
        'contact_name', 'contact_position', 'contact_phone', 'contact_email', 'payment_terms_days', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->where('type', Invoice::TYPE_INVOICE);
    }

    public function proformas(): HasMany
    {
        return $this->hasMany(Invoice::class)->where('type', Invoice::TYPE_PROFORMA);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Invoice::class);
    }

    public function departments(): HasMany
    {
        return $this->hasMany(CompanyDepartment::class)->orderBy('name');
    }

    public function statements(): HasMany
    {
        return $this->hasMany(Statement::class)->latest('number');
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class)->latest();
    }

    public function getFullAddressAttribute(): string
    {
        return collect([$this->address, $this->city, $this->province, $this->country])->filter()->implode(', ');
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }

    public function getRecipientEmailAttribute(): ?string
    {
        return $this->email ?: $this->contact_email;
    }
}
