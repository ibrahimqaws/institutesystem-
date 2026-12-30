<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    public const COURSES = [
        [
            'title' => 'دبلومة تطوير الويب باستخدام Laravel & Vue.js',
            'description' => 'كورس متكامل لبناء تطبيقات الويب الحديثة من الصفر وحتى الاحتراف.',
            'price' => 2500.00, 'duration_hours' => 80,
        ],
        [
            'title' => 'أساسيات البرمجة بلغة Python والذكاء الاصطناعي',
            'description' => 'تعلم لغة بايثون وكيفية التعامل مع مكتبات تحليل البيانات ونماذج الـ AI.',
            'price' => 3000.00, 'duration_hours' => 90,
        ],
        [
            'title' => 'اللغة الإنجليزية للمحادثة - المستوى المتوسط',
            'description' => 'تدريب مكثف على المحادثة والاستماع وبناء الثقة في الحديث اليومي والمهني.',
            'price' => 1200.00, 'duration_hours' => 48,
        ],
        [
            'title' => 'المحاسبة المالية وبرنامج Excel المتقدم',
            'description' => 'مبادئ المحاسبة والقيود اليومية والقوائم المالية مع تطبيقات عملية على Excel.',
            'price' => 1800.00, 'duration_hours' => 60,
        ],
        [
            'title' => 'التصميم الجرافيكي باستخدام Photoshop وIllustrator',
            'description' => 'تصميم الهويات والإعلانات والمطبوعات باحترافية مع مشاريع تطبيقية.',
            'price' => 1600.00, 'duration_hours' => 55,
        ],
        [
            'title' => 'إدارة المشاريع الاحترافية PMP',
            'description' => 'التحضير لاختبار PMP: المفاهيم والأدوات وأدلة إدارة المشاريع.',
            'price' => 2800.00, 'duration_hours' => 70,
        ],
        [
            'title' => 'التسويق الرقمي ووسائل التواصل الاجتماعي',
            'description' => 'بناء الحملات الإعلانية وإدارة المحتوى وتحليل نتائج الأداء.',
            'price' => 1400.00, 'duration_hours' => 40,
        ],
        [
            'title' => 'أمن المعلومات والشبكات للمبتدئين',
            'description' => 'أساسيات الشبكات والحماية واكتشاف الثغرات الشائعة وطرق التصدي لها.',
            'price' => 2200.00, 'duration_hours' => 64,
        ],
    ];

    public function run(): void
    {
        foreach (self::COURSES as $c) {
            Course::updateOrCreate(['title' => $c['title']], $c);
        }
    }
}
