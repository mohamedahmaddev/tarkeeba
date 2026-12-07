<?php

namespace App\Services;

use App\Models\Tag;
use Illuminate\Support\Collection;

class TagService
{
    public function __construct(private readonly Slugger $slugger) {}

    /**
     * Resolve free-typed tag names to rows, creating the ones that do not exist yet.
     *
     * @param  array<int, string>  $names
     * @return Collection<int, Tag>
     */
    public function resolve(array $names): Collection
    {
        $tags = new Collection;

        foreach (array_unique(array_filter(array_map('trim', $names))) as $name) {
            $name = mb_substr($name, 0, 40);
            $slug = $this->slugger->base($name);

            // A tag is matched by its Arabic name or by its English alias, so a
            // thread tagged "alcohol" lands on the same tag as "كحول". The
            // plural is tried too, so "suppliers" does not open a second tag
            // beside "supplier".
            $candidates = [$name];
            if (preg_match('/^[\x20-\x7E]+$/', $name)) {
                $candidates[] = rtrim($name, 's');
                $candidates[] = $name.'s';
            }

            $tag = Tag::query()
                ->whereIn('name', $candidates)
                ->orWhereIn('name_en', $candidates)
                ->first();

            if (! $tag) {
                $tag = Tag::query()->firstOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'name_en' => preg_match('/^[\x20-\x7E]+$/', $name) ? $name : null],
                );
            }

            $tags->push($tag);
        }

        return $tags;
    }

    public function refreshCounts(): void
    {
        Tag::query()->each(function (Tag $tag) {
            $tag->forceFill(['questions_count' => $tag->questions()->count()])->save();
        });
    }
}
