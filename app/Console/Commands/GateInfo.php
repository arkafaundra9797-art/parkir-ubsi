<?php
namespace App\Console\Commands;

use App\Models\Gate;
use App\Services\GateToken;
use Illuminate\Console\Command;

class GateInfo extends Command
{
    protected $signature = 'gate:info';
    protected $description = 'Tampilkan kode manual dan token QR semua gerbang (pengembangan)';

    public function handle(GateToken $tokens): int
    {
        foreach (Gate::where('is_active', true)->get() as $gate) {
            $this->line("{$gate->code} ({$gate->type}) · {$gate->name}");
            $this->line("  Kode manual : {$gate->manual_code}");
            $this->line('  Token QR    : ' . $tokens->make($gate));
            $this->newLine();
        }

        return self::SUCCESS;
    }
}