<?php

namespace App\Console\Commands;

use App\Actions\Agents\ReleaseCommissionsAction;
use Illuminate\Console\Command;

class ReleaseCommissionsCommand extends Command
{
    protected $signature = 'wantrix:release-commissions';
    protected $description = 'Turn on-hold agent commissions into ready-to-pay when the hold period ends';

    public function handle(ReleaseCommissionsAction $action): int
    {
        $count = $action->execute();
        $this->info(sprintf('Commissions released: %d', $count));
        return self::SUCCESS;
    }
}
