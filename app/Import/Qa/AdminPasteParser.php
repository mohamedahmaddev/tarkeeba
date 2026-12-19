<?php

namespace App\Import\Qa;

/**
 * Turns text pasted into the panel into the same records the corpus files
 * carry, so the panel runs the one import path the site already trusts. JSON
 * is taken as it is; plain text is read line by line with labels, which is how
 * a person writes a question and its answers by hand.
 */
class AdminPasteParser
{
    /** The label that starts a new question, longest first. */
    private const TITLE_LABELS = ['سؤال:', 'السؤال:', 'س:', 'q:', 'Q:', '#'];

    private const FIELD_LABELS = [
        'body' => ['نص:', 'النص:', 'body:'],
        'source_label' => ['اسم المصدر:', 'source_label:'],
        'source_url' => ['مصدر:', 'المصدر:', 'رابط:', 'source:', 'source_url:'],
        'tags' => ['وسوم:', 'الوسوم:', 'tags:'],
        'licence' => ['رخصة:', 'الرخصة:', 'licence:', 'license:'],
        'wording' => ['صياغة:', 'الصياغة:', 'wording:'],
    ];

    /**
     * @return array{records: array<int, array<string, mixed>>, errors: array<int, string>}
     */
    public function parse(string $text): array
    {
        $text = trim($text);

        if ($text === '') {
            return ['records' => [], 'errors' => []];
        }

        $first = mb_substr($text, 0, 1);

        return in_array($first, ['[', '{'], true) ? $this->fromJson($text) : $this->fromLines($text);
    }

    /**
     * @return array{records: array<int, array<string, mixed>>, errors: array<int, string>}
     */
    private function fromJson(string $text): array
    {
        $decoded = json_decode($text, true);

        if (! is_array($decoded)) {
            return ['records' => [], 'errors' => ['النص بيبدأ بـ JSON بس مش مقروء.']];
        }

        $records = match (true) {
            array_is_list($decoded) => $decoded,
            isset($decoded['records']) && is_array($decoded['records']) => $decoded['records'],
            default => [$decoded],
        };

        $errors = [];

        foreach ($records as $index => $record) {
            if (! is_array($record)) {
                $errors[] = sprintf('السجل %d مش كائن JSON، فاتجاهل.', $index + 1);
            }
        }

        return [
            'records' => array_values(array_filter($records, 'is_array')),
            'errors' => $errors,
        ];
    }

    /**
     * @return array{records: array<int, array<string, mixed>>, errors: array<int, string>}
     */
    private function fromLines(string $text): array
    {
        $records = [];
        $errors = [];
        $current = null;

        foreach (preg_split('/\R/u', $text) ?: [] as $index => $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (($title = $this->after($line, self::TITLE_LABELS)) !== null) {
                if ($current !== null) {
                    $records[] = $current;
                }

                $current = ['title' => $title, 'answers' => []];

                continue;
            }

            $field = $this->field($line);

            if ($field !== null) {
                [$key, $value] = $field;

                if ($current === null) {
                    $errors[] = sprintf('السطر %d: «%s» قبل أول سؤال، فاتجاهل.', $index + 1, $key);

                    continue;
                }

                if ($key === 'tags') {
                    $current['tags'] = $this->tags($value);
                } else {
                    $current[$key] = $value;
                }

                continue;
            }

            if (preg_match('/^[-•]\s*(.+)$/u', $line, $matches) === 1) {
                if ($current === null) {
                    $errors[] = sprintf('السطر %d: إجابة قبل أول سؤال، فاتجاهلها.', $index + 1);

                    continue;
                }

                $current['answers'][] = ['body' => trim($matches[1])];

                continue;
            }

            // A line with no label carries on the question, so a question
            // written over two lines stays one question.
            if ($current === null) {
                $errors[] = sprintf('السطر %d: نص بره أى سؤال، فاتجاهل.', $index + 1);

                continue;
            }

            $current['body'] = trim(((string) ($current['body'] ?? '')).' '.$line);
        }

        if ($current !== null) {
            $records[] = $current;
        }

        foreach ($records as &$record) {
            if (trim((string) ($record['body'] ?? '')) === '') {
                $record['body'] = (string) ($record['title'] ?? '');
            }
        }

        unset($record);

        return ['records' => $records, 'errors' => $errors];
    }

    /** @param  array<int, string>  $labels */
    private function after(string $line, array $labels): ?string
    {
        foreach ($labels as $label) {
            if (str_starts_with($line, $label)) {
                return trim(mb_substr($line, mb_strlen($label)));
            }
        }

        return null;
    }

    /** @return array{0: string, 1: string}|null */
    private function field(string $line): ?array
    {
        foreach (self::FIELD_LABELS as $key => $labels) {
            $value = $this->after($line, $labels);

            if ($value !== null) {
                return [$key, $value];
            }
        }

        return null;
    }

    /** @return array<int, string> */
    private function tags(string $value): array
    {
        return array_values(array_filter(array_map(
            fn (string $tag) => trim($tag),
            preg_split('/[,،]/u', $value) ?: []
        ), fn (string $tag) => $tag !== ''));
    }
}
