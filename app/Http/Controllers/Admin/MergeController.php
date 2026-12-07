<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Oil;
use App\Models\OilOffer;
use App\Services\MergeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MergeController extends Controller
{
    public function __construct(private readonly MergeService $merger) {}

    public function index(Request $request): View
    {
        $type = $request->string('type')->toString() === 'offers' ? 'offers' : 'oils';
        $query = trim((string) $request->query('q', ''));

        return view('admin.merge', [
            'type' => $type,
            'query' => $query,
            'oils' => $type === 'oils'
                ? Oil::query()->when($query !== '', fn ($q) => $q->where('name', 'like', "%{$query}%")->orWhere('name_en', 'like', "%{$query}%"))
                    ->withCount(['offers', 'formulas'])->orderBy('name')->limit(100)->get()
                : collect(),
            'offers' => $type === 'offers'
                ? OilOffer::query()->with(['oil:id,name,slug', 'house:id,name'])
                    ->when($query !== '', fn ($q) => $q->where('label', 'like', "%{$query}%"))
                    ->orderBy('oil_id')->limit(100)->get()
                : collect(),
        ]);
    }

    public function mergeOils(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_id' => ['required', 'integer', 'exists:oils,id'],
            'to_id' => ['required', 'integer', 'exists:oils,id', 'different:from_id'],
        ]);

        $from = Oil::query()->findOrFail($data['from_id']);
        $to = Oil::query()->findOrFail($data['to_id']);

        $this->merger->mergeOils($from, $to);

        return redirect()->route('admin.merge.index', ['type' => 'oils'])
            ->with('status', __('site.admin.merged', ['from' => $from->name, 'to' => $to->name]));
    }

    public function mergeOffers(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_id' => ['required', 'integer', 'exists:oil_offers,id'],
            'to_id' => ['required', 'integer', 'exists:oil_offers,id', 'different:from_id'],
        ]);

        $from = OilOffer::query()->findOrFail($data['from_id']);
        $to = OilOffer::query()->findOrFail($data['to_id']);

        $this->merger->mergeOffers($from, $to);

        return redirect()->route('admin.merge.index', ['type' => 'offers'])
            ->with('status', __('site.admin.merged', ['from' => $from->label(), 'to' => $to->label()]));
    }
}
