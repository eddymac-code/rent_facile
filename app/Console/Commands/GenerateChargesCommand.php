<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\GenerateMonthlyCharges;
use Carbon\Carbon;
use Illuminate\Console\Command;

final class GenerateChargesCommand extends Command
{
    protected $signature = 'rental:generate-charges {month? : Month to generate, as YYYY-MM (defaults to this month)}';

    protected $description = 'Create monthly rent charges for all active leases (idempotent)';

    public function handle(GenerateMonthlyCharges $action): int
    {
        $month = $this->argument('month')
            ? Carbon::createFromFormat('Y-m', (string) $this->argument('month'))->startOfMonth()
            : now();

        $created = $action->handle($month);

        $this->info("Created {$created} rent charge(s) for {$month->format('F Y')}.");

        return self::SUCCESS;
    }
}
