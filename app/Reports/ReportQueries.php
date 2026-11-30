<?php

namespace App\Reports;

use App\Models\BorrowTransaction;
use App\Models\Container;
use App\Models\ContainerItem;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class ReportQueries
{
    public static function containers(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return Container::query()
            ->withCount('items')
            ->whereBetween('arrival_date', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('arrival_date');
    }

    public static function stock(CarbonInterface $to): Builder
    {
        return ContainerItem::query()
            ->with('container')
            ->whereHas('container', fn (Builder $query) => $query->where('arrival_date', '<=', $to->copy()->endOfDay()))
            ->orderBy('sku_code');
    }

    public static function borrows(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return BorrowTransaction::query()
            ->with(['tool', 'borrower'])
            ->whereBetween('borrowed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('borrowed_at');
    }
}
