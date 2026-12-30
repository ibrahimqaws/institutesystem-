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
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم أو رقم القاعة (مثل: قاعة 101 أو مختبر الحاسوب A)
            $table->integer('capacity'); // السعة الاستيعابية القصوى للقاعة
            $table->string('type')->default('lecture'); // نوع القاعة: محاضرة عادية، مختبر حواسيب، إلخ
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('classrooms');
    }
};
