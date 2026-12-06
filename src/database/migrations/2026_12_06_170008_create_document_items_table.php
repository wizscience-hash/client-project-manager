<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete()->comment('帳票ID');
            $table->integer('sort_order')->default(1)->comment('表示順');
            $table->string('item_name')->comment('品目名');
            $table->decimal('quantity', 10, 2)->default(1)->comment('数量');
            $table->string('unit', 20)->nullable()->comment('単位');
            $table->integer('unit_price')->default(0)->comment('単価');
            $table->integer('tax_rate')->default(10)->comment('税率(10/8/0)');
            $table->integer('amount')->default(0)->comment('行小計');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_items');
    }
};
