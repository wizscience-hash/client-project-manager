<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->comment('主担当者ID');
            $table->string('company_name')->comment('取引先会社名');
            $table->string('department', 100)->nullable()->comment('先方部署名');
            $table->string('contact_name', 100)->nullable()->comment('先方担当者名');
            $table->string('honorific', 20)->default('御中')->comment('敬称(御中/様)');
            $table->string('postal_code', 7)->nullable()->comment('郵便番号(ハイフンなし7桁)');
            $table->string('address1')->nullable()->comment('住所1(都道府県・市区町村・番地)');
            $table->string('address2')->nullable()->comment('住所2(建物名・階数・部屋番号)');
            $table->string('phone', 20)->nullable()->comment('電話番号');
            $table->string('email')->nullable()->comment('メールアドレス');
            $table->text('notes')->nullable()->comment('社内共有メモ');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};

