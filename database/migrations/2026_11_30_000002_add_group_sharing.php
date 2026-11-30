<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->string('join_token_hash', 64)->nullable()->unique();
        });
        Schema::create('group_bans', function (Blueprint $table) {
            $table->foreignId('group_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->unique(['group_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_bans');
        Schema::table('groups', function (Blueprint $table) {
            $table->dropUnique(['join_token_hash']);
            $table->dropColumn('join_token_hash');
        });
    }
};
