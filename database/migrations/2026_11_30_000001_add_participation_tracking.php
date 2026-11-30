<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_members', function (Blueprint $table) {
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('accessed_at')->nullable();
        });
        Schema::table('assignments', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable();
        });
        Schema::table('magic_links', function (Blueprint $table) {
            $table->unsignedBigInteger('group_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('magic_links', function (Blueprint $table) {
            $table->dropColumn('group_id');
        });
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn('confirmed_at');
        });
        Schema::table('group_members', function (Blueprint $table) {
            $table->dropColumn(['notified_at', 'accessed_at']);
        });
    }
};
