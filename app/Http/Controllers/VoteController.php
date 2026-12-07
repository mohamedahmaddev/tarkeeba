<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoteController extends Controller
{
    public function __invoke(Request $request, \App\Services\VoteService $votes, string $type, int $id): JsonResponse
    {
        $value = (int) $request->input('value');

        $votable = match ($type) {
            'question' => Question::query()->findOrFail($id),
            'answer' => Answer::query()->findOrFail($id),
            default => abort(404),
        };

        $result = $votes->cast($request->user(), $votable, $value);

        return response()->json($result);
    }
}
