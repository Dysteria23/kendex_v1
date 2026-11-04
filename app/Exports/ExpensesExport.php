<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Libro de Excel con dos hojas: Detalle y Resumen (RF-65).
 * En Maatwebsite Excel 4, un libro con varias hojas debe declarar también la interfaz Export.
 */
class ExpensesExport implements Export, WithMultipleSheets
{
    public function __construct(protected Collection $rows) {}

    public function sheets(): array
    {
        return [new ExpensesDetailSheet($this->rows), new ExpensesSummarySheet($this->rows)];
    }
}
