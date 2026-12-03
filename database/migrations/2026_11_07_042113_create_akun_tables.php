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
    Schema::create('vehicles', function (Blueprint $t) {
        $t->id();
        $t->char('ulid', 26)->unique();
        $t->foreignId('user_id')->constrained()->restrictOnDelete();
        $t->string('plate_number', 12);
        $t->string('plate_normalized', 10)->unique();
        $t->string('vehicle_type', 10)->default('motor');
        $t->boolean('is_primary')->default(false);
        $t->string('verification_status', 12)->default('pending');
        $t->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
        $t->dateTime('verified_at')->nullable();
        $t->string('rejection_reason')->nullable();
        $t->string('stnk_photo_path')->nullable();
        $t->timestamps();
        $t->softDeletes();
    });

    Schema::create('vehicle_change_requests', function (Blueprint $t) {
        $t->id();
        $t->foreignId('vehicle_id')->constrained()->restrictOnDelete();
        $t->string('requested_plate', 12);
        $t->string('stnk_photo_path')->nullable();
        $t->string('status', 12)->default('pending');
        $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
        $t->dateTime('reviewed_at')->nullable();
        $t->string('rejection_reason')->nullable();
        $t->timestamps();
    });

    Schema::create('user_preferences', function (Blueprint $t) {
        $t->id();
        $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
        $t->boolean('exit_reminder')->default(true);
        $t->boolean('slot_alert')->default(true);
        $t->boolean('announcement_notif')->default(true);
        $t->string('language', 5)->default('id');
        $t->timestamps();
    });

    Schema::create('user_devices', function (Blueprint $t) {
        $t->id();
        $t->foreignId('user_id')->constrained()->cascadeOnDelete();
        $t->string('session_id')->nullable();
        $t->string('device_name', 120);
        $t->dateTime('last_active_at')->nullable();
        $t->dateTime('trusted_at')->nullable();
        $t->timestamps();
    });

    Schema::create('otp_codes', function (Blueprint $t) {
        $t->id();
        $t->foreignId('user_id')->constrained()->cascadeOnDelete();
        $t->string('purpose', 20);
        $t->string('code_hash');
        $t->dateTime('expires_at');
        $t->unsignedTinyInteger('attempts')->default(0);
        $t->dateTime('used_at')->nullable();
        $t->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('otp_codes');
    Schema::dropIfExists('user_devices');
    Schema::dropIfExists('user_preferences');
    Schema::dropIfExists('vehicle_change_requests');
    Schema::dropIfExists('vehicles');
}
};
