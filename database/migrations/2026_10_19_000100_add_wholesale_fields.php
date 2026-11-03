<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->decimal('wholesale_price', 10, 2)->nullable()->after('sale_price');
            $t->unsignedInteger('wholesale_min')->nullable()->after('wholesale_price');
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->boolean('is_wholesale')->default(false)->after('coupon_code');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn(['wholesale_price', 'wholesale_min']);
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->dropColumn('is_wholesale');
        });
    }
};
