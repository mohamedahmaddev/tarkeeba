<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\OilOffer;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::query()->where('is_seeded', false)->where('is_admin', false)->get();
        $batches = Batch::query()->where('is_seeded', false)->get();
        $offers = OilOffer::query()->limit(12)->get();

        $bodies = [
            'نفس النتيجة عندي تقريباً، بس احتاج شهر زيادة عشان الريحة تهدى.',
            'جربت نفس النسبة على زيت تاني والفرق واضح في الثبات.',
            'الطريقة مكتوبة بوضوح، شكراً على تسجيل الملاحظات مع الوقت.',
            'Tried this ratio and it held up, though I needed two extra weeks of rest.',
        ];

        foreach ($batches as $index => $batch) {
            foreach ($users->take(3) as $offset => $user) {
                if ($user->id === $batch->author_id) {
                    continue;
                }

                Review::query()->updateOrCreate(
                    ['user_id' => $user->id, 'reviewable_type' => 'batch', 'reviewable_id' => $batch->id],
                    [
                        'rating' => 3 + (($index + $offset) % 3),
                        'body' => $bodies[($index + $offset) % count($bodies)],
                        'status' => Review::STATUS_PUBLISHED,
                        'is_seeded' => true,
                    ],
                );
            }
        }

        foreach ($offers as $index => $offer) {
            foreach ($users->take(2) as $offset => $user) {
                Review::query()->updateOrCreate(
                    ['user_id' => $user->id, 'reviewable_type' => 'offer', 'reviewable_id' => $offer->id],
                    [
                        'rating' => 3 + (($index + $offset) % 3),
                        'body' => $bodies[($index + $offset) % count($bodies)],
                        'status' => Review::STATUS_PUBLISHED,
                        'is_seeded' => true,
                    ],
                );
            }
        }
    }
}
