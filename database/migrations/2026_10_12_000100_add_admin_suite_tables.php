<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin suite: roles and permissions, call center assignment, order comments,
 * abandoned checkouts, IP/device blocking and landing pages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });

        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('module', 40);
            $t->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $t) {
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->primary(['permission_id', 'role_id']);
        });

        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_admin')->default(false)->after('password');
            $t->foreignId('role_id')->nullable()->after('is_admin')->constrained()->nullOnDelete();
        });
        // Existing full administrators become super admins.
        // Existing full administrators become super admins; editors get a role in the seeder.
        DB::table('users')->where('role', 'admin')->update(['is_admin' => true]);
        // The old role string would shadow the role() relation.
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));

        Schema::table('orders', function (Blueprint $t) {
            $t->string('device_id', 64)->nullable()->after('ip');
            $t->foreignId('assigned_to')->nullable()->after('device_id')->constrained('users')->nullOnDelete();
            $t->timestamp('assigned_at')->nullable()->after('assigned_to');
            $t->index('device_id');
        });

        Schema::create('order_comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('author_name');
            $t->text('body');
            $t->timestamps();
        });

        Schema::create('incomplete_orders', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120)->nullable();
            $t->string('phone', 20)->nullable();
            $t->text('address')->nullable();
            $t->json('cart')->nullable();
            $t->decimal('cart_total', 10, 2)->default(0);
            $t->string('ip', 45)->nullable();
            $t->string('device_id', 64)->nullable();
            $t->timestamps();
        });

        Schema::create('blocked_entries', function (Blueprint $t) {
            $t->id();
            $t->string('type', 10);
            $t->string('value', 100);
            $t->string('reason')->nullable();
            $t->timestamps();
            $t->unique(['type', 'value']);
        });

        Schema::create('landing_pages', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->default('product');
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('headline')->nullable();
            $t->string('sub_headline')->nullable();
            $t->string('video_url', 500)->nullable();
            $t->longText('content')->nullable();
            $t->text('features')->nullable();
            $t->decimal('offer_price', 10, 2)->nullable();
            $t->decimal('goal_amount', 12, 2)->nullable();
            $t->decimal('raised_amount', 12, 2)->default(0);
            $t->string('preset_amounts')->nullable();
            $t->unsignedInteger('donor_count')->default(0);
            $t->string('cta_text', 80)->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('views')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_pages');
        Schema::dropIfExists('blocked_entries');
        Schema::dropIfExists('incomplete_orders');
        Schema::dropIfExists('order_comments');
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('assigned_to');
            $t->dropIndex(['device_id']);
            $t->dropColumn(['device_id', 'assigned_at']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('role_id');
            $t->string('role', 20)->default('admin')->after('password');
        });
        DB::table('users')->where('is_admin', false)->update(['role' => 'editor']);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_admin'));
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
