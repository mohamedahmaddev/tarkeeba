<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFormulaRequest;
use App\Models\Batch;
use App\Models\Formula;
use App\Models\Unit;
use App\Services\BatchService;
use App\Services\ObservationService;
use App\Support\Schema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BatchController extends Controller
{
    public function __construct(
        private readonly BatchService $batches,
        private readonly ObservationService $observations,
    ) {}

    private function resolve(Formula $formula, string $batchSlug): Batch
    {
        return $formula->batches()->where('slug', $batchSlug)->firstOrFail();
    }

    public function show(Formula $formula, string $batchSlug): View
    {
        $batch = $this->resolve($formula, $batchSlug);

        $batch->load([
            'formula.author', 'formula.section', 'author',
            'components.unit', 'components.oil', 'components.offer.house',
            'observations.author', 'observations.attributes',
            'attributes', 'sources', 'revisions.user', 'reviews.user',
        ]);

        return view('batches.show', [
            'formula' => $formula,
            'batch' => $batch,
            'seo' => [
                'type' => 'article',
                'title' => __('site.seo.batch_title', ['title' => $formula->title, 'label' => $batch->labelText()]),
                'description' => __('site.seo.batch_desc', ['title' => $formula->title, 'label' => $batch->labelText()]),
            ],
            'reviews' => $batch->reviews->where('status', 'published'),
            'myReview' => auth()->check() ? $batch->reviews->firstWhere('user_id', auth()->id()) : null,
        ]);
    }

    public function create(Formula $formula): View
    {
        $this->authorize('update', $formula);

        return view('batches.create', [
            'formula' => $formula,
            'units' => Unit::query()->orderBy('dimension')->orderBy('to_base')->get(),
        ]);
    }

    public function store(Request $request, Formula $formula): RedirectResponse
    {
        $this->authorize('update', $formula);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'mixed_on' => ['nullable', 'date', 'before_or_equal:today'],
            'alcohol_type' => ['nullable', 'string', 'max:120'],
            'alcohol_abv' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rest_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'storage_place' => ['nullable', 'string', 'max:160'],
            'temperature_c' => ['nullable', 'numeric', 'min:-30', 'max:80'],
            'light_exposure' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'components' => ['nullable', 'array', 'max:30'],
            'components.*.role' => ['nullable', 'in:oil,alcohol,water,additive,fixative,solvent,other'],
            'components.*.name' => ['nullable', 'string', 'max:160'],
            'components.*.amount_value' => ['nullable', 'numeric', 'min:0'],
            'components.*.unit' => ['nullable', 'string', 'max:32'],
            'components.*.amount_text' => ['nullable', 'string', 'max:120'],
            'attributes' => ['nullable', 'array', 'max:20'],
            'attributes.*.key' => ['nullable', 'string', 'max:80'],
            'attributes.*.value' => ['nullable', 'string', 'max:500'],
        ]);

        $batch = $this->batches->create($formula, $request->user(), $data, $data['components'] ?? [], $data['attributes'] ?? []);

        return redirect()->to($batch->url())->with('status', __('site.batch.created'));
    }

    public function edit(Formula $formula, string $batchSlug): View
    {
        $this->authorize('update', $formula);
        $batch = $this->resolve($formula, $batchSlug);

        return view('batches.edit', [
            'formula' => $formula,
            'batch' => $batch->load(['components.unit', 'attributes']),
            'units' => Unit::query()->orderBy('dimension')->orderBy('to_base')->get(),
        ]);
    }

    public function update(Request $request, Formula $formula, string $batchSlug): RedirectResponse
    {
        $this->authorize('update', $formula);
        $batch = $this->resolve($formula, $batchSlug);

        $data = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'mixed_on' => ['nullable', 'date', 'before_or_equal:today'],
            'alcohol_type' => ['nullable', 'string', 'max:120'],
            'alcohol_abv' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'rest_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'storage_place' => ['nullable', 'string', 'max:160'],
            'temperature_c' => ['nullable', 'numeric', 'min:-30', 'max:80'],
            'light_exposure' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:3000'],
            'reason' => ['nullable', 'string', 'max:200'],
            'components' => ['nullable', 'array', 'max:30'],
            'components.*.role' => ['nullable', 'in:oil,alcohol,water,additive,fixative,solvent,other'],
            'components.*.name' => ['nullable', 'string', 'max:160'],
            'components.*.amount_value' => ['nullable', 'numeric', 'min:0'],
            'components.*.unit' => ['nullable', 'string', 'max:32'],
            'components.*.amount_text' => ['nullable', 'string', 'max:120'],
            'attributes' => ['nullable', 'array', 'max:20'],
            'attributes.*.key' => ['nullable', 'string', 'max:80'],
            'attributes.*.value' => ['nullable', 'string', 'max:500'],
        ]);

        $this->batches->update(
            $batch,
            $request->user(),
            $data,
            $data['components'] ?? [],
            $data['attributes'] ?? [],
            $data['reason'] ?? null,
        );

        return redirect()->to($batch->url())->with('status', __('site.batch.updated'));
    }

    public function destroy(Formula $formula, string $batchSlug): RedirectResponse
    {
        $this->authorize('update', $formula);
        $batch = $this->resolve($formula, $batchSlug);

        $this->batches->delete($batch);

        return redirect()->to($formula->url())->with('status', __('site.batch.deleted'));
    }

    public function storeObservation(Request $request, Formula $formula, string $batchSlug): RedirectResponse
    {
        $batch = $this->resolve($formula, $batchSlug);

        $data = $request->validate([
            'observed_at' => ['nullable', 'date'],
            'longevity_hours' => ['nullable', 'numeric', 'min:0', 'max:72'],
            'projection' => ['nullable', 'integer', 'min:1', 'max:5'],
            'sillage' => ['nullable', 'integer', 'min:1', 'max:5'],
            'colour' => ['nullable', 'string', 'max:60'],
            'cloudiness' => ['nullable', 'in:clear,slight,cloudy,sediment'],
            'sediment' => ['nullable', 'boolean'],
            'stains' => ['nullable', 'boolean'],
            'skin_reaction' => ['nullable', 'string', 'max:160'],
            'would_repeat' => ['nullable', 'boolean'],
            'verdict' => ['nullable', 'string', 'max:2000'],
            'attributes' => ['nullable', 'array', 'max:20'],
            'attributes.*.key' => ['nullable', 'string', 'max:80'],
            'attributes.*.value' => ['nullable', 'string', 'max:500'],
        ]);

        $this->observations->create($batch, $request->user(), $data, $data['attributes'] ?? []);

        return redirect()->to($batch->url())->with('status', __('site.observation.created'));
    }
}
