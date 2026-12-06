<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->comment('宛先顧客ID');
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete()->comment('関連案件ID');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->comment('発行担当者ID');
            $table->foreignId('source_document_id')->nullable()->constrained('documents')->nullOnDelete()->comment('複製元帳票ID(見積→請求追跡用)');
            $table->string('type', 20)->comment('帳票種別(estimate/invoice)');
            $table->string('document_number', 50)->unique()->comment('帳票番号');
            $table->string('title')->comment('件名');
            $table->date('issue_date')->comment('発行日');
            $table->date('due_date')->nullable()->comment('有効期限・支払期限');
            $table->string('status', 20)->default('draft')->comment('状態(draft/sent/accepted/paid/canceled)');
            $table->integer('subtotal')->default(0)->comment('税抜小計');
            $table->integer('tax_amount')->default(0)->comment('消費税額');
            $table->integer('total_amount')->default(0)->comment('税込合計');
            $table->text('notes')->nullable()->comment('備考欄');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
