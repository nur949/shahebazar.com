<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->boolean('is_hot')->default(false)->after('is_new');
            $t->decimal('rating_avg', 3, 2)->default(0)->after('sold');
            $t->unsignedInteger('reviews_count')->default(0)->after('rating_avg');
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->decimal('bulk_discount', 10, 2)->default(0)->after('discount');
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('phone', 30)->nullable();
            $t->unsignedTinyInteger('rating')->default(5);
            $t->text('comment');
            $t->boolean('is_approved')->default(false);
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['product_id', 'is_approved']);
        });

        Schema::create('stock_alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('contact');
            $t->boolean('is_notified')->default(false);
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->unique(['product_id', 'contact']);
        });

        Schema::create('store_locations', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('address');
            $t->text('hours')->nullable();
            $t->string('off_day')->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('map_url')->nullable();
            $t->string('image')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('return_requests', function (Blueprint $t) {
            $t->id();
            $t->string('order_number');
            $t->string('name');
            $t->string('phone', 30);
            $t->string('type', 20)->default('exchange');
            $t->string('reason');
            $t->text('details')->nullable();
            $t->string('status', 20)->default('new');
            $t->text('admin_note')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_requests');
        Schema::dropIfExists('store_locations');
        Schema::dropIfExists('stock_alerts');
        Schema::dropIfExists('reviews');
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('bulk_discount'));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(['is_hot', 'rating_avg', 'reviews_count']));
    }
};
