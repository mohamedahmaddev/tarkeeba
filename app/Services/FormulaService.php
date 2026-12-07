<?php

namespace App\Services;

use App\Data\FormulaData;
use App\Events\FormulaPublished;
use App\Models\Batch;
use App\Models\Experiment;
use App\Models\Formula;
use App\Models\Oil;
use App\Models\User;
use App\Repositories\Contracts\FormulaRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FormulaService
{
    public function __construct(
        private readonly FormulaRepositoryInterface $formulas,
        private readonly Slugger $slugger,
        private readonly SpamGuard $spam,
        private readonly BatchService $batches,
        private readonly ObservationService $observations,
        private readonly AggregateService $aggregates,
    ) {}

    public function create(User $author, FormulaData $data): Formula
    {
        $this->guardAuthor($author);

        $reasons = $this->spam->inspect($author, $data->searchableText(), $data->title);
        $status = $this->spam->isHard($reasons) ? Formula::STATUS_PENDING : Formula::STATUS_PUBLISHED;

        $formula = DB::transaction(function () use ($author, $data, $status) {
            $formula = $this->formulas->create([
                'slug' => $this->slugger->unique($data->title, Formula::class),
                'title' => $data->title,
                'author_id' => $author->id,
                'section_id' => $data->sectionId,
                'oil_id' => $data->oilId,
                'accord' => $data->accord,
                'summary' => $data->summary,
                'description' => $data->description,
                'language' => $data->language,
                'status' => $status,
                'published_at' => $status === Formula::STATUS_PUBLISHED ? now() : null,
            ]);

            $batch = $this->batches->create($formula, $author, $data->batch, $data->components, $data->attributes);

            if ($data->observation) {
                $this->observations->create($batch, $author, $data->observation, $data->observationAttributes);
            }

            if ($data->experimentTitle) {
                $experiment = Experiment::query()->create([
                    'slug' => $this->slugger->unique($data->experimentTitle, Experiment::class),
                    'title' => $data->experimentTitle,
                    'user_id' => $author->id,
                    'section_id' => $data->sectionId,
                    'variable' => $data->experimentVariable,
                ]);

                $experiment->batches()->attach($batch->id, ['label' => $batch->label, 'position' => 0]);
            }

            $this->aggregates->refreshFormula($formula->refresh());

            return $formula;
        });

        FormulaPublished::dispatch($formula);

        return $formula;
    }

    public function update(Formula $formula, FormulaData $data): Formula
    {
        DB::transaction(function () use ($formula, $data) {
            $this->formulas->update($formula, [
                'title' => $data->title,
                'section_id' => $data->sectionId,
                'oil_id' => $data->oilId,
                'accord' => $data->accord,
                'summary' => $data->summary,
                'description' => $data->description,
                'language' => $data->language,
            ]);

            $batch = $formula->batches()->first();

            if ($batch) {
                $this->batches->update($batch, $formula->author, $data->batch, $data->components, $data->attributes, __('site.batch.edit_reason'));
            }

            $this->aggregates->refreshFormula($formula->refresh());
        });

        FormulaPublished::dispatch($formula->refresh());

        return $formula;
    }

    public function delete(Formula $formula): void
    {
        $this->formulas->delete($formula);
        FormulaPublished::dispatch($formula);
    }

    private function guardAuthor(User $author): void
    {
        if ($author->isBanned()) {
            throw ValidationException::withMessages(['title' => __('site.errors.banned')]);
        }
    }

    public function registerView(Formula $formula): void
    {
        $formula->increment('views');
    }
}
