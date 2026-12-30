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
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم المجموعة (مثل: مجموعة الويكند، أو مجموعة المساء A)
            
            // العلاقات (Foreign Keys)
            $table->foreignId('course_id')->constrained()->onDelete('cascade');
            $table->foreignId('classroom_id')->nullable()->constrained()->onDelete('cascade'); // القاعة اختيارية
            $table->foreignId('teacher_id')->constrained('users')->onDelete('cascade');
            
            $table->string('subject_name')->nullable(); // اسم المادة
            $table->string('room_number')->nullable(); // رقم القاعة نصياً عند عدم ربطها بقاعة
            $table->string('schedule_time')->nullable(); // وصف نصي حر للموعد
            $table->string('days')->nullable(); // أيام الدراسة، مثال: sat,mon,wed
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            $table->date('start_date'); // تاريخ بدء المجموعة
            $table->date('end_date')->nullable(); // تاريخ الانتهاء المتوقع
            $table->string('status')->default('active'); // حالة المجموعة: active, completed, cancelled
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
