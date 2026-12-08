<?php

namespace App\Http\Controllers;

use App\Models\Formula;
use App\Models\Question;
use App\Models\Save;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SaveController extends Controller
{
    public function toggle(Request $request, string $type, int $id): JsonResponse|RedirectResponse
    {
        $model = match ($type) {
            'formula' => Formula::query()->findOrFail($id),
            'question' => Question::query()->findOrFail($id),
            default => abort(404),
        };

        $existing = Save::query()
            ->where('user_id', $request->user()->id)
            ->where('saveable_type', $model->getMorphClass())
            ->where('saveable_id', $model->getKey())
            ->first();

        if ($existing) {
            $existing->delete();
            $saved = false;
        } else {
            Save::query()->create([
                'user_id' => $request->user()->id,
                'saveable_type' => $model->getMorphClass(),
                'saveable_id' => $model->getKey(),
            ]);
            $saved = true;
        }

        if ($request->wantsJson()) {
            return response()->json(['saved' => $saved]);
        }

        return back()->with('status', $saved ? __('site.save.saved') : __('site.save.removed'));
    }
}
