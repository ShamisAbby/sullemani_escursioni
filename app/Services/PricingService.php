<?php

namespace App\Services;

use App\Enums\PriceBasis;
use App\Models\Tour;
use App\Models\TourOption;
use App\Support\GroupPrices;

/**
 * Computes prices exclusively from data stored in the database.
 * Prices submitted by the browser are never used.
 */
class PricingService
{
    /**
     * @return array{unit_price: ?float, child_unit_price: ?float, price_basis: ?PriceBasis, currency: string, estimated_total: ?float, note: ?string}
     */
    public function quote(Tour $tour, ?TourOption $option, int $adults, int $children): array
    {
        $unit = $option?->price ?? $tour->price;
        $child = $option?->child_price ?? $tour->child_price;
        $basis = $option?->price_basis ?? $tour->price_basis;
        $currency = $tour->currency ?: 'USD';

        $result = [
            'unit_price' => $unit !== null ? (float) $unit : null,
            'child_unit_price' => $child !== null ? (float) $child : null,
            'price_basis' => $basis,
            'currency' => $currency,
            'estimated_total' => null,
            'note' => null,
        ];

        // Group-size prices (e.g. safaris): the total depends on how many people travel.
        // An option's own prices win; an option without any price uses the tour's table.
        $groups = $option && (! empty($option->group_prices) || $option->price !== null) ? $option->group_prices : $tour->group_prices;
        if (! empty($groups)) {
            $people = $adults + $children;
            $total = GroupPrices::totalFor($groups, $people);
            $result['price_basis'] = PriceBasis::PerPerson;
            if ($total === null) {
                // No price for this group size: never guess, the team will quote it.
                $result['unit_price'] = GroupPrices::lowestPerPerson($groups);
                $result['note'] = "Per {$people} ".($people === 1 ? 'persona' : 'persone').' il prezzo ti verrà comunicato dal nostro team.';

                return $result;
            }
            $result['unit_price'] = round($total / max(1, $people), 2);
            $result['child_unit_price'] = null;
            $result['estimated_total'] = round($total, 2);

            return $result;
        }

        if ($unit === null || (float) $unit <= 0) {
            $result['unit_price'] = null;
            $result['note'] = 'Prezzo su richiesta';

            return $result;
        }

        $basis ??= PriceBasis::PerPerson;
        $result['price_basis'] = $basis;

        if ($basis === PriceBasis::PerPerson) {
            if ($children > 0 && $child === null) {
                // Child price not defined: we do not guess, the team will quote it.
                $result['note'] = 'Il prezzo per i bambini verrà comunicato dal nostro team.';
                $result['estimated_total'] = null;

                return $result;
            }

            $result['estimated_total'] = round((float) $unit * $adults + (float) ($child ?? 0) * $children, 2);

            return $result;
        }

        // per_group / per_vehicle: one price for the whole party
        $result['estimated_total'] = round((float) $unit, 2);

        return $result;
    }
}
