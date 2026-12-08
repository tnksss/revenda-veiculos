<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Financing\OpenFinanceFinancingService;
use Illuminate\Console\Command;

class SyncOpenFinanceRatesCommand extends Command
{
    protected $signature = 'financing:sync-rates';

    protected $description = 'Sincroniza taxas públicas de financiamento veicular via Open Finance Brasil';

    public function handle(OpenFinanceFinancingService $service): int
    {
        $this->info('Consultando diretório público do Open Finance Brasil...');
        $result = $service->syncFromOpenFinance();

        $this->info("Bancos verificados: {$result['checked']} | Atualizados: {$result['updated']}");

        foreach ($result['errors'] as $error) {
            $this->warn(" - {$error}");
        }

        return self::SUCCESS;
    }
}
