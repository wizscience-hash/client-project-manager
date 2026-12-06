<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->comment('顧客ID');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->comment('案件担当者ID');
            $table->string('title')->comment('案件名');
            $table->string('status', 30)->default('negotiating')->comment('進捗(negotiating/in_progress/completed/lost)');
            $table->date('start_date')->nullable()->comment('開始予定日');
            $table->date('due_date')->nullable()->comment('納期・完了予定日');
            $table->integer('budget')->nullable()->comment('予定予算');
            $table->text('description')->nullable()->comment('案件概要');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};

