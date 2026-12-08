<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Formula;
use App\Models\Question;
use App\Models\House;
use App\Models\Oil;
use App\Models\Maker;
use App\Models\Section;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [];

        $static = [
            route('home'),
            route('formulas.index'),
            route('oils.index'),
            route('sections.index'),
            route('houses.index'),
            route('people.index'),
            route('pages.rules'),
            route('questions.index'),
            route('tags.index'),
            route('pages.areas'),
            route('makers.index'),
        ];

        foreach ($static as $url) {
            $urls[] = ['loc' => $url, 'lastmod' => now()->toDateString(), 'priority' => '0.8'];
        }

        foreach (Maker::query()->orderBy('name')->get() as $maker) {
            $urls[] = ['loc' => $maker->url(), 'lastmod' => $maker->updated_at?->toDateString(), 'priority' => '0.7'];
        }

        foreach (Section::query()->active()->get() as $section) {
            $urls[] = ['loc' => $section->url(), 'lastmod' => $section->updated_at?->toDateString(), 'priority' => '0.7'];
        }

        foreach (Oil::query()->published()->get() as $oil) {
            $urls[] = ['loc' => $oil->url(), 'lastmod' => $oil->updated_at?->toDateString(), 'priority' => '0.9'];
        }

        foreach (Formula::query()->published()->get() as $formula) {
            $urls[] = ['loc' => $formula->url(), 'lastmod' => $formula->updated_at?->toDateString(), 'priority' => '0.9'];
        }

        foreach (Batch::query()->with('formula')->whereHas('formula')->get() as $batch) {
            if (! $batch->formula) {
                continue;
            }

            $urls[] = [
                'loc' => route('batches.show', ['formula' => $batch->formula->slug, 'batchSlug' => $batch->slug]),
                'lastmod' => $batch->updated_at?->toDateString(),
                'priority' => '0.8',
            ];
        }

        foreach (Question::query()->published()->get() as $question) {
            $urls[] = ['loc' => $question->url(), 'lastmod' => $question->updated_at?->toDateString(), 'priority' => '0.7'];
        }

        foreach (Tag::query()->where('questions_count', '>', 0)->get() as $tag) {
            $urls[] = ['loc' => $tag->url(), 'lastmod' => $tag->updated_at?->toDateString(), 'priority' => '0.4'];
        }

        foreach (House::query()->get() as $house) {
            $urls[] = ['loc' => $house->url(), 'lastmod' => $house->updated_at?->toDateString(), 'priority' => '0.6'];
        }

        foreach (User::query()->whereNull('banned_at')->where('formulas_count', '>', 0)->get() as $user) {
            $urls[] = ['loc' => $user->url(), 'lastmod' => $user->updated_at?->toDateString(), 'priority' => '0.5'];
        }

        return response(view('sitemap', ['urls' => $urls])->render(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /search',
            'Disallow: /lang/',
            'Disallow: /questions/create',
            '',
            'Sitemap: '.url('/sitemap.xml'),
            '',
        ];

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
