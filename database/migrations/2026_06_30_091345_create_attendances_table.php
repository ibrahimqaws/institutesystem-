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
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            
            // العلاقات
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('batch_id')->constrained('batches')->onDelete('cascade');
            $table->foreignId('teacher_id')->nullable()->constrained('users')->onDelete('cascade'); // المدرس الذي سجّل الحضور
            
            $table->date('date'); // تاريخ اليوم الدراسي
            $table->string('status'); // حالة الحضور: present (حاضر), absent (غائب), late (متأخر)
            $table->text('remarks')->nullable(); // ملاحظات المدرس (مثلاً: غادر باكراً، أو غياب بعذر)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
