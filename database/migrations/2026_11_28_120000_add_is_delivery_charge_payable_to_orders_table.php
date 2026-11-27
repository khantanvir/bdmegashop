<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Yes = customer pays the delivery charge (added to the order total).
     * No  = shop covers the delivery charge (not added to the customer total; counted as a shop cost).
     */
    public function up(): void
    {
        if (!Schema::hasColumn('orders', 'is_delivery_charge_payable')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('is_delivery_charge_payable')->default('Yes')->nullable()->after('delivery_charge');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'is_delivery_charge_payable')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('is_delivery_charge_payable');
            });
        }
    }
};
