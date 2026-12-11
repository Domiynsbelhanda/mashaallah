<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A department / service of a client company (ex. : Achats, Comptabilité, Site de Kolwezi).
 * Every empty field falls back to the company's own information.
 */
class CompanyDepartment extends Model
{
    protected $fillable = [
        'company_id', 'name', 'contact_name', 'contact_position', 'email', 'cc_emails', 'phone', 'address',
        'payment_terms_days', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'department_id');
    }
}
