<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loan_analyses', function (Blueprint $table): void {
            $table->unsignedTinyInteger('credit_score')->nullable();
            $table->string('score_grade')->nullable();
            $table->json('scoring_detail')->nullable();
            $table->decimal('collateral_value', 15, 2)->nullable();
            $table->decimal('ltv_ratio', 8, 2)->nullable();
            $table->boolean('collateral_ok')->nullable();
        });

        Schema::create('loan_collaterals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('loan_analysis_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->string('description');
            $table->string('owner_name')->nullable();
            $table->string('document_number')->nullable();
            $table->decimal('market_value', 15, 2);
            $table->decimal('appraisal_value', 15, 2);
            $table->string('appraised_by')->nullable();
            $table->timestamp('appraised_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['loan_id', 'type']);
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->boolean('kyc_identity_ok')->default(false);
            $table->boolean('kyc_address_ok')->default(false);
            $table->boolean('kyc_documents_ok')->default(false);
            $table->boolean('kyc_pep')->default(false);
            $table->boolean('kyc_sanctions')->default(false);
            $table->string('kyc_risk_level')->default('Sedang');
            $table->string('kyc_status')->default('Belum Verifikasi');
            $table->text('kyc_notes')->nullable();
            $table->timestamp('kyc_verified_at')->nullable();
            $table->foreignId('kyc_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('aml_checked_at')->nullable();
            $table->foreignId('aml_checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('aml_notes')->nullable();
        });

        Schema::create('loan_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->string('title');
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'created_at']);
            $table->index(['loan_id', 'created_at']);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->foreignId('teller_id')->nullable()->after('loan_id')->constrained('users')->nullOnDelete();
            $table->index(['paid_at', 'teller_id']);
        });

        Schema::table('loans', function (Blueprint $table): void {
            $table->foreignId('disbursed_by')->nullable()->after('loan_product_id')->constrained('users')->nullOnDelete();
        });

        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->string('previous_hash', 64)->nullable()->after('meta');
            $table->string('hash', 64)->nullable()->after('previous_hash');
            $table->index('hash');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table): void {
            $table->dropIndex(['hash']);
            $table->dropColumn(['previous_hash', 'hash']);
        });

        Schema::table('loans', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('disbursed_by');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex(['paid_at', 'teller_id']);
            $table->dropConstrainedForeignId('teller_id');
        });

        Schema::dropIfExists('loan_notifications');

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('kyc_verified_by');
            $table->dropConstrainedForeignId('aml_checked_by');
            $table->dropColumn([
                'kyc_identity_ok',
                'kyc_address_ok',
                'kyc_documents_ok',
                'kyc_pep',
                'kyc_sanctions',
                'kyc_risk_level',
                'kyc_status',
                'kyc_notes',
                'kyc_verified_at',
                'aml_checked_at',
                'aml_notes',
            ]);
        });

        Schema::dropIfExists('loan_collaterals');

        Schema::table('loan_analyses', function (Blueprint $table): void {
            $table->dropColumn([
                'credit_score',
                'score_grade',
                'scoring_detail',
                'collateral_value',
                'ltv_ratio',
                'collateral_ok',
            ]);
        });
    }
};
