<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('admin')->after('password');
            $t->string('avatar')->nullable()->after('role');
            $t->timestamp('last_login_at')->nullable()->after('avatar');
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->longText('value')->nullable();
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('icon', 40)->nullable();
            $t->string('tagline')->nullable();
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->string('banner')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('show_on_home')->default(false);
            $t->boolean('is_active')->default(true);
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('sku')->nullable();
            $t->string('brand')->nullable();
            $t->string('unit', 60)->nullable();
            $t->text('short_description')->nullable();
            $t->longText('description')->nullable();
            $t->decimal('price', 10, 2)->default(0);
            $t->decimal('sale_price', 10, 2)->nullable();
            $t->integer('stock')->default(0);
            $t->json('colors')->nullable();
            $t->json('variants')->nullable();
            $t->json('features')->nullable();
            $t->json('specifications')->nullable();
            $t->string('image')->nullable();
            $t->string('hover_image')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_new')->default(false);
            $t->boolean('is_active')->default(true);
            $t->integer('sort_order')->default(0);
            $t->unsignedInteger('views')->default(0);
            $t->unsignedInteger('sold')->default(0);
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->timestamps();
            $t->index(['is_active', 'sort_order']);
        });

        Schema::create('product_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('image');
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('sliders', function (Blueprint $t) {
            $t->id();
            $t->string('eyebrow')->nullable();
            $t->string('title');
            $t->string('tagline')->nullable();
            $t->text('text')->nullable();
            $t->string('button_text')->nullable();
            $t->string('button_url')->nullable();
            $t->string('script_text')->nullable();
            $t->string('image')->nullable();
            $t->string('mobile_image')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('location')->nullable();
            $t->text('quote');
            $t->unsignedTinyInteger('rating')->default(5);
            $t->string('image')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('subtitle')->nullable();
            $t->longText('content')->nullable();
            $t->string('image')->nullable();
            $t->boolean('is_system')->default(false);
            $t->boolean('is_active')->default(true);
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->timestamps();
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('question');
            $t->text('answer');
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('type', 10)->default('percent');
            $t->decimal('value', 10, 2)->default(0);
            $t->decimal('min_order', 10, 2)->default(0);
            $t->decimal('max_discount', 10, 2)->nullable();
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('used_count')->default(0);
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('expires_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('order_number')->unique();
            $t->string('customer_name');
            $t->string('phone', 30);
            $t->string('email')->nullable();
            $t->text('address');
            $t->string('city')->nullable();
            $t->string('area', 20)->default('inside');
            $t->text('note')->nullable();
            $t->decimal('subtotal', 10, 2)->default(0);
            $t->decimal('shipping', 10, 2)->default(0);
            $t->decimal('discount', 10, 2)->default(0);
            $t->decimal('total', 10, 2)->default(0);
            $t->string('coupon_code')->nullable();
            $t->string('payment_method', 20)->default('cod');
            $t->string('payment_status', 20)->default('unpaid');
            $t->string('transaction_id')->nullable();
            $t->string('sender_number', 20)->nullable();
            $t->string('status', 20)->default('pending');
            $t->string('courier', 20)->nullable();
            $t->string('consignment_id', 60)->nullable();
            $t->string('tracking_code', 60)->nullable();
            $t->string('courier_status', 60)->nullable();
            $t->decimal('courier_fee', 10, 2)->nullable();
            $t->timestamp('courier_sent_at')->nullable();
            $t->text('admin_note')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
            $t->index('phone');
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('sku')->nullable();
            $t->string('image')->nullable();
            $t->string('color')->nullable();
            $t->string('variant')->nullable();
            $t->decimal('price', 10, 2);
            $t->unsignedInteger('qty');
            $t->decimal('total', 10, 2);
            $t->timestamps();
        });

        Schema::create('order_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20);
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone', 30)->nullable();
            $t->string('subject')->nullable();
            $t->text('message');
            $t->boolean('is_read')->default(false);
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });

        Schema::create('subscribers', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->boolean('is_active')->default(true);
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['subscribers', 'contact_messages', 'order_histories', 'order_items', 'orders', 'coupons', 'faqs', 'pages', 'testimonials', 'sliders', 'product_images', 'products', 'categories', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'avatar', 'last_login_at']));
    }
};
