<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * A view is a real visit from someone other than the owner: no bots, no
 * logged-in admin, not the account that created the row, and one count per
 * visitor per row every six hours so a refresh does not inflate it.
 */
class ViewCounter
{
    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|preview|headless|monitor|curl|wget|python-requests/i';

    public static function hit(Model $model, string $key): void
    {
        $request = request();

        if (! $request->isMethod('GET')) {
            return;
        }

        $agent = (string) $request->userAgent();

        if ($agent === '' || preg_match(self::BOTS, $agent) === 1) {
            return;
        }

        $user = $request->user();

        if ($user !== null) {
            if ((bool) ($user->is_admin ?? false)) {
                return;
            }

            if (isset($model->created_by) && (int) $model->created_by === (int) $user->getKey()) {
                return;
            }
        }

        $visitor = $request->hasSession() ? $request->session()->getId() : (string) $request->ip();
        $seen = 'viewed:'.$key.':'.$model->getKey().':'.$visitor;

        if (! Cache::add($seen, 1, now()->addHours(6))) {
            return;
        }

        $model->newQuery()->whereKey($model->getKey())->increment('views_count');
        $model->setAttribute('views_count', ((int) $model->getAttribute('views_count')) + 1);
    }
}
