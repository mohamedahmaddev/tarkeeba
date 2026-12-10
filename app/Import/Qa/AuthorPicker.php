<?php

namespace App\Import\Qa;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Which account an imported answer or comment is written by, and the account
 * the import itself posts under.
 */
class AuthorPicker
{
    /** @var array<int, int>|null the site's own community accounts, in id order */
    private ?array $communityIds = null;

    /**
     * An imported answer is written by one of the site's own community accounts,
     * picked by the answer itself so the same member keeps the same voice on a
     * re-run and a thread reads as several people rather than one account.
     */
    public function authorFor(string $key): ?int
    {
        if ($this->communityIds === null) {
            $this->communityIds = User::query()
                ->where('is_community_account', true)
                ->orderBy('id')
                ->pluck('id')
                ->all();
        }

        if ($this->communityIds === []) {
            return null;
        }

        return $this->communityIds[crc32($key) % count($this->communityIds)];
    }

    public function importAccount(): User
    {
        $account = User::query()->firstOrCreate(
            ['username' => 'qa-import'],
            [
                'name' => 'مصادر عطور',
                'email' => 'qa-import@tarkeeba.local',
                'password' => Hash::make(Str::random(40)),
                'locale' => 'ar',
                'bio' => 'الحساب اللي بينشر أسئلة وأجوبة متجمّعة من مصادر عامة، وكل سطر فيه مصدره ورخصته.',
                'avatar_color' => 'ink',
            ]
        );

        $account->forceFill([
            'is_team' => true,
            'is_seeded' => true,
            'email_verified_at' => $account->email_verified_at ?? now(),
        ])->save();

        return $account;
    }
}
