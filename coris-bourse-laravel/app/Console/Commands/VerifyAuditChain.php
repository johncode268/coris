<?php

namespace App\Console\Commands;

use App\Services\AuditService;
use Illuminate\Console\Command;

class VerifyAuditChain extends Command
{
    protected $signature = 'coris:verify-audit-chain';

    protected $description = 'Vérifie l’intégrité de la chaîne d’audit append-only.';

    public function handle(AuditService $audit): int
    {
        if (! $audit->verifyChain()) {
            $this->error('La chaîne d’audit est incohérente. Une investigation est requise.');

            return self::FAILURE;
        }

        $this->info('Chaîne d’audit valide.');

        return self::SUCCESS;
    }
}
