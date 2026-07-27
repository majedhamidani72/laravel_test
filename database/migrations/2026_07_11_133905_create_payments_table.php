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

            $table->foreignId('order_id')
                ->constrained()
                ->cascadeOnDelete();

            // مبلغ پرداخت
            $table->unsignedBigInteger('amount');

            // نام درگاه
            $table->string('gateway')->default('zibal');

            // شناسه تراکنش زیبال
            $table->unsignedBigInteger('track_id')->nullable();

            // شماره مرجع بانک
            $table->unsignedBigInteger('ref_number')->nullable();

            // شماره کارت پرداخت کننده
            $table->string('card_number',20)->nullable();
            
            // کارمزد
            $table->unsignedInteger('fee')->default(0);

            // وضعیت پرداخت
            $table->enum('status',[
                'pending',
                'success',
                'failed'
            ])->default('pending');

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
