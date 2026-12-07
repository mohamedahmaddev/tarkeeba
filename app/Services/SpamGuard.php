<?php

namespace App\Services;

use App\Models\User;

/**
 * Cheap, explainable first line of defence for user submitted content.
 * It never blocks silently: a suspicious post is stored as "pending" so a
 * moderator can look at it, and the author is told so.
 */
class SpamGuard
{
    private const BLOCKED_WORDS = [
        'casino', 'viagra', 'porn', 'sex ', 'loan', 'bitcoin giveaway', 'free crypto',
        'كازينو', 'قروض', 'ربح سريع', 'جنس', 'هاك', 'تهكير',
    ];

    /**
     * @return array<int, string> machine keys for the reasons that were triggered
     */
    public function inspect(User $user, string $text, ?string $title = null): array
    {
        $reasons = [];
        $haystack = mb_strtolower($title.' '.$text);

        if ($user->created_at && $user->created_at->diffInMinutes(now()) < 10) {
            $reasons[] = 'new_account';
        }

        $links = preg_match_all('#https?://#i', $haystack);
        if ($links >= 3) {
            $reasons[] = 'many_links';
        }

        foreach (self::BLOCKED_WORDS as $word) {
            if (str_contains($haystack, $word)) {
                $reasons[] = 'blocked_word';
                break;
            }
        }

        if (preg_match('/[A-Z]{12,}/', $title ?? '')) {
            $reasons[] = 'shouting';
        }

        return array_values(array_unique($reasons));
    }

    /**
     * Reasons serious enough to hold the content back for a moderator.
     *
     * @param  array<int, string>  $reasons
     */
    public function isHard(array $reasons): bool
    {
        return array_intersect($reasons, ['blocked_word', 'many_links', 'shouting']) !== [];
    }
}
