<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table): void {
            $table->decimal('provision_rate', 5, 2)->default(0)->after('collectibility');
            $table->decimal('provision_amount', 15, 2)->default(0)->after('provision_rate');
            $table->date('provision_updated_on')->nullable()->after('provision_amount');
        });
    }

    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table): void {
            $table->dropColumn(['provision_rate', 'provision_amount', 'provision_updated_on']);
        });
    }
};
