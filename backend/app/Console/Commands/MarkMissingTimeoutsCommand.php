<?php

namespace App\Console\Commands;

use App\Models\DtrLog;
use Illuminate\Console\Command;

class MarkMissingTimeoutsCommand extends Command
{
    protected $signature = 'dtr:mark-missing-timeouts';

    protected $description = 'Mark DTR entries without time_out as missing timeout';

    public function handle(): int
    {
        $count = DtrLog::query()
            ->whereNull('time_out')
            ->whereDate('date', '<', now()->toDateString())
            ->update(['status' => 'missing_timeout']);

        $this->info("Marked {$count} record(s) as missing timeout.");

        return self::SUCCESS;
    }
}
