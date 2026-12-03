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
    Schema::create('parking_sessions', function (Blueprint $t) {
        $t->id();
        $t->char('ulid', 26)->unique();
        $t->string('ticket_no', 24)->unique();
        $t->date('entry_date');
        $t->unsignedSmallInteger('daily_seq');
        $t->foreignId('user_id')->constrained()->restrictOnDelete();
        $t->foreignId('vehicle_id')->constrained()->restrictOnDelete();
        $t->string('plate_snapshot', 12);
        $t->foreignId('zone_id')->constrained()->restrictOnDelete();
        $t->foreignId('row_id')->constrained('zone_rows')->restrictOnDelete();
        $t->foreignId('entry_gate_id')->constrained('gates')->restrictOnDelete();
        $t->foreignId('exit_gate_id')->nullable()->constrained('gates')->restrictOnDelete();
        $t->foreignId('tariff_id')->constrained()->restrictOnDelete();
        $t->string('status', 20)->default('active');
        $t->string('entry_method', 12);
        $t->dateTime('entered_at');
        $t->dateTime('paid_at')->nullable();
        $t->dateTime('exit_deadline_at')->nullable();
        $t->dateTime('exited_at')->nullable();
        $t->unsignedInteger('amount_paid')->default(0);
        $t->char('exit_token_hash', 64)->nullable();
        $t->unsignedBigInteger('active_user_key')->nullable()->unique();
        $t->unsignedBigInteger('active_vehicle_key')->nullable()->unique();
        $t->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
        $t->timestamps();
        $t->unique(['entry_date', 'daily_seq']);
        $t->index(['status', 'zone_id']);
        $t->index(['user_id', 'entered_at']);
        $t->index('entered_at');
    });

    Schema::create('gate_events', function (Blueprint $t) {
        $t->id();
        $t->foreignId('session_id')->nullable()->constrained('parking_sessions')->restrictOnDelete();
        $t->foreignId('gate_id')->constrained()->restrictOnDelete();
        $t->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
        $t->string('event', 20);
        $t->string('result', 24);
        $t->json('meta')->nullable();
        $t->dateTime('created_at')->nullable()->index();
    });

    Schema::create('invoices', function (Blueprint $t) {
        $t->id();
        $t->char('ulid', 26)->unique();
        $t->string('invoice_no', 28)->unique();
        $t->foreignId('session_id')->constrained('parking_sessions')->restrictOnDelete();
        $t->foreignId('user_id')->constrained()->restrictOnDelete();
        $t->string('kind', 10)->default('parking'); // parking | overtime
        $t->unsignedInteger('duration_minutes');
        $t->unsignedSmallInteger('billed_hours');
        $t->unsignedInteger('amount');
        $t->string('status', 12)->default('pending');
        $t->dateTime('issued_at');
        $t->dateTime('expires_at');
        $t->dateTime('paid_at')->nullable();
        $t->string('paid_method', 8)->nullable();
        $t->timestamps();
        $t->index(['status', 'expires_at']);
    });

    Schema::create('payments', function (Blueprint $t) {
        $t->id();
        $t->char('ulid', 26)->unique();
        $t->string('trx_no', 28)->unique();
        $t->foreignId('invoice_id')->constrained()->restrictOnDelete();
        $t->string('method', 8); // qris | cash
        $t->unsignedInteger('amount');
        $t->string('status', 12)->default('pending');
        $t->string('gateway', 20)->nullable();
        $t->string('gateway_ref', 80)->nullable()->unique();
        $t->text('qr_payload')->nullable();
        $t->char('cash_code', 6)->nullable();
        $t->dateTime('expires_at')->nullable();
        $t->dateTime('paid_at')->nullable();
        $t->foreignId('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
        $t->json('raw_payload')->nullable();
        $t->timestamps();
        $t->index(['status', 'expires_at']);
        $t->index(['cash_code', 'status']);
    });
}

public function down(): void
{
    Schema::dropIfExists('payments');
    Schema::dropIfExists('invoices');
    Schema::dropIfExists('gate_events');
    Schema::dropIfExists('parking_sessions');
}
};
