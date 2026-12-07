<?php

namespace App\Http\Controllers;

use App\Services\DuplicateGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    public function __construct(private readonly DuplicateGuard $duplicates) {}

    public function oils(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 2) {
            return response()->json(['results' => []]);
        }

        $results = $this->duplicates->similarOils($query)->map(fn ($row) => [
            'id' => $row['oil']->id,
            'name' => $row['oil']->displayName(),
            'url' => $row['oil']->url(),
            'score' => round($row['score']),
        ]);

        return response()->json(['results' => $results]);
    }

    public function offers(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 2) {
            return response()->json(['results' => []]);
        }

        $results = $this->duplicates
            ->similarOffers($query, $request->integer('oil_id') ?: null, $request->integer('house_id') ?: null)
            ->map(fn ($row) => [
                'id' => $row['offer']->id,
                'name' => $row['offer']->label(),
                'house' => $row['offer']->house?->displayName(),
                'url' => $row['offer']->url(),
                'score' => round($row['score']),
            ]);

        return response()->json(['results' => $results]);
    }
}
