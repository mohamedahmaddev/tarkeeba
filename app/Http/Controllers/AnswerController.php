<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Formula;
use App\Models\Question;
use App\Services\BadgeService;
use App\Services\ReputationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AnswerController extends Controller
{
    public function __construct(
        private readonly ReputationService $reputation,
        private readonly BadgeService $badges,
    ) {}

    public function store(Request $request, Question $question): RedirectResponse
    {
        abort_unless($question->status === 'published', 404);

        if ($question->isDuplicate()) {
            return redirect()
                ->route('questions.show', $question->slug)
                ->with('status', __('qa.flash.answer_on_duplicate'));
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'min:20', 'max:20000'],
            'formula_slug' => ['nullable', 'string'],
        ]);

        $answer = $question->answers()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'formula_id' => ! empty($data['formula_slug'])
                ? Formula::query()->where('slug', $data['formula_slug'])->value('id')
                : null,
        ]);

        $question->forceFill([
            'answers_count' => $question->answers()->count(),
            'last_activity_at' => now(),
        ])->save();

        $this->reputation->recalculate($request->user());
        $this->badges->evaluate($request->user());

        return redirect()
            ->route('questions.show', $question->slug)
            ->with('status', __('qa.flash.answer_created'))
            ->withFragment('answer-'.$answer->id);
    }

    public function accept(Request $request, Question $question, Answer $answer): RedirectResponse
    {
        abort_unless((int) $answer->question_id === (int) $question->id, 404);

        $user = $request->user();
        abort_unless($user && ((int) $user->id === (int) $question->user_id || $user->isAdmin()), 403);

        $accepting = ! $answer->is_accepted;

        $question->answers()->update(['is_accepted' => false]);
        $question->forceFill([
            'accepted_answer_id' => $accepting ? $answer->id : null,
            'accepted_formula_id' => $accepting ? $answer->formula_id : null,
        ])->save();

        if ($accepting) {
            $answer->forceFill(['is_accepted' => true])->save();
        }

        foreach (array_filter([$answer->user, $question->user]) as $person) {
            $this->reputation->recalculate($person);
            $this->badges->evaluate($person);
        }

        return redirect()
            ->route('questions.show', $question->slug)
            ->with('status', $accepting ? __('qa.flash.accepted') : __('qa.flash.unaccepted'))
            ->withFragment('answer-'.$answer->id);
    }

    public function destroy(Request $request, Answer $answer): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ((int) $user->id === (int) $answer->user_id || $user->isAdmin()), 403);

        $question = $answer->question;
        $answer->delete();

        $question->forceFill(['answers_count' => $question->answers()->count()])->save();

        $this->reputation->recalculate($user);

        return redirect()->route('questions.show', $question->slug)->with('status', __('qa.flash.answer_deleted'));
    }
}
