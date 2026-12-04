<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Proformas\ProformaResource;
use App\Filament\Support\Money;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $cur = Setting::get('default_currency', 'USD');
        $user = auth()->user();
        $stats = [];

        if ($user?->can('viewAny', Invoice::class)) {
            $monthInvoiced = Invoice::invoices()->where('currency', $cur)->where('status', 'issued')
                ->whereBetween('issue_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('total');
            $monthCollected = Payment::query()->whereHas('invoice', fn ($query) => $query->where('currency', $cur))
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount');
            $outstanding = Invoice::outstanding()->where('currency', $cur)->selectRaw('COALESCE(SUM(total - amount_paid),0) as v')->value('v');
            $overdue = Invoice::outstanding()->whereDate('due_date', '<', now())->count();
            $pendingProformas = Invoice::proformas()->whereIn('status', ['draft', 'sent', 'accepted'])->count();

            $stats[] = Stat::make('Facturé ce mois', Money::format($monthInvoiced, $cur))
                ->description('Encaissé : '.Money::format($monthCollected, $cur))
                ->descriptionIcon('heroicon-m-banknotes')->color('success')
                ->url(InvoiceResource::getUrl('index'));
            $stats[] = Stat::make('Reste à encaisser', Money::format($outstanding, $cur))
                ->description($overdue ? $overdue.' facture(s) en retard' : 'Aucune facture en retard')
                ->descriptionIcon($overdue ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($overdue ? 'danger' : 'warning')
                ->url(InvoiceResource::getUrl('index', ['activeTab' => $overdue ? 'overdue' : 'unpaid']));
            $stats[] = Stat::make('Proformas en cours', (string) $pendingProformas)
                ->description('Brouillons, envoyées ou acceptées')->descriptionIcon('heroicon-m-document-duplicate')
                ->color('info')->url(ProformaResource::getUrl('index'));
        }

        if ($user?->can('viewAny', Product::class)) {
            $stock = Product::query()->where('is_active', true)
                ->select(DB::raw('COUNT(*) as n'), DB::raw('COALESCE(SUM(quantity * purchase_price),0) as value'))->first();
            $low = Product::query()->where('is_active', true)->lowStock()->count();

            $stats[] = Stat::make('Valeur du stock', Money::format($stock->value, $cur))
                ->description($stock->n.' produits actifs · '.$low.' en alerte')
                ->descriptionIcon($low ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-cube')
                ->color($low ? 'danger' : 'primary')
                ->url(ProductResource::getUrl('index'));
        }

        return $stats;
    }
}
