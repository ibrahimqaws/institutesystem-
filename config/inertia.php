<?php

/**
 * إعدادات Inertia الخاصة بالمشروع.
 * المجلد الفعلي للصفحات هو resources/js/Pages (حرف P كبير)، بينما الافتراضي في Inertia 2 هو js/pages،
 * وعلى لينكس (حساس لحالة الأحرف) كان assertInertia()->component() سيفشل بسبب ذلك.
 * القيم غير المذكورة هنا (مثل ssr) تُدمج من إعدادات الحزمة الافتراضية.
 */
return [

    'testing' => [
        'ensure_pages_exist' => true,
        'page_paths' => [
            resource_path('js/Pages'),
        ],
        'page_extensions' => ['js', 'jsx', 'svelte', 'ts', 'tsx', 'vue'],
    ],

];
