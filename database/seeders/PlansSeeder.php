<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Subscriptions\Models\Plan;
use Illuminate\Database\Seeder;

/** Default subscription plans. Safe to run in any environment (idempotent by name_en). */
class PlansSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name_ar' => 'الأساسية', 'name_en' => 'Basic', 'sort_order' => 1,
                'description_ar' => 'للمدرس المبتدئ', 'description_en' => 'For a teacher starting out',
                'prices' => [
                    ['key' => '1m', 'label_ar' => 'شهر', 'label_en' => '1 month', 'months' => 1, 'price_cents' => 30000],
                    ['key' => '12m', 'label_ar' => 'سنة', 'label_en' => '1 year', 'months' => 12, 'price_cents' => 300000],
                ],
                'features' => [
                    'has_chapters' => false, 'has_exams' => true, 'has_assistants' => false, 'has_live' => false,
                    'has_assignments' => true, 'max_students' => 150, 'max_courses' => 5,
                ],
            ],
            [
                'name_ar' => 'الاحترافية', 'name_en' => 'Pro', 'sort_order' => 2,
                'description_ar' => 'كل المزايا مع المساعدين والبث المباشر', 'description_en' => 'Everything, with assistants and live sessions',
                'prices' => [
                    ['key' => '1m', 'label_ar' => 'شهر', 'label_en' => '1 month', 'months' => 1, 'price_cents' => 75000],
                    ['key' => '12m', 'label_ar' => 'سنة', 'label_en' => '1 year', 'months' => 12, 'price_cents' => 750000],
                ],
                'features' => [
                    'has_chapters' => true, 'has_exams' => true, 'has_assistants' => true, 'has_live' => true,
                    'has_assignments' => true, 'max_students' => -1, 'max_courses' => -1,
                ],
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['name_en' => $plan['name_en']], $plan + ['is_active' => true]);
        }
    }
}
