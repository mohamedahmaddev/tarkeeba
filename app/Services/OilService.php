<?php

namespace App\Services;

use App\Data\OilData;
use App\Models\Oil;
use App\Models\OilOffer;
use App\Models\User;
use App\Repositories\Contracts\OilRepositoryInterface;
use Illuminate\Validation\ValidationException;

class OilService
{
    public function __construct(
        private readonly OilRepositoryInterface $oils,
        private readonly Slugger $slugger,
        private readonly SpamGuard $spam,
    ) {}

    public function create(User $user, OilData $data): Oil
    {
        $this->guard($user, $data->name.' '.$data->description);

        return $this->oils->create([
            'slug' => $this->slugger->unique($data->name, Oil::class),
            'name' => $data->name,
            'name_en' => $data->nameEn,
            'section_id' => $data->sectionId,
            'origin' => $data->origin,
            'family' => $data->family,
            'description' => $data->description,
            'created_by' => $user->id,
        ]);
    }

    public function addOffer(User $user, Oil $oil, array $attributes): OilOffer
    {
        $this->guard($user, ($attributes['label'] ?? '').' '.($attributes['notes'] ?? ''));

        $offer = $oil->offers()->create([
            'house_id' => $attributes['house_id'],
            'label' => $attributes['label'] ?? null,
            'concentration' => $attributes['concentration'] ?? null,
            'size_ml' => $attributes['size_ml'] ?? null,
            'price' => $attributes['price'] ?? null,
            'currency' => $attributes['currency'] ?? null,
            'url' => $attributes['url'] ?? null,
            'notes' => $attributes['notes'] ?? null,
            'created_by' => $user->id,
        ]);

        $this->refreshOffersCount($oil);

        return $offer;
    }

    public function refreshOffersCount(Oil $oil): void
    {
        $oil->forceFill(['offers_count' => $oil->offers()->count()])->save();
    }

    private function guard(User $user, string $text): void
    {
        if ($user->isBanned()) {
            throw ValidationException::withMessages(['name' => __('site.errors.banned')]);
        }

        if ($this->spam->isHard($this->spam->inspect($user, $text))) {
            throw ValidationException::withMessages(['name' => __('site.errors.spam_suspected')]);
        }
    }
}
