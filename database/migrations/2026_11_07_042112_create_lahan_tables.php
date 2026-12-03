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
    Schema::create('zones', function (Blueprint $t) {
        $t->id();
        $t->string('code', 10)->unique();
        $t->string('name', 60);
        $t->json('allowed_roles');
        $t->unsignedSmallInteger('capacity');
        $t->unsignedTinyInteger('sort_order')->default(0);
        $t->boolean('is_active')->default(true);
        $t->timestamps();
    });

    Schema::create('zone_rows', function (Blueprint $t) {
        $t->id();
        $t->foreignId('zone_id')->constrained()->restrictOnDelete();
        $t->string('code', 6);
        $t->unsignedSmallInteger('capacity');
        $t->unsignedSmallInteger('occupied')->default(0);
        $t->unsignedTinyInteger('pair_group')->nullable();
        $t->unsignedTinyInteger('sort_order')->default(0);
        $t->boolean('is_active')->default(true);
        $t->timestamps();
        $t->unique(['zone_id', 'code']);
    });

    Schema::create('gates', function (Blueprint $t) {
        $t->id();
        $t->string('code', 10)->unique();
        $t->string('name', 60);
        $t->string('type', 8); // entry | exit
        $t->string('qr_secret', 64);
        $t->unsignedSmallInteger('key_version')->default(1);
        $t->char('manual_code', 6);
        $t->boolean('is_active')->default(true);
        $t->timestamps();
    });

    Schema::create('tariffs', function (Blueprint $t) {
        $t->id();
        $t->string('vehicle_type', 10)->default('motor');
        $t->unsignedInteger('first_hour_fee');
        $t->unsignedInteger('next_hour_fee');
        $t->unsignedInteger('daily_max');
        $t->unsignedSmallInteger('free_minutes')->default(0);
        $t->date('effective_from');
        $t->date('effective_to')->nullable();
        $t->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
        $t->dateTime('created_at')->nullable();
        $t->index(['vehicle_type', 'effective_from']);
    });

    Schema::create('operating_hours', function (Blueprint $t) {
        $t->id();
        $t->unsignedTinyInteger('day_of_week')->unique(); // 1=Senin ... 7=Minggu
        $t->time('open_time')->nullable();
        $t->time('close_time')->nullable();
        $t->boolean('is_closed')->default(false);
    });

    Schema::create('holidays', function (Blueprint $t) {
        $t->id();
        $t->date('date')->unique();
        $t->string('name', 80);
        $t->boolean('is_closed')->default(true);
        $t->time('open_time')->nullable();
        $t->time('close_time')->nullable();
    });
}

public function down(): void
{
    Schema::dropIfExists('holidays');
    Schema::dropIfExists('operating_hours');
    Schema::dropIfExists('tariffs');
    Schema::dropIfExists('gates');
    Schema::dropIfExists('zone_rows');
    Schema::dropIfExists('zones');
}
};
