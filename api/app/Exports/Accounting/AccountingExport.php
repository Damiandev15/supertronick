<?php

namespace App\Exports\Accounting;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AccountingExport implements FromArray, WithStyles, WithColumnWidths, WithTitle
{
    public function __construct(
        private string $periodLabel,
        private string $startDate,
        private string $endDate,
        private array $summary,
        private array $rows,
    ) {}

    public function title(): string
    {
        return 'Contabilidad';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 10,
            'B' => 24,
            'C' => 28,
            'D' => 22,
            'E' => 20,
            'F' => 20,
        ];
    }

    public function array(): array
    {
        $data = [
            ['SUPERTRONICK — REPORTE DE CONTABILIDAD', '', '', '', '', ''],
            ["Período: {$this->periodLabel} ({$this->startDate} — {$this->endDate})", '', '', '', '', ''],
            ['', '', '', '', '', ''],
            ['RESUMEN POR TIPO DE CLIENTE', '', 'VENTAS', 'TOTAL VENDIDO (USD)', 'GANANCIA NETA (USD)', ''],
            ['Cliente Bolívares', '', $this->summary['bolivares']['count'], $this->summary['bolivares']['gross'], $this->summary['bolivares']['profit'], ''],
            ['Cliente Divisas', '', $this->summary['divisas']['count'], $this->summary['divisas']['gross'], $this->summary['divisas']['profit'], ''],
            ['Cliente Cashea', '', $this->summary['cashea']['count'], $this->summary['cashea']['gross'], $this->summary['cashea']['profit'], ''],
            ['TOTAL GENERAL', '', $this->summary['total_count'], $this->summary['total_gross'], $this->summary['total_profit'], ''],
            ['', '', '', '', '', ''],
            ['#', 'FECHA', 'CLIENTE', 'TIPO DE CLIENTE', 'TOTAL VENDIDO (USD)', 'GANANCIA NETA (USD)'],
        ];

        foreach ($this->rows as $row) {
            $data[] = [
                $row['id'],
                $row['date'],
                $row['client_name'],
                $row['type_client_label'],
                $row['gross'],
                $row['profit'],
            ];
        }

        $data[] = [
            '', '', '', 'TOTAL',
            $this->summary['total_gross'],
            $this->summary['total_profit'],
        ];

        return $data;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = 10 + count($this->rows) + 1;

        $sheet->mergeCells('A1:F1');
        $sheet->mergeCells('A2:F2');
        $sheet->mergeCells('A4:B4');
        for ($r = 5; $r <= 8; $r++) {
            $sheet->mergeCells("A{$r}:B{$r}");
        }

        // Encabezado principal
        $sheet->getStyle('A1:F1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->getStyle('A2:F2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '3F8F0F']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEFBE4']],
        ]);

        // Cabecera resumen
        $sheet->getStyle('A4:E4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '334155']],
        ]);

        // Fila total resumen
        $sheet->getStyle('A8:E8')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCFCE7']],
        ]);

        $sheet->getStyle('A4:E8')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getStyle('D5:E8')->getNumberFormat()->setFormatCode('$#,##0.00');

        // Cabecera desglose
        $sheet->getStyle('A10:F10')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Bordes tabla desglose
        $sheet->getStyle("A10:F{$lastRow}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getStyle("E11:F{$lastRow}")->getNumberFormat()->setFormatCode('$#,##0.00');

        // Fila total desglose
        $sheet->getStyle("A{$lastRow}:F{$lastRow}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCFCE7']],
        ]);

        return [];
    }
}
