<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mailboxes', function (Blueprint $t) {
            $t->id();
            $t->string('address', 160)->unique();
            $t->string('name', 120);
            $t->text('password');
            $t->timestamps();
        });

        DB::table('permissions')->insert([
            'name' => 'mail-manage',
            'module' => 'mail',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('permissions')->where('name', 'mail-manage')->delete();
        Schema::dropIfExists('mailboxes');
    }
};
