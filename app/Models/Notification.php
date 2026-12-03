<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $guarded = [];
    protected $casts = ['data' => 'array', 'read_at' => 'datetime'];

    // jenis => [ikon, warna]
    private const STYLES = [
        'entry_success' => ['in', '#4A5CFF'],
        'invoice_created' => ['receipt', '#4A5CFF'],
        'invoice_overtime' => ['receipt', '#4A5CFF'],
        'payment_success' => ['check', '#3DDB99'],
        'exit_reminder' => ['clock', '#FFC74D'],
        'exit_success' => ['out', '#3DDB99'],
        'vehicle_verified' => ['bike', '#6ED4F0'],
        'vehicle_rejected' => ['bike', '#FF6B7A'],
        'session_void' => ['info', '#FFC74D'],
        'announcement' => ['info', '#FFC74D'],
        'password_changed' => ['lock', '#6ED4F0'],
        'account_approved' => ['check', '#3DDB99'],
        'account_rejected' => ['info', '#FF6B7A'],
        'account_suspended' => ['info', '#FF6B7A'],
    ];

    public function style(): array
    {
        return self::STYLES[$this->type] ?? ['info', '#6ED4F0'];
    }

    public function actionLabel(): ?string
    {
        return match ($this->type) {
            'payment_success' => 'Lihat Tiket Keluar',
            'announcement' => 'Lihat Pengumuman',
            default => null,
        };
    }

    public function actionUrl(): ?string
    {
        return match ($this->type) {
            'payment_success' => $this->exitUrl(),
            'announcement' => route('beranda'),
            default => null,
        };
    }

    private function exitUrl(): ?string
    {
        $invoice = Invoice::where('ulid', (string) ($this->data['invoice'] ?? ''))->first();

        return $invoice ? route('exit.show', $invoice->session) : null;
    }
}