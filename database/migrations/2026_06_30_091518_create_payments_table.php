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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            
            // العلاقات
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade'); // الطالب الذي دفع
            $table->foreignId('batch_id')->constrained('batches')->onDelete('cascade');   // القسط تابع لأي مجموعة/كورس
            
            // تفاصيل المالية
            $table->decimal('amount_paid', 12, 2); // المبلغ المدفوع في هذه الدفعة
            $table->date('payment_date'); // تاريخ الدفع
            $table->string('payment_method')->default('cash'); // طريقة الدفع: cash, bank_transfer, online
            $table->string('receipt_number')->unique(); // رقم السند/الفاتورة للتوثيق
            $table->text('notes')->nullable(); // ملاحظات إضافية
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
