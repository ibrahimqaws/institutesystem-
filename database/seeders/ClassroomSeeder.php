<?php

namespace Database\Seeders;

use App\Models\Classroom;
use Illuminate\Database\Seeder;

class ClassroomSeeder extends Seeder
{
    public const ROOMS = [
        ['قاعة 101', 30, 'lecture'],
        ['قاعة 102', 25, 'lecture'],
        ['القاعة الكبرى', 60, 'hall'],
        ['مختبر الحاسوب A', 20, 'lab'],
        ['مختبر الحاسوب B', 20, 'lab'],
        ['ورشة المشاريع', 18, 'workshop'],
    ];

    public function run(): void
    {
        // updateOrCreate بالاسم: آمن لإعادة التشغيل بدون تكرار
        foreach (self::ROOMS as [$name, $capacity, $type]) {
            Classroom::updateOrCreate(
                ['name' => $name],
                ['capacity' => $capacity, 'type' => $type]
            );
        }
    }
}
