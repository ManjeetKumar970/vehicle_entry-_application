<?php

namespace App\Console\Commands;

use App\Services\PrototypeImportService;
use Illuminate\Console\Command;
use Throwable;

class PkImportPrototypeCommand extends Command
{
    protected $signature = 'pk:import-prototype {file : Path to pkc_do_ledger_v1 JSON export} {--dry-run : Validate and preview counts without writing to database}';

    protected $description = 'Import prototype JSON backup (vehicles, DOs, payments, rates, expenses) atomically';

    public function handle(PrototypeImportService $importer): int
    {
        $path = (string) $this->argument('file');
        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $content = file_get_contents($path);
        if ($content === false) {
            $this->error('Unable to read file.');

            return self::FAILURE;
        }

        try {
            if ($this->option('dry-run')) {
                $result = $importer->inspect($content)['summary'];
                $this->info('DRY-RUN VALIDATION PASSED');
                $this->table(['Metric', 'Value'], collect($result)->map(fn ($v, $k) => [$k, $v])->values()->all());

                return self::SUCCESS;
            }

            $result = $importer->import($content);
            $this->info('PROTOTYPE IMPORT COMPLETED SUCCESSFULLY');
            $this->table(
                ['Metric', 'Source File', 'Imported'],
                [
                    ['Vehicles', $result['before']['vehicles_count'], $result['after']['vehicles_imported']],
                    ['DO Count', $result['before']['dos_count'], $result['after']['dos_imported']],
                    ['DO Amount', $result['before']['dos_total_amount'], $result['after']['dos_total_amount']],
                    ['Payments', $result['before']['payments_count'], $result['after']['payments_imported']],
                    ['Payment Amount', $result['before']['payments_total_amount'], $result['after']['payments_total_amount']],
                    ['Expenses', $result['before']['expenses_count'], $result['after']['expenses_imported']],
                    ['Expense Amount', $result['before']['expenses_total_amount'], $result['after']['expenses_total_amount']],
                ]
            );

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Import failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
