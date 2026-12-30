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
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('title'); // عنوان المصروف (مثال: راتب الأستاذ أحمد، فاتورة كهرباء، إيجار المقر)
            $table->string('category'); // التصنيف: salary (رواتب), rent (إيجار), utilities (فواتير), marketing (تسويق), other
            $table->decimal('amount', 12, 2); // قيمة المبلغ المصروف
            $table->date('expense_date'); // تاريخ الصرف
            
            // حقل اختياري لربط الراتب بمدرس معين إذا كان نوع التصنيف salary
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null'); 
            
            $table->text('notes')->nullable(); // ملاحظات إضافية
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
