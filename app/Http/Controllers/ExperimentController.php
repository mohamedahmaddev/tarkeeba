<?php

namespace App\Http\Controllers;

use App\Models\Experiment;
use App\Models\Formula;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExperimentController extends Controller
{
    public function show(Experiment $experiment): View
    {
        $experiment->load([
            'user', 'section',
            'batches.formula', 'batches.components.unit', 'batches.observations',
        ]);

        $rows = $experiment->batches->map(fn ($batch) => [
            'batch' => $batch,
            'oil' => $batch->oilSharePercent(),
            'alcohol' => $batch->alcoholSharePercent(),
            'abv' => $batch->alcohol_abv,
            'rest' => $batch->rest_days,
            'verdict' => $batch->observations->last()?->verdict,
            'longevity' => $batch->observations->last()?->longevity_hours,
        ]);

        return view('experiments.show', [
            'experiment' => $experiment,
            'rows' => $rows,
            'seo' => [
                'type' => 'article',
                'title' => __('site.seo.experiment_title', ['title' => $experiment->title]),
                'description' => __('site.seo.experiment_desc', ['title' => $experiment->title]),
            ],
        ]);
    }

    public function index(): View
    {
        return view('experiments.index', [
            'experiments' => Experiment::query()->with(['user', 'batches'])->latest()->paginate(12),
            'seo' => [
                'title' => __('site.seo.experiments_title'),
                'description' => __('site.seo.experiments_desc'),
            ],
        ]);
    }

    public function attach(Request $request, Formula $formula): RedirectResponse
    {
        $this->authorize('update', $formula);

        $data = $request->validate([
            'experiment_title' => ['required', 'string', 'max:120'],
            'experiment_variable' => ['nullable', 'string', 'max:120'],
            'batch_id' => ['required', 'integer'],
        ]);

        $batch = $formula->batches()->findOrFail($data['batch_id']);

        $experiment = Experiment::query()->firstOrCreate(
            ['slug' => app(\App\Services\Slugger::class)->unique($data['experiment_title'], Experiment::class)],
            [
                'title' => $data['experiment_title'],
                'user_id' => $request->user()->id,
                'section_id' => $formula->section_id,
                'variable' => $data['experiment_variable'] ?? null,
            ],
        );

        $experiment->batches()->syncWithoutDetaching([$batch->id => ['label' => $batch->labelText()]]);

        return redirect()->to($experiment->url())->with('status', __('site.experiment.created'));
    }
}
