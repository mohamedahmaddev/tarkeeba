<?php

namespace App\Import\Qa;

use App\Models\Comment;
use App\Models\User;
use App\Support\SearchText;
use Illuminate\Database\Eloquent\Model;

/**
 * The follow-ups from the same thread, posted by the account that carries the
 * record. One level deep: a reply to a reply joins the same thread.
 */
class CommentImporter
{
    public function __construct(
        private readonly ImportReport $report,
        private readonly AuthorPicker $authors,
    ) {}

    /** @return array<int, array{body:string, replies:array<int, array{body:string}>}> */
    public function clean(mixed $rows, int $index, string $where): array
    {
        $clean = [];

        foreach ((array) $rows as $position => $row) {
            $body = trim((string) (is_array($row) ? ($row['body'] ?? '') : ''));

            if ($body === '') {
                continue;
            }

            if (! Text::isArabic($body)) {
                $this->report->problem("record $index {$where} comment {$position}: not Arabic, so it was skipped");

                continue;
            }

            $clean[] = [
                'body' => $body,
                'replies' => array_values(array_filter(array_map(
                    fn ($reply) => ['body' => trim((string) (is_array($reply) ? ($reply['body'] ?? '') : ''))],
                    (array) (is_array($row) ? ($row['replies'] ?? []) : [])
                ), fn ($reply) => $reply['body'] !== '')),
            ];
        }

        return $clean;
    }

    /** @param  array<int, array{body:string, replies:array<int, array{body:string}>}>  $comments */
    public function count(array $comments): int
    {
        $total = 0;

        foreach ($comments as $comment) {
            $total += 1 + $this->count($comment['replies'] ?? []);
        }

        return $total;
    }

    /**
     * @param  array<int, array{body:string, replies:array<int, array{body:string}>}>  $comments
     */
    public function attach(Model $commentable, array $comments, ?User $account, ?Comment $parent = null): void
    {
        if ($account === null || $comments === []) {
            return;
        }

        $existing = $commentable->comments()->get();

        foreach ($comments as $comment) {
            $hash = hash('sha256', SearchText::normalize($comment['body']));
            $row = $existing->first(fn (Comment $candidate) => hash('sha256', SearchText::normalize($candidate->body)) === $hash);

            if ($row === null) {
                $row = $commentable->comments()->create([
                    'user_id' => $this->authors->authorFor($comment['body']) ?? $account->id,
                    'body' => $comment['body'],
                    'parent_id' => $parent?->id,
                    'is_seeded' => true,
                ]);
                $this->report->commentsCreated++;
            } else {
                $row->fill(['body' => $comment['body'], 'parent_id' => $parent?->id])->save();
                $this->report->commentsUpdated++;
            }

            $this->attach($commentable, $comment['replies'] ?? [], $account, $row);
        }
    }
}
