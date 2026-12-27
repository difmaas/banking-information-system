<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_products', function (Blueprint $table): void {
            $table->decimal('late_fee_daily_rate', 8, 4)->default(0.1);
            $table->unsignedSmallInteger('grace_period_days')->default(0);
        });

        Schema::table('loans', function (Blueprint $table): void {
            $table->unsignedInteger('days_past_due')->default(0);
            $table->string('collectibility')->default('Lancar');
            $table->decimal('accrued_interest', 15, 2)->default(0);
            $table->decimal('penalty_outstanding', 15, 2)->default(0);
            $table->decimal('advance_balance', 15, 2)->default(0);
            $table->date('last_accrued_on')->nullable();
            $table->timestamp('written_off_at')->nullable();
        });

        Schema::table('installments', function (Blueprint $table): void {
            $table->decimal('paid_principal', 15, 2)->default(0);
            $table->decimal('paid_interest', 15, 2)->default(0);
            $table->decimal('paid_penalty', 15, 2)->default(0);
            $table->decimal('penalty_outstanding', 15, 2)->default(0);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique('payments_installment_id_unique');
            $table->string('type')->default('payment');
            $table->decimal('principal_amount', 15, 2)->default(0);
            $table->decimal('interest_amount', 15, 2)->default(0);
            $table->decimal('penalty_amount', 15, 2)->default(0);
            $table->decimal('advance_amount', 15, 2)->default(0);
            $table->decimal('interest_receivable_amount', 15, 2)->default(0);
        });

        Schema::create('loan_penalties', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('installment_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('days_past_due');
            $table->decimal('amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->string('status')->default('Outstanding');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['installment_id', 'date']);
        });

        Schema::create('payment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('installment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('loan_penalty_id')->nullable()->constrained('loan_penalties')->nullOnDelete();
            $table->string('component');
            $table->decimal('amount', 15, 2);
            $table->timestamps();

            $table->index(['payment_id', 'component']);
        });

        Schema::create('payment_reversals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->text('reason');
            $table->timestamp('reversed_at');
            $table->timestamps();
        });

        Schema::create('loan_restructures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('Reschedule');
            $table->unsignedInteger('old_tenor_months');
            $table->unsignedInteger('new_tenor_months');
            $table->decimal('old_interest_rate', 5, 2);
            $table->decimal('new_interest_rate', 5, 2);
            $table->decimal('old_outstanding', 15, 2);
            $table->decimal('new_outstanding', 15, 2);
            $table->text('reason');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('restructured_at');
            $table->timestamps();
        });

        Schema::create('loan_write_offs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->decimal('principal_amount', 15, 2);
            $table->decimal('interest_amount', 15, 2);
            $table->decimal('penalty_amount', 15, 2);
            $table->text('reason');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('written_off_at');
            $table->timestamps();
        });

        Schema::create('gl_account_mappings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_product_id')->constrained()->cascadeOnDelete();
            $table->string('event');
            $table->string('role');
            $table->string('account_code');
            $table->timestamps();

            $table->unique(['loan_product_id', 'event', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gl_account_mappings');
        Schema::dropIfExists('loan_write_offs');
        Schema::dropIfExists('loan_restructures');
        Schema::dropIfExists('payment_reversals');
        Schema::dropIfExists('loan_penalties');
        Schema::dropIfExists('payment_allocations');

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn([
                'type',
                'principal_amount',
                'interest_amount',
                'penalty_amount',
                'advance_amount',
                'interest_receivable_amount',
            ]);
            $table->unique('installment_id', 'payments_installment_id_unique');
        });

        Schema::table('installments', function (Blueprint $table): void {
            $table->dropColumn([
                'paid_principal',
                'paid_interest',
                'paid_penalty',
                'penalty_outstanding',
            ]);
        });

        Schema::table('loans', function (Blueprint $table): void {
            $table->dropColumn([
                'days_past_due',
                'collectibility',
                'accrued_interest',
                'penalty_outstanding',
                'advance_balance',
                'last_accrued_on',
                'written_off_at',
            ]);
        });

        Schema::table('loan_products', function (Blueprint $table): void {
            $table->dropColumn(['late_fee_daily_rate', 'grace_period_days']);
        });
    }
};
