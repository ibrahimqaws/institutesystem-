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
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            
            // العلاقات
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade'); // الطالب (مستخدم من جدول users)
            $table->foreignId('batch_id')->constrained('batches')->onDelete('cascade');   // المجموعة الدراسية
            
            $table->date('enrollment_date'); // تاريخ التسجيل في الكورس
            $table->string('status')->default('active'); // حالة الطالب في الكورس: active, dropped, completed
            $table->timestamps();
            
            // منع تسجيل الطالب في نفس المجموعة مرتين بالخطأ
            $table->unique(['student_id', 'batch_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
