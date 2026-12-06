<?php

namespace Database\Seeders;

use App\Enums\CategoryType;
use App\Models\CategoryCommissionRate;
use App\Models\Grade;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Seeds product-related commission config only:
 * - Grades (Premium / Standard / Economy)
 * - Category types A / B / C × grade commission % matrix
 */
class CommissionSeeder extends Seeder
{
    public function run(): void
    {
        $grades = [
            ['name' => 'Premium', 'sort_order' => 1],
            ['name' => 'Standard', 'sort_order' => 2],
            ['name' => 'Economy', 'sort_order' => 3],
        ];

        $gradeIds = [];

        foreach ($grades as $data) {
            $grade = Grade::query()->updateOrCreate(
                ['slug' => Str::slug($data['name'])],
                [
                    'name' => $data['name'],
                    'sort_order' => $data['sort_order'],
                    'is_active' => true,
                ]
            );
            $gradeIds[$data['name']] = $grade->id;
        }

        // Type A (popular) lowest cut, Type C (local) highest cut.
        $matrix = [
            CategoryType::A->value => ['Premium' => 5, 'Standard' => 7, 'Economy' => 8],
            CategoryType::B->value => ['Premium' => 10, 'Standard' => 12, 'Economy' => 14],
            CategoryType::C->value => ['Premium' => 15, 'Standard' => 18, 'Economy' => 20],
        ];

        foreach ($matrix as $type => $rates) {
            foreach ($rates as $gradeName => $percent) {
                CategoryCommissionRate::query()->updateOrCreate(
                    [
                        'category_type' => $type,
                        'grade_id' => $gradeIds[$gradeName],
                    ],
                    ['commission_percent' => $percent]
                );
            }
        }
    }
}
