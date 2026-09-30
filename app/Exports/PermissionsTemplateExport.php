<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PermissionsTemplateExport implements FromCollection, WithColumnWidths, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return ['name', 'description', 'page', 'feature', 'level', 'guard_name'];
    }

    /**
     * @return Collection
     */
    public function collection()
    {
        return collect([
            ['equipment.create', 'Create equipment master data', 'equipment', '', 'create', 'web'],
            ['inspection.read', 'View inspection reports', 'inspection', '', 'read', 'web'],
            ['master.read', 'View master data pages', 'master', 'master', 'table', 'web'],
        ]);
    }

    public function columnWidths(): array
    {
        return [
            'A' => 24,
            'B' => 42,
            'C' => 16,
            'D' => 16,
            'E' => 12,
            'F' => 14,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
