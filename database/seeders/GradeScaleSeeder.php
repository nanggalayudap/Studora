<?php

namespace Database\Seeders;

use App\Models\GradeScale;
use Illuminate\Database\Seeder;

class GradeScaleSeeder extends Seeder
{
    /**
     * Seed the default configurable Indonesian academic grade scale idempotently.
     */
    public function run(): void
    {
        if (GradeScale::query()->exists()) {
            return;
        }

        $scale = GradeScale::query()->create([
            'name' => 'Skala Standar 4.00 (A - E)',
            'is_default' => true,
        ]);

        $items = [
            ['letter_grade' => 'A', 'min_score' => 85.00, 'max_score' => 100.00, 'grade_point' => 4.00],
            ['letter_grade' => 'AB', 'min_score' => 75.00, 'max_score' => 84.99, 'grade_point' => 3.50],
            ['letter_grade' => 'B', 'min_score' => 65.00, 'max_score' => 74.99, 'grade_point' => 3.00],
            ['letter_grade' => 'BC', 'min_score' => 60.00, 'max_score' => 64.99, 'grade_point' => 2.50],
            ['letter_grade' => 'C', 'min_score' => 50.00, 'max_score' => 59.99, 'grade_point' => 2.00],
            ['letter_grade' => 'D', 'min_score' => 40.00, 'max_score' => 49.99, 'grade_point' => 1.00],
            ['letter_grade' => 'E', 'min_score' => 0.00, 'max_score' => 39.99, 'grade_point' => 0.00],
        ];

        $scale->items()->createMany($items);
    }
}
