<?php

namespace App\Support;

use Closure;

/**
 * Shared "Search Farmer" predicate for dashboard queries.
 *
 * A farmer matches when the term appears in any name part, the RSBSA
 * number, or the barangay name — the same rule used by the topbar AJAX
 * farmer search (DashboardController::search), so the Search Farmer box
 * and every dashboard widget agree on what a term matches.
 *
 * The predicate is only applied when a search term is present; with an
 * empty search every query behaves exactly as before.
 */
final class FarmerSearch
{
    /**
     * where() closure for Farmer queries.
     */
    public static function match(?string $term): Closure
    {
        return function ($query) use ($term) {
            $like = '%'.trim((string) $term).'%';

            $query->where(function ($where) use ($like) {
                $where->where('first_name', 'like', $like)
                    ->orWhere('middle_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('suffix', 'like', $like)
                    ->orWhere('rsbsa_number', 'like', $like)
                    ->orWhereHas('barangay', fn ($barangay) => $barangay->where('name', 'like', $like));
            });
        };
    }
}
