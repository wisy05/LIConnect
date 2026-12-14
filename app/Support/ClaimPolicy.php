<?php

namespace App\Support;

use App\Models\CompanyBranch;

/**
 * Supervision-visit expense rules shown on the lecturer claim and visit screens.
 */
class ClaimPolicy
{
    /**
     * Year of the claim capping below (JK LI FTMK briefing, "Capping Claim").
     * Updates are announced by email: change CAP_BY_STATE and this year.
     */
    public const CAPPING_YEAR = 2026;

    /**
     * Maximum amount (RM) a lecturer may claim for one physical visit, by the
     * state of the student's company branch. Melaka (UTeM's own state) is 0:
     * visits there are not claimable.
     *
     * @var array<string, int>
     */
    public const CAP_BY_STATE = [
        'Kuala Lumpur' => 550,
        'Putrajaya' => 550,
        'Negeri Sembilan' => 400,
        'Perak' => 1300,
        'Johor' => 950,
        'Pahang' => 1300,
        'Penang' => 2000,
        'Kedah' => 2100,
        'Perlis' => 2100,
        'Terengganu' => 1800,
        'Kelantan' => 1800,
        'Sarawak' => 2100,
        'Sabah' => 2700,
        'Labuan' => 2700,
        'Selangor' => 700,
        'Melaka' => 0,
    ];

    /**
     * Selangor towns capped together with Kuala Lumpur / Putrajaya.
     *
     * @var list<string>
     */
    public const KL_CAP_TOWNS = ['Cyberjaya', 'Bangi'];

    /**
     * Mileage rate (RM per km) for the return trip.
     */
    public const MILEAGE_RATE = 0.35;

    /**
     * Expense categories a lecturer can add besides mileage.
     *
     * @var array<string, string>
     */
    public const ITEM_TYPES = [
        'toll' => 'Toll',
        'meals' => 'Meals',
        'parking' => 'Parking',
        'accommodation' => 'Accommodation',
        'other' => 'Other',
    ];

    /**
     * Approximate return driving distance (km) from UTeM, Melaka, by state.
     * States missing here (Sabah, Sarawak, Labuan) need a flight.
     *
     * @var array<string, int>
     */
    public const RETURN_DISTANCE_KM = [
        'Melaka' => 40,
        'Negeri Sembilan' => 180,
        'Kuala Lumpur' => 300,
        'Putrajaya' => 280,
        'Selangor' => 330,
        'Johor' => 460,
        'Pahang' => 560,
        'Perak' => 600,
        'Penang' => 760,
        'Kedah' => 840,
        'Perlis' => 960,
        'Terengganu' => 1000,
        'Kelantan' => 1100,
    ];

    /**
     * Rough cost of tolls, parking and meals per km, plus a fixed meal
     * allowance, used to warn about far locations before a visit.
     */
    private const OTHER_COST_PER_KM = 0.15;

    private const MEAL_ALLOWANCE = 60;

    /**
     * Treated as unreachable by road (flight needed): always above the limit.
     */
    private const FLIGHT_ESTIMATE = 1500;

    public static function returnDistanceKm(?string $state): ?int
    {
        return self::RETURN_DISTANCE_KM[$state] ?? null;
    }

    /**
     * Estimated cost (RM) of a physical visit to a branch in the given state.
     */
    public static function estimateFor(?string $state): int
    {
        $distance = self::returnDistanceKm($state);

        if ($distance === null) {
            return self::FLIGHT_ESTIMATE;
        }

        return (int) round(self::mileage($distance) + $distance * self::OTHER_COST_PER_KM + self::MEAL_ALLOWANCE);
    }

    public static function mileage(float $returnDistanceKm): float
    {
        return round($returnDistanceKm * self::MILEAGE_RATE, 2);
    }

    /**
     * Claim capping (RM) for a visit in $state; $location (branch name /
     * address) detects Cyberjaya and Bangi. Null when the state is unknown.
     */
    public static function capFor(?string $state, ?string $location = null): ?int
    {
        if ($location !== null && preg_match('/\b('.implode('|', self::KL_CAP_TOWNS).')\b/i', $location)) {
            return self::CAP_BY_STATE['Kuala Lumpur'];
        }

        return self::CAP_BY_STATE[$state] ?? null;
    }

    /**
     * Claim capping (RM) for a visit to this company branch.
     */
    public static function capForBranch(?CompanyBranch $branch): ?int
    {
        return $branch ? self::capFor($branch->state, $branch->branch_name.' '.$branch->address) : null;
    }

    /**
     * Label of the capping zone, e.g. "Kuala Lumpur" or "Selangor (Cyberjaya)".
     */
    public static function capZoneOf(?CompanyBranch $branch): string
    {
        $location = $branch ? $branch->branch_name.' '.$branch->address : '';

        foreach (self::KL_CAP_TOWNS as $town) {
            if (preg_match('/\b'.$town.'\b/i', $location)) {
                return $town;
            }
        }

        return $branch?->state ?? 'Unknown state';
    }

    /**
     * Over the capping; an unknown capping (no state) cannot be checked, so it counts as over.
     */
    public static function exceedsLimit(float $amount, ?int $cap): bool
    {
        return $cap === null || $amount > $cap;
    }

    public static function remaining(float $amount, ?int $cap): float
    {
        return max(0, round(($cap ?? 0) - $amount, 2));
    }

    public static function format(float $amount): string
    {
        return 'RM '.number_format($amount, 2);
    }
}
