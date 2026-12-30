<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * الترتيب مهم: القاعات والكورسات والمستخدمون أولاً، ثم البيانات التجريبية الكاملة.
     * كل الـ Seeders آمنة لإعادة التشغيل (لا تكرر السجلات).
     */
    public function run(): void
    {
        $this->call([
            ClassroomSeeder::class,
            CourseSeeder::class,
            UserSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
