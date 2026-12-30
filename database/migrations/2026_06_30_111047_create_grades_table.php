<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            
            // العلاقات
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('batch_id')->constrained('batches')->onDelete('cascade');
            
            // تفاصيل الاختبار والدرجة
            $table->string('title'); // اسم الاختبار (مثال: اختبار نصفي، المشروع العملي، النهائي)
            $table->decimal('score', 5, 2); // الدرجة التي حصل عليها الطالب
            $table->decimal('max_score', 5, 2)->default(100.00); // الدرجة الكاملة للاختبار
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
