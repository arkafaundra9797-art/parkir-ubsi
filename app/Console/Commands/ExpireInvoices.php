<?php
namespace App\Console\Commands;

use App\Services\InvoiceService;
use Illuminate\Console\Command;

class ExpireInvoices extends Command
{
    protected $signature = 'invoices:expire';
    protected $description = 'Kedaluwarsakan invoice pending yang lewat masa berlaku';

    public function handle(InvoiceService $invoices): int
    {
        $invoices->expireStale();
        $this->info('Invoice kedaluwarsa sudah diproses.');

        return self::SUCCESS;
    }
}