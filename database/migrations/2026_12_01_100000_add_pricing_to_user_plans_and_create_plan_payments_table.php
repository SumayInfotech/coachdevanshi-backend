<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan pricing (agreed total per plan) and manually recorded payments against a plan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_plans', function (Blueprint $table) {
            $table->decimal('total_amount', 12, 2)->nullable()->after('end_date');
            $table->string('currency', 3)->default('INR')->after('total_amount');
        });

        Schema::create('plan_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('user_uuid')->index();
            $table->uuid('user_plan_uuid')->index();
            $table->decimal('amount', 12, 2);
            $table->date('payment_date');
            $table->string('payment_method', 30);
            $table->string('transaction_id', 100)->nullable();
            $table->enum('status', ['Paid', 'Pending', 'Failed', 'Refunded'])->default('Paid');
            $table->text('notes')->nullable();
            $table->uuid('created_by_uuid')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_payments');

        Schema::table('user_plans', function (Blueprint $table) {
            $table->dropColumn(['total_amount', 'currency']);
        });
    }
};
