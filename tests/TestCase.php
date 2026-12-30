<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // لا نحتاج ملفات public/build لتشغيل الاختبارات (@vite في app.blade.php)
        $this->withoutVite();
    }
}
