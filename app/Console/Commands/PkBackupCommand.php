<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class PkBackupCommand extends Command
{
    protected $signature = 'pk:backup {--only-db : Backup database only}';

    protected $description = 'Run a P.K. Construction system backup using spatie/laravel-backup';

    public function handle(): int
    {
        $args = $this->option('only-db') ? ['--only-db' => true] : [];
        $code = Artisan::call('backup:run', $args);
        $this->line(Artisan::output());

        return $code;
    }
}
