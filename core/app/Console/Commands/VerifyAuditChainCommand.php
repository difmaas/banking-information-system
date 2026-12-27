<?php

namespace App\Console\Commands;

use App\Services\AuditLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('audit:verify-chain')]
#[Description('Memverifikasi integritas hash chain audit trail')]
class VerifyAuditChainCommand extends Command
{
    public function handle(AuditLogger $audit): int
    {
        $result = $audit->verifyChain();

        if ($result['valid']) {
            $this->info(sprintf('Audit trail valid. %d entri terverifikasi.', $result['checked']));

            return self::SUCCESS;
        }

        $this->error(sprintf('Audit trail tidak valid pada entri #%s.', $result['broken_at']));

        return self::FAILURE;
    }
}
