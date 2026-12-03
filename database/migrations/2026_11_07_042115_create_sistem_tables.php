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
    Schema::create('notifications', function (Blueprint $t) {
        $t->id();
        $t->foreignId('user_id')->constrained()->restrictOnDelete();
        $t->string('category', 16);
        $t->string('type', 32);
        $t->string('title', 120);
        $t->text('body')->nullable();
        $t->json('data')->nullable();
        $t->dateTime('read_at')->nullable();
        $t->timestamps();
        $t->index(['user_id', 'created_at']);
    });

    Schema::create('announcements', function (Blueprint $t) {
        $t->id();
        $t->string('title', 120);
        $t->text('body');
        $t->string('level', 10)->default('info');
        $t->dateTime('starts_at');
        $t->dateTime('ends_at')->nullable();
        $t->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
        $t->timestamps();
    });

    Schema::create('pages', function (Blueprint $t) {
        $t->id();
        $t->string('slug', 60)->unique();
        $t->string('title', 120);
        $t->longText('body');
        $t->timestamps();
    });

    Schema::create('settings', function (Blueprint $t) {
        $t->id();
        $t->string('key', 64)->unique();
        $t->text('value')->nullable();
        $t->timestamps();
    });

    Schema::create('audit_logs', function (Blueprint $t) {
        $t->id();
        $t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
        $t->string('action', 40);
        $t->string('entity', 40);
        $t->unsignedBigInteger('entity_id')->nullable();
        $t->json('before')->nullable();
        $t->json('after')->nullable();
        $t->string('ip', 45)->nullable();
        $t->dateTime('created_at')->nullable()->index();
        $t->index(['entity', 'entity_id']);
    });
}

public function down(): void
{
    Schema::dropIfExists('audit_logs');
    Schema::dropIfExists('settings');
    Schema::dropIfExists('pages');
    Schema::dropIfExists('announcements');
    Schema::dropIfExists('notifications');
}
};
