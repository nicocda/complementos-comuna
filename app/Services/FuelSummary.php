<?php

namespace App\Services;

use App\Enums\FuelProduct;
use App\Enums\UnitType;
use App\Models\FuelEntry;
use Illuminate\Support\Carbon;

/**
 * Monthly totals, replacing the "TOTAL MENSUAL" row of the old sheet.
 *
 * Liters taken from a tank were already counted when the tank was filled, so they are
 * kept apart from purchases: otherwise the same fuel would be added twice.
 *  - purchased:  bought at a gas station (no tank as source), including what was put into a tank;
 *  - from_tank:  handed out from a tank to a unit;
 *  - consumed:   received by units and concepts. Fillings of a tank are not consumption.
 */
class FuelSummary
{
    /**
     * @return array{
     *     products: list<FuelProduct>,
     *     totals: array<string, array{purchased: float, from_tank: float, consumed: float}>,
     *     rows: list<array{label: string, liters: array<string, float>, fuel_total: float}>
     * }
     */
    public function forMonth(Carbon $month): array
    {
        $entries = FuelEntry::query()->inMonth($month)->with('unit')->get();

        $totals = [];
        $rows = [];

        foreach ($entries as $entry) {
            $liters = (float) $entry->liters;
            $key = $entry->product->value;
            $totals[$key] ??= ['purchased' => 0.0, 'from_tank' => 0.0, 'consumed' => 0.0];

            if ($entry->source_unit_id === null) {
                $totals[$key]['purchased'] += $liters;
            } else {
                $totals[$key]['from_tank'] += $liters;
            }

            if ($entry->unit?->type !== UnitType::Tank) {
                $totals[$key]['consumed'] += $liters;
            }

            $rowKey = $entry->unit_id !== null ? "u{$entry->unit_id}" : 'c'.mb_strtolower((string) $entry->concept);
            $rows[$rowKey] ??= [
                'label' => $entry->subjectLabel(),
                'order' => $entry->unit !== null ? ($entry->unit->internal_number ?? PHP_INT_MAX - 1) : PHP_INT_MAX,
                'liters' => [],
                'fuel_total' => 0.0,
            ];
            $rows[$rowKey]['liters'][$key] = ($rows[$rowKey]['liters'][$key] ?? 0.0) + $liters;

            if ($entry->product->isFuel()) {
                $rows[$rowKey]['fuel_total'] += $liters;
            }
        }

        $products = array_values(array_filter(FuelProduct::cases(), fn (FuelProduct $product) => isset($totals[$product->value])));

        uasort($rows, fn (array $a, array $b) => [$a['order'], $a['label']] <=> [$b['order'], $b['label']]);

        return [
            'products' => $products,
            'totals' => $totals,
            'rows' => array_values(array_map(fn (array $row) => [
                'label' => $row['label'],
                'liters' => $row['liters'],
                'fuel_total' => $row['fuel_total'],
            ], $rows)),
        ];
    }

    /**
     * First day of every month that has entries, newest first, always including the current one.
     *
     * @return list<Carbon>
     */
    public function months(): array
    {
        $first = FuelEntry::query()->min('occurred_on');
        $current = now()->startOfMonth();
        $months = [];

        for ($month = $first !== null ? Carbon::parse($first)->startOfMonth() : $current; $month->lte($current); $month = $month->copy()->addMonth()) {
            $months[] = $month;
        }

        return array_reverse($months);
    }
}
