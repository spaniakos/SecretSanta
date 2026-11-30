<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->string('name')->nullable();
            $t->timestamp('email_verified_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
        Schema::create('magic_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('token_hash', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamp('consumed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->constrained('users');
            $t->string('name');
            $t->text('description');
            $t->decimal('budget', 10, 2)->nullable();
            $t->date('exchange_date')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });
        Schema::create('group_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('group_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('name');
            $t->timestamp('invited_at')->nullable();
            $t->timestamps();
            $t->unique(['group_id', 'user_id']);
            $t->unique(['group_id', 'id']);
        });
        Schema::create('assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('group_id')->constrained();
            $t->foreignId('giver_id');
            $t->foreignId('recipient_id');
            $t->foreign(['group_id', 'giver_id'])->references(['group_id', 'id'])->on('group_members');
            $t->foreign(['group_id', 'recipient_id'])->references(['group_id', 'id'])->on('group_members');
            $t->timestamp('revealed_at')->nullable();
            $t->timestamps();
            $t->unique(['group_id', 'giver_id']);
            $t->unique(['group_id', 'recipient_id']);
        });
    }

    public function down(): void
    {
        foreach (['assignments', 'group_members', 'groups', 'magic_links', 'sessions', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
