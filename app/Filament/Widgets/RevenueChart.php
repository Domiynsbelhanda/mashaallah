<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return 'Facturé vs encaissé ('.Setting::get('default_currency', 'USD').') — 12 derniers mois';
    }

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Invoice::class);
    }

    protected function getData(): array
    {
        $cur = Setting::get('default_currency', 'USD');
        $start = now()->startOfMonth()->subMonths(11);

        $invoiced = Invoice::invoices()->where('currency', $cur)->where('status', 'issued')->where('issue_date', '>=', $start)
            ->get(['issue_date', 'total'])->groupBy(fn ($i) => $i->issue_date->format('Y-m'))->map->sum('total');
        $collected = Payment::query()->whereHas('invoice', fn ($query) => $query->where('currency', $cur))->where('paid_at', '>=', $start)
            ->get(['paid_at', 'amount'])->groupBy(fn ($p) => $p->paid_at->format('Y-m'))->map->sum('amount');

        $labels = $a = $b = [];
        for ($d = $start->copy(); $d <= now(); $d->addMonth()) {
            $k = $d->format('Y-m');
            $labels[] = ucfirst(Carbon::parse($d)->locale('fr')->isoFormat('MMM YY'));
            $a[] = round((float) ($invoiced[$k] ?? 0), 2);
            $b[] = round((float) ($collected[$k] ?? 0), 2);
        }

        return [
            'datasets' => [
                ['label' => 'Facturé', 'data' => $a, 'backgroundColor' => '#FF9900', 'borderRadius' => 4],
                ['label' => 'Encaissé', 'data' => $b, 'backgroundColor' => '#3f3f46', 'borderRadius' => 4],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
