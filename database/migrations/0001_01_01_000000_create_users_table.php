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
        Schema::create('users', function (Blueprint $t) {
    $t->id();
    $t->char('ulid', 26)->unique();
    $t->string('role', 16);
    $t->string('name', 120);
    $t->string('identity_number', 32);
    $t->string('email', 160)->unique();
    $t->dateTime('email_verified_at')->nullable();
    $t->string('password');
    $t->string('google_id', 64)->nullable()->unique();
    $t->string('phone', 20)->nullable();
    $t->string('avatar_path')->nullable();
    $t->string('status', 20)->default('pending_approval');
    $t->boolean('two_factor_enabled')->default(true);
    $t->string('default_payment_method', 8)->nullable();
    $t->dateTime('last_login_at')->nullable();
    $t->rememberToken();
    $t->timestamps();
    $t->softDeletes();
    $t->unique(['role', 'identity_number']);
});

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
