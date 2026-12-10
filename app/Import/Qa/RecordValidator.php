<?php

namespace App\Import\Qa;

use App\Models\AlcoholBrand;
use App\Models\AlcoholType;
use App\Support\PhonePriceGuard;

/**
 * One record from a corpus, checked and shaped for the site: Arabic only, a
 * licence for the wording, an https source, no phone numbers or prices, and
 * answers that carry something. A record it refuses is reported, not thrown.
 */
class RecordValidator
{
    /** Licences that allow the text to be shown as it was written. */
    private const REUSE_LICENCES = ['cc-by', 'cc-by-sa', 'cc0', 'public-domain', 'pd'];

    public function __construct(
        private readonly ImportReport $report,
        private readonly CommentImporter $comments,
        private readonly PhonePriceGuard $guard,
        private readonly bool $allowShort = false,
        private readonly bool $keepNames = false,
    ) {}

    public function validate(mixed $record, int $index): ?array
    {
        if (! is_array($record)) {
            $this->report->problem("record $index: not an object");

            return null;
        }

        // The site is Arabic. A record harvested from an English source
        // carries its Arabic rendering beside the original; that rendering is
        // what gets published, and a record with none is refused rather than
        // putting English on an Arabic page.
        $title = trim((string) ($record['title_ar'] ?? '')) ?: trim((string) ($record['title'] ?? ''));
        $body = trim((string) ($record['body_ar'] ?? '')) ?: trim((string) ($record['body'] ?? ''));
        $url = trim((string) ($record['source_url'] ?? ''));
        $licence = trim((string) ($record['licence'] ?? ''));

        if (! Text::isArabic($title) || ! Text::isArabic($body)) {
            $this->report->problem("record $index: no Arabic text to publish (source language is not Arabic and no Arabic rendering was given)");

            return null;
        }

        if (mb_strlen($title) < 10 || mb_strlen($title) > 200) {
            $this->report->problem("record $index: title must be 10 to 200 characters");

            return null;
        }

        if (mb_strlen($body) < 10) {
            $this->report->problem("record $index: body is too short");

            return null;
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false || ! str_starts_with($url, 'https://')) {
            $this->report->problem("record $index: source_url must be an https link");

            return null;
        }

        if ($licence === '') {
            $this->report->problem("record $index: no licence given, and every record carries one");

            return null;
        }

        // «quoted» is a group member's own words, published as written and
        // attributed to the group post it came from. It is quotation with the
        // link beside it, not a licence to reuse the text, so it does not need
        // a reuse licence; it does need the group post it came from.
        $wording = strtolower(trim((string) ($record['wording'] ?? 'paraphrase')));
        $wording = in_array($wording, ['verbatim', 'quoted'], true) ? $wording : 'paraphrase';

        $platform = trim((string) ($record['source_platform'] ?? ''));

        if ($wording === 'quoted' && $platform !== 'facebook_group') {
            $this->report->problem("record $index: quoted wording is only for a group post, and this record names no group");

            return null;
        }

        if ($wording === 'verbatim' && ! $this->licenceAllowsReuse($licence)) {
            $this->report->problem("record $index: verbatim text under licence «{$licence}», which does not allow reuse");

            return null;
        }

        // No prices, no phone numbers, no supplier advertising, whatever the
        // wording: with the group's own text going up as written, the check
        // has to happen here instead of in a rewrite.
        if (($reason = $this->guard->find($body)) !== null) {
            $this->report->problem("record $index: the question body carries {$reason}, so the record was refused");

            return null;
        }

        $askedBy = trim((string) ($record['asked_by'] ?? ''));
        $answers = [];

        foreach ((array) ($record['answers'] ?? []) as $position => $answer) {
            $answerBody = trim((string) ($answer['body_ar'] ?? '')) ?: trim((string) ($answer['body'] ?? ''));

            if ($answerBody !== '' && ! Text::isArabic($answerBody) && ! Text::isNumericOnly($answerBody)) {
                $this->report->problem("record $index answer $position: no Arabic text to publish, so the answer was skipped");

                continue;
            }

            // A four-character reply is dropped and logged; the question still
            // lands with the answers that carry something. Losing a whole
            // thread over one thin answer is the worse trade.
            // A group answer is often one line, sometimes one word: «يورو فارم».
            // Padding it would be inventing, so --allow-short keeps what was
            // actually said; the default still drops a thin answer.
            $minimum = $this->allowShort ? 2 : 10;

            if (mb_strlen($answerBody) < $minimum) {
                $this->report->problem(sprintf(
                    'record %d answer %d: body is %d characters, under %d, so the answer was skipped',
                    $index,
                    $position,
                    mb_strlen($answerBody),
                    $minimum
                ));

                continue;
            }

            if (($reason = $this->guard->find($answerBody)) !== null) {
                $this->report->problem("record $index answer $position: the answer carries {$reason}, so it was skipped");

                continue;
            }

            $answerWording = strtolower(trim((string) ($answer['wording'] ?? $wording)));
            $answerWording = in_array($answerWording, ['verbatim', 'quoted'], true) ? $answerWording : 'paraphrase';
            $answerLicence = trim((string) ($answer['licence'] ?? $licence));

            if ($answerWording === 'verbatim' && ! $this->licenceAllowsReuse($answerLicence)) {
                $this->report->problem("record $index answer $position: verbatim text under licence «{$answerLicence}»");

                return null;
            }

            $author = trim((string) ($answer['author_name'] ?? ''));

            if ($author !== '' && trim((string) ($answer['source_url'] ?? $url)) === '') {
                $this->report->problem("record $index answer $position: a name with no link beside it");

                return null;
            }

            // A commenter's name is not imported: the comment link already says
            // who said it, and the person never agreed to be on the site. The
            // record still carries whether that name was an alias, so a name
            // kept in some future case cannot be rendered as a real one.
            if (! $this->keepNames) {
                $author = '';
            }

            $answers[] = [
                'comments' => $this->comments->clean($answer['comments'] ?? [], $index, 'answer '.$position),
                'body' => $answerBody,
                'author_name' => $author !== '' ? $author : null,
                'author_is_alias' => (bool) ($answer['author_is_alias'] ?? false),
                'author_role' => trim((string) ($answer['author_role'] ?? '')) ?: null,
                'source_url' => trim((string) ($answer['source_url'] ?? '')) ?: null,
                'licence' => $answerLicence,
                'wording' => $answerWording,
            ];
        }

        // A safety answer is the site's own text, so it is written here and
        // never copied from a member: the record carries it as plain Arabic
        // under «safety_answer». It is the only reason a record may arrive with
        // no imported answers at all, which is what happens when the replies in
        // the thread give advice that must not be published.
        $safety = $record['safety_answer'] ?? null;
        $safetyBody = is_array($safety)
            ? trim((string) ($safety['body_ar'] ?? $safety['body'] ?? ''))
            : trim((string) $safety);

        if ($safetyBody !== '' && ! Text::isArabic($safetyBody)) {
            $this->report->problem("record $index: the safety answer must be written in Arabic");

            return null;
        }

        if ($safetyBody !== '' && mb_strlen($safetyBody) < 60) {
            $this->report->problem("record $index: the safety answer is too short to say anything useful");

            return null;
        }

        if ($answers === [] && $safetyBody === '') {
            $this->report->problem("record $index: no answers");

            return null;
        }

        return [
            'title' => $title,
            'body' => $body,
            'asked_by' => $askedBy !== '' ? $askedBy : null,
            'source_url' => $url,
            'source_label' => trim((string) ($record['source_label'] ?? '')) ?: parse_url($url, PHP_URL_HOST),
            'source_platform' => trim((string) ($record['source_platform'] ?? '')) ?: null,
            'published_at' => trim((string) ($record['published_at'] ?? '')) ?: null,
            'licence' => $licence,
            'wording' => $wording,
            'import_note' => $this->note($record),
            'tags' => array_values(array_filter(array_map(
                fn ($tag) => trim((string) $tag),
                (array) ($record['tags'] ?? [])
            ))),
            'answers' => $answers,
            'safety_answer' => $safetyBody !== '' ? $safetyBody : null,
            'comments' => $this->comments->clean($record['comments'] ?? [], $index, 'record'),
            'alcohol_brand_id' => $this->alcoholId(AlcoholBrand::class, $record['alcohol_brand'] ?? null, $index, 'alcohol_brand'),
            'alcohol_type_id' => $this->alcoholId(AlcoholType::class, $record['alcohol_type'] ?? null, $index, 'alcohol_type'),
        ];
    }

    private function alcoholId(string $model, mixed $slug, int $index, string $field): ?int
    {
        $slug = trim((string) $slug);

        if ($slug === '') {
            return null;
        }

        $id = $model::query()->where('slug', $slug)->value('id');

        if ($id === null) {
            $this->report->problem("record {$index}: {$field} «{$slug}» is not on the site, so the question was not tied to it");
        }

        return $id === null ? null : (int) $id;
    }

    private function note(array $record): ?string
    {
        $parts = [];

        foreach (['published_at_note', 'omitted', 'import_note'] as $field) {
            $value = $record[$field] ?? null;

            if (is_array($value)) {
                // What was left out is kept as the reason alone: the person it
                // came from is not named anywhere on the site.
                $value = implode(' | ', array_map(function ($item) {
                    if (is_array($item)) {
                        return (string) ($item['reason'] ?? $item['note'] ?? '');
                    }

                    return (string) $item;
                }, $value));
            }

            $value = trim((string) $value);

            if ($value !== '') {
                $parts[] = $value;
            }
        }

        return $parts === [] ? null : implode("\n", $parts);
    }

    private function licenceAllowsReuse(string $licence): bool
    {
        $licence = strtolower($licence);

        foreach (self::REUSE_LICENCES as $allowed) {
            if (str_starts_with($licence, $allowed)) {
                return true;
            }
        }

        return false;
    }
}
