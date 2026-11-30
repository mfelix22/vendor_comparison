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
        if (Schema::hasTable('costing_vehicles') && !Schema::hasColumn('costing_vehicles', 'nik')) {
            Schema::table('costing_vehicles', function (Blueprint $table) {
                $table->string('nik', 50)->nullable()->after('odoo_product_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('costing_vehicles') && Schema::hasColumn('costing_vehicles', 'nik')) {
            Schema::table('costing_vehicles', function (Blueprint $table) {
                $table->dropColumn('nik');
            });
        }
    }
};
