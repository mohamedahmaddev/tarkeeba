<?php

namespace App\Http\Controllers;

use App\Models\Formula;
use App\Models\Question;
use App\Models\Save;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SavedController extends Controller
{
    public function index(Request $request): View
    {
        $saves = Save::query()
            ->where('user_id', $request->user()->id)
            ->with('saveable')
            ->latest()
            ->get();

        return view('pages.saved', [
            'formulas' => $saves->pluck('saveable')->filter(fn ($item) => $item instanceof Formula)->values(),
            'questions' => $saves->pluck('saveable')->filter(fn ($item) => $item instanceof Question)->values(),
        ]);
    }
}
