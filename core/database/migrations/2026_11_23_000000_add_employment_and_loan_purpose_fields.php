<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedSmallInteger('work_duration')->nullable()->after('occupation');
            $table->decimal('monthly_expense', 15, 2)->nullable()->after('monthly_income');
        });

        Schema::table('loans', function (Blueprint $table) {
            $table->string('purpose')->nullable()->after('tenor_months');
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn('purpose');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['work_duration', 'monthly_expense']);
        });
    }
};
