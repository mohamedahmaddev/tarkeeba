<?php

namespace App\Support;

use App\Models\Formula;
use App\Models\House;
use App\Models\Oil;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Schema.org blocks for the pages search engines actually index.
 */
class Schema
{
    /**
     * @param  Collection<int, Review>  $reviews
     */
    public static function product(Oil $oil, Collection $reviews): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $oil->displayName(),
            'description' => Str::limit(trim(strip_tags((string) $oil->description)), 300),
            'url' => $oil->url(),
            'category' => $oil->section?->name(),
        ];

        if ($oil->rating_count > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (float) $oil->rating_avg,
                'reviewCount' => (int) $oil->rating_count,
                'bestRating' => 5,
                'worstRating' => 1,
            ];
        }

        $offers = $oil->offers
            ->filter(fn ($offer) => $offer->price !== null)
            ->map(fn ($offer) => array_filter([
                '@type' => 'Offer',
                'name' => $offer->label,
                'price' => $offer->price,
                'priceCurrency' => $offer->currency,
                'url' => $offer->url,
                'seller' => ['@type' => 'Organization', 'name' => $offer->house?->displayName()],
            ]))
            ->values()
            ->all();

        if ($offers !== []) {
            $schema['offers'] = $offers;
        }

        $schema['review'] = $reviews->take(3)->map(fn (Review $review) => array_filter([
            '@type' => 'Review',
            'name' => $review->title,
            'reviewBody' => $review->body,
            'datePublished' => $review->created_at?->toDateString(),
            'author' => ['@type' => 'Person', 'name' => $review->user?->name],
            'reviewRating' => [
                '@type' => 'Rating',
                'ratingValue' => $review->rating,
                'bestRating' => 5,
                'worstRating' => 1,
            ],
        ]))->values()->all();

        return $schema;
    }

    public static function formula(Formula $formula, Collection $reviews): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'CreativeWork',
            'name' => $formula->title,
            'headline' => $formula->title,
            'url' => $formula->url(),
            'inLanguage' => app()->getLocale(),
            'datePublished' => $formula->published_at?->toDateString(),
            'dateModified' => $formula->updated_at?->toDateString(),
            'author' => ['@type' => 'Person', 'name' => $formula->author?->name, 'url' => $formula->author?->url()],
            'text' => Str::limit(trim(strip_tags((string) $formula->notes)), 500),
        ];

        if ($formula->oil) {
            $schema['about'] = ['@type' => 'Product', 'name' => $formula->oil->displayName(), 'url' => $formula->oil->url()];
        }

        if ($formula->section) {
            $schema['articleSection'] = $formula->section->name();
        }

        if ($formula->rating_count > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (float) $formula->rating_avg,
                'reviewCount' => (int) $formula->rating_count,
                'bestRating' => 5,
                'worstRating' => 1,
            ];
        }

        $schema['review'] = $reviews->take(3)->map(fn (Review $review) => array_filter([
            '@type' => 'Review',
            'name' => $review->title,
            'reviewBody' => $review->body,
            'author' => ['@type' => 'Person', 'name' => $review->user?->name],
            'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $review->rating, 'bestRating' => 5, 'worstRating' => 1],
        ]))->values()->all();

        return $schema;
    }

    public static function person(User $user): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => $user->name,
            'alternateName' => $user->username,
            'url' => $user->url(),
            'description' => Str::limit(trim(strip_tags((string) $user->bio)), 300),
        ];

        if ($user->rating_count > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (float) $user->rating_avg,
                'reviewCount' => (int) $user->rating_count,
                'bestRating' => 5,
                'worstRating' => 1,
            ];
        }

        return $schema;
    }

    public static function organization(House $house): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $house->displayName(),
            'url' => $house->url(),
            'description' => Str::limit(trim(strip_tags((string) $house->description)), 300),
            'address' => $house->country,
            'sameAs' => $house->website,
        ]);
    }
}
