<?php

namespace App\Services;

use App\Data\FormulaData;
use App\Events\FormulaPublished;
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
                'oil_percent' => $data->oilPercent,
                'alcohol_type' => $data->alcoholType,
                'alcohol_percent' => $data->alcoholPercent,
                'water_percent' => $data->waterPercent,
                'additives' => $data->additives,
                'maceration_days' => $data->macerationDays,
                'notes' => $data->notes,
                'status' => $status,
                'published_at' => $status === Formula::STATUS_PUBLISHED ? now() : null,
            ]);

            $this->syncIngredients($formula, $data);
            $this->syncOilCounter($data->oilId);

            return $formula;
        });

        FormulaPublished::dispatch($formula);

        return $formula;
    }

    public function update(Formula $formula, FormulaData $data): Formula
    {
        $previousOil = $formula->oil_id;

        DB::transaction(function () use ($formula, $data, $previousOil) {
            $this->formulas->update($formula, [
                'title' => $data->title,
                'section_id' => $data->sectionId,
                'oil_id' => $data->oilId,
                'oil_percent' => $data->oilPercent,
                'alcohol_type' => $data->alcoholType,
                'alcohol_percent' => $data->alcoholPercent,
                'water_percent' => $data->waterPercent,
                'additives' => $data->additives,
                'maceration_days' => $data->macerationDays,
                'notes' => $data->notes,
            ]);

            $this->syncIngredients($formula, $data);
            $this->syncOilCounter($previousOil);
            $this->syncOilCounter($data->oilId);
        });

        FormulaPublished::dispatch($formula->refresh());

        return $formula;
    }

    public function delete(Formula $formula): void
    {
        $oilId = $formula->oil_id;
        $this->formulas->delete($formula);
        $this->syncOilCounter($oilId);
        FormulaPublished::dispatch($formula);
    }

    public function registerView(Formula $formula): void
    {
        $formula->increment('views');
    }

    private function syncIngredients(Formula $formula, FormulaData $data): void
    {
        $formula->ingredients()->delete();

        foreach ($data->ingredients as $position => $row) {
            $formula->ingredients()->create([
                'oil_id' => $row['oil_id'],
                'name' => $row['name'],
                'percent' => $row['percent'],
                'note' => $row['note'],
                'position' => $position,
            ]);
        }
    }

    private function syncOilCounter(?int $oilId): void
    {
        if (! $oilId) {
            return;
        }

        $oil = Oil::query()->find($oilId);

        if ($oil) {
            $oil->forceFill([
                'formulas_count' => Formula::query()->published()->where('oil_id', $oil->id)->count(),
            ])->save();
        }
    }

    private function guardAuthor(User $author): void
    {
        if ($author->isBanned()) {
            throw ValidationException::withMessages([
                'title' => __('site.errors.banned'),
            ]);
        }
    }
}
