<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ArrayReportExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    public function __construct(
        private readonly array $headings,
        private readonly Collection $rows,
        private readonly array $totals = [],
        private readonly array $openingSummary = [],
    ) {}

    public function headings(): array
    {
        return $this->headings;
    }

    public function collection(): Collection
    {
        $collection = $this->rows;

        if (! empty($this->totals)) {
            $collection = $collection->concat([$this->totals]);
        }

        if (! empty($this->openingSummary)) {
            $colCount = max(2, count($this->headings));
            $pad = fn (string $label, string $val): array => array_pad([$label, $val], $colCount, '');

            $summaryRows = collect([
                $pad('--- OPENING & PERIOD SUMMARY ---', ''),
                $pad('Opening Cash Balance (Start)', number_format((float) ($this->openingSummary['opening_cash'] ?? 0), 2, '.', '')),
                $pad('Period Cash Collected (+)', number_format((float) ($this->openingSummary['period_cash_in'] ?? 0), 2, '.', '')),
                $pad('Period Online Collected', number_format((float) ($this->openingSummary['period_online_in'] ?? 0), 2, '.', '')),
                $pad('Period Cash Expenses Used (-)', number_format((float) ($this->openingSummary['period_cash_expenses'] ?? 0), 2, '.', '')),
                $pad('Period Total Expenses Used', number_format((float) ($this->openingSummary['period_total_expenses'] ?? 0), 2, '.', '')),
                $pad('Closing Cash Balance (End)', number_format((float) ($this->openingSummary['closing_cash'] ?? 0), 2, '.', '')),
            ]);

            if (! empty($this->openingSummary['entity_label'])) {
                $summaryRows = $summaryRows->concat([
                    $pad($this->openingSummary['entity_label'].' Opening Due', number_format((float) ($this->openingSummary['entity_opening_due'] ?? 0), 2, '.', '')),
                    $pad($this->openingSummary['entity_label'].' Closing Due', number_format((float) ($this->openingSummary['entity_closing_due'] ?? 0), 2, '.', '')),
                ]);
            }

            $collection = $collection->concat($summaryRows);
        }

        return $collection;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
