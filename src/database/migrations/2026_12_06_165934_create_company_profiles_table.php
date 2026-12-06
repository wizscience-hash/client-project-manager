<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->comment('自社名・屋号');
            $table->string('postal_code', 7)->nullable()->comment('郵便番号(ハイフンなし7桁)');
            $table->string('address1')->nullable()->comment('所在地1(都道府県・市区町村・番地)');
            $table->string('address2')->nullable()->comment('所在地2(建物名・階数・部屋番号)');
            $table->string('phone', 20)->nullable()->comment('代表電話番号');
            $table->string('email')->nullable()->comment('代表メールアドレス');
            $table->string('invoice_number', 14)->nullable()->comment('インボイス登録番号(T+13桁)');
            $table->text('bank_info')->nullable()->comment('振込先口座情報');
            $table->string('logo_path')->nullable()->comment('社判・ロゴ画像パス');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_profiles');
    }
};
